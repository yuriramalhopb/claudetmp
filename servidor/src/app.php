<?php
declare(strict_types=1);

function config(): array
{
    static $c = null;
    if ($c === null) {
        $arquivo = getenv('RASTREADOR_CONFIG') ?: __DIR__ . '/../config.php';
        if (!is_file($arquivo)) {
            erro(500, 'Falta o config.php (copie de config.example.php).');
        }
        $c = require $arquivo;
    }
    return $c;
}

function erro(int $codigo, string $mensagem): never
{
    http_response_code($codigo);
    header('Content-Type: text/plain; charset=utf-8');
    echo $mensagem;
    exit;
}

/** Exige HTTPS e usuário/senha (HTTP Basic, que o OwnTracks e o navegador falam). */
function autenticar(): void
{
    $c = config();
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    if (!$https && empty($c['permitir_http'])) {
        erro(403, 'Use HTTPS.');
    }
    if (strlen((string) $c['senha']) < 16) {
        erro(500, 'Defina em config.php uma senha com 16 caracteres ou mais.');
    }

    $usuario = $_SERVER['PHP_AUTH_USER'] ?? null;
    $senha = $_SERVER['PHP_AUTH_PW'] ?? null;
    // Algumas hospedagens (PHP via CGI/FastCGI) só repassam o cabeçalho cru
    $cru = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if ($usuario === null && stripos($cru, 'Basic ') === 0) {
        [$usuario, $senha] = array_pad(explode(':', (string) base64_decode(substr($cru, 6)), 2), 2, '');
    }

    $ok = hash_equals((string) $c['usuario'], (string) $usuario)
        & hash_equals((string) $c['senha'], (string) $senha);
    if (!$ok) {
        if ($usuario !== null) {
            sleep(1); // atrasa tentativas de adivinhação
        }
        header('WWW-Authenticate: Basic realm="Rastreador", charset="UTF-8"');
        erro(401, 'Não autorizado.');
    }
}

function banco(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = config();
        $pdo = new PDO($c['dsn'], $c['db_user'] ?? null, $c['db_pass'] ?? null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $pdo->exec('PRAGMA busy_timeout = 5000');
        }
        // A chave (dispositivo, ts) impede pontos repetidos quando o app reenvia
        $pdo->exec('CREATE TABLE IF NOT EXISTS posicoes (
            dispositivo VARCHAR(64) NOT NULL,
            ts          BIGINT NOT NULL,
            lat         DOUBLE PRECISION NOT NULL,
            lon         DOUBLE PRECISION NOT NULL,
            precisao_m  DOUBLE PRECISION NULL,
            velocidade  DOUBLE PRECISION NULL,
            bateria     INTEGER NULL,
            PRIMARY KEY (dispositivo, ts)
        )');
    }
    return $pdo;
}

function gravar(array $p): void
{
    $pdo = banco();
    $conflito = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
        ? 'ON DUPLICATE KEY UPDATE ts = ts'
        : 'ON CONFLICT (dispositivo, ts) DO NOTHING';
    $pdo->prepare("INSERT INTO posicoes (dispositivo, ts, lat, lon, precisao_m, velocidade, bateria)
                   VALUES (?, ?, ?, ?, ?, ?, ?) $conflito")->execute(array_values($p));
}

/** Converte a mensagem do OwnTracks em linha do banco, ou null se não for um ponto válido. */
function interpretar(mixed $m, string $dispositivo): ?array
{
    if (!is_array($m) || ($m['_type'] ?? '') !== 'location') {
        return null;
    }
    foreach (['lat', 'lon', 'tst'] as $campo) {
        if (!isset($m[$campo]) || !is_numeric($m[$campo])) {
            return null;
        }
    }
    $lat = (float) $m['lat'];
    $lon = (float) $m['lon'];
    $ts = (int) $m['tst'];
    if (abs($lat) > 90 || abs($lon) > 180 || $ts < 946684800 || $ts > time() + 86400) {
        return null;
    }
    $num = static fn (string $k): ?float => isset($m[$k]) && is_numeric($m[$k]) ? (float) $m[$k] : null;
    $bat = $num('batt');
    $dispositivo = substr((string) preg_replace('/[^A-Za-z0-9_.-]/', '', $dispositivo), 0, 64);

    return [
        'dispositivo' => $dispositivo !== '' ? $dispositivo : 'celular',
        'ts' => $ts,
        'lat' => $lat,
        'lon' => $lon,
        'precisao_m' => $num('acc'),
        'velocidade' => $num('vel'),
        'bateria' => $bat === null ? null : (int) $bat,
    ];
}

/** Início e fim (epoch) de um dia no fuso configurado. */
function limites_do_dia(string $dia, string $fuso): ?array
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $dia, new DateTimeZone($fuso));
    if (!$d || $d->format('Y-m-d') !== $dia) {
        return null;
    }
    return [$d->getTimestamp(), $d->modify('+1 day')->getTimestamp()];
}

function pontos_do_dia(int $inicio, int $fim, ?string $dispositivo): array
{
    $q = banco()->prepare('SELECT * FROM posicoes WHERE dispositivo = ? AND ts >= ? AND ts < ? ORDER BY ts');
    $q->execute([$dispositivo, $inicio, $fim]);
    return $q->fetchAll();
}

function dispositivos(): array
{
    return banco()->query('SELECT dispositivo FROM posicoes GROUP BY dispositivo ORDER BY MAX(ts) DESC')
        ->fetchAll(PDO::FETCH_COLUMN);
}
