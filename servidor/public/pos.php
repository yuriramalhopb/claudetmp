<?php
// Recebe os pontos do OwnTracks (modo HTTP).
declare(strict_types=1);
require __DIR__ . '/../src/app.php';

autenticar();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    erro(405, 'Use POST.');
}

$mensagem = json_decode((string) file_get_contents('php://input', false, null, 0, 65536), true);
$topico = explode('/', (string) ($mensagem['topic'] ?? ''));
$ponto = interpretar($mensagem, (string) ($_SERVER['HTTP_X_LIMIT_D'] ?? $topico[2] ?? $mensagem['tid'] ?? ''));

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

header('Content-Type: application/json');
echo '[]';
