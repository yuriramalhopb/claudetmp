<?php
declare(strict_types=1);

// Backup do banco (mysqldump) em storage/backups, mantendo os 14 mais recentes.
if (PHP_SAPI !== 'cli') {
    exit('CLI apenas');
}
require dirname(__DIR__) . '/app/bootstrap.php';

$dir = STORAGE_PATH . '/backups';
$file = $dir . '/barbearia-' . date('Ymd-His') . '.sql.gz';
$cnf = tempnam(sys_get_temp_dir(), 'my');
file_put_contents($cnf, "[client]\nuser=" . env('DB_USER') . "\npassword=\"" . addcslashes((string)env('DB_PASS', ''), '"\\') . "\"\nhost=" . env('DB_HOST', '127.0.0.1') . "\nport=" . env('DB_PORT', '3306') . "\n");
chmod($cnf, 0600);
$cmd = sprintf('mysqldump --defaults-extra-file=%s --single-transaction --routines %s | gzip > %s', escapeshellarg($cnf), escapeshellarg((string)env('DB_NAME')), escapeshellarg($file));
exec($cmd, $out, $code);
unlink($cnf);
if ($code !== 0 || !is_file($file) || filesize($file) < 200) {
    @unlink($file);
    fwrite(STDERR, "Falha no backup (mysqldump instalado?)\n");
    exit(1);
}
chmod($file, 0600);
$all = glob($dir . '/barbearia-*.sql.gz') ?: [];
rsort($all);
foreach (array_slice($all, 14) as $old) {
    @unlink($old);
}
echo "Backup salvo em $file\n";
