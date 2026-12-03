<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/** Eventos para a equipe (notificações do app Android e painel). */
final class StaffEvent
{
    public static function add(?int $barberId, string $kind, string $title, string $body = '', string $url = ''): void
    {
        DB::insert('staff_events', [
            'barber_id' => $barberId,
            'kind' => $kind,
            'title' => mb_substr($title, 0, 190),
            'body' => mb_substr($body, 0, 500),
            'url' => $url !== '' ? mb_substr($url, 0, 190) : null,
        ]);
    }

    public static function lastId(): int
    {
        return (int)DB::val('SELECT COALESCE(MAX(id), 0) FROM staff_events');
    }

    /** Eventos novos visíveis para o usuário (barbeiro vê só os dele). */
    public static function since(int $afterId, ?int $barberId, int $limit = 20): array
    {
        $sql = 'SELECT id, kind, title, body, url FROM staff_events WHERE id > ?';
        $params = [$afterId];
        if ($barberId) {
            $sql .= ' AND (barber_id IS NULL OR barber_id = ?)';
            $params[] = $barberId;
        }
        $limit = max(1, min(50, $limit));
        return DB::all($sql . ' ORDER BY id ASC LIMIT ' . $limit, $params);
    }

    public static function prune(): void
    {
        DB::run('DELETE FROM staff_events WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 30 * 86400)]);
    }
}
