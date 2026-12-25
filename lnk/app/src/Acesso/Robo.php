<?php
declare(strict_types=1);

namespace Lnk\Acesso;

/** Reconhece robôs e prévias de link, que não são acessos de pessoas. */
final class Robo
{
    private const PADRAO = '/(?<!cu)bot\b|crawl|spider|slurp|preview|facebookexternalhit|^WhatsApp\/|^TelegramBot'
        . '|Google-Read-Aloud|HeadlessChrome|^curl\/|^Wget\/|python-requests|Go-http-client|uptime/i';

    public static function reconhece(string $navegador): bool
    {
        return (bool) preg_match(self::PADRAO, $navegador);
    }
}
