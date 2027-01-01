<?php
// Rota de um dia em JSON (ou GPX com &formato=gpx).
declare(strict_types=1);
require __DIR__ . '/../src/app.php';
require __DIR__ . '/../src/rota.php';

$eu = autenticar_painel();
$fuso = config()['fuso'];
$dia = (string) ($_GET['dia'] ?? (new DateTime('now', new DateTimeZone($fuso)))->format('Y-m-d'));
$limites = limites_do_dia($dia, $fuso) ?? erro(400, 'Data inválida.');

function responder(array $dados): never
{
    header('Content-Type: application/json');
    echo json_encode($dados);
    exit;
}

$ver = (string) ($_GET['ver'] ?? '');

// Lista com a última posição: o administrador vê todos; os demais, só a si mesmos
if ($ver === 'pessoas') {
    if ($eu['admin']) {
        $nomes = pessoas();
    } else {
        $q = banco()->prepare('SELECT nome FROM usuarios WHERE login = ?');
        $q->execute([$eu['login']]);
        $nomes = [$eu['login'] => (string) $q->fetchColumn()];
    }
    $lista = [];
    foreach ($nomes as $login => $nome) {
        $lista[] = ['login' => (string) $login, 'nome' => $nome, 'ultimo' => ultimo_ponto((string) $login)];
    }
    responder(['agora' => time(), 'fuso' => $fuso, 'admin' => $eu['admin'], 'eu' => $eu['login'], 'pessoas' => $lista]);
}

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

// Quilômetros dos 7 dias que terminam no dia escolhido
if ($ver === 'semana') {
    $d = new DateTimeImmutable($dia, new DateTimeZone($fuso));
    $dias = [];
    for ($i = 6; $i >= 0; $i--) {
        $outro = $d->modify("-$i day")->format('Y-m-d');
        [$de, $ate] = limites_do_dia($outro, $fuso);
        $dias[] = ['dia' => $outro, 'km' => montar_rota(pontos_do_dia($de, $ate, $disp))['km']];
    }
    responder(['dispositivo' => $disp, 'dias' => $dias]);
}

// Recorte opcional por horário (de/ate = HH:MM no fuso do servidor); o minuto final entra inteiro
$recorte = $limites;
foreach (['de' => 0, 'ate' => 1] as $campo => $lado) {
    $valor = (string) ($_GET[$campo] ?? '');
    if ($valor === '') {
        continue;
    }
    if (!$eu['admin']) {
        erro(403, 'Somente o administrador.');
    }
    if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $valor, $m)) {
        erro(400, 'Horário inválido.');
    }
    $instante = (new DateTimeImmutable($dia, new DateTimeZone($fuso)))->setTime((int) $m[1], (int) $m[2])->getTimestamp();
    $recorte[$lado] = $lado ? $instante + 60 : $instante;
}
if ($recorte[1] <= $recorte[0]) {
    erro(400, 'O horário final deve ser depois do inicial.');
}

$rota = montar_rota(pontos_do_dia($recorte[0], $recorte[1], $disp));

if (($_GET['formato'] ?? '') === 'gpx') {
    escrever_gpx($rota, "rota-$disp-$dia");
}

responder($rota + ['dia' => $dia, 'fuso' => $fuso, 'dispositivo' => $disp, 'pessoas' => $lista]);
