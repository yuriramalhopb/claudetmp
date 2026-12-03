<?php
// Filho do teste de concorrência: tenta reservar o mesmo horário. Uso: php race.php DATA HORA N
require dirname(__DIR__) . '/app/bootstrap.php';
[, $date, $time, $n] = $argv;
try {
    $id = \App\Services\Booking::create([
        'name' => 'Cliente ' . $n, 'phone' => '1199888' . str_pad($n, 4, '0', STR_PAD_LEFT), 'optin' => false,
        'services' => [1], 'barber_id' => 1, 'date' => $date, 'time' => $time, 'source' => 'online',
    ]);
    echo "OK $id\n";
} catch (\App\Services\BookingException $e) {
    echo "FAIL " . $e->getMessage() . "\n";
}
