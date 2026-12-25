<?php
declare(strict_types=1);

namespace Lnk\Controle;

use Lnk\Nucleo\Csv;

final class AcessoController extends Controller
{
    public function lista(): void
    {
        $this->app->auth->exigirAdmin();
        $filtro = $this->filtro();
        $this->app->visao->render('acessos', [
            'titulo' => 'Registros de acesso',
            'filtro' => $filtro,
            'pagina' => $this->app->acessos->buscar($filtro, $this->pagina()),
        ]);
    }

    public function csv(): void
    {
        $this->app->auth->exigirAdmin();
        $filtro = $this->filtro();
        $this->app->auditoria->registrar('exportacao_csv', $filtro['k'] ?: null, ['o que' => 'acessos'] + array_filter($filtro));

        Csv::enviar(
            $filtro['tipo'] === 'robos' ? 'robos' : 'acessos',
            ['data_hora', 'shorturl', 'ip_address', 'ip_conexao', 'x_forwarded_for', 'referrer', 'user_agent'],
            (function () use ($filtro) {
                foreach ($this->app->acessos->exportar($filtro) as $r) {
                    yield [
                        $r['click_time'], $r['shorturl'], $r['ip_address'], $r['ip_conexao'],
                        $r['cadeia_proxy'], $r['referrer'], $r['user_agent'],
                    ];
                }
            })()
        );
    }

    private function filtro(): array
    {
        $req = $this->app->req;
        return [
            'tipo' => $req->get('tipo') === 'robos' ? 'robos' : '',
            'k' => $req->get('k'), 'ip' => $req->get('ip'), 'de' => $req->data('de'), 'ate' => $req->data('ate'),
        ];
    }
}
