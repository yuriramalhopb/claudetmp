<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Services\StaffEvent;

/** Endpoints usados pelo app Android (autenticados pelo cookie de sessão do WebView). */
final class ApiController extends Controller
{
    /** GET /api/app/poll?since=N — since=-1 só devolve o último id (para não notificar o histórico). */
    public function poll(): never
    {
        $since = $this->req->int('since', -1);
        $last = StaffEvent::lastId();
        if ($since < 0) {
            $this->json(['last_id' => $last, 'items' => []]);
        }
        $items = StaffEvent::since($since, Auth::barberId());
        $this->json([
            'last_id' => $items ? (int)end($items)['id'] : max($since, 0),
            'items' => array_map(static fn($e) => [
                'id' => (int)$e['id'],
                'title' => $e['title'],
                'text' => (string)$e['body'],
                'url' => $e['url'] ? url($e['url']) : url('/admin'),
            ], $items),
        ]);
    }
}
