<?php
declare(strict_types=1);

// Mini framework de testes (sem dependências). Uso: php tests/run.php
require dirname(__DIR__) . '/app/bootstrap.php';

if (!str_contains((string)env('DB_NAME', ''), 'test')) {
    fwrite(STDERR, "RECUSADO: os testes apagam o banco. Use um DB_NAME que contenha 'test'.\n");
    exit(2);
}

$GLOBALS['__t'] = ['ok' => 0, 'fail' => 0, 'section' => ''];

function section(string $name): void
{
    $GLOBALS['__t']['section'] = $name;
    echo "\n== $name\n";
}

function ok(bool $cond, string $label, string $detail = ''): void
{
    if ($cond) {
        $GLOBALS['__t']['ok']++;
        echo "  ✓ $label\n";
    } else {
        $GLOBALS['__t']['fail']++;
        echo "  ✗ $label" . ($detail !== '' ? "  -> $detail" : '') . "\n";
    }
}

function eq(mixed $actual, mixed $expected, string $label): void
{
    ok($actual === $expected, $label, 'esperado ' . json_encode($expected, JSON_UNESCAPED_UNICODE) . ' obtido ' . json_encode($actual, JSON_UNESCAPED_UNICODE));
}

function throws(callable $fn, string $contains, string $label): void
{
    try {
        $fn();
        ok(false, $label, 'não lançou exceção');
    } catch (\Throwable $e) {
        ok(str_contains($e->getMessage(), $contains), $label, 'mensagem: ' . $e->getMessage());
    }
}

function finish(): never
{
    $t = $GLOBALS['__t'];
    echo "\n" . ($t['fail'] ? "FALHOU" : "OK") . " — {$t['ok']} passaram, {$t['fail']} falharam\n";
    exit($t['fail'] ? 1 : 0);
}

/** Zera o banco de teste e recria o esquema + dados de exemplo. */
function reset_db(bool $demo = true): void
{
    $pdo = \App\Core\DB::pdo();
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) {
        $pdo->exec('DROP TABLE `' . $t . '`');
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    \App\Models\Setting::flush();
    \App\Services\Installer::applySchema();
    \App\Services\Messages::ensureTemplates();
    \App\Core\DB::insert('users', ['name' => 'Dono', 'email' => 'dono@teste.com', 'password_hash' => \App\Core\Auth::hash('Senha1234'), 'role' => 'admin']);
    if ($demo) {
        \App\Services\Installer::seedDemo();
    }
}

/** Próxima data (a partir de +2 dias) que cai no dia da semana pedido (0=dom ... 6=sáb). */
function next_weekday(int $wd, int $minDays = 2): string
{
    for ($i = $minDays; $i < $minDays + 8; $i++) {
        $d = date('Y-m-d', strtotime("+$i days"));
        if ((int)date('w', strtotime($d)) === $wd) {
            return $d;
        }
    }
    throw new RuntimeException('sem data');
}
