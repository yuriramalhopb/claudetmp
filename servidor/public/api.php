<?php
// Rota de um dia em JSON (ou GPX com &formato=gpx).
declare(strict_types=1);
require __DIR__ . '/../src/app.php';
require __DIR__ . '/../src/rota.php';

$eu = autenticar();
$fuso = config()['fuso'];
$dia = (string) ($_GET['dia'] ?? (new DateTime('now', new DateTimeZone($fuso)))->format('Y-m-d'));
$limites = limites_do_dia($dia, $fuso) ?? erro(400, 'Data inválida.');

// Só o administrador escolhe a pessoa; os demais recebem sempre a própria rota
if ($eu['admin']) {
    $pessoas = pessoas();
    $disp = (string) ($_GET['disp'] ?? $eu['login']);
    if (!isset($pessoas[$disp])) {
        erro(404, 'Pessoa não encontrada.');
    }
} else {
    $disp = $eu['login'];
    $pessoas = [];
}
$lista = [];
foreach ($pessoas as $login => $nome) {
    $lista[] = ['login' => (string) $login, 'nome' => $nome];
}
$rota = montar_rota(pontos_do_dia($limites[0], $limites[1], $disp));

if (($_GET['formato'] ?? '') === 'gpx') {
    header('Content-Type: application/gpx+xml; charset=utf-8');
    header('Content-Disposition: attachment; filename="rota-' . $disp . '-' . $dia . '.gpx"');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<gpx version="1.1" creator="rastreador" xmlns="http://www.topografix.com/GPX/1/1"><trk><name>' . $dia . "</name>\n";
    foreach ($rota['trechos'] as $trecho) {
        echo "<trkseg>\n";
        foreach ($trecho as [$lat, $lon]) {
            echo "<trkpt lat=\"$lat\" lon=\"$lon\"/>\n";
        }
        echo "</trkseg>\n";
    }
    echo "</trk></gpx>\n";
    exit;
}

header('Content-Type: application/json');
echo json_encode($rota + ['dia' => $dia, 'fuso' => $fuso, 'dispositivo' => $disp, 'pessoas' => $lista]);
