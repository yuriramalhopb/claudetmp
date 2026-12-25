<?php
declare(strict_types=1);

namespace Lnk\Rede;

use Lnk\Nucleo\Texto;

/**
 * IP real do visitante.
 *
 * X-Forwarded-For pode ser forjado por qualquer pessoa. Ele só é considerado
 * quando a conexão vem de um proxy listado em PROXIES_CONFIAVEIS.
 */
final class IpCliente
{
    public readonly string $ip;
    public readonly string $conexao;
    public readonly string $cadeia;

    public function __construct(string $remoteAddr, string $forwardedFor, string $proxies)
    {
        $this->conexao = self::normaliza($remoteAddr) ?? '0.0.0.0';
        $this->cadeia  = Texto::corta($forwardedFor, 500);
        $ip = $this->conexao;

        if ($forwardedFor !== '' && self::naLista($ip, $proxies)) {
            // Da direita (mais perto do servidor) para a esquerda, até sair da rede de proxies.
            foreach (array_reverse(explode(',', $forwardedFor)) as $item) {
                $candidato = self::normaliza($item);
                if ($candidato === null) {
                    break;
                }
                $ip = $candidato;
                if (!self::naLista($candidato, $proxies)) {
                    break;
                }
            }
        }
        $this->ip = $ip;
    }

    public static function normaliza(string $ip): ?string
    {
        $ip = trim($ip);
        if (preg_match('/^\[(.+)\](:\d+)?$/', $ip, $m) || preg_match('/^(\d+\.\d+\.\d+\.\d+):\d+$/', $ip, $m)) {
            $ip = $m[1];
        }
        if (preg_match('/^::ffff:(\d+\.\d+\.\d+\.\d+)$/i', $ip, $m)) {
            $ip = $m[1];
        }
        return filter_var($ip, FILTER_VALIDATE_IP) ? strtolower($ip) : null;
    }

    /** @param string $lista IPs ou redes CIDR separados por vírgula */
    public static function naLista(string $ip, string $lista): bool
    {
        foreach (preg_split('/[,\s]+/', $lista, -1, PREG_SPLIT_NO_EMPTY) as $rede) {
            if (self::naRede($ip, $rede)) {
                return true;
            }
        }
        return false;
    }

    private static function naRede(string $ip, string $rede): bool
    {
        [$base, $bits] = array_pad(explode('/', $rede, 2), 2, null);
        $a = @inet_pton($ip);
        $b = @inet_pton((string) $base);
        if ($a === false || $b === false || strlen($a) !== strlen($b)) {
            return false;
        }
        $max  = strlen($a) * 8;
        $bits = $bits === null ? $max : (int) $bits;
        if ($bits < 0 || $bits > $max) {
            return false;
        }
        $bytes = intdiv($bits, 8);
        if (strncmp($a, $b, $bytes) !== 0) {
            return false;
        }
        $resto = $bits % 8;
        if ($resto === 0) {
            return true;
        }
        $mascara = (0xff << (8 - $resto)) & 0xff;
        return (ord($a[$bytes]) & $mascara) === (ord($b[$bytes]) & $mascara);
    }
}
