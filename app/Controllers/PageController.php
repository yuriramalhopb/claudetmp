<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\Event;
use App\Models\MemberTrail;
use App\Services\Gpx;
use App\Models\InstagramPost;
use App\Models\Photo;
use App\Models\Stats;
use App\Models\User;

/** Páginas institucionais: história da turma, guia, mapa das trilhas e telão. */
final class PageController extends Controller
{
    public function about(Request $request): Response
    {
        $events = $this->app->model(Event::class);
        $users = $this->app->model(User::class);
        return $this->view('pages/about', [
            'title' => 'Nossa história',
            'stats' => [
                'members' => $users->count("status = 'approved'"),
                'events' => $events->count("status = 'approved' AND is_own = 1"),
                'km' => $events->ownPastKm(),
                'photos' => $this->app->model(Photo::class)->count("status = 'approved'"),
            ],
            'history' => $events->past('ducks', '', '', 12),
            'organizers' => $this->db->fetchAll(
                "SELECT id, name, nickname, photo, bike_model FROM users WHERE status = 'approved' AND role = 'admin' ORDER BY name LIMIT 12"
            ),
        ]);
    }

    public function guide(Request $request): Response
    {
        return $this->view('pages/guide', [
            'title' => 'Guia do trilheiro',
            'metaDescription' => 'O que levar na trilha de moto, níveis de dificuldade, regras da turma e dúvidas frequentes.',
        ]);
    }

    public function map(Request $request): Response
    {
        $trails = $this->app->model(Event::class)->withTracks();
        $data = [];
        foreach ($trails as $t) {
            $data[] = ['id' => (int) $t['id'], 'title' => $t['title'], 'points' => json_decode((string) $t['track_json'], true) ?: []];
        }
        // trilhas gravadas pelos trilheiros: o percurso só é entregue a trilheiros aprovados
        $recorded = $this->auth->isApproved() ? $this->app->model(MemberTrail::class)->published('', 100, 0) : [];
        foreach ($recorded as $t) {
            $points = json_decode((string) $t['track_json'], true) ?: [];
            $data[] = ['id' => (int) $t['id'], 'title' => $t['title'], 'kind' => 'galera', 'points' => Gpx::simplify($points, 250)];
        }
        return $this->view('pages/map', [
            'recorded' => $recorded,
            'title' => 'Mapa das trilhas',
            'trails' => $trails,
            'tracksJson' => (string) json_encode($data, JSON_UNESCAPED_UNICODE),
            'scripts' => ['vendor/leaflet/leaflet.js', 'js/map.js'],
            'styles' => ['vendor/leaflet/leaflet.css'],
        ]);
    }

    /** Tela cheia para TV/projetor no ponto de encontro. Só mostra dados já públicos. */
    public function telao(Request $request): Response
    {
        $events = $this->app->model(Event::class);
        $upcoming = $events->upcoming('', '', '', 5);
        return $this->view('pages/telao', [
            'title' => 'Telão',
            'noindex' => true,
            'next' => $upcoming[0] ?? null,
            'upcoming' => $upcoming,
            'photos' => $this->app->model(Photo::class)->latest(6),
            'posts' => array_values(array_filter($this->app->model(InstagramPost::class)->visible(6), fn ($p) => !empty($p['local_file']))),
            'ranking' => $this->app->model(Stats::class)->ranking(null, 5),
            'joinUrl' => $this->app->config->get('app.url') . '/cadastro',
        ], 200, null);
    }
}
