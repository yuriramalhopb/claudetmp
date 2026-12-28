<?php
declare(strict_types=1);

namespace Lnk\Controle;

use Lnk\Nucleo\{DominioExterno, ErroValidacao};

final class EncurtarController extends Controller
{
    public function formulario(): void
    {
        $req = $this->app->req;
        $form = [];
        foreach (['url', 'modo', 'keyword', 'titulo', 'valida_ate'] as $campo) {
            $form[$campo] = $req->post($campo);
        }
        $erro = null;
        $externo = false;

        if ($req->ehPost()) {
            try {
                if ($form['modo'] === 'digitar' && $form['keyword'] === '') {
                    throw new ErroValidacao('Digite o código do link ou escolha "Gerar aleatório".');
                }
                $chave = $this->app->servicoLink->criar(
                    $form['url'], $form['keyword'], $form['titulo'], $form['valida_ate'],
                    $req->post('confirmar') === '1', $form['modo'] === 'aleatorio'
                );
                $this->ir('', ['ok' => $chave]);
                return;
            } catch (DominioExterno $ex) {
                [$erro, $externo] = [$ex->getMessage(), true];
            } catch (ErroValidacao $ex) {
                $erro = $ex->getMessage();
            }
        }

        // O resultado (?ok=) só aparece para quem criou o link ou para o administrador.
        $criada = $req->get('ok') !== '' ? $this->app->links->buscar($req->get('ok')) : null;
        $eu = $this->app->auth->usuario();
        if ($criada && $eu['perfil'] !== 'admin' && !$this->app->links->criadoPor($criada['keyword'], $eu['login'])) {
            $criada = null;
        }

        $this->app->visao->render('encurtar', [
            'form'   => $form,
            'erro'   => $erro,
            'externo' => $externo,
            'criada' => $criada,
        ], $erro ? 422 : 200);
    }
}
