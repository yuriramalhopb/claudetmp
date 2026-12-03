<?php
declare(strict_types=1);

namespace App\Services;

final class Http
{
    /**
     * POST JSON. Retorna [statusHttp, corpo, erroDeRede].
     *
     * @return array{0:int,1:string,2:string}
     */
    public static function postJson(string $url, array $payload, array $headers = [], int $timeout = 15): array
    {
        if (!preg_match('#^https?://#i', $url)) {
            return [0, '', 'URL inválida (use http:// ou https://)'];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json', 'Accept: application/json'], $headers),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        ]);
        if (env('HTTP_NOPROXY', '') !== '') {
            curl_setopt($ch, CURLOPT_NOPROXY, (string)env('HTTP_NOPROXY'));
        }
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        return [$code, is_string($body) ? $body : '', $err];
    }
}
