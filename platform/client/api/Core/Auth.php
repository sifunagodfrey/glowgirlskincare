<?php

declare(strict_types=1);

namespace Isokoni\Api\Core;

use Isokoni\Api\Core\Services\JwtService;

/**
 * --------------------------------------------------------------------------
 * Auth.php
 * --------------------------------------------------------------------------
 *
 * Purpose:
 * Central authentication helper for Isokoni API.
 *
 * Responsibilities:
 * - Generate JWT tokens
 * - Decode & validate JWT tokens
 * - Extract Bearer token from headers
 * - Provide authenticated user ID
 * - Provide authenticated user role
 *
 * Notes:
 * - Stateless (no sessions)
 * - Used by Middleware layer
 *
 */

class Auth
{
    /*
    |----------------------------------------------------------------------
    | Role Constants (MUST MATCH isk_users.role_id)
    |----------------------------------------------------------------------
    */
    public const ROLE_ADMIN    = 1;
    public const ROLE_VENDOR   = 3;
    public const ROLE_CUSTOMER = 4;

    /*
    |----------------------------------------------------------------------
    | Generate Token
    |----------------------------------------------------------------------
    */
    public static function generateToken(array $user): string
    {
        $config = require __DIR__ . '/../config/jwt.php';

        $jwt = new JwtService();

        $payload = [
            'iss'  => $config['issuer'],
            'iat'  => time(),
            'exp'  => time() + (int) $config['lifetime'],
            'user' => [
                'id'      => (int) ($user['id'] ?? 0),
                'email'   => $user['email'] ?? null,
                'role_id' => (int) ($user['role_id'] ?? 0),
            ],
        ];

        return $jwt->encode($payload);
    }

    /*
    |----------------------------------------------------------------------
    | Decode Token
    |----------------------------------------------------------------------
    */
    public static function decodeToken(string $token): ?array
    {
        $jwt = new JwtService();

        return $jwt->decode($token);
    }

    /*
    |----------------------------------------------------------------------
    | Validate Token & Return User
    |----------------------------------------------------------------------
    */
    public static function validate(array $headers): array
    {
        $token = self::getBearerToken($headers);

        if (! $token) {
            return [
                'valid' => false,
                'error' => 'Authorization token missing.',
            ];
        }

        $payload = self::decodeToken($token);

        if (! $payload || ! isset($payload['user']['id'])) {
            return [
                'valid' => false,
                'error' => 'Invalid or expired token.',
            ];
        }

        return [
            'valid' => true,
            'user'  => $payload['user'],
        ];
    }

    /*
    |----------------------------------------------------------------------
    | Get Authenticated User ID
    |----------------------------------------------------------------------
    */
    public static function id(array $request): ?int
    {
        return isset($request['auth']['id'])
            ? (int) $request['auth']['id']
            : null;
    }

    /*
    |----------------------------------------------------------------------
    | Get Authenticated User Role
    |----------------------------------------------------------------------
    */
    public static function role(array $request): ?int
    {
        return isset($request['auth']['role_id'])
            ? (int) $request['auth']['role_id']
            : null;
    }

    /*
    |----------------------------------------------------------------------
    | Extract Bearer Token
    |----------------------------------------------------------------------
    */
    public static function getBearerToken(array $headers): ?string
    {
        $authHeader = $headers['Authorization']
            ?? $headers['authorization']
            ?? null;

        if (! $authHeader) {
            return null;
        }

        if (preg_match('/Bearer\s+(\S+)/', $authHeader, $matches)) {
            return $matches[1];
        }

        return null;
    }
}