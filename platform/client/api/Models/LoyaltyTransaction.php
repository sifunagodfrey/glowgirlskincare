<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use Isokoni\Api\Core\Model;
use PDO;

/**
 * LoyaltyTransaction Model
 * --------------------------------------------------------------------------
 * Full history of earn/redeem/expire/adjust events.
 *
 * Table: isk_loyalty_transactions
 *
 * Extends Model which provides:
 *   query()         -> fetch multiple rows
 *   first()         -> fetch single row
 *   execute()       -> INSERT / UPDATE / DELETE
 *   lastInsertId()  -> last auto-increment ID
 *   beginTransaction(), commit(), rollBack()
 * --------------------------------------------------------------------------
 */
class LoyaltyTransaction extends Model
{
    protected string $table = 'isk_loyalty_transactions';

    /**
     * Find a single record by ID
     */
    public function find(int $id): ?array
    {
        return $this->first(
            "SELECT * FROM `{$this->table}` WHERE id = ? LIMIT 1",
            [$id]
        );
    }

    /**
     * Fetch paginated records
     */
    public function all(int $limit = 20, int $offset = 0): array
    {
        return $this->query(
            "SELECT * FROM `{$this->table}` ORDER BY id DESC LIMIT ? OFFSET ?",
            [$limit, $offset]
        );
    }

    /**
     * Count total records
     */
    public function count(): int
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM `{$this->table}`");
        return (int) $stmt->fetchColumn();
    }

    // TODO: Add domain-specific query methods below
}