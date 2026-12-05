<?php
declare(strict_types=1);

namespace App\Core;

/** Sessão em MySQL: o login vale em qualquer pod/réplica, sem sticky session nem volume compartilhado. */
final class DbSessionHandler implements \SessionHandlerInterface
{
    public function __construct(private readonly int $ttl) {}

    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }

    public function read(string $id): string|false
    {
        $v = Db::val('SELECT data FROM app_sessions WHERE id = ? AND updated_at > ?', [$id, time() - $this->ttl]);
        return is_string($v) ? $v : '';
    }

    public function write(string $id, string $data): bool
    {
        Db::exec('INSERT INTO app_sessions (id, data, updated_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = VALUES(updated_at)', [$id, $data, time()]);
        return true;
    }

    public function destroy(string $id): bool
    {
        Db::exec('DELETE FROM app_sessions WHERE id = ?', [$id]);
        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        return Db::exec('DELETE FROM app_sessions WHERE updated_at < ?', [time() - $this->ttl]);
    }
}
