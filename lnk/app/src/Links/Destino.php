<?php
declare(strict_types=1);

namespace Lnk\Links;

use Lnk\Nucleo\{Config, DominioExterno, ErroValidacao};

/** Decide se um endereço pode ser destino de uma URL curta. */
final class Destino
{
    public function __construct(private Config $config) {}

    /** @return bool true quando é de fora dos domínios permitidos e o usuário confirmou */
    public function validar(string $url, bool $confirmado): bool
    {
        if (strlen($url) > 65000 || preg_match('/[\x00-\x20\x7f]/', $url)) {
            throw new ErroValidacao('A URL não pode ter espaços nem caracteres de controle.');
        }
        $p = parse_url($url);
        if (!$p || !in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true) || empty($p['host'])) {
            throw new ErroValidacao('Informe uma URL completa, começando com http:// ou https://');
        }
        // "usuario@" e "\" fazem o navegador ir para um site diferente do que parece.
        $antesDaConsulta = strtok($url, '?#');
        if (isset($p['user']) || isset($p['pass']) || str_contains($antesDaConsulta, '\\') || str_contains($p['host'], '%')) {
            throw new ErroValidacao('A URL tem um formato enganoso (usuário, “\” ou “%” no endereço do site).');
        }
        $host = rtrim(strtolower($p['host']), '.');
        if ($host === strtolower((string) parse_url($this->config->get('SITE_URL'), PHP_URL_HOST))) {
            throw new ErroValidacao('Esse endereço já é do encurtador.');
        }
        if ($this->permitido($host)) {
            return false;
        }
        if ($this->config->get('DOMINIOS_MODO', 'avisar') === 'recusar') {
            throw new ErroValidacao("O site $host não está entre os domínios permitidos.");
        }
        if (!$confirmado) {
            throw new DominioExterno("Atenção: $host é um site de fora. Confira o endereço e marque a confirmação.");
        }
        return true;
    }

    private function permitido(string $host): bool
    {
        $lista = preg_split('/[,\s]+/', strtolower($this->config->get('DOMINIOS_PERMITIDOS')), -1, PREG_SPLIT_NO_EMPTY);
        foreach ($lista as $dominio) {
            $dominio = ltrim($dominio, '*.');
            if ($host === $dominio || str_ends_with($host, ".$dominio")) {
                return true;
            }
        }
        return $lista === [];
    }
}
