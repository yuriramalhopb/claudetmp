<?php
declare(strict_types=1);

/**
 * Instalador pela linha de comando.
 *   php bin/install.php                 (pergunta tudo)
 *   php bin/install.php --demo          (inclui dados de exemplo)
 * Variáveis opcionais: DB_HOST DB_PORT DB_NAME DB_USER DB_PASS ADMIN_NAME ADMIN_EMAIL ADMIN_PASS SHOP_NAME APP_URL
 */
if (PHP_SAPI !== 'cli') {
    exit('CLI apenas');
}
require dirname(__DIR__) . '/app/bootstrap.php';

$ask = static function (string $label, string $default = '', bool $secret = false): string {
    $env = getenv(strtoupper(str_replace(' ', '_', $label)));
    if ($env !== false && $env !== '') {
        return $env;
    }
    echo $label . ($default !== '' ? " [$default]" : '') . ': ';
    if ($secret && DIRECTORY_SEPARATOR === '/') {
        system('stty -echo');
    }
    $v = trim((string)fgets(STDIN));
    if ($secret && DIRECTORY_SEPARATOR === '/') {
        system('stty echo');
        echo PHP_EOL;
    }
    return $v !== '' ? $v : $default;
};

try {
    \App\Services\Installer::run([
        'db_host' => $ask('DB_HOST', (string)env('DB_HOST', '127.0.0.1')),
        'db_port' => $ask('DB_PORT', (string)env('DB_PORT', '3306')),
        'db_name' => $ask('DB_NAME', (string)env('DB_NAME', 'barbearia')),
        'db_user' => $ask('DB_USER', (string)env('DB_USER', 'root')),
        'db_pass' => $ask('DB_PASS', (string)env('DB_PASS', ''), true),
        'shop_name' => $ask('SHOP_NAME', 'Minha Barbearia'),
        'app_url' => $ask('APP_URL', (string)env('APP_URL', 'http://localhost:8000')),
        'admin_name' => $ask('ADMIN_NAME', 'Administrador'),
        'admin_email' => $ask('ADMIN_EMAIL'),
        'admin_pass' => $ask('ADMIN_PASS', '', true),
        'demo' => in_array('--demo', $argv, true),
    ]);
} catch (RuntimeException $e) {
    fwrite(STDERR, 'Erro: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
echo "Instalado! Abra o sistema no navegador e entre com o e-mail e a senha informados." . PHP_EOL;
echo "Não esqueça de configurar o cron (veja README): * * * * * php " . BASE_PATH . "/bin/cron.php" . PHP_EOL;
