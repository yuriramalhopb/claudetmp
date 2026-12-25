<?php
declare(strict_types=1);

namespace Lnk\Auditoria;

use Lnk\Nucleo\{Banco, Pagina, Requisicao, Texto};
use Lnk\Rede\IpCliente;

/** Trilha de auditoria: só inclui e consulta. Não existe método para alterar ou apagar. */
final class Auditoria
{
    public ?string $usuario = null;

    public function __construct(private Banco $banco, private IpCliente $ip, private Requisicao $req) {}

    public function registrar(string $acao, ?string $keyword = null, array $detalhes = []): void
    {
        $this->banco->executar(
            'INSERT INTO lnk_auditoria (data_hora, usuario, acao, keyword, ip, ip_conexao, cadeia_proxy, user_agent, detalhes)
             VALUES (?,?,?,?,?,?,?,?,?)',
            [
                date('Y-m-d H:i:s'),
                $this->usuario,
                $acao,
                $keyword,
                $this->ip->ip,
                $this->ip->conexao,
                $this->ip->cadeia,
                $this->req->navegador(),
                $detalhes ? json_encode($detalhes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) : null,
            ]
        );
    }

    public function falhasDeLogin(string $ip, int $minutos): int
    {
        return (int) $this->banco->valor(
            "SELECT COUNT(*) FROM lnk_auditoria WHERE acao = 'login_falha' AND ip = ? AND data_hora > ?",
            [$ip, date('Y-m-d H:i:s', time() - $minutos * 60)]
        );
    }

    /** @param array{acao:string,usuario:string,k:string,ip:string,de:string,ate:string} $filtro */
    public function buscar(array $filtro, int $pagina): Pagina
    {
        $sql = 'SELECT * FROM lnk_auditoria WHERE 1=1';
        $params = [];
        $condicoes = [
            'acao' => 'acao = ?', 'usuario' => 'usuario = ?', 'k' => 'keyword = ?', 'ip' => 'ip = ?',
            'de' => 'data_hora >= ?', 'ate' => 'data_hora <= ?',
        ];
        foreach ($condicoes as $campo => $condicao) {
            if ($filtro[$campo] !== '') {
                $sql .= " AND $condicao";
                $params[] = $filtro[$campo] . match ($campo) { 'de' => ' 00:00:00', 'ate' => ' 23:59:59', default => '' };
            }
        }
        return $this->banco->pagina("$sql ORDER BY id DESC", $params, $pagina);
    }
}
