<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use App\Models\MemberTrail;
use RuntimeException;

/** Grava uma trilha de trilheiro (vinda do app ou de um arquivo GPX) para aprovação. */
final class TrailImporter
{
    public function __construct(private readonly App $app)
    {
    }

    public static function cleanTitle(string $title): string
    {
        $title = trim((string) preg_replace('/[\x00-\x1F\x7F]+|\s+/u', ' ', mb_scrub($title)));
        if (mb_strlen($title) < 3 || mb_strlen($title) > 120) {
            throw new RuntimeException('Dê um nome para a trilha (de 3 a 120 letras).');
        }
        return $title;
    }

    /** @param array<int, array<int, mixed>> $points */
    public function fromPoints(array $user, string $title, string $description, array $points, string $source, ?string $clientId = null): int
    {
        $title = self::cleanTitle($title);
        $r = $this->processor()->process($points);
        return $this->save($user, $title, $description, $r, $source, $clientId);
    }

    public function fromGpx(array $user, string $title, string $description, string $path, ?string $clientId = null): int
    {
        $track = (new Gpx())->parse($path);
        $title = self::cleanTitle($title !== '' ? $title : $track['name']);
        $r = $this->processor()->process($track['points']);
        // horários do arquivo (quando existirem) para data e duração
        $xml = (string) file_get_contents($path);
        $xml = (string) strstr($xml, '<trk');
        if ($xml !== '' && preg_match_all('#<time>\s*([0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9:.+Z-]{5,20})\s*</time>#', $xml, $m)) {
            $first = strtotime($m[1][0]);
            $last = strtotime($m[1][count($m[1]) - 1]);
            if ($first && $first < time() + 86400) {
                $r['started'] = $first;
                $r['duration_s'] = $last > $first ? min($last - $first, 86400 * 3) : null;
            }
        }
        return $this->save($user, $title, $description, $r, 'gpx', $clientId);
    }

    private function processor(): TrailProcessor
    {
        return new TrailProcessor((int) $this->app->config->get('trails.trim_meters', 200));
    }

    private function save(array $user, string $title, string $description, array $r, string $source, ?string $clientId): int
    {
        $trails = $this->app->model(MemberTrail::class);
        if ($clientId !== null && ($existing = $trails->findByClientId((int) $user['id'], $clientId))) {
            return (int) $existing['id']; // reenvio do app: não duplica
        }
        $id = $trails->create([
            'user_id' => (int) $user['id'],
            'title' => $title,
            'description' => mb_substr(trim($description), 0, 1000) ?: null,
            'source' => $source,
            'client_id' => $clientId,
            'recorded_at' => date('Y-m-d H:i:s', $r['started'] ?? time()),
            'duration_s' => $r['duration_s'],
            'moving_s' => $r['moving_s'],
            'km' => $r['km'],
            'elevation' => $r['elevation'],
            'track_json' => (string) json_encode($r['points']),
        ]);
        $admins = array_column($this->app->db->fetchAll("SELECT id FROM users WHERE role = 'admin' AND status = 'approved'"), 'id');
        if ($admins) {
            $this->app->notifier()->push('Trilha nova para aprovar', display_name($user) . ' enviou "' . $title . '"', '/admin/gravadas', array_map('intval', $admins));
        }
        return $id;
    }
}
