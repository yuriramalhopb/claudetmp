<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Tokens do app Android: 256 bits aleatórios, só o hash fica no banco, validade
 * renovada a cada uso. Trocar a senha ou bloquear o usuário invalida todos.
 */
final class ApiToken extends Model
{
    protected string $table = 'api_tokens';
    private const DAYS = 90;

    public function issue(array $user, string $device): string
    {
        $token = bin2hex(random_bytes(32));
        $this->db->insert('api_tokens', [
            'user_id' => (int) $user['id'],
            'token_hash' => hash('sha256', $token),
            'session_version' => (int) $user['session_version'],
            'device' => mb_substr($device, 0, 80) ?: null,
            'expires_at' => $this->expiry(),
            'created_at' => self::now(),
        ]);
        return $token;
    }

    /** Usuário dono de um token válido, ou null. */
    public function user(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        $row = $this->db->fetch(
            "SELECT u.*, k.id AS token_id FROM api_tokens k JOIN users u ON u.id = k.user_id
             WHERE k.token_hash = ? AND k.expires_at > ? AND k.session_version = u.session_version AND u.status <> 'blocked'",
            [hash('sha256', $token), self::now()]
        );
        if ($row !== null) {
            $this->db->update('api_tokens', ['last_used_at' => self::now(), 'expires_at' => $this->expiry()], 'id = :id', ['id' => (int) $row['token_id']]);
        }
        return $row;
    }

    public function revoke(string $token): void
    {
        $this->db->execute('DELETE FROM api_tokens WHERE token_hash = ?', [hash('sha256', $token)]);
    }

    public function purgeExpired(): void
    {
        $this->db->execute('DELETE FROM api_tokens WHERE expires_at < ?', [self::now()]);
    }

    private function expiry(): string
    {
        return date('Y-m-d H:i:s', time() + self::DAYS * 86400);
    }
}
