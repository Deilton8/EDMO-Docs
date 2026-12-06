<?php

declare(strict_types=1);

namespace App\Modules\Auth\Middleware;

use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Modules\Auth\Services\AuthService;

final class RedirectIfAuthenticated implements Middleware
{
    public function __construct(private AuthService $auth, private UrlGenerator $url)
    {
    }

    public function handle(Request $request, callable $next): Response
    {
        return $this->auth->check() ? Response::redirect($this->url->to('/painel')) : $next($request);
    }
}
