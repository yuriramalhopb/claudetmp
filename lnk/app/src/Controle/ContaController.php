<?php
declare(strict_types=1);

namespace Lnk\Controle;

use Lnk\Auth\Senha;
use Lnk\Nucleo\ErroValidacao;

/** Entrar, sair e "Minha conta" (senha). */
final class ContaController extends Controller
{
    public function login(): void
    {
        $erro = null;
        $req = $this->app->req;
        if ($req->ehPost()) {
            try {
                $u = $this->app->auth->entrar($req->post('login'), $req->senha('senha'));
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

    public function conta(): void
    {
        $eu = $this->app->auth->usuario();
        if ($this->app->req->ehPost()) {
            $this->tentar(fn () => $this->trocarSenha($eu));
            $this->ir('_/senha');
            return;
        }
        $this->app->visao->render('senha', ['titulo' => 'Minha conta']);
    }

    private function trocarSenha(array $eu): void
    {
        $req = $this->app->req;
        $nova = $req->senha('nova');
        if (!Senha::confere($req->senha('atual'), $eu['senha_hash'])) {
            throw new ErroValidacao('Senha atual incorreta.');
        }
        if ($nova !== $req->senha('confirma')) {
            throw new ErroValidacao('A confirmação não confere.');
        }
        $eu['senha_hash'] = Senha::gerar($nova);
        $this->app->usuarios->definirSenha((int) $eu['id'], $eu['senha_hash']);
        $this->app->auth->manter($eu);
        $this->app->auditoria->registrar('senha_alterada', null, ['login' => $eu['login']]);
        $this->app->sessao->aviso('Senha alterada.');
    }
}
