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
        'fluxo' => ['Fluxo', 'Diagrama Sankey, relógio de 24 h, mapa de calor e rastro'],
        'terminal' => ['Terminal', 'Console de operações em texto, com barras ASCII e log ao vivo'],
        'kanban' => ['Kanban', 'Colunas por tipo de ocorrência, com cartões'],
        'bento' => ['Bento', 'Mosaico de blocos com números grandes e mini gráficos'],
        'raias' => ['Raias', 'Uma raia por operador ao longo dos dias, com eventos de segurança'],
        'planilha' => ['Planilha', 'Tabelas densas com barras e tendência dentro das células'],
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
        $m = isset(self::MODELS[$_GET['modelo'] ?? '']) ? (string) $_GET['modelo'] : 'fluxo';
        $days = (int) $p;

        $where = match ($f) {
            'alt' => self::ALT,
            'falha' => "action IN ('usuario.falha','usuario.alterar')",
            'seg' => "action IN ('login.falha','login.bloqueado','acesso.negado')",
            default => '(' . self::ALT . ") OR action IN ('usuario.falha','usuario.alterar','login.falha','login.bloqueado','acesso.negado','destinatario.criado','destinatario.alterado','destinatario.removido')",
        };
        $data = [
            'title' => 'Visão geral', 'nav' => 'dashboard', 'bare' => true, 'css' => 'models',
            'p' => $p, 'f' => $f, 'm' => $m, 'days' => $days,
            'now' => Stats::summary($days), 'prev' => Stats::summary($days, 1),
            'attention' => Stats::attention($days), 'rec' => Stats::recipients(),
            'ad' => Stats::adCounts(), 'adOnline' => DirectoryFactory::get()->ping(), 'chain' => Audit::verify(),
            'queue' => (int) Db::val("SELECT COUNT(*) FROM mail_queue WHERE status <> 'sent'"),
            'feed' => $this->feed($where, $m === 'terminal' ? 14 : 9),
        ];
        $data += match ($m) {
            'fluxo' => ['flow' => Sankey::build(Stats::flows($days)), 'hours' => Stats::hours($days), 'heat' => Stats::heat(30)],
            'terminal' => ['attrs' => Stats::attributes($days), 'ops' => Stats::operators($days), 'hours' => Stats::hours($days)],
            'kanban' => ['cols' => [
                'alt' => $this->feed(self::ALT, 5),
                'falha' => $this->feed("action IN ('usuario.falha','usuario.alterar')", 5),
                'seg' => $this->feed("action IN ('login.falha','login.bloqueado','acesso.negado')", 5),
                'off' => $this->feed('(' . self::ALT . ') AND (HOUR(created_at) < 7 OR HOUR(created_at) >= 20 OR DAYOFWEEK(created_at) IN (1,7))', 5),
            ]],
            'bento' => ['attrs' => Stats::attributes($days), 'ops' => Stats::operators($days), 'series' => Stats::series($days), 'hours' => Stats::hours($days), 'spark' => Stats::spark(14)],
            'raias' => ['lanes' => Stats::lanes($days === 30 ? 30 : 14)],
            'planilha' => ['attrs' => Stats::attributes($days), 'ops' => Stats::operators($days), 'lanes' => Stats::lanes(14), 'spark' => Stats::spark(14)],
        };
        $this->view('dashboard/' . $m, $data);
    }
}
