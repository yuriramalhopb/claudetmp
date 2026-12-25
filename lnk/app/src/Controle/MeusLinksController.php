<?php
declare(strict_types=1);

namespace Lnk\Controle;

final class MeusLinksController extends Controller
{
    public function lista(): void
    {
        $eu = $this->app->auth->usuario();
        $this->app->visao->render('meus', [
            'titulo' => 'Meus links',
            'pagina' => $this->app->links->criadasPor($eu['login'], $this->pagina()),
        ]);
    }
}
