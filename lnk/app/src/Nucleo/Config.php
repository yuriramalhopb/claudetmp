<?php
declare(strict_types=1);

namespace Lnk\Nucleo;

final class Config
{
    /** @param array<string,string> $valores */
    public function __construct(private array $valores = []) {}

    /** Lê o config.php, que termina em `return [ ... ];`. Sem o arquivo, ficam os padrões. */
    public static function doArquivo(string $arquivo): self
    {
        $valores = is_readable($arquivo) ? require $arquivo : [];
        if (!is_array($valores)) {
            throw new \RuntimeException("$arquivo precisa terminar em return [ ... ];");
        }
        // Listas (redes, proxies, domínios) também podem ser escritas como array.
        return new self(array_map(fn ($v) => is_array($v) ? implode(',', $v) : (string) $v, $valores));
    }

    public function get(string $chave, string $padrao = ''): string
    {
        $v = $this->valores[$chave] ?? getenv($chave);
        return ($v === false || $v === '') ? $padrao : (string) $v;
    }

    /** Caminho base quando o sistema fica numa subpasta (ex.: https://site/l/). */
    public function caminhoBase(): string
    {
        return rtrim((string) parse_url($this->get('SITE_URL'), PHP_URL_PATH), '/');
    }

    public function url(string $rota = '', array $params = []): string
    {
        $params = array_filter($params, fn ($v) => $v !== '' && $v !== null);
        return $this->caminhoBase() . '/' . $rota . ($params ? '?' . http_build_query($params) : '');
    }

    public function urlCurta(string $keyword): string
    {
        return rtrim($this->get('SITE_URL'), '/') . '/' . rawurlencode($keyword);
    }
}
