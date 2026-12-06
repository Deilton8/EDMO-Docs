<?php

declare(strict_types=1);

if (!function_exists('e')) {
    /**
     * Escapa um valor para saída segura em HTML (previne XSS).
     */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
