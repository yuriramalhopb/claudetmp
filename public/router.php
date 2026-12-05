<?php
// Só para desenvolvimento: php -S 127.0.0.1:8080 -t public public/router.php
// (logons têm ponto, ex. ana.silva — sem isso o servidor embutido acha que é arquivo estático)
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (str_starts_with($path, '/assets/') && is_file(__DIR__ . $path)) {
    return false;
}
require __DIR__ . '/index.php';
