<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Db;

/**
 * Trilha de auditoria encadeada: cada linha carrega o HMAC-SHA256 da linha anterior + o próprio conteúdo
 * (chave = APP_KEY). Apagar ou editar qualquer linha quebra a cadeia e a tela de Auditoria acusa.
 */
final class Audit
{
    private const GENESIS = '0000000000000000000000000000000000000000000000000000000000000000';
    private const FIELDS = ['created_at', 'change_id', 'action', 'result', 'actor_sam', 'actor_name', 'actor_level', 'target_sam', 'target_dn',
        'attribute', 'old_value', 'new_value', 'reason', 'ticket', 'detail', 'ip', 'user_agent'];

    public static function newChangeId(): string
    {
        return strtoupper(substr(bin2hex(random_bytes(13)), 0, 26));
    }

    /** @param array<string,mixed> $e */
    public static function log(array $e): int
    {
        $actor = Auth::user();
        $row = [
            'created_at' => $e['created_at'] ?? date('Y-m-d H:i:s'),
            'change_id' => $e['change_id'] ?? null,
            'action' => (string) $e['action'],
            'result' => $e['result'] ?? 'ok',
            'actor_sam' => $e['actor_sam'] ?? ($actor['sam'] ?? '-'),
            'actor_name' => $e['actor_name'] ?? ($actor['name'] ?? ''),
            'actor_level' => $e['actor_level'] ?? ($actor['level'] ?? ''),
            'target_sam' => $e['target_sam'] ?? null,
            'target_dn' => $e['target_dn'] ?? null,
            'attribute' => $e['attribute'] ?? null,
            'old_value' => $e['old_value'] ?? null,
            'new_value' => $e['new_value'] ?? null,
            'reason' => isset($e['reason']) ? mb_substr((string) $e['reason'], 0, 500) : null,
            'ticket' => $e['ticket'] ?? null,
            'detail' => isset($e['detail']) ? mb_substr((string) $e['detail'], 0, 500) : null,
            'ip' => $e['ip'] ?? Auth::ip(),
            'user_agent' => mb_substr((string) ($e['user_agent'] ?? ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 255),
        ];

        $pdo = Db::pdo();
        $pdo->query("SELECT GET_LOCK('alterarad_audit_chain', 10)")->fetchColumn();
        try {
            $prev = (string) (Db::val('SELECT row_hash FROM audit_log ORDER BY id DESC LIMIT 1') ?: self::GENESIS);
            $row['prev_hash'] = $prev;
            $row['row_hash'] = self::hash($row, $prev);
            $cols = array_keys($row);
            return Db::insert(
                'INSERT INTO audit_log (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')',
                array_values($row)
            );
        } finally {
            $pdo->query("SELECT RELEASE_LOCK('alterarad_audit_chain')")->fetchColumn();
        }
    }

    /** @param array<string,mixed> $row */
    private static function hash(array $row, string $prev): string
    {
        $payload = [];
        foreach (self::FIELDS as $f) {
            $payload[$f] = $row[$f] === null ? null : (string) $row[$f];
        }
        return hash_hmac('sha256', $prev . '|' . json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), (string) env('APP_KEY', ''));
    }

    /** @return array{ok:bool,checked:int,broken_id:?int} */
    public static function verify(): array
    {
        $prev = self::GENESIS;
        $n = 0;
        $last = 0;
        while (true) {
            $rows = Db::all('SELECT * FROM audit_log WHERE id > ? ORDER BY id LIMIT 1000', [$last]);
            if (!$rows) {
                return ['ok' => true, 'checked' => $n, 'broken_id' => null];
            }
            foreach ($rows as $r) {
                if ($r['prev_hash'] !== $prev || !hash_equals(self::hash($r, $prev), $r['row_hash'])) {
                    return ['ok' => false, 'checked' => $n, 'broken_id' => (int) $r['id']];
                }
                $prev = $r['row_hash'];
                $last = (int) $r['id'];
                $n++;
            }
        }
    }
}
