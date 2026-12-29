<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use Throwable;

/** Acceso a MySQL. Los valores van siempre como parámetros, nunca dentro del SQL. */
final class Database
{
    private ?PDO $pdo = null;

    public function __construct(private Config $config)
    {
    }

    public function all(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    public function one(string $sql, array $params = []): ?array
    {
        return $this->query($sql, $params)->fetch() ?: null;
    }

    public function value(string $sql, array $params = []): mixed
    {
        return $this->query($sql, $params)->fetchColumn();
    }

    /** Ejecuta y devuelve la cantidad de filas afectadas. */
    public function run(string $sql, array $params = []): int
    {
        return $this->query($sql, $params)->rowCount();
    }

    /** Los nombres de tabla y columna salen del código, no de lo que escribe el usuario. */
    public function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        $sql = sprintf(
            'INSERT INTO `%s` (`%s`) VALUES (%s)',
            $table,
            implode('`, `', $columns),
            implode(', ', array_fill(0, count($columns), '?'))
        );
        $this->query($sql, array_values($data));
        return (int) $this->pdo()->lastInsertId();
    }

    public function update(string $table, array $data, int $id): int
    {
        $set = implode(', ', array_map(static fn ($column) => "`$column` = ?", array_keys($data)));
        return $this->run("UPDATE `$table` SET $set WHERE id = ?", [...array_values($data), $id]);
    }

    public function transaction(callable $work): mixed
    {
        $this->pdo()->beginTransaction();
        try {
            $result = $work();
            $this->pdo()->commit();
            return $result;
        } catch (Throwable $e) {
            $this->pdo()->rollBack();
            throw $e;
        }
    }

    public function pdo(): PDO
    {
        return $this->pdo ??= $this->connect();
    }

    private function query(string $sql, array $params): \PDOStatement
    {
        $statement = $this->pdo()->prepare($sql);
        $statement->execute(array_map(static fn ($v) => is_bool($v) ? (int) $v : $v, $params));
        return $statement;
    }

    private function connect(): PDO
    {
        $db = $this->config->get('db');
        $pdo = new PDO(
            "mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4",
            $db['user'],
            $db['pass'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        $pdo->exec("SET time_zone = '" . date('P') . "'");
        return $pdo;
    }
}
