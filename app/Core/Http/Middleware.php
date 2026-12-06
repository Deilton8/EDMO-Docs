<?php

declare(strict_types=1);

namespace App\Core\Http;

/**
 * Contrato dos middlewares: recebem o pedido e a "próxima camada".
 */
interface Middleware
{
    /** @param callable(Request):Response $next */
    public function handle(Request $request, callable $next): Response;
}
