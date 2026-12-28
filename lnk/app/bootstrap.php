<?php
declare(strict_types=1);

spl_autoload_register(function (string $classe): void {
    if (str_starts_with($classe, 'Lnk\\')) {
        require __DIR__ . '/src/' . str_replace('\\', '/', substr($classe, 4)) . '.php';
    }
});

return new Lnk\Nucleo\App(Lnk\Nucleo\Config::doArquivo(getenv('LNK_CONFIG') ?: dirname(__DIR__) . '/config.php'));
