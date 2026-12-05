<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Db;
use App\Core\HttpError;
use App\Core\Session;
use App\Directory\DirectoryFactory;
use App\Services\Audit;
use App\Services\Stats;
use App\Services\UserEditor;

final class UserController extends Controller
{
    private const PER_PAGE = 15;

    public function index(): void
    {
        $q = $this->input('q');
        $falta = $this->input('falta');
        $falta = isset(Stats::QUALITY[$falta]) ? $falta : '';
        $dir = DirectoryFactory::get();
        $res = $falta !== '' ? $dir->searchMissing($falta) : $dir->search($q);
        $page = max(1, (int) $this->input('page', '1'));
        $total = count($res['rows']);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $pages);
        $this->view('users/index', [
            'title' => 'Usuários', 'nav' => 'users', 'q' => $q, 'falta' => $falta,
            'rows' => array_slice($res['rows'], ($page - 1) * self::PER_PAGE, self::PER_PAGE),
            'total' => $total, 'page' => $page, 'pages' => $pages, 'truncated' => $res['truncated'],
        ]);
    }

    public function show(array $p): void
    {
        $u = $this->load($p['sam'], true);
        $this->view('users/show', [
            'title' => $u['attrs']['displayName'] ?: $u['sam'], 'nav' => 'users', 'u' => $u,
            'block' => UserEditor::blockReason($u),
            'history' => Db::all("SELECT * FROM audit_log WHERE target_sam = ? AND action IN ('usuario.alterado','usuario.falha') ORDER BY id DESC LIMIT 12", [$u['sam']]),
        ]);
    }

    public function edit(array $p): void
    {
        $this->requireEdit();
        $u = $this->load($p['sam']);
        if ($why = UserEditor::blockReason($u)) {
            Session::flash('err', $why);
            $this->redirect('/usuarios/' . rawurlencode($u['sam']));
        }
        $this->renderForm($u, $u['attrs'], [], '', '');
    }

    public function update(array $p): void
    {
        $this->requireEdit();
        $u = $this->load($p['sam']);
        $r = UserEditor::save($u['sam'], $_POST);
        if ($r['ok']) {
            Session::flash('ok', count($r['changes']) . ' atributo(s) gravado(s) no AD. Protocolo ' . $r['change_id'] . '. E-mails de aviso enviados.');
            $this->redirect('/usuarios/' . rawurlencode($r['changes'] && $r['changes'][0]['attr'] === 'sAMAccountName' ? $r['changes'][0]['new'] : $u['sam']));
        }
        $this->renderForm($u, $r['values'] ?: $u['attrs'], $r['errors'], $this->input('reason'), $this->input('ticket'), 422);
    }

    private function renderForm(array $u, array $values, array $errors, string $reason, string $ticket, int $status = 200): void
    {
        $this->view('users/edit', [
            'title' => 'Editar ' . ($u['attrs']['displayName'] ?: $u['sam']), 'nav' => 'users', 'u' => $u,
            'values' => $values, 'errors' => $errors, 'reason' => $reason, 'ticket' => $ticket, 'version' => UserEditor::version($u),
        ], $status);
    }

    private function load(string $sam, bool $log = false): array
    {
        $u = DirectoryFactory::get()->find($sam);
        if (!$u) {
            throw new HttpError(404, 'Usuário não encontrado no AD.');
        }
        if ($log) {
            Audit::log(['action' => 'usuario.consultado', 'target_sam' => $u['sam'], 'target_dn' => $u['dn']]);
        }
        return $u;
    }
}
