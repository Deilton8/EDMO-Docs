<?php

declare(strict_types=1);

namespace App\Core\Exceptions;

use RuntimeException;

/** Erro HTTP "esperado" (404, 403, 419...) que o Application converte numa página de erro. */
final class HttpException extends RuntimeException
{
    public function __construct(private int $status, string $message = '')
    {
        parent::__construct($message !== '' ? $message : "HTTP {$status}", $status);
    }

    public function status(): int
    {
        return $this->status;
    }
}
