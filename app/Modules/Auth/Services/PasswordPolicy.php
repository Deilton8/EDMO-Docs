<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Core\Config;
use Closure;

/** Política de palavras-passe: comprimento mínimo + pelo menos uma letra e um número. */
final class PasswordPolicy
{
    public function __construct(private Config $config)
    {
    }

    public function minLength(): int
    {
        return (int) $this->config->get('security.password_min_length', 8);
    }

    public function check(string $password): ?string
    {
        if (mb_strlen($password) < $this->minLength()) {
            return 'A palavra-passe deve ter pelo menos ' . $this->minLength() . ' caracteres.';
        }
        if (preg_match('/\p{L}/u', $password) !== 1 || preg_match('/\d/', $password) !== 1) {
            return 'A palavra-passe deve conter letras e números.';
        }
        if (mb_strlen($password) > 200) {
            return 'A palavra-passe é demasiado longa.';
        }

        return null;
    }

    /** Regra para o Validator. */
    public function rule(): Closure
    {
        return fn (mixed $value): ?string => $this->check((string) $value);
    }

    public function hash(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }
}
