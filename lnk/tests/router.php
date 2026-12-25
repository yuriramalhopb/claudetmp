<?php
// Só para o servidor embutido do PHP nos testes.
$arquivo = __DIR__ . '/../public' . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (is_file($arquivo) && !str_ends_with($arquivo, '.php')) {
    return false;
}
require __DIR__ . '/../public/index.php';
