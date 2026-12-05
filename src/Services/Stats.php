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

    /** @return array{start:string,end:string} janela [start, end) com $days dias terminando hoje, deslocada $back janelas */
    public static function window(int $days, int $back = 0): array
    {
        $end = strtotime('tomorrow') - $back * $days * 86400;
        return ['start' => date('Y-m-d 00:00:00', $end - $days * 86400), 'end' => date('Y-m-d 00:00:00', $end)];
    }

    /** @return array<string,int> */
    public static function summary(int $days, int $back = 0): array
    {
        $w = self::window($days, $back);
        $r = Db::one(
            "SELECT COUNT(DISTINCT CASE WHEN action='usuario.alterado' AND result='ok' THEN change_id END) changes,
                    COUNT(DISTINCT CASE WHEN action='usuario.alterado' AND result='ok' THEN target_sam END) accounts,
                    COUNT(DISTINCT CASE WHEN action='usuario.alterado' AND result='ok' THEN actor_sam END) operators,
                    COUNT(DISTINCT CASE WHEN action='usuario.falha' THEN change_id END) fails,
                    COALESCE(SUM(action IN ('login.falha','login.bloqueado','acesso.negado')), 0) suspicious,
                    COALESCE(SUM(action='usuario.alterado' AND result='ok' AND (HOUR(created_at) < 7 OR HOUR(created_at) >= 20 OR DAYOFWEEK(created_at) IN (1,7))), 0) offhours
               FROM audit_log WHERE created_at >= ? AND created_at < ?",
            [$w['start'], $w['end']]
        );
        $r['mails'] = (int) Db::val("SELECT COUNT(*) FROM mail_queue WHERE status='sent' AND sent_at >= ? AND sent_at < ?", [$w['start'], $w['end']]);
        return array_map('intval', $r);
    }

    /** @return list<array{label:string,value:int}> atributos alterados na janela */
    public static function attributes(int $days): array
    {
        $w = self::window($days);
        return Db::all("SELECT attribute label, COUNT(*) value FROM audit_log WHERE action='usuario.alterado' AND result='ok' AND created_at >= ? AND created_at < ?
                         GROUP BY attribute ORDER BY value DESC LIMIT 9", [$w['start'], $w['end']]);
    }

    /** @return list<array{sam:string,name:string,level:string,n:int,last:string}> */
    public static function operators(int $days): array
    {
        $w = self::window($days);
        return Db::all("SELECT actor_sam sam, MAX(actor_name) name, MAX(actor_level) level, COUNT(DISTINCT change_id) n, MAX(created_at) last FROM audit_log
                         WHERE action='usuario.alterado' AND result='ok' AND created_at >= ? AND created_at < ? GROUP BY actor_sam ORDER BY n DESC LIMIT 6", [$w['start'], $w['end']]);
    }

    /**
     * Série do gráfico principal: por hora (Hoje) ou por dia. "security" = logins inválidos, bloqueios, acessos negados e falhas do AD.
     * @return array{labels:list<string>,tips:list<string>,changes:list<int>,security:list<int>}
     */
    public static function series(int $days): array
    {
        $w = self::window($days);
        $hourly = $days === 1;
        $bucket = $hourly ? "DATE_FORMAT(created_at, '%Y-%m-%d %H')" : 'DATE(created_at)';
        $rows = Db::all(
            "SELECT {$bucket} b,
                    COUNT(DISTINCT CASE WHEN action='usuario.alterado' AND result='ok' THEN change_id END) changes,
                    SUM(action IN ('login.falha','login.bloqueado','acesso.negado','usuario.falha')) security
               FROM audit_log WHERE created_at >= ? AND created_at < ? GROUP BY b",
            [$w['start'], $w['end']]
        );
        $by = array_column($rows, null, 'b');
        $out = ['labels' => [], 'tips' => [], 'changes' => [], 'security' => []];
        if ($hourly) {
            for ($h = 0; $h < 24; $h++) {
                $key = date('Y-m-d') . ' ' . sprintf('%02d', $h);
                $out['labels'][] = sprintf('%02dh', $h);
                $out['tips'][] = date('d/m') . ' ' . sprintf('%02d', $h) . 'h';
                $out['changes'][] = (int) ($by[$key]['changes'] ?? 0);
                $out['security'][] = (int) ($by[$key]['security'] ?? 0);
            }
            return $out;
        }
        for ($i = $days - 1; $i >= 0; $i--) {
            $ts = strtotime("-{$i} day");
            $key = date('Y-m-d', $ts);
            $out['labels'][] = date('d/m', $ts);
            $out['tips'][] = date('d/m/Y', $ts);
            $out['changes'][] = (int) ($by[$key]['changes'] ?? 0);
            $out['security'][] = (int) ($by[$key]['security'] ?? 0);
        }
        return $out;
    }

    /** Tendência dos últimos $n dias para os indicadores. @return array<string,list<int>> */
    public static function spark(int $n = 14): array
    {
        $from = date('Y-m-d 00:00:00', strtotime('-' . ($n - 1) . ' day'));
        $rows = Db::all(
            "SELECT DATE(created_at) d,
                    COUNT(DISTINCT CASE WHEN action='usuario.alterado' AND result='ok' THEN change_id END) changes,
                    COUNT(DISTINCT CASE WHEN action='usuario.alterado' AND result='ok' THEN target_sam END) accounts,
                    COUNT(DISTINCT CASE WHEN action='usuario.falha' THEN change_id END) fails,
                    SUM(action IN ('login.falha','login.bloqueado','acesso.negado')) suspicious
               FROM audit_log WHERE created_at >= ? GROUP BY d", [$from]);
        $by = array_column($rows, null, 'd');
        $mails = array_column(Db::all("SELECT DATE(sent_at) d, COUNT(*) n FROM mail_queue WHERE status='sent' AND sent_at >= ? GROUP BY d", [$from]), 'n', 'd');
        $out = ['changes' => [], 'accounts' => [], 'fails' => [], 'suspicious' => [], 'mails' => []];
        for ($i = $n - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-{$i} day"));
            foreach (['changes', 'accounts', 'fails', 'suspicious'] as $k) {
                $out[$k][] = (int) ($by[$d][$k] ?? 0);
            }
            $out['mails'][] = (int) ($mails[$d] ?? 0);
        }
        return $out;
    }

    /** Linhas operador x atributo x conta (base do diagrama de fluxo). */
    public static function flows(int $days): array
    {
        $w = self::window($days);
        return Db::all("SELECT actor_sam op, MAX(actor_name) opn, attribute attr, target_sam acct, COUNT(*) n FROM audit_log
                         WHERE action='usuario.alterado' AND result='ok' AND created_at >= ? AND created_at < ? AND target_sam IS NOT NULL
                         GROUP BY actor_sam, attribute, target_sam", [$w['start'], $w['end']]);
    }

    /** Alterações por hora do dia (0-23) na janela. @return list<int> */
    public static function hours(int $days): array
    {
        $w = self::window($days);
        $by = array_column(Db::all("SELECT HOUR(created_at) h, COUNT(DISTINCT change_id) n FROM audit_log WHERE action='usuario.alterado' AND result='ok' AND created_at >= ? AND created_at < ? GROUP BY h", [$w['start'], $w['end']]), 'n', 'h');
        return array_map(static fn($h) => (int) ($by[$h] ?? 0), range(0, 23));
    }

    /**
     * Mapa de calor atributo x dia (últimos $n dias).
     * @return array{rows:list<array{attr:string,total:int,days:list<int>}>,days:list<string>,max:int}
     */
    public static function heat(int $n = 30): array
    {
        $from = date('Y-m-d 00:00:00', strtotime('-' . ($n - 1) . ' day'));
        $rows = Db::all("SELECT attribute a, DATE(created_at) d, COUNT(*) c FROM audit_log WHERE action='usuario.alterado' AND result='ok' AND created_at >= ? GROUP BY a, d", [$from]);
        $days = [];
        for ($i = $n - 1; $i >= 0; $i--) {
            $days[] = date('Y-m-d', strtotime("-{$i} day"));
        }
        $m = [];
        foreach ($rows as $r) {
            $m[$r['a']][$r['d']] = (int) $r['c'];
        }
        $out = [];
        $max = 1;
        foreach ($m as $a => $byDay) {
            $series = array_map(static fn($d) => (int) ($byDay[$d] ?? 0), $days);
            $max = max($max, ...$series);
            $out[] = ['attr' => (string) $a, 'total' => array_sum($series), 'days' => $series];
        }
        usort($out, static fn($x, $y) => $y['total'] <=> $x['total']);
        return ['rows' => array_slice($out, 0, 12), 'days' => $days, 'max' => $max];
    }

    /**
     * Raias por operador: alterações por dia nos últimos $n dias + eventos de segurança por dia.
     * @return array{days:list<string>,ops:list<array<string,mixed>>,sec:list<int>}
     */
    public static function lanes(int $n): array
    {
        $from = date('Y-m-d 00:00:00', strtotime('-' . ($n - 1) . ' day'));
        $days = [];
        for ($i = $n - 1; $i >= 0; $i--) {
            $days[] = date('Y-m-d', strtotime("-{$i} day"));
        }
        $rows = Db::all("SELECT actor_sam sam, MAX(actor_name) name, MAX(actor_level) level, DATE(created_at) d, COUNT(DISTINCT change_id) n FROM audit_log
                          WHERE action='usuario.alterado' AND result='ok' AND created_at >= ? GROUP BY actor_sam, d", [$from]);
        $ops = [];
        foreach ($rows as $r) {
            $ops[$r['sam']] ??= ['sam' => $r['sam'], 'name' => $r['name'] ?: $r['sam'], 'level' => $r['level'], 'by' => [], 'total' => 0];
            $ops[$r['sam']]['by'][$r['d']] = (int) $r['n'];
            $ops[$r['sam']]['total'] += (int) $r['n'];
        }
        foreach ($ops as &$o) {
            $o['days'] = array_map(static fn($d) => (int) ($o['by'][$d] ?? 0), $days);
            unset($o['by']);
        }
        unset($o);
        uasort($ops, static fn($a, $b) => $b['total'] <=> $a['total']);
        $sec = array_column(Db::all("SELECT DATE(created_at) d, COUNT(*) c FROM audit_log WHERE action IN ('login.falha','login.bloqueado','acesso.negado','usuario.falha') AND created_at >= ? GROUP BY d", [$from]), 'c', 'd');
        return ['days' => $days, 'ops' => array_slice(array_values($ops), 0, 8), 'sec' => array_map(static fn($d) => (int) ($sec[$d] ?? 0), $days)];
    }

    /** @return array{0:string,1:list<string>} trecho SQL e parâmetros da busca livre (modelo SIEM) */
    public static function qwhere(string $q): array
    {
        $q = trim($q);
        if ($q === '') {
            return ['', []];
        }
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
        return [' AND (actor_sam LIKE ? OR target_sam LIKE ? OR action LIKE ? OR ip LIKE ? OR result LIKE ? OR attribute LIKE ?)', array_fill(0, 6, $like)];
    }

    /** Histograma de todos os eventos por resultado. @return array{labels:list<string>,tips:list<string>,ok:list<int>,erro:list<int>,negado:list<int>} */
    public static function histogram(int $days, string $q = ''): array
    {
        $w = self::window($days);
        [$qs, $qp] = self::qwhere($q);
        $hourly = $days === 1;
        $bucket = $hourly ? "DATE_FORMAT(created_at, '%Y-%m-%d %H')" : 'DATE(created_at)';
        $rows = Db::all("SELECT {$bucket} b, result r, COUNT(*) c FROM audit_log WHERE created_at >= ? AND created_at < ?{$qs} GROUP BY b, r", array_merge([$w['start'], $w['end']], $qp));
        $by = [];
        foreach ($rows as $r) {
            $by[$r['b']][$r['r']] = (int) $r['c'];
        }
        $out = ['labels' => [], 'tips' => [], 'ok' => [], 'erro' => [], 'negado' => []];
        $n = $hourly ? 24 : $days;
        for ($i = 0; $i < $n; $i++) {
            if ($hourly) {
                $key = date('Y-m-d') . ' ' . sprintf('%02d', $i);
                $out['labels'][] = sprintf('%02dh', $i);
                $out['tips'][] = date('d/m') . ' ' . sprintf('%02d', $i) . 'h';
            } else {
                $ts = strtotime('-' . ($days - 1 - $i) . ' day');
                $key = date('Y-m-d', $ts);
                $out['labels'][] = date('d/m', $ts);
                $out['tips'][] = date('d/m/Y', $ts);
            }
            foreach (['ok', 'erro', 'negado'] as $k) {
                $out[$k][] = (int) ($by[$key][$k] ?? 0);
            }
        }
        return $out;
    }

    /** Valores mais frequentes por campo. @return array<string,list<array{v:string,c:int}>> */
    public static function facets(int $days, string $q = ''): array
    {
        $w = self::window($days);
        [$qs, $qp] = self::qwhere($q);
        $out = [];
        foreach (['action', 'result', 'actor_sam', 'target_sam', 'ip'] as $f) {
            $out[$f] = array_map(static fn($r) => ['v' => (string) $r['v'], 'c' => (int) $r['c']],
                Db::all("SELECT {$f} v, COUNT(*) c FROM audit_log WHERE created_at >= ? AND created_at < ? AND {$f} IS NOT NULL AND {$f} <> ''{$qs} GROUP BY {$f} ORDER BY c DESC LIMIT 6", array_merge([$w['start'], $w['end']], $qp)));
        }
        return $out;
    }

    /** Eventos da janela (busca livre opcional). @return array{rows:list<array<string,mixed>>,total:int} */
    public static function events(int $days, string $q, int $limit): array
    {
        $w = self::window($days);
        [$qs, $qp] = self::qwhere($q);
        $p = array_merge([$w['start'], $w['end']], $qp);
        return ['rows' => Db::all("SELECT * FROM audit_log WHERE created_at >= ? AND created_at < ?{$qs} ORDER BY id DESC LIMIT {$limit}", $p),
                'total' => (int) Db::val("SELECT COUNT(*) FROM audit_log WHERE created_at >= ? AND created_at < ?{$qs}", $p)];
    }

    /** Eventos relevantes dos últimos $n dias com hora, para a agenda semanal. */
    public static function timegrid(int $n): array
    {
        $from = date('Y-m-d 00:00:00', strtotime('-' . ($n - 1) . ' day'));
        return Db::all("SELECT created_at, action, result, actor_sam, actor_name, target_sam, attribute, change_id FROM audit_log
                         WHERE created_at >= ? AND ((action='usuario.alterado' AND result='ok') OR action IN ('login.falha','login.bloqueado','acesso.negado','usuario.falha'))
                         ORDER BY created_at", [$from]);
    }

    /** O que merece olhar: cada item tem texto, gravidade e link. @return list<array{level:string,text:string,href:string}> */
    public static function attention(int $days): array
    {
        $w = self::window($days);
        $items = [];
        $since24 = date('Y-m-d H:i:s', time() - 86400);
        foreach (Db::all("SELECT ip, COUNT(*) n, COUNT(DISTINCT actor_sam) u FROM audit_log WHERE action IN ('login.falha','login.bloqueado') AND created_at >= ? GROUP BY ip HAVING n >= 3 ORDER BY n DESC LIMIT 3", [$since24]) as $r) {
            $items[] = ['level' => 'warn', 'text' => "{$r['n']} logins inválidos nas últimas 24 h vindos de {$r['ip']} ({$r['u']} conta(s) tentada(s))", 'href' => '/auditoria?' . http_build_query(['q' => $r['ip']])];
        }
        $d = Db::one("SELECT COUNT(*) n FROM audit_log WHERE action='usuario.alterado' AND result='ok' AND created_at >= ? AND created_at < ? AND (HOUR(created_at) < 7 OR HOUR(created_at) >= 20 OR DAYOFWEEK(created_at) IN (1,7))", [$w['start'], $w['end']]);
        if ((int) $d['n'] > 0) {
            $items[] = ['level' => 'info', 'text' => "{$d['n']} alteração(ões) fora do horário comercial (antes das 7h, depois das 20h ou fim de semana)", 'href' => '/auditoria?' . http_build_query(['action' => 'usuario.alterado', 'off' => 1])];
        }
        foreach (Db::all("SELECT target_sam, COUNT(DISTINCT change_id) n FROM audit_log WHERE action='usuario.alterado' AND result='ok' AND created_at >= ? AND created_at < ? GROUP BY target_sam HAVING n >= 3 ORDER BY n DESC LIMIT 3", [$w['start'], $w['end']]) as $r) {
            $items[] = ['level' => 'info', 'text' => "{$r['target_sam']} foi alterada {$r['n']}× no período", 'href' => '/auditoria?' . http_build_query(['q' => $r['target_sam']])];
        }
        $fail = (int) Db::val("SELECT COUNT(DISTINCT change_id) FROM audit_log WHERE action='usuario.falha' AND created_at >= ? AND created_at < ?", [$w['start'], $w['end']]);
        if ($fail) {
            $items[] = ['level' => 'bad', 'text' => "{$fail} gravação(ões) recusada(s) pelo AD (permissão da conta de serviço?)", 'href' => '/auditoria?' . http_build_query(['action' => 'usuario.falha'])];
        }
        $pending = (int) Db::val("SELECT COUNT(*) FROM mail_queue WHERE status <> 'sent'");
        if ($pending) {
            $items[] = ['level' => 'bad', 'text' => "{$pending} e-mail(s) de aviso não entregue(s)", 'href' => '/notificacoes'];
        }
        if (!(int) Db::val('SELECT COUNT(*) FROM notify_recipients WHERE active = 1')) {
            $items[] = ['level' => 'bad', 'text' => 'Nenhum destinatário de aviso ativo: ninguém é notificado das alterações', 'href' => '/notificacoes'];
        }
        return $items;
    }

    /** @return array{visible:int,hidden:int} */
    public static function recipients(): array
    {
        return ['visible' => (int) Db::val('SELECT COUNT(*) FROM notify_recipients WHERE active = 1 AND hidden = 0'), 'hidden' => (int) Db::val('SELECT COUNT(*) FROM notify_recipients WHERE active = 1 AND hidden = 1')];
    }
}
