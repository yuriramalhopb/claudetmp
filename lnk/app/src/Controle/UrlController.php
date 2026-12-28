<?php
declare(strict_types=1);

namespace Lnk\Controle;

use Lnk\Nucleo\{DominioExterno, ErroHttp};

final class UrlController extends Controller
{
    public function lista(): void
    {
        $this->app->auth->exigirAdmin();
        $req = $this->app->req;
        $busca = $req->get('busca');
        $status = $req->get('status');
        $ordem = $req->get('ordem') === 'acessos' ? 'acessos' : 'recentes';
        $criador = $req->get('criador');

        $this->app->visao->render('urls', [
            'titulo' => 'URLs',
            'busca'  => $busca,
            'status' => $status,
            'ordem'  => $ordem,
            'criador' => $criador,
            'pagina' => $this->app->links->listar($busca, $status, $ordem, $this->pagina(), $criador),
        ]);
    }

    public function detalhe(): void
    {
        $this->app->auth->exigirAdmin();
        $link = $this->app->links->buscar($this->app->req->get('k'))
            ?? throw new ErroHttp(404, 'Não encontrada', 'Essa URL curta não existe.');
        $k = $link['keyword'];

        if ($this->app->req->ehPost()) {
            $this->tentar(fn () => $this->acao($link));
            $this->ir('_/url', ['k' => $k]);
            return;
        }

        $dias = $this->app->acessos->porDia($k);
        $this->app->visao->render('url', [
            'perfil'  => $this->app->perfil->montar(array_key_first($dias) . ' 00:00:00', date('Y-m-d 23:59:59'), $k),
            'titulo'  => '/' . $k,
            'link'    => $link,
            'autoria' => $this->app->links->autoria($k),
            'historico' => $this->app->auditoria->buscar(['k' => $k], 1),
            'vigente' => $this->app->regras->vigente($k),
            'regras'  => $this->app->regras->historico($k),
            'resumo'  => $this->app->acessos->resumo($k),
            'robos'   => $this->app->acessos->robosDaUrl($k),
            'destino' => $this->destinoPendente($k),
            'porIp'   => $this->app->acessos->porIp($k),
            'dias'    => $dias,
            'pagina'  => $this->app->acessos->buscar(['k' => $k], $this->pagina()),
        ]);
    }

    /** Destino digitado que ficou aguardando a confirmação de "site de fora". */
    private function destinoPendente(string $k): ?string
    {
        $pendente = $this->app->sessao->get('destino_pendente');
        $this->app->sessao->definir('destino_pendente', null);
        return $pendente && $pendente['k'] === $k ? $pendente['url'] : null;
    }

    private function acao(array $link): void
    {
        $k = $link['keyword'];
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
            case 'editar':
                try {
                    $this->app->servicoLink->editar($link, $req->post('url'), $req->post('titulo'), $req->post('confirmar') === '1');
                } catch (DominioExterno $ex) {
                    $this->app->sessao->definir('destino_pendente', ['k' => $k, 'url' => $req->post('url')]);
                    throw $ex;
                }
                $aviso('Link alterado.');
                break;
            case 'excluir':
                $regras->excluir($k);
                $aviso('Link excluído. Para voltar atrás, use Restaurar no histórico.');
                break;
            case 'encerrar':
                $regras->encerrar((int) $req->post('regra'), $k);
                $aviso('Regra encerrada.');
                break;
        }
    }
}
