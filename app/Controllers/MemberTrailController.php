<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Models\MemberTrail;
use App\Services\Gpx;
use App\Services\TrailImporter;

/**
 * "Trilhas da galera". A lista é pública; o mapa e o arquivo GPX só para
 * trilheiros aprovados (o percurso pode passar por propriedades particulares).
 */
final class MemberTrailController extends Controller
{
    private const PER_PAGE = 18;

    public function index(Request $request): Response
    {
        $trails = $this->app->model(MemberTrail::class);
        $search = mb_substr($request->query('q'), 0, 60);
        $pages = max(1, (int) ceil($trails->countPublished($search) / self::PER_PAGE));
        $page = min(max(1, $request->int('pagina', 1)), $pages);
        return $this->view('trails/index', [
            'title' => 'Trilhas da galera',
            'metaDescription' => 'Trilhas de moto gravadas por GPS pelos trilheiros da turma.',
            'trails' => $trails->published($search, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'search' => $search,
            'page' => $page,
            'pages' => $pages,
        ]);
    }

    public function show(Request $request): Response
    {
        $trail = $this->visible($request);
        $canMap = $this->auth->isApproved();
        $points = $canMap ? (json_decode((string) $trail['track_json'], true) ?: []) : [];
        return $this->view('trails/show', [
            'title' => $trail['title'],
            'trail' => $trail,
            'points' => $points,
            'canMap' => $canMap,
            'canDelete' => $this->auth->isAdmin() || $this->auth->id() === (int) $trail['user_id'],
            'noindex' => $trail['status'] !== 'approved',
            'scripts' => $canMap ? ['vendor/leaflet/leaflet.js', 'js/map.js'] : [],
            'styles' => $canMap ? ['vendor/leaflet/leaflet.css'] : [],
        ]);
    }

    public function gpx(Request $request): Response
    {
        $trail = $this->visible($request);
        $xml = Gpx::build(json_decode((string) $trail['track_json'], true) ?: [], $trail['title']);
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower((string) iconv('UTF-8', 'ASCII//TRANSLIT', $trail['title']))), '-');
        return Response::download($xml, ($slug ?: 'trilha') . '.gpx', 'application/gpx+xml');
    }

    public function uploadForm(Request $request): Response
    {
        return $this->view('trails/upload', [
            'title' => 'Enviar trilha',
            'appUrl' => (string) $this->app->config->get('android.gps_apk_url', ''),
        ]);
    }

    public function upload(Request $request): Response
    {
        $data = $request->only(['title', 'description']);
        $file = $request->file('gpx');
        if ($file && in_array((int) $file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            $limit = str_replace(['M', 'K'], [' MB', ' KB'], (string) ini_get('upload_max_filesize'));
            return $this->failWith(['gpx' => ["O arquivo passa do limite de envio deste servidor ({$limit}). Avise a organização."]], $data, '/trilhas-gravadas/enviar');
        }
        if (!$file || (int) $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            return $this->failWith(['gpx' => ['Escolha o arquivo GPX da trilha.']], $data, '/trilhas-gravadas/enviar');
        }
        $this->throttle('trail-upload', 20, 3600);
        try {
            $id = (new TrailImporter($this->app))->fromGpx($this->auth->user(), $data['title'], $data['description'], (string) $file['tmp_name']);
        } catch (\RuntimeException $e) {
            return $this->failWith(['gpx' => [$e->getMessage()]], $data, '/trilhas-gravadas/enviar');
        }
        $this->flash('success', 'Trilha enviada! Ela aparece para a turma depois da aprovação.');
        return $this->redirect('/trilhas-gravadas/' . $id);
    }

    public function destroy(Request $request): Response
    {
        $trail = $this->visible($request);
        if (!$this->auth->isAdmin() && $this->auth->id() !== (int) $trail['user_id']) {
            throw new HttpException(403);
        }
        $this->app->model(MemberTrail::class)->delete((int) $trail['id']);
        $this->app->audit('excluir_trilha_gravada', '#' . $trail['id'] . ' ' . $trail['title']);
        $this->flash('success', 'Trilha excluída.');
        return $this->redirect('/trilhas-gravadas');
    }

    /** Publicada: todos veem. Pendente: só quem enviou e os administradores. */
    private function visible(Request $request): array
    {
        $trail = $this->app->model(MemberTrail::class)->findWithAuthor($this->idParam($request));
        if ($trail === null || ($trail['status'] !== 'approved' && !$this->auth->isAdmin() && $this->auth->id() !== (int) $trail['user_id'])) {
            throw new HttpException(404);
        }
        return $trail;
    }
}
