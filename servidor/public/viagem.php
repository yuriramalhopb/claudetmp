<?php
// Trecho compartilhado: página pública, sem login — só quem tem o link (com o código secreto)
// consegue ver. Mostra só esse trecho, nunca quem mais está cadastrado no sistema.
declare(strict_types=1);
require __DIR__ . '/../src/app.php';
require __DIR__ . '/../src/rota.php';

exigir_https();
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https://tile.openstreetmap.org; frame-ancestors 'none'");

$token = (string) ($_GET['t'] ?? '');
if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
    erro(404, 'Link inválido.');
}
$v = viagem_por_token($token);
if ($v === null) {
    erro(404, 'Esse link não existe ou foi removido.');
}
// Vale para a página, o mapa ao vivo e o GPX: nada do trajeto sai enquanto estiver bloqueado
if ($v['bloqueada']) {
    erro(403, 'Este link foi bloqueado por quem o criou.');
}
$fuso = config()['fuso'];
$titulo = $v['nome'] !== '' ? $v['nome'] : 'Trajeto compartilhado';

$andamento = $v['fim'] === null;
// Quem fez o trajeto. A página é pública: do administrador não se mostra o login
$quem = $v['dispositivo'] === strtolower((string) config()['usuario'])
    ? 'Administrador' : (pessoas()[$v['dispositivo']] ?? '');
// Quando foi, no fuso do servidor. Se passou da meia-noite, o fim leva o dia junto
$momento = static fn (int $ts): DateTimeImmutable => (new DateTimeImmutable('@' . $ts))->setTimezone(new DateTimeZone($fuso));
$inicio = $momento((int) $v['inicio']);
if ($andamento) {
    $horario = 'começou às ' . $inicio->format('H:i');
} else {
    $fim = $momento((int) $v['fim']);
    $horario = $inicio->format('H:i') . ' – '
        . $fim->format($fim->format('Ymd') === $inicio->format('Ymd') ? 'H:i' : 'd/m/Y H:i');
}

$formato = (string) ($_GET['formato'] ?? '');
if ($formato === 'gpx' || $formato === 'json') {
    $rota = montar_rota(pontos_do_dia((int) $v['inicio'], fim_efetivo($v) + 1, $v['dispositivo']));
    if ($formato === 'gpx') {
        escrever_gpx($rota, $titulo);
    }
    header('Content-Type: application/json');
    echo json_encode($rota + ['nome' => $titulo, 'fuso' => $fuso, 'andamento' => $andamento]);
    exit;
}

$h = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $h($titulo) ?></title>
<link rel="stylesheet" href="leaflet/leaflet.css">
<link rel="stylesheet" href="<?= versao('painel.css') ?>">
</head>
<body class="app viagem">
<header class="topo">
  <h1><?= $h($titulo) ?><small><?= $h($quem) ?></small><small><?= $h($inicio->format('d/m/Y')) ?></small><small><?= $h($horario) ?></small></h1>
<?php if ($andamento): ?>
  <span class="etiqueta etiqueta-ao-vivo">● ao vivo</span>
<?php endif ?>
  <a class="botao leve" href="viagem.php?t=<?= $h($token) ?>&formato=gpx">Baixar GPX</a>
</header>
<div class="mapa-area">
  <main id="mapa"></main>
</div>
<aside>
  <p id="aviso" role="status">Carregando…</p>
  <dl class="numeros">
    <div class="destaque"><dt>Distância</dt><dd id="n-km">–</dd></div>
    <div><dt>Em movimento</dt><dd id="n-movimento">–</dd></div>
    <div><dt>Parado</dt><dd id="n-parado">–</dd></div>
    <div><dt>Vel. média</dt><dd id="n-media">–</dd></div>
    <div><dt>Vel. máxima</dt><dd id="n-max">–</dd></div>
  </dl>
</aside>
<script src="leaflet/leaflet.js"></script>
<script src="<?= versao('viagem.js') ?>" data-token="<?= $h($token) ?>" data-fuso="<?= $h($fuso) ?>"></script>
</body>
</html>
