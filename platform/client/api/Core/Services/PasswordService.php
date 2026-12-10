<?php

declare(strict_types=1);

namespace Isokoni\Api\Core\Services;

/**
 * --------------------------------------------------------------------------
 * PasswordService
 * --------------------------------------------------------------------------
 *
 * Purpose:
 * Handles password hashing, verification and strength validation.
 *
 * Notes:
 * - Uses PASSWORD_DEFAULT to match website behavior.
 * - Ensures future compatibility with PHP upgrades.
 *
 */

class PasswordService
{
    // -------------------
    // Hash Password
    // -------------------

    public function hash(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    // -------------------
    // Verify Password
    // -------------------

    public function verify(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    // -------------------
    // Validate Strength
    // -------------------

    public function validateStrength(string $password): bool
    {
        return strlen($password) >= 6;
    }
}