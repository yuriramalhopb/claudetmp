<?php
declare(strict_types=1);

namespace Lnk\Controle;

use Lnk\Auth\Senha;
use Lnk\Nucleo\ErroValidacao;

final class ContaController extends Controller
{
    public function login(): void
    {
        $erro = null;
        if ($this->app->req->ehPost()) {
            try {
                $u = $this->app->auth->entrar($this->app->req->post('login'), $this->app->req->senha('senha'));
                $this->ir($u['perfil'] === 'admin' ? '_/painel' : '');
                return;
            } catch (ErroValidacao $ex) {
                $erro = $ex->getMessage();
            }
        }
        $this->app->visao->render('login', ['titulo' => 'Entrar', 'erro' => $erro], $erro ? 401 : 200);
    }

    public function logout(): void
    {
        if ($this->app->req->ehPost()) {
            $this->app->auth->sair();
        }
        $this->ir('_/login');
    }

    public function senha(): void
    {
        if ($this->app->req->ehPost()) {
            $this->tentar(fn () => $this->trocar());
            $this->ir('_/senha');
            return;
        }
        $this->app->visao->render('senha', ['titulo' => 'Minha senha']);
    }

    private function trocar(): void
    {
        $eu = $this->app->auth->usuario();
        $nova = $this->app->req->senha('nova');
        if (!Senha::confere($this->app->req->senha('atual'), $eu['senha_hash'])) {
            throw new ErroValidacao('Senha atual incorreta.');
        }
        if ($nova !== $this->app->req->senha('confirma')) {
            throw new ErroValidacao('A confirmação não confere.');
        }
        $eu['senha_hash'] = Senha::gerar($nova);
        $this->app->usuarios->definirSenha((int) $eu['id'], $eu['senha_hash']);
        $this->app->auth->manter($eu);
        $this->app->auditoria->registrar('senha_alterada', null, ['login' => $eu['login']]);
        $this->app->sessao->aviso('Senha alterada.');
    }
}
