<?php
declare(strict_types=1);

namespace Lnk\Controle;

use Lnk\Auth\Senha;
use Lnk\Nucleo\ErroValidacao;

final class UsuarioController extends Controller
{
    public function lista(): void
    {
        $eu = $this->app->auth->exigirAdmin();
        if ($this->app->req->ehPost()) {
            $this->tentar(fn () => $this->acao($eu));
            $this->ir('_/usuarios');
            return;
        }
        $this->app->visao->render('usuarios', ['titulo' => 'Usuários', 'eu' => $eu, 'usuarios' => $this->app->usuarios->todos()]);
    }

    private function acao(array $eu): void
    {
        $req = $this->app->req;
        $usuarios = $this->app->usuarios;
        $acao = $req->post('acao');

        if ($acao === 'criar') {
            $login = $req->post('login');
            $perfil = $req->post('perfil') === 'admin' ? 'admin' : 'usuario';
            $usuarios->criar($login, Senha::gerar($req->senha('senha')), $perfil);
            $this->concluir('usuario_criado', ['login' => $login, 'perfil' => $perfil], 'Usuário criado.');
            return;
        }

        $alvo = $usuarios->porId((int) $req->post('id')) ?? throw new ErroValidacao('Usuário não encontrado.');
        $id = (int) $alvo['id'];
        $login = $alvo['login'];

        if ($acao === 'senha') {
            $alvo['senha_hash'] = Senha::gerar($req->senha('senha'));
            $usuarios->definirSenha($id, $alvo['senha_hash']);
            if ($id === (int) $eu['id']) {
                $this->app->auth->manter($alvo);
            }
            $this->concluir('senha_alterada', ['login' => $login], "Senha de $login alterada.");
            return;
        }
        if ($acao === 'remover_2fa') {
            if ($id === (int) $eu['id']) {
                throw new ErroValidacao('Para o seu próprio usuário, use Minha conta.');
            }
            $usuarios->definirTotp($id, null);
            $this->concluir('2fa_desativado', ['login' => $login, 'por' => 'administrador'], "Segundo fator de $login removido.");
            return;
        }
        if ($id === (int) $eu['id']) {
            throw new ErroValidacao('Você não pode desativar nem rebaixar o próprio usuário.');
        }
        match ($acao) {
            'ativar'    => $usuarios->definirAtivo($id, true),
            'desativar' => $usuarios->definirAtivo($id, false),
            'admin'     => $usuarios->definirPerfil($id, 'admin'),
            'usuario'   => $usuarios->definirPerfil($id, 'usuario'),
            default     => throw new ErroValidacao('Ação inválida.'),
        };
        $this->concluir('usuario_alterado', ['login' => $login, 'acao' => $acao], 'Usuário atualizado.');
    }

    private function concluir(string $evento, array $detalhes, string $mensagem): void
    {
        $this->app->auditoria->registrar($evento, null, $detalhes);
        $this->app->sessao->aviso($mensagem);
    }
}
