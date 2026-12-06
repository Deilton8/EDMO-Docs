<?php

declare(strict_types=1);

namespace App\Modules\Auth\Middleware;

use App\Core\Exceptions\HttpException;
use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Modules\Auth\Services\AuthService;

/** Uso: 'role:admin'. Responde 403 se o perfil não estiver na lista. */
final class RequireRole implements Middleware
{
    /** @param list<string> $arguments */
    public function __construct(private AuthService $auth, private array $arguments = [])
    {
    }

    public function handle(Request $request, callable $next): Response
    {
        $role = $this->auth->user()['role'] ?? null;
        if ($role === null || !in_array($role, $this->arguments, true)) {
            throw new HttpException(403);
        }

        return $next($request);
    }
}
