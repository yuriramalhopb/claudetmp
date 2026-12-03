<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Crypto;
use App\Core\DB;

/** Configurações da barbearia (chave/valor no MySQL) com valores padrão. */
final class Setting
{
    /** Chaves guardadas criptografadas. */
    public const SECRETS = ['wa_cloud_token', 'wa_evo_key', 'wa_zapi_token', 'wa_zapi_client_token', 'wa_hook_auth'];

    public const DEFAULTS = [
        'shop_name' => 'Barbearia',
        'shop_tagline' => 'Corte, barba e estilo com hora marcada',
        'shop_about' => 'Tradição e estilo no mesmo lugar. Agende pelo site ou pelo app, escolha o profissional e receba lembretes no WhatsApp.',
        'shop_address' => '',
        'shop_maps_url' => '',
        'shop_phone' => '',
        'shop_whatsapp' => '',
        'shop_instagram' => '',
        'shop_hours_text' => "Seg a Sex: 09h às 19h\nSábado: 09h às 17h\nDomingo: fechado",
        'brand_color' => '#c9a24b',
        'slot_step' => '30',
        'min_notice_min' => '60',
        'max_days_ahead' => '30',
        'cancel_limit_hours' => '2',
        'auto_confirm' => '1',
        'max_active_per_phone' => '3',
        'reminder1_hours' => '24',
        'reminder2_hours' => '2',
        'review_enabled' => '1',
        'review_delay_min' => '60',
        'birthday_enabled' => '1',
        'reactivation_days' => '45',
        'loyalty_enabled' => '1',
        'loyalty_goal' => '10',
        'loyalty_reward' => '1 corte grátis',
        'staff_notify' => '1',
        'staff_notify_phone' => '',
        'quiet_start' => '21:00',
        'quiet_end' => '08:00',
        'wa_driver' => 'manual',
        'wa_cloud_phone_id' => '',
        'wa_cloud_lang' => 'pt_BR',
        'wa_evo_url' => '',
        'wa_evo_instance' => '',
        'wa_zapi_instance' => '',
        'wa_hook_url' => '',
        'wa_delay_ms' => '1200',
    ];

    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            try {
                foreach (DB::all('SELECT k, v FROM settings') as $r) {
                    self::$cache[$r['k']] = $r['v'];
                }
            } catch (\Throwable) {
                // banco ainda sem tabelas (instalador): usa só os padrões
            }
        }
        return self::$cache;
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $all = self::all();
        if (array_key_exists($key, $all) && $all[$key] !== null) {
            $v = (string)$all[$key];
            if (in_array($key, self::SECRETS, true)) {
                $v = (string)Crypto::decrypt($v);
            }
            return $v;
        }
        return self::DEFAULTS[$key] ?? $default;
    }

    public static function int(string $key, int $default = 0): int
    {
        return (int)self::get($key, (string)$default);
    }

    public static function bool(string $key): bool
    {
        return self::get($key, '0') === '1';
    }

    public static function set(string $key, ?string $value): void
    {
        if ($value !== null && $value !== '' && in_array($key, self::SECRETS, true)) {
            $value = Crypto::encrypt($value);
        }
        DB::run('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$key, $value]);
        self::$cache = null;
    }

    public static function setMany(array $values): void
    {
        foreach ($values as $k => $v) {
            self::set((string)$k, $v === null ? null : (string)$v);
        }
    }

    public static function flush(): void
    {
        self::$cache = null;
    }
}
