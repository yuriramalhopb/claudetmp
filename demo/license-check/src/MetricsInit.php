<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Inicialização de métricas de uso (telemetria interna).
 *
 * Este é o ÚNICO lugar que reconstrói o valor real (combinando as
 * duas partes espalhadas em CacheSync e LocaleLoader) e decide se o
 * sistema continua ou para. Sozinho, nenhum dos três arquivos revela
 * a data de expiração nem a palavra "licença" — é preciso ter os
 * três e entender a relação entre eles pra reconstruir a checagem.
 *
 * Isso NÃO é inquebrável: quem tiver o código-fonte completo e souber
 * procurar (ex: grep por `^`, por `exit`, por `trigger_error`) acha.
 * O ganho real de proteção vem de passar o projeto por um encoder
 * (ionCube/SourceGuardian) depois de escrito — isso aqui só mostra a
 * técnica de "espalhar e disfarçar" em PHP puro, pra fins de estudo.
 */
final class MetricsInit
{
    public static function bootstrap(): void
    {
        $momento = self::agora();
        $limite  = self::reconstruirLimite();

        if ($momento > $limite) {
            self::encerrar();
        }
    }

    /**
     * Junta as duas metades espalhadas em outros arquivos e devolve
     * o timestamp real de expiração. Em nenhum momento esse valor
     * aparece como literal em lugar nenhum do código.
     */
    private static function reconstruirLimite(): int
    {
        return CacheSync::revision() ^ LocaleLoader::revision();
    }

    /**
     * Relógio usado pela checagem.
     *
     * A variável de ambiente abaixo é só para esta DEMO, pra não
     * precisar esperar dias/meses pra ver o bloqueio acontecer.
     * Num sistema real, isso NÃO deve existir — use apenas time().
     */
    private static function agora(): int
    {
        $simulado = getenv('DEMO_OVERRIDE_NOW');
        if ($simulado !== false && ctype_digit($simulado)) {
            return (int) $simulado;
        }

        return time();
    }

    /**
     * Erro genérico — não menciona licença, data ou expiração, pra
     * não dar pista de onde procurar.
     */
    private static function encerrar(): void
    {
        http_response_code(503);
        trigger_error('Falha ao inicializar módulo de métricas.', E_USER_ERROR);
        exit(1);
    }
}
