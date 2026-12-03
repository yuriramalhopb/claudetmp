<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\DB;

final class AccountController extends AdminController
{
    public function index(): string
    {
        return $this->view('admin/account', ['title' => 'Minha conta', 'nav' => 'conta', 'u' => Auth::user()]);
    }

    public function update(): never
    {
        $u = Auth::user();
        $name = $this->req->str('name');
        if (mb_strlen($name) < 2) {
            $this->fail('Informe seu nome.', '/admin/conta');
        }
        $data = ['name' => mb_substr($name, 0, 120)];
        $new = (string)$this->req->input('password', '');
        if ($new !== '') {
            if (!password_verify((string)$this->req->input('current_password', ''), $u['password_hash'])) {
                $this->fail('A senha atual está incorreta.', '/admin/conta');
            }
            if ($new !== (string)$this->req->input('password2', '')) {
                $this->fail('A confirmação da senha não confere.', '/admin/conta');
            }
            if ($err = Auth::passwordError($new)) {
                $this->fail($err, '/admin/conta');
            }
            $data['password_hash'] = Auth::hash($new);
        }
        DB::update('users', (int)$u['id'], $data);
        Audit::log('account.update', 'user', (int)$u['id'], $new !== '' ? 'senha alterada' : null);
        flash('ok', 'Dados atualizados.');
        $this->redirect('/admin/conta');
    }
}
