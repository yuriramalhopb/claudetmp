<?php
declare(strict_types=1);

namespace Lnk\Controle;

final class AuditoriaController extends Controller
{
    public function lista(): void
    {
        $this->app->auth->exigirAdmin();
        $req = $this->app->req;
        $filtro = [
            'acao' => $req->get('acao'), 'usuario' => $req->get('usuario'), 'k' => $req->get('k'),
            'ip' => $req->get('ip'), 'de' => $req->data('de'), 'ate' => $req->data('ate'),
        ];
        $this->app->visao->render('auditoria', [
            'titulo' => 'Auditoria',
            'filtro' => $filtro,
            'pagina' => $this->app->auditoria->buscar($filtro, $this->pagina()),
        ]);
    }
}
