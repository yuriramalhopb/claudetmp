<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query,
        public readonly array $post,
        public readonly array $server,
        public readonly array $files = []
    ) {
    }

    public static function capture(): self
    {
        $uri = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $base = base_path_url();
        if ($base !== '' && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base));
        }
        $uri = '/' . trim(rawurldecode($uri), '/');
        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            $uri,
            $_GET,
            $_POST,
            $_SERVER,
            $_FILES
        );
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $this->query[$key] ?? $default;
    }

    public function str(string $key, string $default = ''): string
    {
        $v = $this->input($key, $default);
        return is_scalar($v) ? trim((string)$v) : $default;
    }

    public function int(string $key, int $default = 0): int
    {
        $v = $this->input($key, $default);
        return is_scalar($v) && is_numeric($v) ? (int)$v : $default;
    }

    /** Lista de inteiros a partir de array ou "1,2,3". */
    public function ints(string $key): array
    {
        $v = $this->input($key, []);
        if (is_string($v)) {
            $v = $v === '' ? [] : explode(',', $v);
        }
        if (!is_array($v)) {
            return [];
        }
        return array_values(array_unique(array_filter(array_map('intval', $v), static fn($i) => $i > 0)));
    }

    public function bool(string $key): bool
    {
        return !empty($this->post[$key]);
    }

    public function money(string $key): float
    {
        return parse_money($this->str($key));
    }

    public function header(string $name): string
    {
        $k = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return (string)($this->server[$k] ?? '');
    }

    public function ip(): string
    {
        if (env('TRUST_PROXY', '0') === '1' && ($fwd = $this->header('X-Forwarded-For')) !== '') {
            return trim(explode(',', $fwd)[0]);
        }
        return (string)($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function file(string $key): ?array
    {
        $f = $this->files[$key] ?? null;
        return is_array($f) && isset($f['error']) && $f['error'] !== UPLOAD_ERR_NO_FILE ? $f : null;
    }
}
