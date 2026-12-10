<?php

declare(strict_types=1);

namespace Isokoni\Api\Core;

use PDO;
use PDOException;

/**
 * --------------------------------------------------------------------------
 * Model.php
 * --------------------------------------------------------------------------
 *
 * Base PDO-powered model for all database interaction.
 *
 * Responsibilities:
 * - Provide shared PDO connection
 * - Provide basic query helpers
 * - Support transactions
 *
 * Related Files:
 * - config/database.php
 *
 */

abstract class Model
{
    protected static ?PDO $connection = null;
    protected PDO $db;

    public function __construct()
    {
        $this->db = self::getConnection();
    }

    /*
    |--------------------------------------------------------------------------
    | Shared PDO Connection
    |--------------------------------------------------------------------------
    */
    public static function getConnection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $configFile = dirname(__DIR__) . '/config/database.php';

        if (! file_exists($configFile)) {
            throw new PDOException('Database config file not found.');
        }

        $config = require $configFile;

        $dsn = sprintf(
            '%s:host=%s;port=%s;dbname=%s;charset=%s',
            $config['driver']   ?? 'mysql',
            $config['host']     ?? '127.0.0.1',
            $config['port']     ?? 3306,
            $config['database'] ?? '',
            $config['charset']  ?? 'utf8mb4'
        );

        $options = $config['options'] ?? [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            self::$connection = new PDO(
                $dsn,
                $config['username'] ?? '',
                $config['password'] ?? '',
                $options
            );
        } catch (PDOException $e) {
            throw new PDOException(
                'Database connection failed: ' . $e->getMessage(),
                (int) $e->getCode()
            );
        }

        return self::$connection;
    }

    /*
    |--------------------------------------------------------------------------
    | Basic Query Helper
    |--------------------------------------------------------------------------
    */
    protected function query(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /*
    |--------------------------------------------------------------------------
    | Fetch Single Row
    |--------------------------------------------------------------------------
    */
    protected function first(string $sql, array $params = []): ?array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $result = $stmt->fetch();

        return $result ?: null;
    }

    /*
    |--------------------------------------------------------------------------
    | Execute (Insert / Update / Delete)
    |--------------------------------------------------------------------------
    */
    protected function execute(string $sql, array $params = []): bool
    {
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /*
    |--------------------------------------------------------------------------
    | Last Insert ID
    |--------------------------------------------------------------------------
    */
    protected function lastInsertId(): string
    {
        return $this->db->lastInsertId();
    }

    /*
    |--------------------------------------------------------------------------
    | Transactions
    |--------------------------------------------------------------------------
    */
    public function beginTransaction(): void
    {
        $this->db->beginTransaction();
    }

    public function commit(): void
    {
        $this->db->commit();
    }

    public function rollBack(): void
    {
        $this->db->rollBack();
    }
}