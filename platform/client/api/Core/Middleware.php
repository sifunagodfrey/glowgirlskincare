<?php

declare(strict_types=1);

namespace Isokoni\Api\Core;

use Throwable;

/**
 * --------------------------------------------------------------------------
 * Middleware.php
 * --------------------------------------------------------------------------
 *
 * Central middleware layer for:
 * - Authentication
 * - Optional authentication
 * - Role-based access control
 *
 * Uses Response.php for consistent JSON output.
 *
 */

class Middleware
{
    /*
    |----------------------------------------------------------------------
    | Require Authenticated User
    |----------------------------------------------------------------------
    */
    public static function auth(array $request, callable $next)
    {
        $headers = $request['headers'] ?? [];

        $result = Auth::validate($headers);

        if (! ($result['valid'] ?? false)) {
            return Response::unauthorized($result['error'] ?? 'Unauthorized.');
        }

        $request['auth'] = $result['user'];

        /* Update device last_seen_at on every authenticated POS request.
         * This keeps the admin panel "last active" timestamp current without
         * relying solely on the periodic heartbeat from the Flutter app. */
        $deviceId = $headers['X-Device-Id'] ?? $headers['x-device-id'] ?? null;
        if ($deviceId && isset($GLOBALS['pdo'])) {
            try {
                $GLOBALS['pdo']->prepare(
                    "UPDATE isk_pos_devices
                     SET last_seen_at = NOW(), is_online = 1, updated_at = NOW()
                     WHERE device_id = ? LIMIT 1"
                )->execute([$deviceId]);
            } catch (\Throwable $e) {
                /* Non-fatal — never block the request */
            }
        }

        return $next($request);
    }

    /*
    |----------------------------------------------------------------------
    | Optional Auth (does not block request)
    |----------------------------------------------------------------------
    */
    public static function optionalAuth(array $request, callable $next)
    {
        $headers = $request['headers'] ?? [];

        try {
            $result = Auth::validate($headers);

            if (($result['valid'] ?? false) && isset($result['user'])) {
                $request['auth'] = $result['user'];
            }
        } catch (Throwable $e) {
            // Ignore token errors silently
        }

        return $next($request);
    }

    /*
    |----------------------------------------------------------------------
    | Vendor Only
    |----------------------------------------------------------------------
    */
    public static function vendor(array $request, callable $next)
    {
        return self::handleRole(
            $request,
            $next,
            Auth::ROLE_VENDOR,
            'Vendor access only.'
        );
    }

    /*
    |----------------------------------------------------------------------
    | Customer Only
    |----------------------------------------------------------------------
    */
    public static function customer(array $request, callable $next)
    {
        return self::handleRole(
            $request,
            $next,
            Auth::ROLE_CUSTOMER,
            'Customer access only.'
        );
    }

    /*
    |----------------------------------------------------------------------
    | Admin Only
    |----------------------------------------------------------------------
    */
    public static function admin(array $request, callable $next)
    {
        return self::handleRole(
            $request,
            $next,
            Auth::ROLE_ADMIN,
            'Admin access only.'
        );
    }

    /*
    |----------------------------------------------------------------------
    | Shared Role Logic
    |----------------------------------------------------------------------
    */
    private static function handleRole(
        array $request,
        callable $next,
        int $requiredRole,
        string $message
    ) {
        // -------------------
        // Ensure authenticated
        // -------------------
        $authResult = self::auth($request, fn(array $req) => $req);

        // If auth failed, Response::unauthorized(...) returned JSON string
        if (is_string($authResult)) {
            return $authResult;
        }

        $request = $authResult;

        // -------------------
        // Check role
        // -------------------
        $roleId = isset($request['auth']['role_id'])
            ? (int) $request['auth']['role_id']
            : null;

        if ($roleId !== $requiredRole) {
            return Response::forbidden($message);
        }

        return $next($request);
    }
}