<?php
declare(strict_types=1);

namespace Lnk\Controle;

use Lnk\Nucleo\ErroHttp;

final class UrlController extends Controller
{
    public function lista(): void
    {
        $this->app->auth->exigirAdmin();
        $req = $this->app->req;
        $busca = $req->get('busca');
        $status = $req->get('status');
        $ordem = $req->get('ordem') === 'acessos' ? 'acessos' : 'recentes';

        $this->app->visao->render('urls', [
            'titulo' => 'URLs',
            'busca'  => $busca,
            'status' => $status,
            'ordem'  => $ordem,
            'pagina' => $this->app->links->listar($busca, $status, $ordem, $this->pagina()),
        ]);
    }

    public function detalhe(): void
    {
        $this->app->auth->exigirAdmin();
        $link = $this->app->links->buscar($this->app->req->get('k'))
            ?? throw new ErroHttp(404, 'Não encontrada', 'Essa URL curta não existe.');
        $k = $link['keyword'];

        if ($this->app->req->ehPost()) {
            $this->tentar(fn () => $this->acao($k));
            $this->ir('_/url', ['k' => $k]);
            return;
        }

        $this->app->visao->render('url', [
            'titulo'  => '/' . $k,
            'link'    => $link,
            'vigente' => $this->app->regras->vigente($k),
            'regras'  => $this->app->regras->historico($k),
            'resumo'  => $this->app->acessos->resumo($k),
            'porIp'   => $this->app->acessos->porIp($k),
            'dias'    => $this->app->acessos->porDia($k),
            'pagina'  => $this->app->acessos->buscar(['k' => $k], $this->pagina()),
        ]);
    }

    private function acao(string $k): void
    {
        $req = $this->app->req;
        $regras = $this->app->regras;
        $aviso = $this->app->sessao->aviso(...);

        switch ($req->post('acao')) {
            case 'bloquear':
                $regras->bloquear($k, $req->post('motivo'));
                $aviso('URL bloqueada.');
                break;
            case 'inativar':
                $agendada = $regras->inativar($k, $req->post('de'), $req->post('dias'), $req->post('motivo'));
                $aviso($agendada ? 'Inativação agendada.' : 'URL inativada.');
                break;
            case 'encerrar':
                $regras->encerrar((int) $req->post('regra'), $k);
                $aviso('Regra encerrada.');
                break;
        }
    }
}
