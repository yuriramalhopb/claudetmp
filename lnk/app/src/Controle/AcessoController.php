<?php
declare(strict_types=1);

namespace Lnk\Controle;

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
        $this->app->auditoria->registrar('exportacao_csv', $filtro['k'] ?: null, array_filter($filtro));

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="acessos-' . date('Ymd-His') . '.csv"');
        $saida = fopen('php://output', 'w');
        fwrite($saida, "\xEF\xBB\xBF");
        $this->linha($saida, ['data_hora', 'shorturl', 'ip_address', 'ip_conexao', 'x_forwarded_for', 'referrer', 'user_agent']);
        foreach ($this->app->acessos->exportar($filtro) as $r) {
            $this->linha($saida, [
                $r['click_time'], $r['shorturl'], $r['ip_address'], $r['ip_conexao'],
                $r['cadeia_proxy'], $r['referrer'], $r['user_agent'],
            ]);
        }
    }

    private function filtro(): array
    {
        $req = $this->app->req;
        return ['k' => $req->get('k'), 'ip' => $req->get('ip'), 'de' => $req->data('de'), 'ate' => $req->data('ate')];
    }

    /** Planilhas executam células que começam com = + - @; o apóstrofo impede. */
    private function linha($saida, array $campos): void
    {
        $seguros = array_map(function ($v) {
            $v = (string) $v;
            return $v !== '' && strpbrk($v[0], "=+-@\t\r") !== false ? "'$v" : $v;
        }, $campos);
        fputcsv($saida, $seguros, ';', '"', '');
    }
}
