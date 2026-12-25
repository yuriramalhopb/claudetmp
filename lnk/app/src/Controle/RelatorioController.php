<?php
declare(strict_types=1);

namespace Lnk\Controle;

use Lnk\Nucleo\Csv;
use Lnk\Relatorio\Relatorios;
use DateTimeImmutable;

final class RelatorioController extends Controller
{
    private const MAX_ANOS = 5;

    public function tela(): void
    {
        $this->app->auth->exigirAdmin();
        [$de, $ate] = $this->periodo();
        $this->app->visao->render('relatorio', [
            'titulo' => 'Relatório',
            'de'     => $de,
            'ate'    => $ate,
            'resumo' => $this->app->relatorios->resumo($de, $ate),
            'serie'  => $this->app->relatorios->serie($de, $ate),
            'mensal' => Relatorios::porMes($de, $ate),
            'urls'   => $this->app->relatorios->porUrl($de, $ate, 50),
            'perfil' => $this->app->perfil->montar($de->format('Y-m-d 00:00:00'), $ate->format('Y-m-d 23:59:59')),
            'acoes'  => $this->app->auditoria->contarPorAcao($de->format('Y-m-d 00:00:00'), $ate->format('Y-m-d 23:59:59')),
        ]);
    }

    public function csv(): void
    {
        $this->app->auth->exigirAdmin();
        [$de, $ate] = $this->periodo();
        $this->app->auditoria->registrar(
            'exportacao_csv',
            null,
            ['o que' => 'relatorio', 'de' => $de->format('Y-m-d'), 'ate' => $ate->format('Y-m-d')]
        );
        Csv::enviar('relatorio', ['shorturl', 'url', 'titulo', 'acessos', 'ips_diferentes'], (function () use ($de, $ate) {
            foreach ($this->app->relatorios->porUrl($de, $ate) as $r) {
                yield [$r['keyword'], $r['url'], $r['title'], $r['acessos'], $r['ips']];
            }
        })());
    }

    /** @return array{DateTimeImmutable, DateTimeImmutable} padrão: últimos 30 dias */
    private function periodo(): array
    {
        $ler = fn (string $v, string $padrao) =>
            DateTimeImmutable::createFromFormat('!Y-m-d', $v) ?: new DateTimeImmutable($padrao);
        $de = $ler($this->app->req->data('de'), 'today -29 days');
        $ate = $ler($this->app->req->data('ate'), 'today');
        if ($de > $ate) {
            [$de, $ate] = [$ate, $de];
        }
        $limite = $ate->modify('-' . self::MAX_ANOS . ' years');
        return [max($de, $limite), $ate];
    }
}
