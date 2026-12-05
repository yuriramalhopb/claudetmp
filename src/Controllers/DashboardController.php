<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Db;
use App\Directory\AttributeCatalog;
use App\Directory\DirectoryFactory;
use App\Services\Audit;
use App\Services\Sankey;
use App\Services\Stats;

final class DashboardController extends Controller
{
    public const PERIODS = ['1' => 'Hoje', '7' => '7 dias', '30' => '30 dias'];
    public const FILTERS = ['all' => 'Tudo', 'alt' => 'Alterações', 'falha' => 'Falhas no AD', 'seg' => 'Segurança'];
    /** Modelos de painel disponíveis (todos usam os mesmos dados). */
    public const MODELS = [
        'grafana' => ['Grafana', 'Painéis escuros de monitoramento: stat, série temporal, medidor e barras'],
        'siem' => ['SIEM', 'Busca de eventos com histograma, campos filtráveis e lista de eventos brutos'],
        'executivo' => ['Executivo', 'Relatório em formato de documento, imprimível, com texto e tabelas'],
        'agenda' => ['Agenda', 'Semana em grade de horas, como calendário, com cada alteração no seu horário'],
        'grafo' => ['Grafo', 'Rede radial entre operadores e contas alteradas'],
        'tv' => ['Modo TV', 'Telão de sala de operações: blocos gigantes de status e faixa de eventos'],
    ];

    private const ALT = "action = 'usuario.alterado' AND id IN (SELECT MIN(id) FROM audit_log WHERE action='usuario.alterado' GROUP BY change_id)";

    /** @return list<array<string,mixed>> */
    private function feed(string $where, int $limit): array
    {
        $rows = Db::all("SELECT * FROM audit_log WHERE {$where} ORDER BY id DESC LIMIT {$limit}");
        foreach ($rows as &$r) {
            if ($r['action'] === 'usuario.alterado') {
                $r['attrs'] = array_map([AttributeCatalog::class, 'label'], array_column(Db::all('SELECT attribute FROM audit_log WHERE change_id = ? ORDER BY id', [$r['change_id']]), 'attribute'));
            }
        }
        return $rows;
    }

    public function index(): void
    {
        $p = isset(self::PERIODS[$_GET['p'] ?? '']) ? (string) $_GET['p'] : '7';
        $f = isset(self::FILTERS[$_GET['f'] ?? '']) ? (string) $_GET['f'] : 'all';
        $m = isset(self::MODELS[$_GET['modelo'] ?? '']) ? (string) $_GET['modelo'] : 'grafana';
        $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
        $days = (int) $p;

        $where = match ($f) {
            'alt' => self::ALT,
            'falha' => "action IN ('usuario.falha','usuario.alterar')",
            'seg' => "action IN ('login.falha','login.bloqueado','acesso.negado')",
            default => '(' . self::ALT . ") OR action IN ('usuario.falha','usuario.alterar','login.falha','login.bloqueado','acesso.negado','destinatario.criado','destinatario.alterado','destinatario.removido')",
        };
        $data = [
            'title' => 'Visão geral', 'nav' => 'dashboard', 'bare' => true, 'css' => 'models',
            'p' => $p, 'f' => $f, 'm' => $m, 'q' => $q, 'days' => $days,
            'now' => Stats::summary($days), 'prev' => Stats::summary($days, 1),
            'attention' => Stats::attention($days), 'rec' => Stats::recipients(),
            'ad' => Stats::adCounts(), 'adOnline' => DirectoryFactory::get()->ping(), 'chain' => Audit::verify(),
            'queue' => (int) Db::val("SELECT COUNT(*) FROM mail_queue WHERE status <> 'sent'"),
            'feed' => $this->feed($where, 9),
        ];
        $data += match ($m) {
            'grafana' => ['attrs' => Stats::attributes($days), 'ops' => Stats::operators($days), 'series' => Stats::series($days), 'spark' => Stats::spark(14), 'hours' => Stats::hours($days)],
            'siem' => ['hist' => Stats::histogram($days, $q), 'facets' => Stats::facets($days, $q), 'ev' => Stats::events($days, $q, 30)],
            'executivo' => ['attrs' => Stats::attributes($days), 'ops' => Stats::operators($days), 'hours' => Stats::hours($days), 'series' => Stats::series($days)],
            'agenda' => ['grid' => Stats::timegrid(7)],
            'grafo' => ['flows' => Stats::flows($days)],
            'tv' => ['spark' => Stats::spark(14)],
        };
        $this->view('dashboard/' . $m, $data);
    }
}
