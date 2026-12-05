<?php
declare(strict_types=1);
// Confere a cadeia da auditoria (cron diário). Sai com código 1 se houver adulteração.
require dirname(__DIR__) . '/src/bootstrap.php';

$r = App\Services\Audit::verify();
echo $r['ok'] ? "OK: {$r['checked']} registros íntegros.\n" : "ADULTERADO no registro #{$r['broken_id']}.\n";
exit($r['ok'] ? 0 : 1);
