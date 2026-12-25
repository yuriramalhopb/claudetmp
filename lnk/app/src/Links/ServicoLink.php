<?php
declare(strict_types=1);

namespace Lnk\Links;

use Lnk\Auditoria\Auditoria;
use Lnk\Nucleo\{Config, ErroValidacao, Texto};
use Lnk\Rede\IpCliente;
use DateTimeImmutable;

/** Regras de negócio para criar uma URL curta. */
final class ServicoLink
{
    public function __construct(
        private Links $links,
        private Regras $regras,
        private GeradorChave $gerador,
        private Auditoria $auditoria,
        private IpCliente $ip,
        private Config $config,
    ) {}

    /** @param string $validaAte AAAA-MM-DD; vazio = sem prazo. @return string chave criada */
    public function criar(string $url, string $chave, string $titulo, string $validaAte): string
    {
        $this->validarUrl($url);
        $inativaEm = $this->fimDaValidade($validaAte);
        $titulo = Texto::corta($titulo !== '' ? $titulo : $url, 500);
        $inserir = fn (string $k) => !$this->reservada($k) && $this->links->inserir($k, $url, $titulo, $this->ip->ip);

        $chave = mb_strtolower($chave);
        if ($chave === '') {
            $chave = $this->gerador->gerar($inserir)
                ?? throw new ErroValidacao('Não foi possível gerar uma chave. Informe uma manualmente.');
        } else {
            if (!preg_match('/^[a-z0-9-]{1,100}$/', $chave)) {
                throw new ErroValidacao('A chave aceita só letras sem acento, números e hífen.');
            }
            if ($this->reservada($chave)) {
                throw new ErroValidacao("A chave “{$chave}” é reservada.");
            }
            if (!$inserir($chave)) {
                throw new ErroValidacao("A chave “{$chave}” já existe. Escolha outra.");
            }
        }

        $this->auditoria->registrar('url_criada', $chave, ['url' => $url]);
        if ($inativaEm) {
            $this->regras->criar($chave, 'inativacao', $inativaEm, null, 'Validade definida na criação');
        }
        return $chave;
    }

    private function reservada(string $chave): bool
    {
        $lista = preg_split('/[,\s]+/', mb_strtolower($this->config->get('PALAVRAS_RESERVADAS')), -1, PREG_SPLIT_NO_EMPTY);
        return in_array($chave, [...$lista, '_', 'admin', 'assets', 'stats', 'manual'], true);
    }

    private function validarUrl(string $url): void
    {
        if (strlen($url) > 65000 || preg_match('/[\x00-\x20\x7f]/', $url)) {
            throw new ErroValidacao('A URL não pode ter espaços nem caracteres de controle.');
        }
        $p = parse_url($url);
        if (!$p || !in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true) || empty($p['host'])) {
            throw new ErroValidacao('Informe uma URL completa, começando com http:// ou https://');
        }
        if (strcasecmp($p['host'], (string) parse_url($this->config->get('SITE_URL'), PHP_URL_HOST)) === 0) {
            throw new ErroValidacao('Esse endereço já é do encurtador.');
        }
    }

    private function fimDaValidade(string $validaAte): ?string
    {
        if ($validaAte === '') {
            return null;
        }
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $validaAte);
        if (!$d || $d->format('Y-m-d') !== $validaAte || $validaAte < date('Y-m-d')) {
            throw new ErroValidacao('A data de validade precisa ser hoje ou depois.');
        }
        return $d->modify('+1 day')->format('Y-m-d H:i:s');
    }
}
