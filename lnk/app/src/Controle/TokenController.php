<?php
declare(strict_types=1);

namespace Lnk\Controle;

use Lnk\Nucleo\ErroValidacao;

final class TokenController extends Controller
{
    public function lista(): void
    {
        $eu = $this->app->auth->exigirAdmin();
        if ($this->app->req->ehPost()) {
            $this->tentar(fn () => $this->acao($eu));
            $this->ir('_/tokens');
            return;
        }
        $novo = $this->app->sessao->get('token_novo');
        $this->app->sessao->definir('token_novo', null);
        $this->app->visao->render('tokens', ['titulo' => 'API', 'tokens' => $this->app->tokens->todos(), 'novo' => $novo]);
    }

    private function acao(array $eu): void
    {
        $req = $this->app->req;
        $acao = $req->post('acao');
        if ($acao === 'criar') {
            $nome = $req->post('nome');
            $this->app->sessao->definir('token_novo', $this->app->tokens->criar($nome, $eu['login']));
            $this->app->auditoria->registrar('token_criado', null, ['token' => $nome]);
            return;
        }
        $t = $this->app->tokens->porId((int) $req->post('id')) ?? throw new ErroValidacao('Token não encontrado.');
        if ($acao === 'ativar' || $acao === 'desativar') {
            $this->app->tokens->definirAtivo((int) $t['id'], $acao === 'ativar');
            $this->app->auditoria->registrar('token_alterado', null, ['token' => $t['nome'], 'acao' => $acao]);
            $this->app->sessao->aviso('Token atualizado.');
        }
    }
}
