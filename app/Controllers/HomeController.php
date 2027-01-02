<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\Event;
use App\Models\InstagramPost;
use App\Models\Photo;
use App\Models\Setting;
use App\Models\Stats;
use App\Models\User;
use App\Services\Hero;

final class HomeController extends Controller
{
    public function index(Request $request): Response
    {
        $this->app->instagram()->syncIfDue();
        $events = $this->app->model(Event::class);
        $users = $this->app->model(User::class);

        $posts = $this->app->model(InstagramPost::class)->visible(6);
        $upcoming = $events->upcoming('', '', '', 10);
        $stats = $this->app->model(Stats::class);
        $podium = $stats->ranking($stats->latestYear(), 3);
        $podiumYear = (int) date('Y');
        if ($podium === []) {
            $podium = $stats->ranking(null, 3);
            $podiumYear = null;
        }

        return $this->view('home/index', [
            'title' => 'Início',
            'jsonLd' => [
                '@context' => 'https://schema.org',
                '@type' => 'SportsOrganization',
                'name' => $this->app->config->get('app.name'),
                'url' => $this->app->config->get('app.url'),
                'logo' => $this->app->config->get('app.url') . '/assets/icons/icon-512.png',
                'sport' => 'Trilha de moto (off-road)',
                'sameAs' => ['https://www.instagram.com/' . $this->app->config->get('instagram.username') . '/'],
            ],
            'next' => $upcoming[0] ?? null,
            'ticker' => $upcoming,
            'events' => array_slice($upcoming, 0, 3),
            'photos' => $this->app->model(Photo::class)->latest(8),
            'heroImage' => (new Hero($this->app->model(Setting::class), $this->app->model(Photo::class)))->imageUrl(),
            'podium' => $podium,
            'podiumYear' => $podiumYear,
            'posts' => $posts,
            'instagramEmbed' => in_array(null, array_column($posts, 'local_file'), true),
            'stats' => [
                'members' => $users->count("status = 'approved'"),
                'events' => $events->count("status = 'approved' AND is_own = 1"),
                'photos' => $this->app->model(Photo::class)->count("status = 'approved'"),
                'km' => $events->ownPastKm(),
            ],
            'newMembers' => $users->latestApproved(10),
        ]);
    }

    public function install(Request $request): Response
    {
        $apk = (string) $this->app->config->get('android.apk_url', '');
        $play = (string) $this->app->config->get('android.play_url', '');
        return $this->view('pages/install', [
            'title' => 'Instalar o app',
            'apkUrl' => preg_match('#^https://#', $apk) ? $apk : '',
            'playUrl' => preg_match('#^https://play\.google\.com/#', $play) ? $play : '',
        ]);
    }

    public function privacy(Request $request): Response
    {
        return $this->view('pages/privacy', ['title' => 'Política de privacidade']);
    }
}
