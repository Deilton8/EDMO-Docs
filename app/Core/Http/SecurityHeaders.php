<?php

declare(strict_types=1);

namespace App\Core\Http;

/**
 * Cabeçalhos de segurança aplicados a todas as respostas.
 * A CSP proíbe scripts e estilos inline: todo o JS/CSS vem de ficheiros próprios.
 */
final class SecurityHeaders
{
    public function apply(Response $response, Request $request): Response
    {
        $csp = "default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; "
            . "font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; "
            . "form-action 'self'; frame-ancestors 'none'";

        $response = $response
            ->withDefaultHeader('Content-Security-Policy', $csp)
            ->withDefaultHeader('X-Content-Type-Options', 'nosniff')
            ->withDefaultHeader('X-Frame-Options', 'DENY')
            ->withDefaultHeader('Referrer-Policy', 'same-origin')
            ->withDefaultHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()')
            ->withDefaultHeader('Cross-Origin-Opener-Policy', 'same-origin');

        if ($request->isSecure()) {
            $response = $response->withDefaultHeader('Strict-Transport-Security', 'max-age=31536000');
        }

        // Páginas com dados da sessão nunca devem ficar em cache partilhada.
        if (str_starts_with((string) $response->header('Content-Type'), 'text/html')) {
            $response = $response->withDefaultHeader('Cache-Control', 'no-store');
        }

        return $response;
    }
}
