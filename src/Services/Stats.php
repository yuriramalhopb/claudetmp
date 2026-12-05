<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Db;
use App\Directory\DirectoryFactory;

/** Números do dashboard (tudo vem do MySQL, exceto a contagem do AD que é cacheada por 10 min). */
final class Stats
{
    public static function adCounts(): array
    {
        $c = Db::one('SELECT v FROM app_cache WHERE k = "ad_stats" AND expires_at > NOW()');
        if ($c) {
            return json_decode($c['v'], true);
        }
        try {
            $s = DirectoryFactory::get()->stats();
        } catch (\Throwable) {
            return ['total' => 0, 'enabled' => 0, 'disabled' => 0, 'error' => true];
        }
        Db::exec('REPLACE INTO app_cache (k, v, expires_at) VALUES ("ad_stats", ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE))', [json_encode($s)]);
        return $s;
    }

    /** @return list<array{day:string,label:string,changes:int,errors:int,denied:int}> */
    public static function daily(int $days = 14): array
    {
        $rows = Db::all(
            "SELECT DATE(created_at) d,
                    COUNT(DISTINCT CASE WHEN action='usuario.alterado' AND result='ok' THEN change_id END) changes,
                    COUNT(DISTINCT CASE WHEN action='usuario.falha' THEN change_id END) errors,
                    SUM(result='negado') denied
               FROM audit_log WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY) GROUP BY d",
            [$days - 1]
        );
        $by = array_column($rows, null, 'd');
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-{$i} day"));
            $r = $by[$d] ?? [];
            $out[] = ['day' => $d, 'label' => date('d/m', strtotime($d)), 'changes' => (int) ($r['changes'] ?? 0), 'errors' => (int) ($r['errors'] ?? 0), 'denied' => (int) ($r['denied'] ?? 0)];
        }
        return $out;
    }

    /** @return list<array{attribute:string,n:int}> */
    public static function topAttributes(int $limit = 6): array
    {
        return Db::all("SELECT attribute, COUNT(*) n FROM audit_log WHERE action='usuario.alterado' AND result='ok' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                          GROUP BY attribute ORDER BY n DESC LIMIT " . (int) $limit);
    }

    /** @return array<int,array<int,int>> [dia da semana 0=dom..6][hora] => alterações (30 dias) */
    public static function heatmap(): array
    {
        $grid = array_fill(0, 7, array_fill(0, 24, 0));
        foreach (Db::all("SELECT DAYOFWEEK(created_at) - 1 w, HOUR(created_at) h, COUNT(DISTINCT change_id) n FROM audit_log
                           WHERE action='usuario.alterado' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY w, h") as $r) {
            $grid[(int) $r['w']][(int) $r['h']] = (int) $r['n'];
        }
        return $grid;
    }

    /** @return list<array{actor_sam:string,actor_name:string,n:int}> */
    public static function topOperators(int $limit = 5): array
    {
        return Db::all("SELECT actor_sam, MAX(actor_name) actor_name, COUNT(DISTINCT change_id) n FROM audit_log
                         WHERE action='usuario.alterado' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY actor_sam ORDER BY n DESC LIMIT " . (int) $limit);
    }

    public static function kpis(): array
    {
        $q = static fn(string $sql) => (int) Db::val($sql);
        return [
            'today' => $q("SELECT COUNT(DISTINCT change_id) FROM audit_log WHERE action='usuario.alterado' AND result='ok' AND created_at >= CURDATE()"),
            'week' => $q("SELECT COUNT(DISTINCT change_id) FROM audit_log WHERE action='usuario.alterado' AND result='ok' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)"),
            'fails24' => $q("SELECT COUNT(*) FROM audit_log WHERE (action='usuario.falha' OR result='negado' OR action='login.falha') AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)"),
            'mail_sent24' => $q("SELECT COUNT(*) FROM mail_queue WHERE status='sent' AND sent_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)"),
            'mail_pending' => $q("SELECT COUNT(*) FROM mail_queue WHERE status <> 'sent'"),
            'rec_visible' => $q('SELECT COUNT(*) FROM notify_recipients WHERE active = 1 AND hidden = 0'),
            'rec_hidden' => $q('SELECT COUNT(*) FROM notify_recipients WHERE active = 1 AND hidden = 1'),
            'audit_total' => $q('SELECT COUNT(*) FROM audit_log'),
        ];
    }
}
