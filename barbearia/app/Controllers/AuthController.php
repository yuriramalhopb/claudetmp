<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Audit;

final class AuthController extends Controller
{
    public function form(): string
    {
        if (Auth::user()) {
            $this->redirect('/admin');
        }
        return $this->view('site/login', ['title' => 'Entrar', 'next' => $this->req->str('next')]);
    }

    public function login(): never
    {
        $err = Auth::attempt($this->req->str('email'), (string)$this->req->input('password', ''), $this->req->ip());
        if ($err) {
            flash('error', $err);
            $this->redirect('/login' . ($this->req->str('next') !== '' ? '?next=' . rawurlencode($this->req->str('next')) : ''));
        }
        Audit::log('login');
        $this->redirect($this->safeNext($this->req->str('next'), '/admin'));
    }

    public function logout(): never
    {
        Audit::log('logout');
        Auth::logout();
        $this->redirect('/login');
    }
}
