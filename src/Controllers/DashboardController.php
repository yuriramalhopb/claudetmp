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
    public function index(): void
    {
        $feed = Db::all("SELECT * FROM audit_log WHERE action NOT IN ('logout','usuario.consultado') AND (action <> 'usuario.alterado' OR id IN (SELECT MIN(id) FROM audit_log WHERE action='usuario.alterado' GROUP BY change_id))
                          ORDER BY id DESC LIMIT 9");
        foreach ($feed as &$f) {
            if ($f['action'] === 'usuario.alterado') {
                $f['attrs'] = implode(', ', array_map([AttributeCatalog::class, 'label'], array_column(Db::all('SELECT attribute FROM audit_log WHERE change_id = ? ORDER BY id', [$f['change_id']]), 'attribute')));
            }
        }
        unset($f);
        $this->view('dashboard/index', [
            'title' => 'Painel',
            'nav' => 'dashboard',
            'kpi' => Stats::kpis(),
            'ad' => Stats::adCounts(),
            'daily' => Stats::daily(14),
            'topAttrs' => Stats::topAttributes(6),
            'heat' => Stats::heatmap(),
            'ops' => Stats::topOperators(5),
            'chain' => Audit::verify(),
            'adOnline' => DirectoryFactory::get()->ping(),
            'feed' => $feed,
        ]);
    }
}
