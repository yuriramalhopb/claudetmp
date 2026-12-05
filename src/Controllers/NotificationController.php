<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Db;
use App\Core\Session;
use App\Services\Audit;
use App\Services\Notifier;

final class NotificationController extends Controller
{
    public function index(): void
    {
        $recipients = Db::all('SELECT * FROM notify_recipients ORDER BY hidden, name');
        if (!$this->isN2()) { // N3 enxerga os endereços mascarados
            foreach ($recipients as &$r) {
                $r['email'] = mask_email($r['email']);
            }
        }
        $queue = Db::all('SELECT id, event, subject, status, attempts, last_error, created_at, sent_at, JSON_LENGTH(to_addrs) n_to, JSON_LENGTH(bcc_addrs) n_bcc FROM mail_queue ORDER BY id DESC LIMIT 10');
        $this->view('notifications/index', ['title' => 'Notificações', 'nav' => 'notify', 'recipients' => $recipients, 'queue' => $queue]);
    }

    private function isN2(): bool
    {
        return \App\Services\Auth::isN2();
    }

    /** Descrição segura para log/e-mail: endereço oculto nunca aparece por extenso. */
    private static function describe(string $name, string $email, bool $hidden): string
    {
        return $name . ' <' . ($hidden ? mask_email($email) : $email) . '> — ' . ($hidden ? 'OCULTO (CCO)' : 'visível (Para)');
    }

    public function store(): void
    {
        $this->requireN2();
        $name = mb_substr(trim(preg_replace('/\s+/u', ' ', $this->input('name')) ?? ''), 0, 120);
        $email = strtolower($this->input('email'));
        $hidden = !empty($_POST['hidden']);
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            Session::flash('err', 'Informe um nome e um e-mail válido.');
            $this->redirect('/notificacoes');
        }
        if (Db::val('SELECT COUNT(*) FROM notify_recipients WHERE email = ?', [$email])) {
            Session::flash('err', 'Esse e-mail já está cadastrado.');
            $this->redirect('/notificacoes');
        }
        Db::exec('INSERT INTO notify_recipients (name, email, hidden, active, created_by, created_at) VALUES (?,?,?,1,?,NOW())', [$name, $email, (int) $hidden, \App\Services\Auth::user()['sam']]);
        $desc = self::describe($name, $email, $hidden);
        $cid = Audit::newChangeId();
        Audit::log(['action' => 'destinatario.criado', 'change_id' => $cid, 'new_value' => $desc, 'attribute' => 'destinatário']);
        Notifier::notify('destinatario.criado', 'Destinatário de avisos adicionado', ['Destinatário' => $desc], [], $cid);
        Session::flash('ok', 'Destinatário cadastrado.');
        $this->redirect('/notificacoes');
    }

    public function toggle(array $p): void
    {
        $this->requireN2();
        $field = $this->input('field') === 'hidden' ? 'hidden' : 'active';
        $r = Db::one('SELECT * FROM notify_recipients WHERE id = ?', [(int) $p['id']]);
        if ($r) {
            $new = $r[$field] ? 0 : 1;
            Db::exec("UPDATE notify_recipients SET {$field} = ? WHERE id = ?", [$new, $r['id']]);
            $before = self::describe($r['name'], $r['email'], (bool) $r['hidden']) . ($r['active'] ? '' : ' [inativo]');
            $after = self::describe($r['name'], $r['email'], $field === 'hidden' ? (bool) $new : (bool) $r['hidden']) . (($field === 'active' ? $new : $r['active']) ? '' : ' [inativo]');
            $cid = Audit::newChangeId();
            Audit::log(['action' => 'destinatario.alterado', 'change_id' => $cid, 'attribute' => $field === 'hidden' ? 'visibilidade' : 'situação', 'old_value' => $before, 'new_value' => $after]);
            Notifier::notify('destinatario.alterado', 'Destinatário de avisos alterado', ['Destinatário' => $r['name']], [['attr' => $field === 'hidden' ? 'Visibilidade' : 'Situação', 'old' => $before, 'new' => $after]], $cid);
            Session::flash('ok', 'Destinatário atualizado.');
        }
        $this->redirect('/notificacoes');
    }

    public function delete(array $p): void
    {
        $this->requireN2();
        $r = Db::one('SELECT * FROM notify_recipients WHERE id = ?', [(int) $p['id']]);
        if ($r) {
            Db::exec('DELETE FROM notify_recipients WHERE id = ?', [$r['id']]);
            $desc = self::describe($r['name'], $r['email'], (bool) $r['hidden']);
            $cid = Audit::newChangeId();
            Audit::log(['action' => 'destinatario.removido', 'change_id' => $cid, 'attribute' => 'destinatário', 'old_value' => $desc]);
            Notifier::notify('destinatario.removido', 'Destinatário de avisos removido', ['Destinatário' => $desc], [], $cid);
            Session::flash('ok', 'Destinatário removido.');
        }
        $this->redirect('/notificacoes');
    }

    public function test(): void
    {
        $this->requireN2();
        Audit::log(['action' => 'email.teste', 'detail' => 'Enviou e-mail de teste.']);
        Notifier::notify('teste', 'E-mail de teste', ['Observação' => 'Se você recebeu esta mensagem, a configuração de notificações está funcionando.']);
        Session::flash('ok', 'E-mail de teste enviado para os destinatários ativos.');
        $this->redirect('/notificacoes');
    }

    public function flush(): void
    {
        $this->requireN2();
        $n = Notifier::flush();
        Session::flash('ok', "{$n} e-mail(s) pendente(s) reenviado(s).");
        $this->redirect('/notificacoes');
    }
}
