<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;
use App\Models\Setting;
use PDO;

final class Installer
{
    public static function installed(): bool
    {
        return is_file(STORAGE_PATH . '/installed.lock');
    }

    /**
     * @param array{db_host:string,db_port?:string,db_name:string,db_user:string,db_pass:string,admin_name:string,admin_email:string,
     *              admin_pass:string,shop_name:string,app_url?:string,demo?:bool,write_env?:bool} $c
     */
    public static function run(array $c): void
    {
        foreach (['db_host', 'db_name', 'db_user', 'admin_name', 'admin_email', 'admin_pass', 'shop_name'] as $k) {
            if (trim((string)($c[$k] ?? '')) === '') {
                throw new \RuntimeException('Preencha todos os campos obrigatórios (' . $k . ').');
            }
        }
        if (!preg_match('/^[A-Za-z0-9_]+$/', $c['db_name'])) {
            throw new \RuntimeException('Nome do banco: use só letras, números e _.');
        }
        if (!filter_var($c['admin_email'], FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('E-mail do administrador inválido.');
        }
        if ($err = Auth::passwordError($c['admin_pass'])) {
            throw new \RuntimeException($err);
        }

        $host = $c['db_host'];
        $port = (int)($c['db_port'] ?? 3306) ?: 3306;
        $opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
        try {
            $server = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $c['db_user'], $c['db_pass'], $opts);
            try {
                $server->exec('CREATE DATABASE IF NOT EXISTS `' . $c['db_name'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            } catch (\PDOException) {
                // sem permissão para criar: o banco já deve existir (hospedagem compartilhada)
            }
        } catch (\PDOException $e) {
            throw new \RuntimeException('Não foi possível conectar ao MySQL: ' . $e->getMessage());
        }

        // Aponta o app para esse banco (sem depender do .env já gravado).
        foreach (['DB_HOST' => $host, 'DB_PORT' => (string)$port, 'DB_NAME' => $c['db_name'], 'DB_USER' => $c['db_user'], 'DB_PASS' => $c['db_pass']] as $k => $v) {
            $_ENV[$k] = $v;
            putenv($k . '=' . $v);
        }
        if (!env('APP_KEY')) {
            $_ENV['APP_KEY'] = base64_encode(random_bytes(32));
            putenv('APP_KEY=' . $_ENV['APP_KEY']);
        }
        DB::setPdo(null);
        Setting::flush();
        try {
            DB::pdo();
        } catch (\PDOException $e) {
            throw new \RuntimeException('Não foi possível abrir o banco "' . $c['db_name'] . '": ' . $e->getMessage());
        }

        self::applySchema();
        Messages::ensureTemplates();
        Setting::set('shop_name', trim($c['shop_name']));

        $email = mb_strtolower(trim($c['admin_email']));
        if (!DB::val('SELECT id FROM users WHERE email = ?', [$email])) {
            DB::insert('users', [
                'name' => trim($c['admin_name']),
                'email' => $email,
                'password_hash' => Auth::hash($c['admin_pass']),
                'role' => 'admin',
            ]);
        }
        if (!empty($c['demo'])) {
            self::seedDemo();
        }
        if (($c['write_env'] ?? true) && !is_file(BASE_PATH . '/.env')) {
            self::writeEnv($c);
        }
        @file_put_contents(STORAGE_PATH . '/installed.lock', date('c') . "\n");
    }

    public static function applySchema(): void
    {
        $sql = (string)file_get_contents(BASE_PATH . '/database/schema.sql');
        $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
        foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $stmt) {
            DB::pdo()->exec($stmt);
        }
    }

    private static function writeEnv(array $c): void
    {
        $url = rtrim((string)($c['app_url'] ?? ''), '/');
        $lines = [
            'APP_NAME="' . str_replace('"', '', $c['shop_name']) . '"',
            'APP_URL=' . $url,
            'APP_ENV=production',
            'APP_DEBUG=0',
            'APP_TZ=' . (env('APP_TZ') ?: 'America/Sao_Paulo'),
            'APP_KEY=' . env('APP_KEY'),
            'CRON_TOKEN=' . bin2hex(random_bytes(16)),
            '',
            'DB_HOST=' . $c['db_host'],
            'DB_PORT=' . ($c['db_port'] ?? '3306'),
            'DB_NAME=' . $c['db_name'],
            'DB_USER=' . $c['db_user'],
            'DB_PASS="' . str_replace('"', '', $c['db_pass']) . '"',
            '',
        ];
        if (@file_put_contents(BASE_PATH . '/.env', implode("\n", $lines)) !== false) {
            @chmod(BASE_PATH . '/.env', 0600);
        }
    }

    /** Dados de exemplo: serviços, 3 barbeiros com horários, clientes. */
    public static function seedDemo(): void
    {
        if ((int)DB::val('SELECT COUNT(*) FROM services') > 0) {
            return;
        }
        $services = [
            ['Cabelo', 'Corte masculino', 'Tesoura ou máquina, finalização com pomada.', 40, 50],
            ['Cabelo', 'Corte + sobrancelha', 'Corte completo com acabamento na sobrancelha.', 50, 60],
            ['Cabelo', 'Degradê navalhado', 'Degradê com acabamento na navalha.', 50, 65],
            ['Barba', 'Barba completa', 'Toalha quente, navalha e hidratação.', 30, 40],
            ['Barba', 'Barba + bigode (aparar)', 'Acabamento rápido.', 20, 25],
            ['Combos', 'Corte + barba', 'O combo clássico.', 70, 85],
            ['Química', 'Pigmentação de barba', 'Cobertura de falhas.', 40, 55],
            ['Estética', 'Limpeza de pele', 'Limpeza facial masculina.', 30, 45],
        ];
        $sid = [];
        foreach ($services as $i => [$cat, $name, $desc, $dur, $price]) {
            $sid[] = DB::insert('services', ['category' => $cat, 'name' => $name, 'description' => $desc, 'duration_min' => $dur, 'price' => $price, 'sort_order' => $i]);
        }
        $barbers = [['Rafael', 'Especialista em degradê e navalhado.', 50], ['Diego', 'Barba e corte clássico.', 50], ['Matheus', 'Cortes modernos e química.', 45]];
        foreach ($barbers as $i => [$name, $bio, $pct]) {
            $bid = DB::insert('barbers', ['name' => $name, 'bio' => $bio, 'commission_pct' => $pct, 'sort_order' => $i]);
            foreach ($sid as $s) {
                DB::insert('barber_services', ['barber_id' => $bid, 'service_id' => $s]);
            }
            foreach ([1, 2, 3, 4, 5] as $wd) {
                DB::insert('barber_hours', ['barber_id' => $bid, 'weekday' => $wd, 'start_time' => '09:00', 'end_time' => '12:00']);
                DB::insert('barber_hours', ['barber_id' => $bid, 'weekday' => $wd, 'start_time' => '13:30', 'end_time' => '19:00']);
            }
            DB::insert('barber_hours', ['barber_id' => $bid, 'weekday' => 6, 'start_time' => '09:00', 'end_time' => '17:00']);
        }
        foreach ([['Pomada modeladora', 45, 22, 12, 3], ['Óleo para barba', 38, 15, 10, 3], ['Shampoo de barba', 32, 12, 8, 2]] as [$n, $p, $c, $st, $min]) {
            DB::insert('products', ['name' => $n, 'price' => $p, 'cost' => $c, 'stock' => $st, 'min_stock' => $min]);
        }
        foreach ([['João Silva', '5511999990001'], ['Carlos Souza', '5511999990002'], ['Pedro Lima', '5511999990003']] as [$n, $p]) {
            DB::insert('customers', ['name' => $n, 'phone' => $p, 'source' => 'admin']);
        }
        Setting::setMany([
            'shop_address' => 'Rua Exemplo, 123 — Centro',
            'shop_phone' => '(11) 3333-4444',
            'shop_whatsapp' => '11999990000',
        ]);
    }
}
