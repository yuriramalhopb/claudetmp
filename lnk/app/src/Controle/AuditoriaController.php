<?php
declare(strict_types=1);

namespace Lnk\Controle;

use Lnk\Nucleo\Csv;

final class AuditoriaController extends Controller
{
    public function lista(): void
    {
        $this->app->auth->exigirAdmin();
        $filtro = $this->filtro();
        $this->app->visao->render('auditoria', [
            'titulo' => 'Auditoria',
            'filtro' => $filtro,
            'pagina' => $this->app->auditoria->buscar($filtro, $this->pagina()),
        ]);
    }

    public function csv(): void
    {
        $this->app->auth->exigirAdmin();
        $filtro = $this->filtro();
        $this->app->auditoria->registrar('exportacao_csv', $filtro['k'] ?: null, ['o que' => 'auditoria'] + array_filter($filtro));

        $colunas = ['id', 'data_hora', 'usuario', 'acao', 'keyword', 'ip', 'ip_conexao', 'cadeia_proxy', 'user_agent', 'detalhes', 'selo'];
        Csv::enviar('auditoria', $colunas, (function () use ($filtro, $colunas) {
            foreach ($this->app->auditoria->exportar($filtro) as $r) {
                yield array_map(fn ($c) => $r[$c], $colunas);
            }
        })());
    }

    public function integridade(): void
    {
        $this->app->auth->exigirAdmin();
        if ($this->app->req->ehPost()) {
            set_time_limit(0);
            $r = $this->app->auditoria->verificarIntegridade();
            $this->app->sessao->aviso(
                $r['problema'] ?? sprintf(
                    'Auditoria íntegra. Registros conferidos: %s%s.',
                    number_format($r['conferidos'], 0, ',', '.'),
                    $r['sem_selo'] ? " ({$r['sem_selo']} antigos sem selo)" : ''
                ),
                $r['problema'] ? 'erro' : 'ok'
            );
        }
        $this->ir('_/auditoria');
    }

    private function filtro(): array
    {
        $req = $this->app->req;
        return [
            'acao' => $req->get('acao'), 'usuario' => $req->get('usuario'), 'k' => $req->get('k'),
            'ip' => $req->get('ip'), 'de' => $req->data('de'), 'ate' => $req->data('ate'),
        ];
    }
}
