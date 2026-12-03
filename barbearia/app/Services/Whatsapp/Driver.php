<?php
declare(strict_types=1);

namespace App\Services\Whatsapp;

abstract class Driver
{
    /**
     * @param string      $phone    número com DDI, só dígitos (ex.: 5511999998888)
     * @param string      $text     mensagem já renderizada
     * @param string|null $template nome do modelo aprovado (só Cloud API)
     * @param string[]    $params   variáveis do modelo, na ordem {{1}}, {{2}}...
     * @return array{ok:bool,id:?string,error:?string}
     */
    abstract public function send(string $phone, string $text, ?string $template = null, array $params = []): array;

    /** Descrição amigável de erro HTTP (inclui trecho da resposta do provedor). */
    protected function fail(int $code, string $body, string $netErr): array
    {
        if ($code === 0) {
            return ['ok' => false, 'id' => null, 'error' => 'Sem conexão com o provedor: ' . ($netErr ?: 'erro de rede')];
        }
        $snippet = mb_substr(trim(preg_replace('/\s+/', ' ', $body) ?? ''), 0, 300);
        return ['ok' => false, 'id' => null, 'error' => 'HTTP ' . $code . ($snippet !== '' ? ': ' . $snippet : '')];
    }

    protected function ok(?string $id): array
    {
        return ['ok' => true, 'id' => $id !== null ? mb_substr($id, 0, 120) : null, 'error' => null];
    }
}
