<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOStatement;
use Throwable;

/**
 * Camada fina sobre PDO: ligação preguiçosa, prepared statements sempre,
 * e transacções aninhadas (só a mais externa faz commit).
 */
final class Database
{
    private ?PDO $pdo = null;
    private int $depth = 0;

    public function __construct(private Config $config)
    {
    }

    public function pdo(): PDO
    {
        if ($this->pdo === null) {
            /** @var array<string,mixed> $settings */
            $settings = (array) $this->config->get('db');
            $this->pdo = self::connect($settings);
        }

        return $this->pdo;
    }

    /** @param array<string,mixed> $settings */
    public static function connect(array $settings): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            (string) ($settings['host'] ?? 'localhost'),
            (int) ($settings['port'] ?? 3306),
            (string) ($settings['name'] ?? '')
        );

        $pdo = new PDO($dsn, (string) ($settings['user'] ?? ''), (string) ($settings['pass'] ?? ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        // Mantém o fuso horário da sessão MySQL alinhado com o do PHP.
        $offset = (new \DateTimeImmutable('now'))->format('P');
        $pdo->exec("SET time_zone = '" . $offset . "'");
        $pdo->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");

        return $pdo;
    }

    /**
     * @param array<int|string,mixed> $params
     * @return list<array<string,mixed>>
     */
    public function select(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    /**
     * @param array<int|string,mixed> $params
     * @return array<string,mixed>|null
     */
    public function first(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();

        return $row === false ? null : $row;
    }

    /** @param array<int|string,mixed> $params */
    public function value(string $sql, array $params = []): mixed
    {
        $value = $this->run($sql, $params)->fetchColumn();

        return $value === false ? null : $value;
    }

    /** @param array<int|string,mixed> $params */
    public function execute(string $sql, array $params = []): int
    {
        return $this->run($sql, $params)->rowCount();
    }

    /** @param array<int|string,mixed> $params */
    public function insert(string $sql, array $params = []): int
    {
        $this->run($sql, $params);

        return (int) $this->pdo()->lastInsertId();
    }

    /**
     * Executa o callback dentro de uma transacção; reverte em caso de excepção.
     *
     * @template T
     * @param callable():T $callback
     * @return T
     */
    public function transaction(callable $callback): mixed
    {
        $pdo = $this->pdo();
        $outermost = $this->depth === 0;

        if ($outermost) {
            $pdo->beginTransaction();
        }
        $this->depth++;

        try {
            $result = $callback();
            $this->depth--;
            if ($outermost) {
                $pdo->commit();
            }

            return $result;
        } catch (Throwable $e) {
            $this->depth--;
            if ($outermost && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /** Escapa os curingas de um termo para uso em LIKE. */
    public static function escapeLike(string $term): string
    {
        return addcslashes($term, '\\%_');
    }

    /** @param array<int|string,mixed> $params */
    private function run(string $sql, array $params): PDOStatement
    {
        $statement = $this->pdo()->prepare($sql);

        foreach ($params as $key => $value) {
            $position = is_int($key) ? $key + 1 : (string) $key;
            $type = match (true) {
                is_int($value)  => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                $value === null => PDO::PARAM_NULL,
                default         => PDO::PARAM_STR,
            };
            $statement->bindValue($position, $value, $type);
        }

        $statement->execute();

        return $statement;
    }
}
