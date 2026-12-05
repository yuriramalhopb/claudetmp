<?php
declare(strict_types=1);

namespace App\Directory;

final class DirectoryFactory
{
    private static ?Directory $inst = null;

    public static function get(): Directory
    {
        if (self::$inst === null) {
            $driver = env('AD_DRIVER', 'ldap');
            if ($driver === 'mock') {
                if (env('APP_ENV', 'production') === 'production') {
                    throw new \RuntimeException('AD_DRIVER=mock é só para demonstração e fica bloqueado com APP_ENV=production.');
                }
                self::$inst = new MockDirectory();
            } else {
                self::$inst = new LdapDirectory();
            }
        }
        return self::$inst;
    }

    public static function set(Directory $d): void
    {
        self::$inst = $d;
    }
}
