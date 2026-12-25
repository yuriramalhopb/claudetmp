<?php
declare(strict_types=1);

namespace Lnk\Nucleo;

final class Config
{
    /** @param array<string,string> $valores */
    public function __construct(private array $valores = []) {}

    public static function doArquivo(string $arquivo): self
    {
        $valores = [];
        foreach (is_readable($arquivo) ? file($arquivo, FILE_IGNORE_NEW_LINES) : [] as $linha) {
            if (preg_match('/^\s*([A-Z][A-Z0-9_]*)\s*=(.*)$/', $linha, $m)) {
                $valores[$m[1]] = trim(trim($m[2]), "\"'");
            }
        }
        return new self($valores);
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
