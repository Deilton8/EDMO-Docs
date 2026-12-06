<?php

declare(strict_types=1);

namespace App\Core\Http\Middleware;

use App\Core\Config;
use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;

/** Enquanto o sistema não estiver instalado, tudo redirecciona para o instalador. */
final class EnsureInstalled implements Middleware
{
    public function __construct(private Config $config, private UrlGenerator $url)
    {
    }

    public function handle(Request $request, callable $next): Response
    {
        if (!$this->config->isInstalled() && !str_starts_with($request->path(), '/instalar')) {
            return Response::redirect($this->url->to('/instalar'));
        }

        return $next($request);
    }
}
