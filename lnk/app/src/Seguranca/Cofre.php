<?php
declare(strict_types=1);

namespace Lnk\Seguranca;

use Lnk\Nucleo\Config;

/** Usa APP_CHAVE (config.php) para assinar a auditoria. */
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

    private function chave(string $uso): string
    {
        if (!$this->pronto()) {
            throw new \RuntimeException('APP_CHAVE ausente ou com menos de 32 caracteres no config.php');
        }
        return hash_hmac('sha256', $uso, $this->config->get('APP_CHAVE'), true);
    }
}
