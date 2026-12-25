<?php
declare(strict_types=1);

namespace Lnk\Acesso;

/** Identifica aparelho, navegador e sistema pelo texto enviado pelo navegador. */
final class Navegador
{
    // A ordem importa: quase todos se anunciam também como Chrome ou Safari.
    private const NAVEGADORES = [
        'WhatsApp' => '/WhatsApp/', 'Instagram' => '/Instagram/', 'Facebook' => '/FBAN|FBAV/',
        'Edge' => '/Edg(A|iOS)?\//', 'Opera' => '/OPR\/|Opera/', 'Samsung' => '/SamsungBrowser/',
        'Firefox' => '/Firefox\/|FxiOS/', 'Chrome' => '/Chrome\/|CriOS/', 'Safari' => '/Safari\//',
    ];

    private const SISTEMAS = [
        'Android' => '/Android/', 'iOS' => '/iPhone|iPad|iPod/', 'Windows' => '/Windows/',
        'macOS' => '/Macintosh|Mac OS X/', 'Linux' => '/Linux|X11|CrOS/',
    ];

    public static function navegador(string $ua): string
    {
        return self::achar(self::NAVEGADORES, $ua);
    }

    public static function sistema(string $ua): string
    {
        return self::achar(self::SISTEMAS, $ua);
    }

    public static function aparelho(string $ua): string
    {
        return match (true) {
            (bool) preg_match('/iPad|Tablet|Android(?!.*Mobi)/', $ua) => 'Tablet',
            (bool) preg_match('/Mobi|iPhone|iPod|Android/', $ua)      => 'Celular',
            (bool) preg_match('/Windows|Macintosh|X11|CrOS/', $ua)    => 'Computador',
            default => 'Outro',
        };
    }

    private static function achar(array $lista, string $ua): string
    {
        foreach ($lista as $nome => $padrao) {
            if (preg_match($padrao, $ua)) {
                return $nome;
            }
        }
        return 'Outro';
    }
}
