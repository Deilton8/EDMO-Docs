<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Http\Request;
use App\Core\Http\UrlGenerator;
use App\Support\Format;
use App\Support\Money;
use RuntimeException;

/**
 * Motor de templates em PHP nativo.
 *
 * Identificadores: "Invoices::form" => app/Modules/Invoices/Views/form.php
 *                  "shared::layouts/app" => app/Shared/Views/layouts/app.php
 *
 * Dentro dos templates, `$this` é esta classe: use $this->e(), $this->route(), etc.
 */
final class View
{
    /** @var array<string,mixed> */
    private array $shared = [];

    public function __construct(
        private Config $config,
        private Request $request,
        private UrlGenerator $url,
        private Session $session,
        private Csrf $csrf
    ) {
    }

    /** Disponibiliza um valor a todos os templates. */
    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    /** @param array<string,mixed> $data */
    public function render(string $template, array $data = []): string
    {
        $layout = array_key_exists('layout', $data) ? $data['layout'] : 'shared::layouts/app';
        $content = $this->renderFile($template, $data);

        if ($layout === null || $layout === false) {
            return $content;
        }

        return $this->renderFile((string) $layout, $data + ['content' => $content]);
    }

    /** Renderiza um fragmento (sem layout) e devolve o HTML. @param array<string,mixed> $data */
    public function fragment(string $template, array $data = []): string
    {
        return $this->renderFile($template, $data);
    }

    // ---------------------------------------------------------------
    // Auxiliares disponíveis nos templates
    // ---------------------------------------------------------------

    public function e(mixed $value): string
    {
        return e($value);
    }

    /** Inclui um parcial e imprime-o. @param array<string,mixed> $data */
    public function partial(string $template, array $data = []): void
    {
        echo $this->renderFile($template, $data);
    }

    public function url(string $path = '/'): string
    {
        return $this->url->to($path);
    }

    /**
     * @param array<string,scalar> $params
     * @param array<string,scalar|null> $query
     */
    public function route(string $name, array $params = [], array $query = []): string
    {
        return $this->url->route($name, $params, $query);
    }

    public function asset(string $path): string
    {
        return $this->url->asset($path);
    }

    /**
     * Campos ocultos de segurança de um formulário: token CSRF + página de origem (`_back`),
     * usada para regressar ao formulário com os erros, mesmo que o navegador não envie Referer.
     */
    public function csrfField(): string
    {
        return '<input type="hidden" name="' . Csrf::FIELD . '" value="' . e($this->csrf->token()) . '">'
            . '<input type="hidden" name="_back" value="' . e($this->request->uri()) . '">';
    }

    public function csrfToken(): string
    {
        return $this->csrf->token();
    }

    /** Erros de validação flashed. @return array<string,list<string>> */
    public function errors(): array
    {
        $errors = $this->session->flashed('errors');

        return is_array($errors) ? $errors : [];
    }

    public function error(string $field): ?string
    {
        return $this->errors()[$field][0] ?? null;
    }

    public function hasError(string $field): bool
    {
        return isset($this->errors()[$field]);
    }

    /** Mensagem flash do tipo success|error|warning|info (ou null). */
    public function flash(string $type): ?string
    {
        $value = $this->session->flashed($type);

        return is_string($value) ? $value : null;
    }

    /** @return array<string,mixed>|null */
    public function user(): ?array
    {
        $user = $this->shared['currentUser'] ?? null;

        return is_array($user) ? $user : null;
    }

    public function isAdmin(): bool
    {
        return ($this->user()['role'] ?? null) === 'admin';
    }

    /** Verdadeiro se o caminho actual começar por $prefix (para marcar a navegação activa). */
    public function isActive(string $prefix): bool
    {
        $path = $this->request->path();

        return $prefix === '/' ? $path === '/' : ($path === $prefix || str_starts_with($path, $prefix . '/'));
    }

    public function appName(): string
    {
        return (string) $this->config->get('app.name', 'EDMO Docs');
    }

    public function money(int $cents): string
    {
        return Money::format($cents);
    }

    public function date(?string $iso): string
    {
        return Format::date($iso);
    }

    public function dateTime(?string $iso): string
    {
        return Format::dateTime($iso);
    }

    /**
     * Converte ['data-x' => 'y', 'required' => true] em atributos HTML escapados.
     *
     * @param array<string,scalar|null> $attributes
     */
    public function attributes(array $attributes): string
    {
        $html = '';
        foreach ($attributes as $name => $value) {
            if ($value === false || $value === null || preg_match('/^[a-zA-Z_:][-a-zA-Z0-9_:.]*$/', (string) $name) !== 1) {
                continue;
            }
            $html .= $value === true ? ' ' . $name : ' ' . $name . '="' . e($value) . '"';
        }

        return $html;
    }

    /** Atributo HTML booleano. */
    public function attr(string $name, bool $condition): string
    {
        return $condition ? ' ' . $name : '';
    }

    /** Classe "is-invalid" + aria para campos com erro. */
    public function invalid(string $field): string
    {
        return $this->hasError($field) ? ' class="is-invalid" aria-invalid="true"' : '';
    }

