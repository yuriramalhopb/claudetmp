<?php
declare(strict_types=1);

namespace App\Services\Whatsapp;

use App\Services\Http;

/** Envia {"phone","message"} para qualquer URL (n8n, Make, Zapier, API própria). */
final class WebhookDriver extends Driver
{
    public function __construct(private readonly string $url, private readonly string $auth = '')
    {
    }

    public function send(string $phone, string $text, ?string $template = null, array $params = []): array
    {
        if ($this->url === '') {
            return ['ok' => false, 'id' => null, 'error' => 'Webhook sem URL.'];
        }
        $headers = $this->auth !== '' ? ['Authorization: ' . $this->auth] : [];
        [$code, $body, $err] = Http::postJson($this->url, ['phone' => $phone, 'message' => $text], $headers);
        if ($code >= 200 && $code < 300) {
            $j = json_decode($body, true);
            return $this->ok(is_array($j) ? (string)($j['id'] ?? '') ?: null : null);
        }
        return $this->fail($code, $body, $err);
    }
}
