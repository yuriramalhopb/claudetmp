<?php
declare(strict_types=1);

namespace Lnk\Controle;

use Lnk\Nucleo\{App, ErroValidacao};

abstract class Controller
{
    public function __construct(protected App $app) {}

    protected function ir(string $rota = '', array $params = []): void
    {
        $this->app->visao->ir($this->app->config->url($rota, $params));
    }

    protected function pagina(): int
    {
        return max(1, (int) $this->app->req->get('p'));
    }

    /** Executa a ação, transforma erro de validação em aviso na tela. */
    protected function tentar(callable $acao): void
    {
        try {
            $acao();
        } catch (ErroValidacao $ex) {
            $this->app->sessao->aviso($ex->getMessage(), 'erro');
        }
    }
}
