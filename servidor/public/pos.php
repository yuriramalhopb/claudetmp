<?php
// Recebe os pontos do OwnTracks (modo HTTP).
declare(strict_types=1);
require __DIR__ . '/../src/app.php';

$eu = autenticar();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    erro(405, 'Use POST.');
}

$mensagem = json_decode((string) file_get_contents('php://input', false, null, 0, 65536), true);
// O ponto é sempre de quem fez login: ninguém consegue gravar em nome de outra pessoa
$ponto = interpretar($mensagem, $eu['login']);

// Mensagem que não é um ponto válido recebe 200 mesmo assim: um erro faria o app
// reenviá-la para sempre e travar a fila. Já falha do banco vira 500, para o app
// guardar o ponto e tentar de novo depois.
if ($ponto !== null) {
    try {
        gravar($ponto);
    } catch (PDOException $e) {
        error_log('rastreador: ' . $e->getMessage());
        erro(500, 'Falha ao gravar.');
    }
}

// O app lê o modo escolhido no painel neste cabeçalho (o corpo continua compatível com o OwnTracks)
try {
    $modo = MODOS[modo_de($eu['login'])];
    header('X-Config: ' . ($modo === null ? 'app' : implode(',', $modo)));
} catch (PDOException $e) {
    error_log('rastreador: ' . $e->getMessage()); // o ponto já foi gravado; segue sem o ajuste
}

header('Content-Type: application/json');
echo '[]';
