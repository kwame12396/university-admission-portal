<?php

declare(strict_types=1);

namespace App\Core;

/** Creates the database and its tables. Used by the installer and the tests. */
final class Schema
{
    public static function createDatabase(Config $config): void
    {
        $name = $config->require('DB_NAME');
        if (preg_match('/^[A-Za-z0-9_]+$/D', $name) !== 1) {
            throw new UserError('DB_NAME may only contain letters, numbers and underscores.');
        }
        Db::connect($config, false)->pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }

    public static function load(Db $db, string $file): void
    {
        $sql = (string) preg_replace('/^--.*$/m', '', (string) file_get_contents($file));
        foreach (preg_split('/;\s*$/m', $sql) ?: [] as $statement) {
            if (trim($statement) !== '') {
                $db->pdo->exec($statement);
            }
        }
    }

    /** @return list<string> */
    public static function tables(Db $db): array
    {
        return array_map(static fn (array $row): string => (string) reset($row), $db->all('SHOW TABLES'));
    }

    public static function drop(Db $db): void
    {
        $db->pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach (self::tables($db) as $table) {
            $db->pdo->exec("DROP TABLE `{$table}`");
        }
        $db->pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
}
