<?php
declare(strict_types=1);

namespace App\Services\Whatsapp;

use App\Services\Http;

/** Evolution API v2 (self-hosted): POST /message/sendText/{instance}. */
final class EvolutionDriver extends Driver
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly string $instance,
        private readonly string $apiKey
    ) {
    }

    public function send(string $phone, string $text, ?string $template = null, array $params = []): array
    {
        if ($this->baseUrl === '' || $this->instance === '' || $this->apiKey === '') {
            return ['ok' => false, 'id' => null, 'error' => 'Evolution API sem URL, instância ou chave.'];
        }
        [$code, $body, $err] = Http::postJson(
            rtrim($this->baseUrl, '/') . '/message/sendText/' . rawurlencode($this->instance),
            ['number' => $phone, 'text' => $text],
            ['apikey: ' . $this->apiKey]
        );
        if ($code >= 200 && $code < 300) {
            $j = json_decode($body, true);
            return $this->ok($j['key']['id'] ?? ($j['id'] ?? null));
        }
        return $this->fail($code, $body, $err);
    }
}
