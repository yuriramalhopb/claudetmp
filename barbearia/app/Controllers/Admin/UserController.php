<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\DB;
use App\Core\HttpException;

final class UserController extends AdminController
{
    private const ROLES = ['admin' => 'Administrador (tudo)', 'reception' => 'Recepção (agenda, clientes, vendas)', 'barber' => 'Barbeiro (só a própria agenda)'];

    public function index(): string
    {
        return $this->view('admin/users', [
            'title' => 'Usuários',
            'nav' => 'usuarios',
            'rows' => DB::all('SELECT u.*, b.name AS barber_name FROM users u LEFT JOIN barbers b ON b.id = u.barber_id ORDER BY u.active DESC, u.name'),
            'roles' => self::ROLES,
        ]);
    }

    public function create(): string
    {
        return $this->form(null);
    }

    public function edit(int $id): string
    {
        return $this->form(DB::one('SELECT * FROM users WHERE id = ?', [$id]) ?? throw new HttpException(404));
    }

    private function form(?array $u): string
    {
        return $this->view('admin/user-form', [
            'title' => $u ? 'Editar usuário' : 'Novo usuário', 'nav' => 'usuarios', 'u' => $u, 'roles' => self::ROLES,
            'barbers' => DB::all('SELECT id, name FROM barbers WHERE active = 1 ORDER BY name'),
        ]);
    }

    public function store(): never
    {
        $this->save(null);
    }

    public function update(int $id): never
    {
        DB::one('SELECT id FROM users WHERE id = ?', [$id]) ?? throw new HttpException(404);
        $this->save($id);
    }

    private function save(?int $id): never
    {
        $url = $id ? '/admin/usuarios/' . $id . '/editar' : '/admin/usuarios/novo';
        $name = $this->req->str('name');
        $email = mb_strtolower($this->req->str('email'));
        $role = $this->req->str('role');
        $pass = (string)$this->req->input('password', '');
        if (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->fail('Informe um nome e um e-mail válidos.', $url);
        }
        if (!isset(self::ROLES[$role])) {
            $this->fail('Escolha o perfil.', $url);
        }
        if (DB::val('SELECT id FROM users WHERE email = ? AND id <> ?', [$email, $id ?? 0])) {
            $this->fail('Já existe um usuário com esse e-mail.', $url);
        }
        $barber = $role === 'barber' ? ($this->req->int('barber_id') ?: null) : null;
        if ($role === 'barber' && !$barber) {
            $this->fail('Escolha qual profissional é este usuário.', $url);
        }
        if (($id === null || $pass !== '') && ($err = Auth::passwordError($pass))) {
            $this->fail($err, $url);
        }
        $active = $this->req->bool('active') ? 1 : 0;
        if ($id === Auth::id() && ($role !== 'admin' || !$active)) {
            $this->fail('Você não pode remover seu próprio acesso de administrador.', $url);
        }
        $data = ['name' => mb_substr($name, 0, 120), 'email' => $email, 'role' => $role, 'barber_id' => $barber, 'active' => $active];
        if ($pass !== '') {
            $data['password_hash'] = Auth::hash($pass);
        }
        if ($id) {
            DB::update('users', $id, $data);
            if (!$active) {
                // sessões abertas desse usuário caem na próxima requisição (Auth::user confere "active")
                Audit::log('user.disable', 'user', $id);
            }
        } else {
            $id = DB::insert('users', $data + ['password_hash' => Auth::hash($pass)]);
        }
        Audit::log('user.save', 'user', $id, $email . ' (' . $role . ')');
        flash('ok', 'Usuário salvo.');
        $this->redirect('/admin/usuarios');
    }
}
