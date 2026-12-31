<?php
declare(strict_types=1);
require __DIR__ . '/../src/app.php';

autenticar();
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https://tile.openstreetmap.org; frame-ancestors 'none'");
$hoje = (new DateTime('now', new DateTimeZone(config()['fuso'])))->format('Y-m-d');
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Minha rota</title>
<link rel="stylesheet" href="leaflet/leaflet.css">
<link rel="stylesheet" href="painel.css">
</head>
<body>
<header>
  <input type="date" id="dia" value="<?= $hoje ?>" data-hoje="<?= $hoje ?>">
  <select id="disp" hidden></select>
  <a id="gpx" href="api.php?formato=gpx">Baixar GPX</a>
  <p id="resumo" role="status">Carregando…</p>
</header>
<main id="mapa"></main>
<script src="leaflet/leaflet.js"></script>
<script src="painel.js"></script>
</body>
</html>
