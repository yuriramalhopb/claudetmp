<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Core\View;
use App\Services\Auth;

final class AuthController extends Controller
{
    public function form(): void
    {
        if (Auth::check()) {
            $this->redirect('/');
        }
        View::render('auth/login', ['error' => null, 'login' => ''], '');
    }

    public function login(): void
    {
        $login = $this->input('login');
        $err = Auth::attempt($login, (string) ($_POST['password'] ?? ''));
        if ($err === null) {
            $this->redirect('/');
        }
        View::render('auth/login', ['error' => $err, 'login' => $login], '', 401);
    }

    public function logout(): void
    {
        Auth::logout();
        Session::flash('ok', 'Sessão encerrada.');
        $this->redirect('/login');
    }
}
