<?php
declare(strict_types=1);

// app/ fica fora da pasta pública. Em hospedagem ISPConfig ela pode ficar em ../private/app.
ini_set('display_errors', '0');
$pasta = is_dir(__DIR__ . '/../app') ? __DIR__ . '/../app' : __DIR__ . '/../private/app';
define('LNK_PUBLICO', __DIR__);
$app = require "$pasta/bootstrap.php";
$app->executar();
