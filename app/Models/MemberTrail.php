<?php
declare(strict_types=1);

namespace App\Models;

/** Trilhas gravadas pelos trilheiros. Só as aprovadas pelo admin são públicas. */
final class MemberTrail extends Model
{
    protected string $table = 'trails';

    public const STATUS = ['pending' => 'Aguardando aprovação', 'approved' => 'Publicada'];
    private const SELECT = 'SELECT t.*, u.name, u.nickname, u.photo FROM trails t JOIN users u ON u.id = t.user_id';

    public function create(array $data): int
    {
        return $this->db->insert('trails', $data + ['status' => 'pending', 'created_at' => self::now()]);
    }

    public function findByClientId(int $userId, string $clientId): ?array
    {
        return $this->db->fetch('SELECT * FROM trails WHERE user_id = ? AND client_id = ?', [$userId, $clientId]);
    }

    public function findWithAuthor(int $id): ?array
    {
        return $this->db->fetch(self::SELECT . ' WHERE t.id = ?', [$id]);
    }

    public function published(string $search, int $limit, int $offset): array
    {
        [$where, $params] = $this->publishedWhere($search);
        return $this->db->fetchAll(self::SELECT . " WHERE {$where} ORDER BY t.recorded_at DESC, t.id DESC LIMIT ? OFFSET ?", array_merge($params, [$limit, $offset]));
    }

    public function countPublished(string $search): int
    {
        [$where, $params] = $this->publishedWhere($search);
        return (int) $this->db->fetchValue("SELECT COUNT(*) FROM trails t JOIN users u ON u.id = t.user_id WHERE {$where}", $params);
    }

    private function publishedWhere(string $search): array
    {
        $where = "t.status = 'approved' AND u.status = 'approved'";
        if ($search === '') {
            return [$where, []];
        }
        $like = self::like($search);
        return [$where . " AND (t.title LIKE ? ESCAPE '!' OR u.name LIKE ? ESCAPE '!' OR u.nickname LIKE ? ESCAPE '!')", [$like, $like, $like]];
    }

    public function byUser(int $userId): array
    {
        return $this->db->fetchAll('SELECT * FROM trails WHERE user_id = ? ORDER BY recorded_at DESC, id DESC', [$userId]);
    }

    public function adminList(): array
    {
        return $this->db->fetchAll(self::SELECT . " ORDER BY CASE WHEN t.status = 'pending' THEN 0 ELSE 1 END, t.created_at DESC LIMIT 200");
    }

    public function approve(int $id, int $adminId): bool
    {
        return $this->db->execute("UPDATE trails SET status = 'approved', approved_at = ?, approved_by = ? WHERE id = ? AND status = 'pending'", [self::now(), $adminId, $id]) > 0;
    }
}
