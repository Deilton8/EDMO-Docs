<?php

declare(strict_types=1);

namespace App\Core\Http\Middleware;

use App\Core\Csrf;
use App\Core\Exceptions\HttpException;
use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;

/** Rejeita (419) qualquer POST sem token CSRF válido. */
final class VerifyCsrf implements Middleware
{
    public function __construct(private Csrf $csrf)
    {
    }

    public function handle(Request $request, callable $next): Response
    {
        if ($request->isPost()) {
            $token = $request->string(Csrf::FIELD) ?: $request->header('X-CSRF-Token');
            if (!$this->csrf->isValid($token)) {
                throw new HttpException(419);
            }
        }

        return $next($request);
    }
}
