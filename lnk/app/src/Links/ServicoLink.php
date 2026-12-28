<?php
declare(strict_types=1);

namespace Lnk\Links;

use Lnk\Auditoria\Auditoria;
use Lnk\Nucleo\{Banco, Config, ErroValidacao, Texto};
use Lnk\Rede\IpCliente;
use DateTimeImmutable;

/** Regras de negócio para criar e editar uma URL curta. */
final class ServicoLink
{
    public function __construct(
        private Banco $banco,
        private Links $links,
        private Regras $regras,
        private GeradorChave $gerador,
        private Destino $destino,
        private Auditoria $auditoria,
        private IpCliente $ip,
        private Config $config,
    ) {}

    /** @param string $validaAte AAAA-MM-DD; vazio = sem prazo. @return string chave criada */
    public function criar(string $url, string $chave, string $titulo, string $validaAte, bool $confirmado = false, bool $aleatoria = false): string
    {
        $externo = $this->destino->validar($url, $confirmado);
        $inativaEm = $this->fimDaValidade($validaAte);
        $titulo = Texto::corta($titulo !== '' ? $titulo : $url, 500);
        $inserir = fn (string $k) => !$this->reservada($k) && $this->links->inserir($k, $url, $titulo, $this->ip->ip);

        $chave = mb_strtolower($chave);
        // Link, auditoria e validade entram juntos ou não entram.
        $this->banco->transacao(function () use (&$chave, $url, $inserir, $externo, $inativaEm, $aleatoria) {
            if ($chave === '') {
                $chave = $this->gerador->gerar($inserir, $aleatoria)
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

            $this->auditoria->registrar('url_criada', $chave, ['url' => $url] + ($externo ? ['externo' => 'confirmado'] : []));
            if ($inativaEm) {
                $this->regras->criar($chave, 'inativacao', $inativaEm, null, 'Validade definida na criação');
            }
        });
        return $chave;
    }

    /**
     * Troca destino e/ou título; o que havia antes fica na auditoria.
     * @param string|null $novoTitulo null = não mexer no título
     */
    public function editar(array $link, string $novaUrl, ?string $novoTitulo, bool $confirmado): void
    {
        $antigo = (string) $link['title'];
        // Título automático (igual ao endereço) acompanha a mudança.
        $automatico = $antigo === Texto::corta($link['url'], 500);
        if ($novoTitulo === null || ($automatico && $novoTitulo === $antigo)) {
            $titulo = $automatico ? Texto::corta($novaUrl, 500) : $antigo;
        } else {
            $titulo = Texto::corta($novoTitulo !== '' ? $novoTitulo : $novaUrl, 500);
        }
        $mudouUrl = $novaUrl !== $link['url'];
        if (!$mudouUrl && $titulo === $antigo) {
            throw new ErroValidacao('Nada foi alterado.');
        }
        $externo = $mudouUrl && $this->destino->validar($novaUrl, $confirmado);

        $this->banco->transacao(function () use ($link, $novaUrl, $titulo, $antigo, $mudouUrl, $externo) {
            $this->links->atualizarDestino($link['keyword'], $novaUrl, $titulo);
            $this->auditoria->registrar(
                'url_editada',
                $link['keyword'],
                ($mudouUrl ? ['antes' => $link['url'], 'depois' => $novaUrl] : [])
                + ($titulo !== $antigo ? ['titulo antes' => $antigo, 'titulo depois' => $titulo] : [])
                + ($externo ? ['externo' => 'confirmado'] : [])
            );
        });
    }

    private function reservada(string $chave): bool
    {
        $lista = preg_split('/[,\s]+/', mb_strtolower($this->config->get('PALAVRAS_RESERVADAS')), -1, PREG_SPLIT_NO_EMPTY);
        return in_array($chave, [...$lista, '_', 'admin', 'assets', 'stats', 'manual'], true);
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
