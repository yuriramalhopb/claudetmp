<?php
declare(strict_types=1);

namespace Lnk\Links;

use Lnk\Nucleo\Banco;

/**
 * Sem pedido explícito, mantém o comportamento do sistema atual: aleatória se o plugin estiver ativo,
 * senão sequencial.
 */
final class GeradorChave
{
    private const ALFABETO = '0123456789abcdefghijklmnopqrstuvwxyz';
    /** Mínimo de caracteres quando a pessoa pede um código aleatório. */
    private const MINIMO_ALEATORIA = 18;

    public function __construct(private Banco $banco) {}

    /**
     * Chama $tentar com chaves candidatas até uma ser aceita.
     * @param callable(string):bool $tentar
     */
    public function gerar(callable $tentar, bool $aleatoria = false): ?string
    {
        $tamanho = $this->tamanhoAleatorio();
        if ($aleatoria) {
            $tamanho = max($tamanho, self::MINIMO_ALEATORIA);
        }
        $proximo = (int) ($this->opcao('next_id') ?? 1);

        for ($i = 0; $i < 1000; $i++) {
            $chave = $tamanho ? $this->aleatoria($tamanho) : base_convert((string) $proximo++, 10, 36);
            if ($tentar($chave)) {
                if (!$tamanho) {
                    $this->banco->executar(
                        "UPDATE {$this->banco->tabela('options')} SET option_value = ?
                          WHERE option_name = 'next_id' AND CAST(option_value AS UNSIGNED) < ?",
                        [(string) $proximo, $proximo]
                    );
                }
                return $chave;
            }
        }
        return null;
    }

    private function aleatoria(int $tamanho): string
    {
        $chave = '';
        for ($i = 0; $i < $tamanho; $i++) {
            $chave .= self::ALFABETO[random_int(0, 35)];
        }
        return $chave;
    }

    private function tamanhoAleatorio(): int
    {
        $plugins = @unserialize((string) $this->opcao('active_plugins'), ['allowed_classes' => false]);
        foreach (is_array($plugins) ? $plugins : [] as $p) {
            if (str_starts_with((string) $p, 'random-shorturls/')) {
                return max(3, (int) ($this->opcao('random_shorturls_length') ?? 5));
            }
        }
        return 0;
    }

    private function opcao(string $nome): ?string
    {
        return $this->banco->valor(
            "SELECT option_value FROM {$this->banco->tabela('options')} WHERE option_name = ? LIMIT 1",
            [$nome]
        );
    }
}
