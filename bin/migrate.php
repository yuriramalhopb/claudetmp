<?php
declare(strict_types=1);
// Cria/atualiza as tabelas: php bin/migrate.php
require dirname(__DIR__) . '/src/bootstrap.php';

$sql = file_get_contents(BASE_PATH . '/database/schema.sql');
$sql = preg_replace('/^\s*--.*$/m', '', $sql);
foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $stmt) {
    if (str_starts_with($stmt, 'SET NAMES')) {
        continue;
    }
    App\Core\Db::pdo()->exec($stmt);
}
echo "Tabelas OK.\n";
