<?php
declare(strict_types=1);

namespace Lnk\Auditoria;

use Lnk\Nucleo\{Banco, Pagina, Requisicao};
use Lnk\Rede\IpCliente;
use Lnk\Seguranca\Cofre;
use Generator;

/**
 * Trilha de auditoria: só inclui e consulta.
 *
 * Cada registro leva um selo (HMAC) calculado sobre o próprio conteúdo e o selo
 * anterior. Alterar, remover ou inserir uma linha por fora quebra a corrente.
 */
final class Auditoria
{
    public ?string $usuario = null;

    public const ACOES = [
        'login' => 'Entrou', 'login_falha' => 'Senha errada', 'login_bloqueado' => 'Login travado', 'logout' => 'Saiu',
        'url_criada' => 'Criou URL', 'url_editada' => 'Editou destino', 'url_bloqueada' => 'Bloqueou URL',
        'url_desbloqueada' => 'Desbloqueou URL', 'url_inativada' => 'Inativou URL', 'url_reativada' => 'Reativou URL',
        'acesso_bloqueado' => 'Tentou URL bloqueada', 'acesso_inativo' => 'Tentou URL inativa',
        'usuario_criado' => 'Criou usuário', 'usuario_alterado' => 'Alterou usuário', 'senha_alterada' => 'Alterou senha',
        '2fa_ativado' => 'Ativou 2º fator', '2fa_desativado' => 'Desligou 2º fator',
        'token_criado' => 'Criou token', 'token_alterado' => 'Alterou token', 'exportacao_csv' => 'Exportou CSV',
    ];

    private const CAMPOS = ['data_hora', 'usuario', 'acao', 'keyword', 'ip', 'ip_conexao', 'cadeia_proxy', 'user_agent', 'detalhes'];

    public function __construct(
        private Banco $banco,
        private IpCliente $ip,
        private Requisicao $req,
        private Cofre $cofre,
        private bool $syslog = false,
    ) {}

    public function registrar(string $acao, ?string $keyword = null, array $detalhes = []): void
    {
        $linha = [
            date('Y-m-d H:i:s'),
            $this->usuario,
            $acao,
            $keyword,
            $this->ip->ip,
            $this->ip->conexao,
            $this->ip->cadeia,
            $this->req->navegador(),
            $detalhes ? json_encode($detalhes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) : null,
        ];

        $this->banco->transacao(function () use ($linha) {
            // A linha do topo fica travada até o fim: dois registros nunca usam o mesmo selo anterior.
            $anterior = (string) $this->banco->valor('SELECT ultimo_selo FROM lnk_auditoria_topo WHERE id = 1 FOR UPDATE');
            $selo = $this->selo($linha, $anterior);
            $this->banco->executar(
                'INSERT INTO lnk_auditoria (' . implode(', ', self::CAMPOS) . ', selo_anterior, selo) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                [...$linha, $anterior, $selo]
            );
            $id = $this->banco->pdo()->lastInsertId();
            $this->banco->executar('UPDATE lnk_auditoria_topo SET ultimo_selo = ?, prova = ? WHERE id = 1', [$selo, $this->prova($selo)]);
            // Cópia fora do banco: permite provar depois que um registro existiu.
            if ($this->syslog) {
                syslog(LOG_INFO, "lnk-auditoria id=$id selo=$selo");
            }
        });
    }

    /** Impede que alguém apague o fim da trilha e apenas aponte o topo para um selo antigo. */
    private function prova(string $selo): string
    {
        return $this->cofre->assinar("topo|$selo");
    }

    private function selo(array $linha, string $anterior): string
    {
        $valores = array_map(fn ($v) => $v === null ? null : (string) $v, [...$linha, $anterior]);
        return $this->cofre->assinar(json_encode($valores, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
    }

    /** @return array{conferidos:int, sem_selo:int, problema:?string} */
    public function verificarIntegridade(): array
    {
        // Lido antes: registros que chegarem durante a conferência não atrapalham.
        $linhaTopo = $this->banco->linha('SELECT ultimo_selo, prova FROM lnk_auditoria_topo WHERE id = 1');
        $topo = (string) ($linhaTopo['ultimo_selo'] ?? '');
        $anterior = '';
        $achouTopo = $topo === '';
        $conferidos = $semSelo = 0;
        $ultimoId = 0;
        $problema = null;

        do {
            $linhas = $this->banco->linhas('SELECT * FROM lnk_auditoria WHERE id > ? ORDER BY id LIMIT 5000', [$ultimoId]);
            foreach ($linhas as $r) {
                $ultimoId = $r['id'];
                if ($r['selo'] === null) {
                    if ($conferidos === 0) {   // registros anteriores à assinatura
                        $semSelo++;
                        continue;
                    }
                    $problema = "O registro {$r['id']} está sem selo: foi incluído por fora do sistema.";
                } elseif ($r['selo_anterior'] !== $anterior) {
                    $problema = "Corrente quebrada antes do registro {$r['id']}: algo foi removido ou incluído.";
                } elseif (!hash_equals($this->selo(array_map(fn ($c) => $r[$c], self::CAMPOS), $anterior), $r['selo'])) {
                    $problema = "O registro {$r['id']} foi alterado (ou a APP_CHAVE mudou).";
                }
                if ($problema) {
                    break 2;
                }
                $anterior = $r['selo'];
                $achouTopo = $achouTopo || $r['selo'] === $topo;
                $conferidos++;
            }
        } while (count($linhas) === 5000);

        if (!$problema && (!$achouTopo || ($topo !== '' && !hash_equals($this->prova($topo), (string) $linhaTopo['prova'])))) {
            $problema = 'Os registros mais recentes foram removidos.';
        }
        if (!$problema && $conferidos === 0 && $semSelo > 0) {
            $problema = 'Nenhum registro tem selo: a assinatura foi retirada ou a atualização ainda não gravou nada.';
        }
        return ['conferidos' => $conferidos, 'sem_selo' => $semSelo, 'problema' => $problema];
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
        [$sql, $params] = $this->consulta($filtro);
        return $this->banco->pagina($sql, $params, $pagina);
    }

    public function exportar(array $filtro): Generator
    {
        [$sql, $params] = $this->consulta($filtro);
        yield from $this->banco->fluxo($sql, $params);
    }

    /** Quantidade de cada ação num intervalo (para os relatórios). */
    public function contarPorAcao(string $de, string $ate): array
    {
        $linhas = $this->banco->linhas(
            'SELECT acao, COUNT(*) AS n FROM lnk_auditoria WHERE data_hora BETWEEN ? AND ? GROUP BY acao',
            [$de, $ate]
        );
        return array_column($linhas, 'n', 'acao');
    }

    private function consulta(array $filtro): array
    {
        $sql = 'SELECT * FROM lnk_auditoria WHERE 1=1';
        $params = [];
        $condicoes = [
            'acao' => 'acao = ?', 'usuario' => 'usuario = ?', 'k' => 'keyword = ?', 'ip' => 'ip = ?',
            'de' => 'data_hora >= ?', 'ate' => 'data_hora <= ?',
        ];
        foreach ($condicoes as $campo => $condicao) {
            if (($filtro[$campo] ?? '') !== '') {
                $sql .= " AND $condicao";
                $params[] = $filtro[$campo] . match ($campo) { 'de' => ' 00:00:00', 'ate' => ' 23:59:59', default => '' };
            }
        }
        return ["$sql ORDER BY id DESC", $params];
    }
}
