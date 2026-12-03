<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

final class Catalog
{
    /**
     * Preço e duração de um conjunto de serviços, para um profissional (ou o padrão do serviço).
     * Retorna null se algum serviço não existe/está inativo/o profissional não executa.
     *
     * @return array{items: array<int,array>, duration: int, price: float}|null
     */
    public static function quote(array $serviceIds, ?int $barberId, bool $onlineOnly = false): ?array
    {
        $ids = array_values(array_unique(array_map('intval', $serviceIds)));
        if (!$ids) {
            return null;
        }
        $online = $onlineOnly ? 'AND s.online = 1 ' : '';
        if ($barberId) {
            $rows = DB::all(
                'SELECT s.id, s.name, COALESCE(bs.price, s.price) AS price, COALESCE(bs.duration_min, s.duration_min) AS duration_min
                 FROM services s JOIN barber_services bs ON bs.service_id = s.id AND bs.barber_id = ?
                 WHERE s.active = 1 ' . $online . 'AND s.id IN (' . DB::in($ids) . ')',
                [$barberId, ...$ids]
            );
        } else {
            $rows = DB::all(
                'SELECT s.id, s.name, s.price, s.duration_min FROM services s
                 WHERE s.active = 1 ' . $online . 'AND s.id IN (' . DB::in($ids) . ')',
                $ids
            );
        }
        if (count($rows) !== count($ids)) {
            return null;
        }
        $byId = [];
        foreach ($rows as $r) {
            $byId[(int)$r['id']] = $r;
        }
        $items = [];
        $duration = 0;
        $price = 0.0;
        foreach ($ids as $id) {
            $r = $byId[$id];
            $r['price'] = (float)$r['price'];
            $r['duration_min'] = (int)$r['duration_min'];
            $duration += $r['duration_min'];
            $price += $r['price'];
            $items[] = $r;
        }
        return ['items' => $items, 'duration' => $duration, 'price' => round($price, 2)];
    }

    /** Serviços públicos agrupados por categoria. */
    public static function publicServices(): array
    {
        $out = [];
        foreach (DB::all('SELECT * FROM services WHERE active = 1 AND online = 1 ORDER BY category, sort_order, name') as $s) {
            $out[$s['category']][] = $s;
        }
        return $out;
    }

    public static function barbers(bool $onlineOnly = true): array
    {
        return DB::all(
            'SELECT b.*, (SELECT ROUND(AVG(r.rating),1) FROM reviews r WHERE r.barber_id = b.id AND r.published = 1) AS rating,
                    (SELECT COUNT(*) FROM reviews r WHERE r.barber_id = b.id AND r.published = 1) AS reviews_count
             FROM barbers b WHERE b.active = 1' . ($onlineOnly ? ' AND b.accepts_online = 1' : '') . ' ORDER BY b.sort_order, b.name'
        );
    }
}
