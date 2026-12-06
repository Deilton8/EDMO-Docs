<?php

declare(strict_types=1);

namespace App\Core\Exceptions;

use RuntimeException;

/**
 * Lançada quando os dados do utilizador são inválidos. O Application volta
 * à página anterior com os erros e os valores digitados.
 */
final class ValidationException extends RuntimeException
{
    /** @param array<string,list<string>> $errors */
    public function __construct(private array $errors, private ?string $redirectTo = null)
    {
        parent::__construct('Dados inválidos.');
    }

    /** @return array<string,list<string>> */
    public function errors(): array
    {
        return $this->errors;
    }

    public function redirectTo(): ?string
    {
        return $this->redirectTo;
    }

    /** Atalho para um único erro. */
    public static function field(string $field, string $message): self
    {
        return new self([$field => [$message]]);
    }
}
