<?php
declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Token de acesso do Serpro (OAuth2 client_credentials). O token dura ~1 hora, então é
 * pedido com Consumer Key + Consumer Secret e guardado em arquivo até perto de vencer.
 */
final class SerproToken
{
    /** @var callable(string, string): array{0:int,1:string}  (url, "Basic ...") => [status, corpo] */
    private $http;

    public function __construct(
        private readonly string $key,
        private readonly string $secret,
        private readonly string $url,
        private readonly string $cacheFile,
        ?callable $http = null,
    ) {
        $this->http = $http ?? [$this, 'curl'];
    }

    public function get(bool $refresh = false): string
    {
        if (!$refresh && is_file($this->cacheFile)) {
            $c = json_decode((string) file_get_contents($this->cacheFile), true);
            if (is_array($c) && ($c['expires_at'] ?? 0) > time() + 60 && is_string($c['token'] ?? null)) {
                return $c['token'];
            }
        }
        [$status, $body] = ($this->http)($this->url, 'Basic ' . base64_encode($this->key . ':' . $this->secret));
        $json = json_decode($body, true);
        if ($status !== 200 || !is_array($json) || empty($json['access_token'])) {
            throw new RuntimeException("Serpro recusou a chave/segredo (HTTP {$status}): " . mb_substr($body, 0, 200));
        }
        $payload = json_encode(['token' => $json['access_token'], 'expires_at' => time() + (int) ($json['expires_in'] ?? 3600)]);
        @file_put_contents($this->cacheFile, $payload, LOCK_EX);
        @chmod($this->cacheFile, 0600);
        return (string) $json['access_token'];
    }

    /** @return array{0:int,1:string} */
    private function curl(string $url, string $authorization): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => 'grant_type=client_credentials',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => ['Authorization: ' . $authorization, 'Content-Type: application/x-www-form-urlencoded', 'Accept: application/json'],
        ]);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return [$status, is_string($body) ? $body : ''];
    }
}
