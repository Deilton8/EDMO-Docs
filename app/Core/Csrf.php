<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Protecção CSRF por token de sessão (comparação em tempo constante).
 */
final class Csrf
{
    public const FIELD = '_token';
    public const HEADER = 'X-CSRF-Token';

    public function __construct(private Session $session)
    {
    }

    public function token(): string
    {
        $token = $this->session->get('_csrf');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->put('_csrf', $token);
        }

        return $token;
    }

    public function isValid(?string $candidate): bool
    {
        return is_string($candidate) && $candidate !== '' && hash_equals($this->token(), $candidate);
    }
}
