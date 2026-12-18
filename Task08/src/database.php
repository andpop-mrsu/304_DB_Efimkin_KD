<?php

declare(strict_types=1);

/**
 * Возвращает единственное подключение PDO на время запроса.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $pdo = new PDO('sqlite:' . DB_PATH);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');
    }

    return $pdo;
}

/**
 * Выполняет подготовленный запрос и возвращает PDOStatement.
 */
function dbQuery(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($params);

    return $statement;
}

function dbFetchOne(string $sql, array $params = []): array|false
{
    return dbQuery($sql, $params)->fetch();
}

function dbFetchAll(string $sql, array $params = []): array
{
    return dbQuery($sql, $params)->fetchAll();
}

function dbExecute(string $sql, array $params = []): int
{
    return dbQuery($sql, $params)->rowCount();
}

function dbLastId(): int
{
    return (int) db()->lastInsertId();
}

/**
 * Оборачивает изменения в транзакцию.
 */
function dbTransaction(callable $callback): mixed
{
    $pdo = db();

    if ($pdo->inTransaction()) {
        return $callback();
    }

    $pdo->beginTransaction();
    try {
        $result = $callback();
        $pdo->commit();

        return $result;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}
