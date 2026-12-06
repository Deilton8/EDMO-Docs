<?php

declare(strict_types=1);

namespace App\Core\Http;

/**
 * Representação imutável (excepto parâmetros de rota) do pedido HTTP.
 */
final class Request
{
    /** @var array<string,string> */
    private array $routeParams = [];

    /**
     * @param array<string,mixed> $server
     * @param array<string,mixed> $query
     * @param array<string,mixed> $post
     * @param array<string,mixed> $files
     */
    public function __construct(
        private array $server,
        private array $query,
        private array $post,
        private array $files,
        private bool $trustProxy = false,
        private string $baseUrlOverride = ''
    ) {
    }

    public static function capture(bool $trustProxy = false, string $baseUrl = ''): self
    {
        return new self($_SERVER, $_GET, $_POST, $_FILES, $trustProxy, $baseUrl);
    }

    public function method(): string
    {
        return strtoupper((string) ($this->server['REQUEST_METHOD'] ?? 'GET'));
    }

    public function isPost(): bool
    {
        return $this->method() === 'POST';
    }

    /** Caminho relativo à aplicação, sem query string nem barra final. */
    public function path(): string
    {
        $uriPath = (string) parse_url((string) ($this->server['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $path = rawurldecode($uriPath);

        $scriptDir = rtrim(str_replace('\\', '/', dirname((string) ($this->server['SCRIPT_NAME'] ?? '/index.php'))), '/');
        foreach ([$scriptDir, $this->basePath()] as $prefix) {
            if ($prefix !== '' && ($path === $prefix || str_starts_with($path, $prefix . '/'))) {
                $path = substr($path, strlen($prefix));
                break;
            }
        }

        $path = '/' . trim($path, '/');

        return $path === '' ? '/' : $path;
    }

    /** Caminho + query do pedido actual (inclui o prefixo da instalação), ex.: "/edmo/facturas?page=2". */
    public function uri(): string
    {
        return (string) ($this->server['REQUEST_URI'] ?? '/');
    }

    /** Prefixo da instalação (ex.: "/edmo" quando fora da raiz do domínio). */
    public function basePath(): string
    {
        if ($this->baseUrlOverride !== '') {
            return rtrim((string) parse_url($this->baseUrlOverride, PHP_URL_PATH), '/');
        }

        $dir = rtrim(str_replace('\\', '/', dirname((string) ($this->server['SCRIPT_NAME'] ?? '/index.php'))), '/');
        if (str_ends_with($dir, '/public')) {
            $dir = substr($dir, 0, -7);
        }

        return $dir === '.' ? '' : $dir;
    }

    public function isSecure(): bool
    {
        $https = $this->server['HTTPS'] ?? '';
        if ($https !== '' && strtolower((string) $https) !== 'off') {
            return true;
        }
        if ((int) ($this->server['SERVER_PORT'] ?? 0) === 443) {
            return true;
        }

        return $this->trustProxy
            && strtolower((string) ($this->server['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    }

    public function host(): string
    {
        return (string) ($this->server['HTTP_HOST'] ?? 'localhost');
    }

    public function ip(): string
    {
        if ($this->trustProxy) {
            $candidates = [
                $this->server['HTTP_CF_CONNECTING_IP'] ?? '',
                trim(explode(',', (string) ($this->server['HTTP_X_FORWARDED_FOR'] ?? ''))[0]),
            ];
            foreach ($candidates as $candidate) {
                if (filter_var($candidate, FILTER_VALIDATE_IP) !== false) {
                    return (string) $candidate;
                }
            }
        }

        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function userAgent(): string
    {
        return substr((string) ($this->server['HTTP_USER_AGENT'] ?? ''), 0, 255);
    }

    public function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));

        return isset($this->server[$key]) ? (string) $this->server[$key] : null;
    }

    public function referer(): ?string
    {
        return $this->header('Referer');
    }

    public function wantsJson(): bool
    {
        $accept = (string) $this->header('Accept');

        // Navegadores pedem HTML primeiro; só tratamos como JSON quando HTML não é aceite.
        return (str_contains($accept, 'application/json') && !str_contains($accept, 'text/html'))
            || strtolower((string) $this->header('X-Requested-With')) === 'xmlhttprequest';
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    /** Valor de texto da query string, já aparado. */
    public function queryString(string $key, string $default = ''): string
    {
        $value = $this->query[$key] ?? $default;

        return is_string($value) ? trim($value) : $default;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $this->query[$key] ?? $default;
    }

    public function string(string $key, string $default = ''): string
    {
        $value = $this->post[$key] ?? $default;

        return is_string($value) ? trim($value) : $default;
    }

    /** @return array<string,mixed> */
    public function post(): array
    {
        return $this->post;
    }

    /** @return array<string,mixed> */
    public function all(): array
    {
        return $this->post + $this->query;
    }

    /** @return array<string,mixed>|null */
    public function file(string $key): ?array
    {
        $file = $this->files[$key] ?? null;

        return is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE ? $file : null;
    }

    /** @param array<string,string> $params */
    public function withRouteParams(array $params): self
    {
        $clone = clone $this;
        $clone->routeParams = $params;

        return $clone;
    }

    public function param(string $name, string $default = ''): string
    {
        return $this->routeParams[$name] ?? $default;
    }

    public function paramInt(string $name): int
    {
        return (int) ($this->routeParams[$name] ?? 0);
    }
}
