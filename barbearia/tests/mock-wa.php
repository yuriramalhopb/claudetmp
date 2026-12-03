<?php
// Servidor falso dos provedores de WhatsApp (php -S 127.0.0.1:8099 tests/mock-wa.php).
// Grava cada requisição em $MOCK_LOG (JSON por linha) e responde conforme o caminho.
$log = getenv('MOCK_LOG') ?: '/tmp/mock-wa.log';
$headers = [];
foreach ($_SERVER as $k => $v) {
    if (str_starts_with($k, 'HTTP_')) {
        $headers[strtolower(str_replace('_', '-', substr($k, 5)))] = $v;
    }
}
$body = file_get_contents('php://input');
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
file_put_contents($log, json_encode(['method' => $_SERVER['REQUEST_METHOD'], 'path' => $path, 'headers' => $headers, 'body' => json_decode($body, true)]) . "\n", FILE_APPEND);

header('Content-Type: application/json');
if (str_contains($path, 'FAIL')) {
    http_response_code(500);
    echo json_encode(['error' => 'boom']);
    exit;
}
if (str_contains($path, '/messages')) {                       // Cloud API
    echo json_encode(['messages' => [['id' => 'wamid.CLOUD123']]]);
} elseif (str_contains($path, '/message/sendText/')) {        // Evolution
    echo json_encode(['key' => ['id' => 'EVO-123']]);
} elseif (str_contains($path, '/send-text')) {                // Z-API
    echo json_encode(['zaapId' => 'Z1', 'messageId' => 'ZAPI-123']);
} else {                                                      // webhook genérico
    echo json_encode(['id' => 'HOOK-1']);
}
