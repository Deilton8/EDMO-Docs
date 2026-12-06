<?php

declare(strict_types=1);

namespace App\Modules\Auth\Middleware;

use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\Session;
use App\Core\View;
use App\Modules\Auth\Services\AuthService;

/** Exige sessão iniciada; partilha o utilizador com as views. */
final class Authenticate implements Middleware
{
    public function __construct(
        private AuthService $auth,
        private Session $session,
        private UrlGenerator $url,
        private View $view
    ) {
    }

    public function handle(Request $request, callable $next): Response
    {
        $user = $this->auth->user();

        if ($user === null) {
            if ($request->method() === 'GET' && !$request->wantsJson()) {
                $this->session->put('intended', $request->path());
            }
            if ($request->wantsJson()) {
                return Response::json(['error' => 'Não autenticado.'], 401);
            }

            return Response::redirect($this->url->to('/entrar'));
        }

        $this->view->share('currentUser', $user);

        return $next($request);
    }
}
