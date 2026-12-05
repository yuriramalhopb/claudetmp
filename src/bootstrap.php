<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'App\\', 4) !== 0) {
        return;
    }
    $file = BASE_PATH . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require BASE_PATH . '/src/helpers.php';
App\Core\Env::load(BASE_PATH . '/.env');
date_default_timezone_set(env('APP_TIMEZONE', 'America/Sao_Paulo'));

if (env('APP_ENV', 'production') === 'production' && strlen((string) env('APP_KEY', '')) < 32) {
    throw new RuntimeException('APP_KEY ausente ou curta (mínimo 32 caracteres): ela assina a trilha de auditoria. Gere com: php -r "echo bin2hex(random_bytes(32));"');
}
