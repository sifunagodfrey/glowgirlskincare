<?php

declare(strict_types=1);

namespace Isokoni\Api\Core\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;
use RuntimeException;
use Throwable;

/**
 * --------------------------------------------------------------------------
 * JwtService
 * --------------------------------------------------------------------------
 *
 * Purpose:
 * Secure JWT token management for Isokoni API.
 *
 * Responsibilities:
 * - Encode JWT tokens
 * - Decode and validate JWT tokens
 * - Enforce expiration
 * - Enforce issuer validation
 * - Prevent execution without configured secret
 *
 * Related Files:
 * - config/jwt.php
 * - Core/Auth.php
 * - Core/Middleware.php
 *
 * Security:
 * - Secret must come from .env
 * - Throws exception if secret missing
 * - Validates issuer
 * - Validates expiration
 *
 */

class JwtService
{
    private array $config;

    public function __construct()
    {
        $this->config = require __DIR__ . '/../../config/jwt.php';

        if (empty($this->config['secret'])) {
            throw new RuntimeException('JWT_SECRET is not configured.');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Encode Token
    |--------------------------------------------------------------------------
    */
    public function encode(array $payload): string
    {
        return JWT::encode(
            $payload,
            $this->config['secret'],
            $this->config['algorithm'] ?? 'HS256'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Generate Token With Standard Claims
    |--------------------------------------------------------------------------
    */
    public function generate(array $user): string
    {
        $now = time();

        $payload = [
            'iss' => $this->config['issuer'],
            'iat' => $now,
            'exp' => $now + (int) $this->config['lifetime'],
            'user' => [
                'id'      => (int) $user['id'],
                'email'   => $user['email'] ?? null,
                'role_id' => (int) ($user['role_id'] ?? 0),
            ],
        ];

        return $this->encode($payload);
    }

    /*
    |--------------------------------------------------------------------------
    | Decode & Validate Token
    |--------------------------------------------------------------------------
    */
    public function decode(string $token): ?array
    {
        try {

            $decoded = JWT::decode(
                $token,
                new Key(
                    $this->config['secret'],
                    $this->config['algorithm'] ?? 'HS256'
                )
            );

            $payload = json_decode(json_encode($decoded), true);

            // ---------------------------------------------------------
            // Validate issuer
            // ---------------------------------------------------------
            if (
                isset($this->config['issuer']) &&
                ($payload['iss'] ?? null) !== $this->config['issuer']
            ) {
                return null;
            }

            return $payload;

        } catch (ExpiredException) {
            return null;

        } catch (Throwable) {
            return null;
        }
    }
}