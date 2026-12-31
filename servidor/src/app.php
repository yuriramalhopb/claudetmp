<?php
declare(strict_types=1);

// Modos que o administrador pode impor: [segundos, metros]. "app" deixa o que está no celular.
const MODOS = [
    'app' => null,
    'economico' => [60, 100],
    'normal' => [15, 20],
    'detalhado' => [5, 5],
];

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

/** Exige HTTPS, para esta página e para o login.php que a antecede. */
function exigir_https(): void
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    if (!$https && empty(config()['permitir_http'])) {
        erro(403, 'Use HTTPS.');
    }
}

/** Usuário e senha enviados nesta requisição (HTTP Basic), ou [null, null] se não houver. */
function credenciais_da_requisicao(): array
{
    $usuario = $_SERVER['PHP_AUTH_USER'] ?? null;
    $senha = $_SERVER['PHP_AUTH_PW'] ?? null;
    // Algumas hospedagens (PHP via CGI/FastCGI) só repassam o cabeçalho cru
    $cru = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if ($usuario === null && stripos($cru, 'Basic ') === 0) {
        [$usuario, $senha] = array_pad(explode(':', (string) base64_decode(substr($cru, 6)), 2), 2, '');
    }
    return [$usuario, $senha];
}

/** O administrador do config.php é sempre admin; os demais vêm da tabela usuarios, com a coluna admin. */
function validar_credenciais(?string $usuario, ?string $senha): ?array
{
    $c = config();
    if (strlen((string) $c['senha']) < 16) {
        erro(500, 'Defina em config.php uma senha com 16 caracteres ou mais.');
    }
    $login = strtolower((string) $usuario);
    if ($login === strtolower((string) $c['usuario'])) {
        return hash_equals((string) $c['senha'], (string) $senha) ? ['login' => $login, 'admin' => true] : null;
    }
    if ($usuario === null) {
        return null;
    }
    try {
        $q = banco()->prepare('SELECT senha_hash, admin FROM usuarios WHERE login = ? AND ativo = 1');
        $q->execute([$login]);
        $linha = $q->fetch();
    } catch (PDOException $e) {
        error_log('rastreador: ' . $e->getMessage());
        erro(500, 'Falha no banco.');
    }
    if (!$linha || !password_verify((string) $senha, $linha['senha_hash'])) {
        return null;
    }
    return ['login' => $login, 'admin' => (bool) $linha['admin']];
}

/** Exige HTTPS e usuário/senha (HTTP Basic) — usado pelo app, que não guarda sessão. */
function autenticar(): array
{
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    exigir_https();

    [$usuario, $senha] = credenciais_da_requisicao();
    $eu = validar_credenciais($usuario, $senha);
    if ($eu === null) {
        if ($usuario !== null) {
            sleep(1); // atrasa tentativas de adivinhação
        }
        header('WWW-Authenticate: Basic realm="Rastreador", charset="UTF-8"');
        erro(401, 'Não autorizado.');
    }
    return $eu;
}

/** Começa (ou retoma) a sessão do painel — um cookie comum, nada de HTTP Basic. */
function iniciar_sessao(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('rastreador_sessao');
    session_start();
}

/**
 * Exige sessão válida (painel no navegador e dentro do app). Sem sessão, manda para o login.
 * Revalida a cada chamada: se a pessoa for bloqueada ou excluída, perde o acesso na hora,
 * sem precisar esperar expirar nada.
 */
function autenticar_painel(): array
{
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    exigir_https();
    iniciar_sessao();

    $login = $_SESSION['login'] ?? null;
    if (!is_string($login)) {
        header('Location: login.php');
        exit;
    }
    $c = config();
    if ($login === strtolower((string) $c['usuario'])) {
        return ['login' => $login, 'admin' => true];
    }
    try {
        $q = banco()->prepare('SELECT ativo, admin FROM usuarios WHERE login = ?');
        $q->execute([$login]);
        $linha = $q->fetch();
    } catch (PDOException $e) {
        error_log('rastreador: ' . $e->getMessage());
        erro(500, 'Falha no banco.');
    }
    if (!$linha || !$linha['ativo']) {
        $_SESSION = [];
        session_destroy();
        header('Location: login.php');
        exit;
    }
    return ['login' => $login, 'admin' => (bool) $linha['admin']];
}

function modo_de(string $login): string
{
    $q = banco()->prepare('SELECT modo FROM ajustes WHERE login = ?');
    $q->execute([$login]);
    $m = $q->fetchColumn();
    return is_string($m) && array_key_exists($m, MODOS) ? $m : 'app';
}

function ultimo_ponto(string $login): ?array
{
    $q = banco()->prepare('SELECT lat, lon, ts, bateria FROM posicoes
        WHERE dispositivo = ? AND (precisao_m IS NULL OR precisao_m <= 500) ORDER BY ts DESC LIMIT 1');
    $q->execute([$login]);
    $p = $q->fetch();
    return $p ? ['lat' => (float) $p['lat'], 'lon' => (float) $p['lon'], 'ts' => (int) $p['ts'],
        'bateria' => $p['bateria'] === null ? null : (int) $p['bateria']] : null;
}

/** Todas as pessoas, com o administrador do config.php primeiro: login => nome. */
function pessoas(): array
{
    $admin = strtolower((string) config()['usuario']);
    return [$admin => $admin . ' (administrador)']
        + banco()->query('SELECT login, nome FROM usuarios ORDER BY nome')->fetchAll(PDO::FETCH_KEY_PAIR);
}

/** Pessoas cadastradas no banco, com nome, se está ativa e se é administradora. */
function usuarios_cadastrados(): array
{
    return banco()->query('SELECT login, nome, ativo, admin FROM usuarios ORDER BY nome')->fetchAll();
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
        // Em posicoes, a coluna dispositivo guarda o login de quem enviou o ponto
        $pdo->exec('CREATE TABLE IF NOT EXISTS usuarios (
            login      VARCHAR(32) NOT NULL PRIMARY KEY,
            nome       VARCHAR(80) NOT NULL,
            senha_hash VARCHAR(255) NOT NULL,
            ativo      INTEGER NOT NULL DEFAULT 1,
            admin      INTEGER NOT NULL DEFAULT 0
        )');
        // Migração: bancos de versões anteriores não tinham a coluna admin
        try {
            $pdo->exec('ALTER TABLE usuarios ADD COLUMN admin INTEGER NOT NULL DEFAULT 0');
        } catch (PDOException $e) {
            // já existe — ignora
        }
        $pdo->exec('CREATE TABLE IF NOT EXISTS ajustes (
            login VARCHAR(32) NOT NULL PRIMARY KEY,
            modo  VARCHAR(16) NOT NULL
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
function interpretar(mixed $m, string $login): ?array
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

    return [
        'dispositivo' => $login,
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
