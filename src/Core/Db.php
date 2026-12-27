<?php

declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;
use PDO;
use PDOStatement;
use Throwable;

/** Thin PDO wrapper. Every value goes through a bound parameter. */
final class Db
{
    public function __construct(public readonly PDO $pdo)
    {
    }

    public static function connect(Config $config, bool $selectDatabase = true): self
    {
        $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $config->get('DB_HOST', '127.0.0.1'), $config->int('DB_PORT', 3306));
        if ($selectDatabase) {
            $dsn .= ';dbname=' . $config->require('DB_NAME');
        }

        $pdo = new PDO($dsn, $config->require('DB_USER'), $config->get('DB_PASS'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '" . date('P') . "', sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO'");

        // Each statement sees the latest committed rows. With the MySQL default, a count made after waiting
        // for a lock could still use old data, which let two people fill the same last place.
        $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');

        return new self($pdo);
    }

    /**
     * @param list<mixed> $params
     * @return list<array<string, mixed>>
     */
    public function all(string $sql, array $params = []): array
    {
        /** @var list<array<string, mixed>> */
        return $this->query($sql, $params)->fetchAll();
    }

    /**
     * @param list<mixed> $params
     * @return array<string, mixed>|null
     */
    public function one(string $sql, array $params = []): ?array
    {
        $row = $this->query($sql, $params)->fetch();

        return is_array($row) ? $row : null;
    }

    /** @param list<mixed> $params */
    public function int(string $sql, array $params = []): int
    {
        return (int) $this->query($sql, $params)->fetchColumn();
    }

    /** @param list<mixed> $params */
    public function run(string $sql, array $params = []): int
    {
        return $this->query($sql, $params)->rowCount();
    }

    /** @param array<string, mixed> $data */
    public function insert(string $table, array $data): int
    {
        $columns = array_map(self::identifier(...), array_keys($data));
        $marks = implode(', ', array_fill(0, count($data), '?'));
        $this->query('INSERT INTO ' . self::identifier($table) . ' (' . implode(', ', $columns) . ") VALUES ({$marks})", array_values($data));

        return (int) $this->pdo->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function update(string $table, int $id, array $data): int
    {
        $sets = array_map(static fn (string $column): string => self::identifier($column) . ' = ?', array_keys($data));

        return $this->run('UPDATE ' . self::identifier($table) . ' SET ' . implode(', ', $sets) . ' WHERE id = ?', [...array_values($data), $id]);
    }

    /**
     * @template T
     * @param callable(): T $work
     * @return T
     */
    public function transaction(callable $work): mixed
    {
        if ($this->pdo->inTransaction()) {
            return $work();
        }

        $this->pdo->beginTransaction();
        try {
            $result = $work();
            $this->pdo->commit();

            return $result;
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    private function rollBack(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    public static function isDuplicate(Throwable $e): bool
    {
        return $e instanceof \PDOException && ($e->errorInfo[1] ?? null) === 1062;
    }

    /** @param list<mixed> $params */
    private function query(string $sql, array $params): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement;
    }

    private static function identifier(string $name): string
    {
        if (preg_match('/^[a-z_]+$/', $name) !== 1) {
            throw new InvalidArgumentException("Unsafe identifier: {$name}");
        }

        return "`{$name}`";
    }
}
