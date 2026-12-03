<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;
use App\Services\Whatsapp\CloudDriver;
use App\Services\Whatsapp\Driver;
use App\Services\Whatsapp\EvolutionDriver;
use App\Services\Whatsapp\WebhookDriver;
use App\Services\Whatsapp\ZapiDriver;

/** Escolha do provedor de WhatsApp configurado no painel. */
final class Whatsapp
{
    public const DRIVERS = [
        'off' => 'Desligado (não gerar mensagens)',
        'manual' => 'Manual — gera a mensagem e você envia com 1 clique (wa.me), sem custo',
        'cloud' => 'WhatsApp Cloud API (oficial da Meta)',
        'evolution' => 'Evolution API (própria, QR Code)',
        'zapi' => 'Z-API',
        'webhook' => 'Webhook genérico (n8n, Make, Zapier, seu servidor)',
    ];

    public static function mode(): string
    {
        $m = (string)Setting::get('wa_driver', 'manual');
        return isset(self::DRIVERS[$m]) ? $m : 'manual';
    }

    /** Driver de envio automático (null em "off" e "manual"). */
    public static function driver(): ?Driver
    {
        return match (self::mode()) {
            'cloud' => new CloudDriver(
                (string)Setting::get('wa_cloud_phone_id'),
                (string)Setting::get('wa_cloud_token'),
                (string)Setting::get('wa_cloud_lang', 'pt_BR')
            ),
            'evolution' => new EvolutionDriver(
                (string)Setting::get('wa_evo_url'),
                (string)Setting::get('wa_evo_instance'),
                (string)Setting::get('wa_evo_key')
            ),
            'zapi' => new ZapiDriver(
                (string)Setting::get('wa_zapi_instance'),
                (string)Setting::get('wa_zapi_token'),
                (string)Setting::get('wa_zapi_client_token')
            ),
            'webhook' => new WebhookDriver((string)Setting::get('wa_hook_url'), (string)Setting::get('wa_hook_auth')),
            default => null,
        };
    }
}