    /** SVG inline de um ícone (traço, 20×20). */
    public function icon(string $name, int $size = 18): string
    {
        $paths = [
            'home'     => '<path d="M3 9.5 10 3l7 6.5V17a1 1 0 0 1-1 1h-3.5v-5h-5v5H4a1 1 0 0 1-1-1z"/>',
            'invoice'  => '<path d="M5 2.5h7l4 4V17a.5.5 0 0 1-.5.5h-10A.5.5 0 0 1 5 17zM12 2.5V7h4M7.5 10.5h5M7.5 13.5h5"/>',
            'receipt'  => '<circle cx="10" cy="10" r="7.5"/><path d="m6.5 10.2 2.4 2.4 4.6-5"/>',
            'delivery' => '<path d="M2.5 5.5h9v8h-9zM11.5 8h3.2l2.8 3v2.5h-6zM6 16a1.5 1.5 0 1 0 0-.01M14 16a1.5 1.5 0 1 0 0-.01"/>',
            'users'    => '<circle cx="7.5" cy="7" r="3"/><path d="M2 17c0-3 2.5-5 5.5-5s5.5 2 5.5 5M13 4.3a3 3 0 0 1 0 5.4M15 12.3c1.8.6 3 2.2 3 4.7"/>',
            'user'     => '<circle cx="10" cy="7" r="3.2"/><path d="M3.5 17.5c0-3.3 2.9-5.5 6.5-5.5s6.5 2.2 6.5 5.5"/>',
            'settings' => '<circle cx="10" cy="10" r="2.5"/><path d="M10 2.5v2M10 15.5v2M2.5 10h2M15.5 10h2M4.7 4.7l1.4 1.4M13.9 13.9l1.4 1.4M4.7 15.3l1.4-1.4M13.9 6.1l1.4-1.4"/>',
            'plus'     => '<path d="M10 4v12M4 10h12"/>',
            'edit'     => '<path d="m12.5 4.5 3 3M4 16l.8-3.2L13.5 4a1.4 1.4 0 0 1 2 0l.5.5a1.4 1.4 0 0 1 0 2L7.2 15.2z"/>',
            'trash'    => '<path d="M4.5 6h11M8 6V4.5A1 1 0 0 1 9 3.5h2a1 1 0 0 1 1 1V6M6 6l.6 9.5a1 1 0 0 0 1 .9h4.8a1 1 0 0 0 1-.9L14 6"/>',
            'printer'  => '<path d="M6 8V3h8v5M6 14H4.5A1.5 1.5 0 0 1 3 12.5v-3A1.5 1.5 0 0 1 4.5 8h11A1.5 1.5 0 0 1 17 9.5v3a1.5 1.5 0 0 1-1.5 1.5H14M6 12h8v5.5H6z"/>',
            'search'   => '<circle cx="9" cy="9" r="5.5"/><path d="m13.2 13.2 3.8 3.8"/>',
            'back'     => '<path d="m12 4-6 6 6 6"/>',
            'x'        => '<path d="m5 5 10 10M15 5 5 15"/>',
            'menu'     => '<path d="M3.5 5.5h13M3.5 10h13M3.5 14.5h13"/>',
            'check'    => '<path d="m4.5 10.5 3.5 3.5 7.5-8"/>',
            'copy'     => '<rect x="7" y="7" width="9.5" height="9.5" rx="1.5"/><path d="M13 7V4.5A1.5 1.5 0 0 0 11.5 3h-7A1.5 1.5 0 0 0 3 4.5v7A1.5 1.5 0 0 0 4.5 13H7"/>',
            'ban'      => '<circle cx="10" cy="10" r="7.5"/><path d="m4.7 4.7 10.6 10.6"/>',
            'logout'   => '<path d="M8 3.5H4.5A1 1 0 0 0 3.5 4.5v11a1 1 0 0 0 1 1H8M12 6.5 15.5 10 12 13.5M15.5 10H7.5"/>',
            'alert'    => '<path d="M10 6.5v4M10 13.2h.01"/><circle cx="10" cy="10" r="7.5"/>',
            'lock'     => '<rect x="4" y="9" width="12" height="8" rx="1.5"/><path d="M6.5 9V6.5a3.5 3.5 0 0 1 7 0V9"/>',
            'shield'   => '<path d="M10 2.5 16 5v4.5c0 3.7-2.5 6.5-6 8-3.5-1.5-6-4.3-6-8V5z"/><path d="m7.5 10 1.8 1.8 3.2-3.6"/>',
            'chevron'  => '<path d="m6 8 4 4 4-4"/>',
            'send'     => '<path d="m3 10 14-6.5L13 17l-3-5.5z"/>',
            'clock'    => '<circle cx="10" cy="10" r="7.5"/><path d="M10 5.5V10l3 2"/>',
        ];

        $inner = $paths[$name] ?? '';

        return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 20 20" fill="none" '
            . 'stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            . $inner . '</svg>';
    }

    // ---------------------------------------------------------------

    /** @param array<string,mixed> $data */
    private function renderFile(string $template, array $data): string
    {
        $file = $this->resolve($template);

        $render = function (string $__file, array $__data): string {
            extract($__data + $this->shared, EXTR_SKIP);
            ob_start();
            try {
                include $__file;
            } catch (\Throwable $e) {
                ob_end_clean();
                throw $e;
            }

            return (string) ob_get_clean();
        };

        return $render($file, $data);
    }

    private function resolve(string $template): string
    {
        if (preg_match('/^([A-Za-z]+)::([A-Za-z0-9_\/\-]+)$/', $template, $m) !== 1) {
            throw new RuntimeException("Identificador de template inválido: {$template}");
        }

        [, $module, $name] = $m;
        $base = $module === 'shared'
            ? $this->config->path('app/Shared/Views')
            : $this->config->path('app/Modules/' . $module . '/Views');

        $file = $base . '/' . $name . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("Template não encontrado: {$template}");
        }

        return $file;
    }
}
