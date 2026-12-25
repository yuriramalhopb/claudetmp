<?php
declare(strict_types=1);

namespace Lnk\Controle;

final class PainelController extends Controller
{
    public function indice(): void
    {
        $this->app->auth->exigirAdmin();
        $dias = $this->app->acessos->porDia();
        $this->app->visao->render('painel', [
            'titulo'    => 'Painel',
            'dias'      => $dias,
            'comparado' => $this->app->acessos->comparativo(),
            'perfil'    => $this->app->perfil->montar(array_key_first($dias) . ' 00:00:00', date('Y-m-d 23:59:59')),
            'totais'    => $this->app->links->totais(),
            'restritas' => $this->app->regras->contagem(),
            'topGeral'  => $this->app->links->maisAcessadas(),
            'top30'     => $this->app->acessos->maisAcessadasDesde(array_key_first($dias) . ' 00:00:00'),
        ]);
    }
}
