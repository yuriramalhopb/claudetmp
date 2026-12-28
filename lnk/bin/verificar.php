<?php
declare(strict_types=1);

// Confere o banco antes de colocar no ar. Só faz SELECT/SHOW: não altera nada.

PHP_SAPI === 'cli' || exit(1);
$app = require __DIR__ . '/../app/bootstrap.php';
$db = $app->banco;
$falhas = 0;
$diz = function (bool $ok, string $texto, bool $obrigatorio = true) use (&$falhas) {
    echo ($ok ? '[ok]   ' : ($obrigatorio ? '[ERRO] ' : '[aviso]')) . " $texto\n";
    $falhas += (!$ok && $obrigatorio) ? 1 : 0;
};

$arquivo = getenv('LNK_CONFIG') ?: dirname(__DIR__) . '/config.php';
$diz(is_readable($arquivo), is_readable($arquivo) ? "configuração: $arquivo" : "não achei $arquivo (copie o config.exemplo.php)");
if ($falhas) {
    exit(1);
}

$esperado = [
    $db->tabela('url')     => ['keyword', 'url', 'title', 'timestamp', 'ip', 'clicks'],
    $db->tabela('log')     => ['click_id', 'click_time', 'shorturl', 'referrer', 'user_agent', 'ip_address', 'country_code'],
    $db->tabela('options') => ['option_name', 'option_value'],
    'lnk_usuario' => ['login'], 'lnk_regra' => ['keyword'],
    'lnk_auditoria' => ['acao', 'selo', 'selo_anterior'], 'lnk_auditoria_topo' => ['ultimo_selo', 'prova'],
    'lnk_acesso_ip' => ['click_id'], 'lnk_acesso_robo' => ['shorturl'], 'lnk_token' => ['token_hash'],
];
foreach ($esperado as $tabela => $colunas) {
    try {
        $tem = array_column($db->linhas("SHOW COLUMNS FROM `$tabela`"), 'Field');
        $falta = array_diff($colunas, $tem);
        $diz(!$falta, "$tabela" . ($falta ? ': faltam ' . implode(', ', $falta) : ''));
    } catch (PDOException $ex) {
        $diz(false, "$tabela: " . $ex->getMessage());
    }
}
if ($falhas) {
    exit(1);
}

foreach (['url', 'log'] as $t) {
    $n = $db->valor('SELECT table_rows FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?', [$db->tabela($t)]);
    echo "       {$db->tabela($t)}: cerca de " . number_format((int) $n, 0, ',', '.') . " linhas\n";
}

$conflito = (int) $db->valor(
    "SELECT COUNT(*) FROM {$db->tabela('url')} WHERE keyword IN ('_','assets','robots.txt','favicon.ico','index.php') OR keyword LIKE '%/%' OR keyword LIKE '%+'"
);
$diz($conflito === 0, "chaves que colidem com o sistema novo: $conflito", false);

$indices = array_column($db->linhas("SHOW INDEX FROM {$db->tabela('log')}"), 'Key_name');
$diz(in_array('ix_click_time', $indices, true), 'índice de data no log (sql/02_indices_opcionais.sql)', false);

$grants = implode("\n", array_map(fn ($l) => (string) reset($l), $db->linhas('SHOW GRANTS')));
$diz(!preg_match('/GRANT ALL|\b(DELETE|DROP)\b/', $grants), 'usuário do banco sem DELETE/DROP (sql/03_protecao_sem_apagar.sql)', false);
$diz($app->config->get('SITE_URL') !== '', 'SITE_URL preenchido no config.php');
$diz($app->cofre->pronto(), 'APP_CHAVE com 32 caracteres ou mais no config.php');
$diz(extension_loaded('openssl'), 'extensão openssl do PHP');
$diz((int) $db->valor('SELECT COUNT(*) FROM lnk_auditoria_topo WHERE id = 1') === 1, 'linha inicial de lnk_auditoria_topo');
exit($falhas ? 1 : 0);
