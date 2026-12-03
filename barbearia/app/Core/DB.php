<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/** Camada fina sobre PDO MySQL: sempre prepared statements. */
final class DB
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            env('DB_HOST', '127.0.0.1'),
            (int)env('DB_PORT', '3306'),
            env('DB_NAME', 'barbearia')
        );
        self::$pdo = new PDO($dsn, (string)env('DB_USER', 'root'), (string)env('DB_PASS', ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        // O fuso do MySQL acompanha o do PHP para que NOW()/CURRENT_TIMESTAMP batam com now().
        self::$pdo->exec("SET NAMES utf8mb4, time_zone = '" . date('P') . "', sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
        return self::$pdo;
    }

    public static function setPdo(?PDO $pdo): void
    {
        self::$pdo = $pdo;
    }

    public static function all(string $sql, array $params = []): array
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        $row = $st->fetch();
        return $row === false ? null : $row;
    }

    public static function val(string $sql, array $params = []): mixed
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        $v = $st->fetchColumn();
        return $v === false ? null : $v;
    }

    /** Executa e devolve o número de linhas afetadas. */
    public static function run(string $sql, array $params = []): int
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return $st->rowCount();
    }

    public static function insert(string $table, array $data): int
    {
        self::ident($table);
        $cols = array_keys($data);
        array_map([self::class, 'ident'], $cols);
        $sql = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES (' . self::in($cols) . ')';
        self::run($sql, array_values($data));
        return (int)self::pdo()->lastInsertId();
    }

    public static function update(string $table, int|string $id, array $data, string $pk = 'id'): int
    {
        self::ident($table);
        self::ident($pk);
        if (!$data) {
            return 0;
        }
        $sets = [];
        foreach (array_keys($data) as $c) {
            self::ident($c);
            $sets[] = '`' . $c . '` = ?';
        }
        $sql = 'UPDATE `' . $table . '` SET ' . implode(', ', $sets) . ' WHERE `' . $pk . '` = ?';
        return self::run($sql, [...array_values($data), $id]);
    }

    public static function delete(string $table, int|string $id, string $pk = 'id'): int
    {
        self::ident($table);
        self::ident($pk);
        return self::run('DELETE FROM `' . $table . '` WHERE `' . $pk . '` = ?', [$id]);
    }

    /** "?,?,?" para IN (...) */
    public static function in(array $values): string
    {
        return implode(',', array_fill(0, max(1, count($values)), '?'));
    }

    public static function tx(callable $fn): mixed
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $r = $fn();
            $pdo->commit();
            return $r;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function ident(string $name): void
    {
        if (!preg_match('/^[a-z_][a-z0-9_]*$/i', $name)) {
            throw new \InvalidArgumentException('Identificador inválido: ' . $name);
        }
    }
}
