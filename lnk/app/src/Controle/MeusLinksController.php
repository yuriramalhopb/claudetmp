<?php
declare(strict_types=1);

namespace Lnk\Controle;

use Lnk\Nucleo\{DominioExterno, ErroHttp, ErroValidacao};

/** "Meus links": o usuário edita e exclui só os que criou; o administrador, qualquer um. */
final class MeusLinksController extends Controller
{
    public function lista(): void
    {
        $eu = $this->app->auth->usuario();
        $this->app->visao->render('meus', [
            'titulo' => 'Meus links',
            'admin'  => $eu['perfil'] === 'admin',
            'pagina' => $this->app->links->criadasPor($eu['login'], $this->pagina()),
        ]);
    }

    public function editar(): void
    {
        $eu = $this->app->auth->usuario();
        $admin = $eu['perfil'] === 'admin';
        $req = $this->app->req;
        $link = $this->app->links->buscar($req->get('k'));
        // Mesma resposta para "não existe" e "não é seu", conferida no servidor a cada pedido.
        if (!$link || (!$admin && (!$this->app->links->criadoPor($link['keyword'], $eu['login'])
                || $this->app->regras->excluida($link['keyword'])))) {
            throw new ErroHttp(404, 'Não encontrada', 'Esse link não existe ou não é seu.');
        }
        $k = $link['keyword'];
        $travado = !$admin && ($this->app->regras->vigente($k)['tipo'] ?? '') === 'bloqueio';
        $form = ['url' => $link['url'], 'titulo' => (string) $link['title']];
        $erro = null;
        $externo = false;

        if ($req->ehPost()) {
            try {
                if ($travado) {
                    throw new ErroValidacao('Link bloqueado pelo administrador: não pode ser alterado.');
                }
                if ($req->post('acao') === 'excluir') {
                    $this->app->regras->excluir($k);
                    $this->app->sessao->aviso("Link /$k excluído.");
                } else {
                    $form = ['url' => $req->post('url'), 'titulo' => $req->post('titulo')];
                    $this->app->servicoLink->editar($link, $form['url'], $form['titulo'], $req->post('confirmar') === '1');
                    $this->app->sessao->aviso("Link /$k atualizado.");
                }
                $this->ir('_/meus');
                return;
            } catch (DominioExterno $ex) {
                [$erro, $externo] = [$ex->getMessage(), true];
            } catch (ErroValidacao $ex) {
                $erro = $ex->getMessage();
            }
        }

        $this->app->visao->render('meu', [
            'titulo'  => "Editar /$k",
            'k'       => $k,
            'form'    => $form,
            'erro'    => $erro,
            'externo' => $externo,
            'travado' => $travado,
        ], $erro ? 422 : 200);
    }
}
