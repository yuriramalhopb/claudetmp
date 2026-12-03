<?php
declare(strict_types=1);

namespace App\Services\Whatsapp;

use App\Services\Http;

/** Z-API: POST /instances/{id}/token/{token}/send-text. */
final class ZapiDriver extends Driver
{
    public function __construct(
        private readonly string $instance,
        private readonly string $token,
        private readonly string $clientToken = '',
        private readonly string $apiBase = 'https://api.z-api.io'
    ) {
    }

    public function send(string $phone, string $text, ?string $template = null, array $params = []): array
    {
        if ($this->instance === '' || $this->token === '') {
            return ['ok' => false, 'id' => null, 'error' => 'Z-API sem ID da instância ou token.'];
        }
        $headers = $this->clientToken !== '' ? ['Client-Token: ' . $this->clientToken] : [];
        [$code, $body, $err] = Http::postJson(
            rtrim($this->apiBase, '/') . '/instances/' . rawurlencode($this->instance) . '/token/' . rawurlencode($this->token) . '/send-text',
            ['phone' => $phone, 'message' => $text],
            $headers
        );
        if ($code >= 200 && $code < 300) {
            $j = json_decode($body, true);
            return $this->ok($j['messageId'] ?? ($j['zaapId'] ?? null));
        }
        return $this->fail($code, $body, $err);
    }
}
