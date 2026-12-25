<?php
declare(strict_types=1);

namespace Lnk\Seguranca;

use Lnk\Nucleo\Config;

/** Usa APP_CHAVE (.env) para assinar a auditoria e cifrar o segredo do segundo fator. */
final class Cofre
{
    public function __construct(private Config $config) {}

    public function pronto(): bool
    {
        return strlen($this->config->get('APP_CHAVE')) >= 32;
    }

    public function assinar(string $dados): string
    {
        return hash_hmac('sha256', $dados, $this->chave('auditoria'));
    }

    public function cifrar(string $texto): string
    {
        $iv = random_bytes(12);
        $cifrado = openssl_encrypt($texto, 'aes-256-gcm', $this->chave('cofre'), OPENSSL_RAW_DATA, $iv, $marca);
        return base64_encode($iv . $marca . $cifrado);
    }

    public function abrir(string $pacote): ?string
    {
        $bruto = (string) base64_decode($pacote, true);
        $texto = strlen($bruto) > 28
            ? openssl_decrypt(substr($bruto, 28), 'aes-256-gcm', $this->chave('cofre'), OPENSSL_RAW_DATA, substr($bruto, 0, 12), substr($bruto, 12, 16))
            : false;
        return $texto === false ? null : $texto;
    }

    private function chave(string $uso): string
    {
        if (!$this->pronto()) {
            throw new \RuntimeException('APP_CHAVE ausente ou com menos de 32 caracteres no .env');
        }
        return hash_hmac('sha256', $uso, $this->config->get('APP_CHAVE'), true);
    }
}
