<?php
declare(strict_types=1);

// php bin/reset-password.php email@exemplo.com [novaSenha]
if (PHP_SAPI !== 'cli') {
    exit('CLI apenas');
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Auth;
use App\Core\DB;

$email = mb_strtolower(trim($argv[1] ?? ''));
if ($email === '') {
    fwrite(STDERR, "Uso: php bin/reset-password.php email [novaSenha]\n");
    exit(1);
}
$user = DB::one('SELECT id FROM users WHERE email = ?', [$email]);
if (!$user) {
    fwrite(STDERR, "Usuário não encontrado.\n");
    exit(1);
}
$pass = $argv[2] ?? bin2hex(random_bytes(5)) . 'A1';
if ($err = Auth::passwordError($pass)) {
    fwrite(STDERR, $err . "\n");
    exit(1);
}
DB::update('users', (int)$user['id'], ['password_hash' => Auth::hash($pass), 'active' => 1]);
echo "Senha de $email redefinida para: $pass\n";
