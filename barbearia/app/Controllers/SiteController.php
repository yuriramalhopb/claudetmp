<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\HttpException;
use App\Services\Catalog;
use App\Services\Scheduler;

final class SiteController extends Controller
{
    public function home(): string
    {
        $reviews = DB::all(
            'SELECT r.rating, r.comment, r.created_at, c.name AS cname, b.name AS bname
             FROM reviews r JOIN customers c ON c.id = r.customer_id JOIN barbers b ON b.id = r.barber_id
             WHERE r.published = 1 AND r.comment IS NOT NULL AND r.comment <> \'\' AND r.rating >= 4
             ORDER BY r.created_at DESC LIMIT 6'
        );
        $stats = DB::one('SELECT ROUND(AVG(rating),1) AS avg, COUNT(*) AS total FROM reviews WHERE published = 1');
        return $this->view('site/home', [
            'title' => (string)setting('shop_name'),
            'services' => Catalog::publicServices(),
            'barbers' => Catalog::barbers(),
            'gallery' => DB::all('SELECT * FROM gallery ORDER BY sort_order, id DESC LIMIT 12'),
            'reviews' => $reviews,
            'stats' => $stats,
        ]);
    }

    public function privacy(): string
    {
        return $this->view('site/privacy', ['title' => 'Privacidade']);
    }

    /** Usado pelo app Android para validar o endereço do servidor. */
    public function ping(): never
    {
        $this->json(['app' => 'barbearia', 'name' => (string)setting('shop_name'), 'version' => 1]);
    }

    /** Para quem não tem cron no servidor: um serviço externo chama esta URL a cada minuto. */
    public function cron(string $token): never
    {
        $real = (string)env('CRON_TOKEN', '');
        if ($real === '' || !hash_equals($real, $token)) {
            throw new HttpException(404);
        }
        $this->json(['ok' => true] + Scheduler::run());
    }
}
