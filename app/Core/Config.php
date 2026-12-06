<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Acesso só de leitura à configuração (config/app.php + config/local.php).
 */
final class Config
{
    /** @param array<string,mixed> $items */
    private function __construct(private array $items, private string $root)
    {
    }

    public static function load(string $root): self
    {
        /** @var array<string,mixed> $items */
        $items = require $root . '/config/app.php';

        $local = $root . '/config/local.php';
        if (is_file($local)) {
            $items = array_replace_recursive($items, (array) require $local);
        }

        return new self($items, $root);
    }

    /** Lê um valor com notação de pontos, ex.: `db.host`. */
    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->items;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    public function path(string $relative = ''): string
    {
        return $this->root . ($relative !== '' ? '/' . ltrim($relative, '/') : '');
    }

    public function storagePath(string $relative = ''): string
    {
        return $this->path('storage' . ($relative !== '' ? '/' . ltrim($relative, '/') : ''));
    }

    public function isDebug(): bool
    {
        return (bool) $this->get('app.debug', false);
    }

    public function isInstalled(): bool
    {
        return is_file($this->storagePath('installed.lock')) && is_file($this->path('config/local.php'));
    }
}
