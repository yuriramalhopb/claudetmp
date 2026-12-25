<?php
declare(strict_types=1);

namespace Lnk\Controle;

use Lnk\Auth\Senha;
use Lnk\Nucleo\ErroValidacao;
use Lnk\Seguranca\Totp;

/** Entrar, sair e "Minha conta" (senha e segundo fator). */
final class ContaController extends Controller
{
    public function login(): void
    {
        $erro = null;
        $req = $this->app->req;
        if ($req->ehPost()) {
            try {
                $u = $this->app->auth->entrar($req->post('login'), $req->senha('senha'), $req->post('codigo'));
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
            $this->tentar(fn () => match ($this->app->req->post('acao')) {
                'iniciar_2fa'  => $this->iniciar2fa(),
                'ativar_2fa'   => $this->ativar2fa($eu),
                'desligar_2fa' => $this->desligar2fa($eu),
                default        => $this->trocarSenha($eu),
            });
            $this->ir('_/senha');
            return;
        }
        $novo = $eu['totp_segredo'] === null ? $this->app->sessao->get('totp_novo') : null;
        $this->app->visao->render('senha', [
            'titulo'   => 'Minha conta',
            'ativo'    => $eu['totp_segredo'] !== null,
            'segredo'  => $novo,
            'endereco' => $novo ? Totp::endereco($novo, $eu['login'], $this->app->config->get('NOME_SITE', 'Encurtador')) : null,
        ]);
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

    private function iniciar2fa(): void
    {
        if (!$this->app->cofre->pronto()) {
            throw new ErroValidacao('Falta a APP_CHAVE no .env do servidor.');
        }
        $this->app->sessao->definir('totp_novo', Totp::novoSegredo());
    }

    private function ativar2fa(array $eu): void
    {
        $segredo = (string) $this->app->sessao->get('totp_novo');
        $periodo = $segredo === '' ? null : Totp::conferir($segredo, $this->app->req->post('codigo'));
        if ($periodo === null) {
            throw new ErroValidacao('Código não confere. Veja se o relógio do celular está certo.');
        }
        $this->app->usuarios->definirTotp((int) $eu['id'], $this->app->cofre->cifrar($segredo), $periodo);
        $this->app->sessao->definir('totp_novo', null);
        $this->app->auditoria->registrar('2fa_ativado', null, ['login' => $eu['login']]);
        $this->app->sessao->aviso('Segundo fator ativado.');
    }

    private function desligar2fa(array $eu): void
    {
        $req = $this->app->req;
        if (!Senha::confere($req->senha('atual'), $eu['senha_hash']) || !$this->app->auth->segundoFator($eu, $req->post('codigo'))) {
            throw new ErroValidacao('Senha ou código incorretos.');
        }
        $this->app->usuarios->definirTotp((int) $eu['id'], null);
        $this->app->auditoria->registrar('2fa_desativado', null, ['login' => $eu['login']]);
        $this->app->sessao->aviso('Segundo fator desligado.');
    }
}
