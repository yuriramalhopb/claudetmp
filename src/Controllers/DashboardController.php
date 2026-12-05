<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Db;
use App\Directory\AttributeCatalog;
use App\Directory\DirectoryFactory;
use App\Services\Audit;
use App\Services\Stats;

final class DashboardController extends Controller
{
    public const PERIODS = ['1' => 'Hoje', '7' => '7 dias', '30' => '30 dias'];
    public const FILTERS = ['all' => 'Tudo', 'alt' => 'Alterações', 'falha' => 'Falhas no AD', 'seg' => 'Segurança'];

    public function index(): void
    {
        $p = isset(self::PERIODS[$_GET['p'] ?? '']) ? (string) $_GET['p'] : '7';
        $f = isset(self::FILTERS[$_GET['f'] ?? '']) ? (string) $_GET['f'] : 'all';
        $days = (int) $p;

        $where = match ($f) {
            'alt' => "action = 'usuario.alterado' AND id IN (SELECT MIN(id) FROM audit_log WHERE action='usuario.alterado' GROUP BY change_id)",
            'falha' => "action IN ('usuario.falha','usuario.alterar')",
            'seg' => "action IN ('login.falha','login.bloqueado','acesso.negado')",
            default => "(action = 'usuario.alterado' AND id IN (SELECT MIN(id) FROM audit_log WHERE action='usuario.alterado' GROUP BY change_id))
                        OR action IN ('usuario.falha','usuario.alterar','login.falha','login.bloqueado','acesso.negado','destinatario.criado','destinatario.alterado','destinatario.removido')",
        };
        $feed = Db::all("SELECT * FROM audit_log WHERE {$where} ORDER BY id DESC LIMIT 10");
        foreach ($feed as &$r) {
            if ($r['action'] === 'usuario.alterado') {
                $r['attrs'] = array_map([AttributeCatalog::class, 'label'], array_column(Db::all('SELECT attribute FROM audit_log WHERE change_id = ? ORDER BY id', [$r['change_id']]), 'attribute'));
            }
        }
        unset($r);

        $this->view('dashboard/index', [
            'title' => 'Visão geral', 'nav' => 'dashboard', 'bare' => true,
            'p' => $p, 'f' => $f, 'days' => $days,
            'now' => Stats::summary($days), 'prev' => Stats::summary($days, 1), 'spark' => Stats::spark(14),
            'series' => Stats::series($days), 'attrs' => Stats::attributes($days), 'ops' => Stats::operators($days),
            'attention' => Stats::attention($days), 'rec' => Stats::recipients(),
            'ad' => Stats::adCounts(), 'adOnline' => DirectoryFactory::get()->ping(), 'chain' => Audit::verify(),
            'queue' => (int) Db::val("SELECT COUNT(*) FROM mail_queue WHERE status <> 'sent'"),
            'feed' => $feed,
        ]);
    }
}
