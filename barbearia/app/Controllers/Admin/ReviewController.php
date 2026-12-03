<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\DB;

final class ReviewController extends AdminController
{
    public function index(): string
    {
        return $this->view('admin/reviews', [
            'title' => 'Avaliações',
            'nav' => 'avaliacoes',
            'rows' => DB::all(
                'SELECT r.*, c.name AS cname, b.name AS bname FROM reviews r JOIN customers c ON c.id = r.customer_id JOIN barbers b ON b.id = r.barber_id
                 ORDER BY r.published ASC, r.created_at DESC LIMIT 200'
            ),
            'summary' => DB::all('SELECT b.name, ROUND(AVG(r.rating),1) AS avg, COUNT(*) AS total FROM reviews r JOIN barbers b ON b.id = r.barber_id GROUP BY b.id, b.name ORDER BY avg DESC'),
        ]);
    }

    public function toggle(int $id): never
    {
        DB::run('UPDATE reviews SET published = 1 - published WHERE id = ?', [$id]);
        $this->back('/admin/avaliacoes');
    }
}
