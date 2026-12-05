<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Db;
use App\Services\Audit;

final class AuditController extends Controller
{
    private const PER_PAGE = 25;
    public const ACTIONS = [
        'usuario.alterado' => 'Usuário alterado', 'usuario.falha' => 'Falha no AD', 'usuario.alterar' => 'Alteração negada', 'usuario.consultado' => 'Consulta',
        'login.ok' => 'Login', 'login.falha' => 'Login falhou', 'login.bloqueado' => 'Login bloqueado', 'logout' => 'Logout', 'acesso.negado' => 'Acesso negado',
        'destinatario.criado' => 'Destinatário +', 'destinatario.alterado' => 'Destinatário ~', 'destinatario.removido' => 'Destinatário −', 'email.teste' => 'E-mail teste',
    ];

    /** @return array{0:string,1:list<mixed>} */
    private function filters(): array
    {
        $w = ['1=1'];
        $p = [];
        if (($a = $this->input('action')) !== '') {
            $w[] = 'action = ?';
            $p[] = $a;
        }
        if (($r = $this->input('result')) !== '') {
            $w[] = 'result = ?';
            $p[] = $r;
        }
        if (($q = $this->input('q')) !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $w[] = '(actor_sam LIKE ? OR target_sam LIKE ? OR attribute LIKE ? OR change_id = ? OR reason LIKE ? OR old_value LIKE ? OR new_value LIKE ? OR ip = ?)';
            array_push($p, $like, $like, $like, $q, $like, $like, $like, $q);
        }
        if ($this->input('off') === '1') {
            $w[] = '(HOUR(created_at) < 7 OR HOUR(created_at) >= 20 OR DAYOFWEEK(created_at) IN (1,7))';
        }
        foreach (['from' => '>=', 'to' => '<='] as $k => $op) {
            $d = $this->input($k);
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
                $w[] = "created_at {$op} ?";
                $p[] = $d . ($k === 'from' ? ' 00:00:00' : ' 23:59:59');
            }
        }
        return [implode(' AND ', $w), $p];
    }

    public function index(): void
    {
        [$where, $params] = $this->filters();
        $total = (int) Db::val("SELECT COUNT(*) FROM audit_log WHERE {$where}", $params);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($pages, max(1, (int) $this->input('page', '1')));
        $rows = Db::all("SELECT * FROM audit_log WHERE {$where} ORDER BY id DESC LIMIT " . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE), $params);
        $this->view('audit/index', [
            'title' => 'Auditoria', 'nav' => 'audit', 'rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages,
            'f' => ['q' => $this->input('q'), 'action' => $this->input('action'), 'result' => $this->input('result'), 'from' => $this->input('from'), 'to' => $this->input('to'), 'off' => $this->input('off') === '1' ? '1' : ''],
            'chain' => isset($_GET['verificar']) ? Audit::verify() : null, 'actions' => self::ACTIONS,
        ]);
    }

    public function export(): void
    {
        [$where, $params] = $this->filters();
        Audit::log(['action' => 'auditoria.exportada', 'detail' => 'Exportou CSV da auditoria.']);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="auditoria-' . date('Ymd-His') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        $cols = ['id', 'created_at', 'change_id', 'action', 'result', 'actor_sam', 'actor_name', 'actor_level', 'target_sam', 'attribute', 'old_value', 'new_value', 'reason', 'ticket', 'detail', 'ip', 'row_hash'];
        fputcsv($out, $cols, ';');
        $last = PHP_INT_MAX;
        do {
            $rows = Db::all("SELECT * FROM audit_log WHERE {$where} AND id < ? ORDER BY id DESC LIMIT 1000", array_merge($params, [$last]));
            foreach ($rows as $r) {
                // neutraliza injeção de fórmula no Excel
                fputcsv($out, array_map(static fn($c) => preg_match('/^[=+\-@\t\r]/', (string) ($r[$c] ?? '')) ? "'" . $r[$c] : ($r[$c] ?? ''), $cols), ';');
                $last = (int) $r['id'];
            }
        } while (count($rows) === 1000);
        fclose($out);
    }
}
