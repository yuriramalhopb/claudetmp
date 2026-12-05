<?php
declare(strict_types=1);
// Reenvia e-mails pendentes (rode no cron a cada 5 min): */5 * * * * php /var/www/alterarad/bin/send-mail.php
require dirname(__DIR__) . '/src/bootstrap.php';

echo App\Services\Notifier::flush() . " e-mail(s) enviado(s).\n";
