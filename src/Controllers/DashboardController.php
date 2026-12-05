<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Db;
use App\Directory\AttributeCatalog;
use App\Directory\DirectoryFactory;
use App\Services\Audit;
use App\Services\Auth;
use App\Services\Stats;

/** Tela inicial: o que fazer agora, qualidade do cadastro, auditoria e avisos. */
final class DashboardController extends Controller
{
    /** Últimas alterações gravadas (agrupadas por gravação), de um operador ou dos demais. */
    private function recent(string $sam, bool $mine, int $limit): array
    {
        $op = $mine ? '=' : '<>';
        $rows = Db::all(
            "SELECT change_id, MAX(created_at) at, MAX(target_sam) target, MAX(actor_name) actor, MAX(actor_level) level, MAX(reason) reason
               FROM audit_log WHERE action = 'usuario.alterado' AND result = 'ok' AND actor_sam {$op} ?
              GROUP BY change_id ORDER BY at DESC LIMIT {$limit}",
            [$sam]
        );
        foreach ($rows as &$r) {
            $r['attrs'] = array_map([AttributeCatalog::class, 'label'], array_column(Db::all('SELECT attribute FROM audit_log WHERE change_id = ? ORDER BY id', [$r['change_id']]), 'attribute'));
        }
        return $rows;
    }

    public function index(): void
    {
        $me = Auth::user();
        $this->view('dashboard/index', [
            'title' => 'Início', 'nav' => 'dashboard', 'bare' => true,
            'mine' => $this->recent($me['sam'], true, 5), 'team' => $this->recent($me['sam'], false, 5),
            'quality' => Stats::quality(), 'week' => Stats::summary(7), 'attention' => Stats::attention(7),
            'ad' => Stats::adCounts(), 'adOnline' => DirectoryFactory::get()->ping(), 'chain' => Audit::verify(),
            'rec' => Stats::recipients(), 'queue' => (int) Db::val("SELECT COUNT(*) FROM mail_queue WHERE status <> 'sent'"),
            'mails' => Db::all('SELECT subject, status, created_at, sent_at FROM mail_queue ORDER BY id DESC LIMIT 4'),
        ]);
    }
}
