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

    /** @return list<array{sam:string,name:string,n:int}> */
    public static function operators(int $days): array
    {
        $w = self::window($days);
        return Db::all("SELECT actor_sam sam, MAX(actor_name) name, COUNT(DISTINCT change_id) n FROM audit_log
                         WHERE action='usuario.alterado' AND result='ok' AND created_at >= ? AND created_at < ? GROUP BY actor_sam ORDER BY n DESC", [$w['start'], $w['end']]);
    }

    /** @return array<string,int> data (Y-m-d) => alterações */
    public static function calendar(int $weeks): array
    {
        $from = date('Y-m-d', strtotime('sunday this week -' . ($weeks - 1) . ' weeks', strtotime('tomorrow') - 86400));
        $out = [];
        foreach (Db::all("SELECT DATE(created_at) d, COUNT(DISTINCT change_id) n FROM audit_log WHERE action='usuario.alterado' AND result='ok' AND created_at >= ? GROUP BY d", [$from . ' 00:00:00']) as $r) {
            $out[$r['d']] = (int) $r['n'];
        }
        return ['__from' => $from] + $out;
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
