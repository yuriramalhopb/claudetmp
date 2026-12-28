<?php
declare(strict_types=1);

namespace Lnk\Links;

use Lnk\Auditoria\Auditoria;
use Lnk\Nucleo\{Banco, ErroValidacao, Texto};
use DateTimeImmutable;

/** Bloqueios e inativações. Uma regra é encerrada, nunca apagada. */
final class Regras
{
    /** "Excluir" é uma inativação sem prazo com este motivo: o link sai do ar, mas nada é apagado. */
    public const EXCLUSAO = 'Excluído';

    public function __construct(private Banco $banco, private Auditoria $auditoria) {}

    /** Condição SQL "a URL u está excluída" (recebe um parâmetro: agora). */
    public static function sqlExcluida(): string
    {
        return "EXISTS(SELECT 1 FROM lnk_regra x WHERE x.keyword = u.keyword AND x.tipo = 'inativacao'
                AND x.motivo = '" . self::EXCLUSAO . "' AND x.encerrado_em IS NULL AND x.fim IS NULL AND x.inicio <= ?)";
    }

    public function excluida(string $keyword): bool
    {
        return (bool) $this->banco->valor(
            "SELECT 1 FROM lnk_regra WHERE keyword = ? AND tipo = 'inativacao' AND motivo = ?
                AND encerrado_em IS NULL AND fim IS NULL AND inicio <= ?",
            [$keyword, self::EXCLUSAO, date('Y-m-d H:i:s')]
        );
    }

    public function excluir(string $keyword): void
    {
        if ($this->excluida($keyword)) {
            throw new ErroValidacao('Esse link já foi excluído.');
        }
        $this->criar($keyword, 'inativacao', date('Y-m-d H:i:s'), null, self::EXCLUSAO);
    }

    /** Condição SQL "há regra em vigor" para a URL u (recebe dois parâmetros: agora, agora). */
    public static function sqlVigente(string $tipo): string
    {
        $tipo = $tipo === 'bloqueio' ? 'bloqueio' : 'inativacao';
        return "EXISTS(SELECT 1 FROM lnk_regra r WHERE r.keyword = u.keyword AND r.tipo = '$tipo'
                AND r.encerrado_em IS NULL AND r.inicio <= ? AND (r.fim IS NULL OR r.fim > ?))";
    }

    /** Regra em vigor agora (bloqueio tem prioridade) ou null se a URL está ativa. */
    public function vigente(string $keyword): ?array
    {
        $agora = date('Y-m-d H:i:s');
        return $this->banco->linha(
            "SELECT * FROM lnk_regra WHERE keyword = ? AND encerrado_em IS NULL AND inicio <= ? AND (fim IS NULL OR fim > ?)
             ORDER BY tipo = 'bloqueio' DESC, id DESC LIMIT 1",
            [$keyword, $agora, $agora]
        );
    }

    public function historico(string $keyword): array
    {
        return $this->banco->linhas('SELECT * FROM lnk_regra WHERE keyword = ? ORDER BY id DESC', [$keyword]);
    }

    public function contagem(): array
    {
        $agora = date('Y-m-d H:i:s');
        return $this->banco->linha(
            "SELECT COUNT(DISTINCT CASE WHEN tipo = 'bloqueio' THEN keyword END) AS bloqueadas,
                    COUNT(DISTINCT CASE WHEN tipo = 'inativacao' THEN keyword END) AS inativas
               FROM lnk_regra WHERE encerrado_em IS NULL AND inicio <= ? AND (fim IS NULL OR fim > ?)",
            [$agora, $agora]
        );
    }

    public function bloquear(string $keyword, string $motivo): void
    {
        if ($motivo === '') {
            throw new ErroValidacao('Informe o motivo do bloqueio.');
        }
        $this->criar($keyword, 'bloqueio', date('Y-m-d H:i:s'), null, $motivo);
    }

    /**
     * @param string $de   'AAAA-MM-DDTHH:MM' do formulário; vazio = agora
     * @param string $dias quantidade de dias; vazio = sem prazo
     * @return bool true quando ficou agendada para o futuro
     */
    public function inativar(string $keyword, string $de, string $dias, string $motivo): bool
    {
        $inicio = new DateTimeImmutable();
        if ($de !== '') {
            $inicio = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $de);
            if (!$inicio || $inicio->format('Y-m-d\TH:i') !== $de) {
                throw new ErroValidacao('Data de início inválida.');
            }
        }
        if ($dias !== '' && (!ctype_digit($dias) || (int) $dias < 1 || (int) $dias > 3650)) {
            throw new ErroValidacao('Dias deve ser um número de 1 a 3650, ou vazio para sem prazo.');
        }
        $fim = $dias === '' ? null : $inicio->modify('+' . (int) $dias . ' days');
        if ($fim && $fim <= new DateTimeImmutable()) {
            throw new ErroValidacao('Esse período já terminou.');
        }
        $this->criar($keyword, 'inativacao', $inicio->format('Y-m-d H:i:s'), $fim?->format('Y-m-d H:i:s'), $motivo);
        return $inicio > new DateTimeImmutable();
    }

    public function criar(string $keyword, string $tipo, string $inicio, ?string $fim, string $motivo): void
    {
        $motivo = Texto::corta($motivo, 255);
        $this->banco->executar(
            'INSERT INTO lnk_regra (keyword, tipo, inicio, fim, motivo, criado_por, criado_em) VALUES (?,?,?,?,?,?,?)',
            [$keyword, $tipo, $inicio, $fim, $motivo, (string) $this->auditoria->usuario, date('Y-m-d H:i:s')]
        );
        $this->auditoria->registrar(
            $tipo === 'bloqueio' ? 'url_bloqueada' : ($motivo === self::EXCLUSAO ? 'url_excluida' : 'url_inativada'),
            $keyword,
            ['inicio' => $inicio, 'fim' => $fim, 'motivo' => $motivo]
        );
    }

    /** Desbloqueia, reativa ou cancela um agendamento desta URL. */
    public function encerrar(int $id, string $keyword): void
    {
        $r = $this->banco->linha('SELECT * FROM lnk_regra WHERE id = ? AND keyword = ? AND encerrado_em IS NULL', [$id, $keyword]);
        if (!$r) {
            throw new ErroValidacao('Essa regra já foi encerrada.');
        }
        $this->banco->executar(
            'UPDATE lnk_regra SET encerrado_em = ?, encerrado_por = ? WHERE id = ?',
            [date('Y-m-d H:i:s'), (string) $this->auditoria->usuario, $id]
        );
        $acao = $r['tipo'] === 'bloqueio' ? 'url_desbloqueada' : ($r['motivo'] === self::EXCLUSAO ? 'url_restaurada' : 'url_reativada');
        $this->auditoria->registrar($acao, $keyword, ['regra' => $id]);
    }
}
