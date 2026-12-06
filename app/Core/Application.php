<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exceptions\HttpException;
use App\Core\Exceptions\ValidationException;
use App\Core\Http\Controller;
use App\Core\Http\Middleware;
use App\Core\Http\Middleware\EnsureInstalled;
use App\Core\Http\Middleware\VerifyCsrf;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\Route;
use App\Core\Http\Router;
use App\Core\Http\SecurityHeaders;
use App\Core\Http\UrlGenerator;
use Throwable;

/**
 * Orquestra o ciclo de vida do pedido: arranque, módulos, middleware, despacho e erros.
 */
final class Application
{
    /** Middlewares executados em todas as rotas, por esta ordem. */
    private const GLOBAL_MIDDLEWARE = [EnsureInstalled::class, VerifyCsrf::class];

    private function __construct(private Container $container, private Config $config)
    {
    }

    public static function create(string $root): self
    {
        $config = Config::load($root);

        date_default_timezone_set((string) $config->get('app.timezone', 'Africa/Maputo'));
        mb_internal_encoding('UTF-8');

        $container = new Container();
        $container->instance(Config::class, $config);
        $container->instance(Container::class, $container);

        return new self($container, $config);
    }

    public function run(): void
    {
        $this->container->get(ErrorHandler::class)->register();

        $request = Request::capture(
            (bool) $this->config->get('app.trust_proxy_headers', false),
            (string) $this->config->get('app.base_url', '')
        );
        $this->container->instance(Request::class, $request);

        $this->container->get(Session::class)->start($request->isSecure(), $request->basePath() ?: '/');

        $router = $this->container->get(Router::class);
        $this->loadModules($router);

        $response = $this->handle($request, $router);

        $this->container->get(SecurityHeaders::class)->apply($response, $request)->send();
    }

    /** Carrega app/Modules/*\/routes.php; cada ficheiro devolve function(Router): void. */
    private function loadModules(Router $router): void
    {
        $files = glob($this->config->path('app/Modules/*/routes.php')) ?: [];
        sort($files);

        foreach ($files as $file) {
            $register = require $file;
            $register($router);
        }
    }

    private function handle(Request $request, Router $router): Response
    {
        try {
            [$route, $params] = $router->resolve($request->method(), $request->path());
            $request = $request->withRouteParams($params);

            $middleware = $this->resolveMiddleware(array_merge(self::GLOBAL_MIDDLEWARE, $route->middleware()), $router);
            $pipeline = array_reduce(
                array_reverse($middleware),
                static fn (callable $next, Middleware $layer): callable => static fn (Request $r): Response => $layer->handle($r, $next),
                fn (Request $r): Response => $this->dispatch($route, $r)
            );

            return $pipeline($request);
        } catch (ValidationException $e) {
            return $this->validationResponse($e, $request);
        } catch (Throwable $e) {
            return $this->container->get(ErrorHandler::class)->toResponse($e, $this->safeView());
        }
    }

    private function dispatch(Route $route, Request $request): Response
    {
        [$class, $method] = $route->action();
        $controller = $this->container->get($class);

        if (!$controller instanceof Controller) {
            throw new \LogicException("{$class} deve estender " . Controller::class);
        }

        $response = $controller->$method($request);
        if (!$response instanceof Response) {
            throw new \LogicException("{$class}::{$method}() deve devolver um Response.");
        }

        return $response;
    }

    /**
     * @param list<string> $names
     * @return list<Middleware>
     */
    private function resolveMiddleware(array $names, Router $router): array
    {
        $layers = [];
        foreach ($names as $name) {
            [$alias, $argument] = array_pad(explode(':', $name, 2), 2, null);
            $class = $router->middlewareClass((string) $alias);
            $parameters = $argument !== null ? ['arguments' => explode(',', $argument)] : [];
            $layers[] = $this->container->make($class, $parameters);
        }

        /** @var list<Middleware> $layers */
        return $layers;
    }

    private function validationResponse(ValidationException $e, Request $request): Response
    {
        if ($request->wantsJson()) {
            return Response::json(['errors' => $e->errors()], 422);
        }

        $session = $this->container->get(Session::class);
        $session->flash('errors', $e->errors());
        $session->flash('old', $this->withoutSecrets($request->post()));

        // Um único erro: mostra a própria mensagem; vários: aviso genérico (cada campo mostra o seu erro).
        $messages = array_merge(...array_values($e->errors()));
        $session->flash('error', count($messages) === 1 ? $messages[0] : 'Verifique os campos assinalados e tente novamente.');

        return Response::redirect($e->redirectTo() ?? $this->previousUrl($request));
    }

    /**
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    private function withoutSecrets(array $input): array
    {
        foreach (array_keys($input) as $key) {
            if ($key === Csrf::FIELD || $key === '_back' || stripos((string) $key, 'password') !== false || stripos((string) $key, 'senha') !== false) {
                unset($input[$key]);
            }
        }

        return $input;
    }

    /** URL do formulário de origem: campo `_back` (caminho interno) ou Referer do mesmo anfitrião. */
    private function previousUrl(Request $request): string
    {
        $back = $request->string('_back');
        if ($this->isInternalPath($back, $request->basePath())) {
            return $back;
        }

        $referer = $request->referer();
        if ($referer !== null) {
            $parts = parse_url($referer);
            if (($parts['host'] ?? null) !== null && strcasecmp((string) $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : ''), $request->host()) === 0) {
                return ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : '');
            }
        }

        return $this->container->get(UrlGenerator::class)->to('/');
    }

    /** Caminho absoluto interno (começa por "/", não por "//", sem barras invertidas nem caracteres de controlo). */
    private function isInternalPath(string $path, string $basePath): bool
    {
        if ($path === '' || $path[0] !== '/' || ($path[1] ?? '') === '/' || str_contains($path, '\\')) {
            return false;
        }
        if (preg_match('/[\x00-\x1F\x7F]/', $path) === 1) {
            return false;
        }

        return $basePath === '' || $path === $basePath || str_starts_with($path, $basePath . '/') || str_starts_with($path, $basePath . '?');
    }

    private function safeView(): ?View
    {
        try {
            return $this->container->get(View::class);
        } catch (Throwable) {
            return null;
        }
    }
}
