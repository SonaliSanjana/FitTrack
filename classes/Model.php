<?php
/**
 * FitTrack - Abstract Base Model Class
 * Provides unified OOP CRUD operations with PDO Prepared Statements
 */

require_once __DIR__ . '/Database.php';

abstract class Model {
    protected static string $table = '';
    protected static string $primaryKey = 'id';

    /**
     * Find a record by primary key ID
     */
    public static function find(int $id): ?array {
        $table = static::$table;
        $pk = static::$primaryKey;
        $sql = "SELECT * FROM `{$table}` WHERE `{$pk}` = :id LIMIT 1";
        return Database::fetchOne($sql, [':id' => $id]);
    }

    /**
     * Fetch all records from table, with optional ordering
     */
    public static function all(string $orderBy = 'id DESC'): array {
        $table = static::$table;
        $sql = "SELECT * FROM `{$table}` ORDER BY {$orderBy}";
        return Database::fetchAll($sql);
    }

    /**
     * Find records matching specific criteria
     */
    public static function where(string $column, $value, string $operator = '=', string $orderBy = 'id DESC'): array {
        $table = static::$table;
        $sql = "SELECT * FROM `{$table}` WHERE `{$column}` {$operator} :val ORDER BY {$orderBy}";
        return Database::fetchAll($sql, [':val' => $value]);
    }

    /**
     * Find single record matching specific criteria
     */
    public static function findWhere(string $column, $value, string $operator = '='): ?array {
        $table = static::$table;
        $sql = "SELECT * FROM `{$table}` WHERE `{$column}` {$operator} :val LIMIT 1";
        return Database::fetchOne($sql, [':val' => $value]);
    }

    /**
     * Insert a new record into table
     */
    public static function create(array $data): int {
        $table = static::$table;
        $columns = array_keys($data);
        $fields = implode('`, `', $columns);
        $placeholders = ':' . implode(', :', $columns);

        $sql = "INSERT INTO `{$table}` (`{$fields}`) VALUES ({$placeholders})";
        
        $params = [];
        foreach ($data as $key => $val) {
            $params[':' . $key] = $val;
        }

        Database::query($sql, $params);
        return (int) Database::lastInsertId();
    }

    /**
     * Update an existing record by ID
     */
    public static function update(int $id, array $data): bool {
        $table = static::$table;
        $pk = static::$primaryKey;
        
        $setClauses = [];
        $params = [':id' => $id];
        
        foreach ($data as $key => $val) {
            $setClauses[] = "`{$key}` = :{$key}";
            $params[':' . $key] = $val;
        }
        
        $setSql = implode(', ', $setClauses);
        $sql = "UPDATE `{$table}` SET {$setSql} WHERE `{$pk}` = :id";
        
        Database::query($sql, $params);
        return true;
    }

    /**
     * Delete a record by ID
     */
    public static function delete(int $id): bool {
        $table = static::$table;
        $pk = static::$primaryKey;
        $sql = "DELETE FROM `{$table}` WHERE `{$pk}` = :id";
        Database::query($sql, [':id' => $id]);
        return true;
    }

    /**
     * Get total row count
     */
    public static function count(string $whereClause = '1', array $params = []): int {
        $table = static::$table;
        $sql = "SELECT COUNT(*) FROM `{$table}` WHERE {$whereClause}";
        return (int) Database::fetchColumn($sql, $params);
    }
}
