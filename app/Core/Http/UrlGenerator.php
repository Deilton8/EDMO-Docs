<?php

declare(strict_types=1);

namespace App\Core\Http;

use App\Core\Config;

/**
 * Gera URLs respeitando o prefixo de instalação (subpasta) e versionando assets.
 */
final class UrlGenerator
{
    public function __construct(
        private Router $router,
        private Request $request,
        private Config $config
    ) {
    }

    /** URL interna a partir de um caminho, ex.: to('/facturas'). */
    public function to(string $path = '/', array $query = []): string
    {
        $url = $this->request->basePath() . '/' . ltrim($path, '/');
        $url = rtrim($url, '/') === '' ? '/' : $url;

        return $query === [] ? $url : $url . '?' . http_build_query($query);
    }

    /**
     * @param array<string,scalar> $params
     * @param array<string,scalar|null> $query
     */
    public function route(string $name, array $params = [], array $query = []): string
    {
        return $this->to($this->router->path($name, $params), array_filter($query, static fn ($v) => $v !== null && $v !== ''));
    }

    /** URL de um ficheiro em public/assets, com carimbo de versão para cache. */
    public function asset(string $path): string
    {
        $file = $this->config->path('public/assets/' . ltrim($path, '/'));
        $version = is_file($file) ? (string) filemtime($file) : '1';

        return $this->to('assets/' . ltrim($path, '/')) . '?v=' . $version;
    }
}
