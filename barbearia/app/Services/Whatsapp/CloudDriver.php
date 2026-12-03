<?php
declare(strict_types=1);

namespace App\Services\Whatsapp;

use App\Services\Http;

/**
 * WhatsApp Business Cloud API (Meta).
 * Fora da janela de 24h só é permitido enviar modelos (templates) aprovados;
 * por isso, se o modelo tiver "nome na Meta" configurado, ele é usado.
 */
final class CloudDriver extends Driver
{
    public function __construct(
        private readonly string $phoneId,
        private readonly string $token,
        private readonly string $lang = 'pt_BR',
        private readonly string $apiBase = 'https://graph.facebook.com/v21.0'
    ) {
    }

    public function send(string $phone, string $text, ?string $template = null, array $params = []): array
    {
        if ($this->phoneId === '' || $this->token === '') {
            return ['ok' => false, 'id' => null, 'error' => 'Cloud API sem Phone Number ID ou token.'];
        }
        if ($template) {
            $payload = [
                'messaging_product' => 'whatsapp',
                'to' => $phone,
                'type' => 'template',
                'template' => ['name' => $template, 'language' => ['code' => $this->lang]],
            ];
            if ($params) {
                $payload['template']['components'] = [[
                    'type' => 'body',
                    'parameters' => array_map(static fn($p) => ['type' => 'text', 'text' => (string)$p], array_values($params)),
                ]];
            }
        } else {
            $payload = [
                'messaging_product' => 'whatsapp',
                'to' => $phone,
                'type' => 'text',
                'text' => ['preview_url' => true, 'body' => $text],
            ];
        }
        [$code, $body, $err] = Http::postJson(
            rtrim($this->apiBase, '/') . '/' . rawurlencode($this->phoneId) . '/messages',
            $payload,
            ['Authorization: Bearer ' . $this->token]
        );
        if ($code >= 200 && $code < 300) {
            $j = json_decode($body, true);
            return $this->ok($j['messages'][0]['id'] ?? null);
        }
        return $this->fail($code, $body, $err);
    }
}
