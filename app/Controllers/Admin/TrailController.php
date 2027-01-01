<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\MemberTrail;

/** Aprovação das trilhas gravadas pelos trilheiros. */
final class TrailController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->adminView('trails', ['title' => 'Trilhas gravadas', 'trails' => $this->app->model(MemberTrail::class)->adminList()]);
    }

    public function approve(Request $request): Response
    {
        $trails = $this->app->model(MemberTrail::class);
        $trail = $this->notFoundIfNull($trails->find($this->idParam($request)));
        if ($trails->approve((int) $trail['id'], (int) $this->auth->id())) {
            $this->app->audit('aprovar_trilha', '#' . $trail['id']);
            $this->app->notifier()->push('Sua trilha foi publicada!', $trail['title'], '/trilhas-gravadas/' . $trail['id'], [(int) $trail['user_id']]);
            $this->flash('success', 'Trilha publicada.');
        }
        return $this->redirect('/admin/gravadas');
    }

    public function destroy(Request $request): Response
    {
        $trails = $this->app->model(MemberTrail::class);
        $trail = $this->notFoundIfNull($trails->find($this->idParam($request)));
        $trails->delete((int) $trail['id']);
        $this->app->audit('excluir_trilha_gravada', '#' . $trail['id'] . ' ' . $trail['title']);
        $this->flash('success', 'Trilha excluída.');
        return $this->redirect('/admin/gravadas');
    }
}
