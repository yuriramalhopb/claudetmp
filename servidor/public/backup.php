<?php
// Baixa uma cópia do banco inteiro (só administrador). Funciona em hospedagem compartilhada,
// sem precisar de acesso a terminal: baixa o arquivo pelo navegador (ou por um cron que baixe a URL).
declare(strict_types=1);
require __DIR__ . '/../src/app.php';

$eu = autenticar_painel();
if (!$eu['admin']) {
    erro(403, 'Somente o administrador.');
}

$pdo = banco();
$driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
$data = (new DateTime('now', new DateTimeZone(config()['fuso'])))->format('Y-m-d_His');

if ($driver === 'sqlite') {
    // VACUUM INTO tira uma cópia consistente mesmo com alguém gravando na mesma hora
    $tmp = sys_get_temp_dir() . '/rastreador-backup-' . bin2hex(random_bytes(8)) . '.sqlite';
    $pdo->exec('VACUUM INTO ' . $pdo->quote($tmp));
    header('Content-Type: application/vnd.sqlite3');
    header("Content-Disposition: attachment; filename=\"rastreador-backup-$data.sqlite\"");
    header('Content-Length: ' . (string) filesize($tmp));
    readfile($tmp);
    unlink($tmp);
    exit;
}

// MySQL/MariaDB: dump em SQL puro, direto pelo PDO (sem precisar do binário mysqldump)
header('Content-Type: application/sql; charset=utf-8');
header("Content-Disposition: attachment; filename=\"rastreador-backup-$data.sql\"");
echo "-- Backup do Meu Trajeto — $data\n";
echo "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n";
foreach (['posicoes', 'usuarios', 'ajustes', 'viagens'] as $tabela) {
    $criar = $pdo->query('SHOW CREATE TABLE ' . $tabela)->fetch();
    echo "DROP TABLE IF EXISTS `$tabela`;\n" . $criar['Create Table'] . ";\n\n";
    $linhas = $pdo->query('SELECT * FROM ' . $tabela);
    foreach ($linhas as $linha) {
        $colunas = '`' . implode('`, `', array_keys($linha)) . '`';
        $valores = implode(', ', array_map(
            static fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v),
            $linha
        ));
        echo "INSERT INTO `$tabela` ($colunas) VALUES ($valores);\n";
    }
    echo "\n";
}
echo "SET FOREIGN_KEY_CHECKS=1;\n";
