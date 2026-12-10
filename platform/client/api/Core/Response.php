<?php

declare(strict_types=1);

namespace Isokoni\Api\Core;

/*
 * Response — centralized JSON response builder.
 *
 * All methods return a JSON string. They do NOT echo or exit.
 * http_response_code() and Content-Type header are set here.
 *
 * Available methods:
 *   success($message, $data, $meta, $statusCode)  200
 *   created($message, $data)                       201
 *   badRequest($message, $errors)                  400
 *   unauthorized($message)                         401
 *   forbidden($message)                            403
 *   notFound($message)                             404
 *   conflict($message, $data)                      409
 *   validationError($message, $fields)             422
 *   serverError($message)                          500
 *   paginated($result, $message)                   200
 */
class Response
{
    /* ==========================================================
       CORE JSON BUILDER
       ========================================================== */

    public static function json(
        bool $success,
        ?string $message = null,
        mixed $data = null,
        ?array $errors = null,
        ?array $meta = null,
        int $statusCode = 200
    ): string {
        http_response_code($statusCode);

        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }

        return json_encode([
            'success' => $success,
            'message' => $message,
            'data'    => $data,
            'errors'  => $errors,
            'meta'    => $meta,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /* ==========================================================
       SUCCESS  200
       ========================================================== */

    public static function success(
        ?string $message = null,
        mixed $data = null,
        ?array $meta = null,
        int $statusCode = 200
    ): string {
        return self::json(true, $message, $data, null, $meta, $statusCode);
    }

    /* ==========================================================
       CREATED  201
       Used when a new resource is successfully inserted.
       ========================================================== */

    public static function created(
        ?string $message = null,
        mixed $data = null
    ): string {
        return self::json(true, $message, $data, null, null, 201);
    }

    /* ==========================================================
       BAD REQUEST  400
       ========================================================== */

    public static function badRequest(
        string $message = 'Bad request.',
        ?array $errors = null
    ): string {
        return self::json(false, $message, null, $errors, null, 400);
    }

    /* ==========================================================
       UNAUTHORIZED  401
       ========================================================== */

    public static function unauthorized(
        string $message = 'Unauthorized.'
    ): string {
        return self::json(false, $message, null, null, null, 401);
    }

    /* ==========================================================
       FORBIDDEN  403
       ========================================================== */

    public static function forbidden(
        string $message = 'Forbidden.'
    ): string {
        return self::json(false, $message, null, null, null, 403);
    }

    /* ==========================================================
       NOT FOUND  404
       ========================================================== */

    public static function notFound(
        string $message = 'Not found.'
    ): string {
        return self::json(false, $message, null, null, null, 404);
    }

    /* ==========================================================
       CONFLICT  409
       Used when a resource state conflict prevents the operation.
       The Flutter app checks for statusCode === 409 with
       error_code === 'DEVICE_CLAIMED' to show the device-lock message.
       ========================================================== */

    public static function conflict(
        string $message = 'Conflict.',
        mixed $data = null
    ): string {
        return self::json(false, $message, $data, null, null, 409);
    }

    /* ==========================================================
       VALIDATION ERROR  422
       ========================================================== */

    public static function validationError(
        string $message = 'Validation failed.',
        array $fields = []
    ): string {
        $errors = null;

        if (!empty($fields)) {
            $errors = array_map(
                fn(string $field) => [
                    'field'   => $field,
                    'message' => $message,
                ],
                $fields
            );
        }

        return self::json(false, $message, null, $errors, null, 422);
    }

    /* ==========================================================
       SERVER ERROR  500
       ========================================================== */

    public static function serverError(
        string $message = 'Server error.'
    ): string {
        return self::json(false, $message, null, null, null, 500);
    }

    /* ==========================================================
       PAGINATED RESPONSE  200
       ========================================================== */

    public static function paginated(
        array $result,
        ?string $message = null
    ): string {
        $meta = [
            'total'       => $result['pagination']['total']    ?? 0,
            'page'        => $result['pagination']['page']     ?? 1,
            'per_page'    => $result['pagination']['per_page'] ?? 12,
            'total_pages' => isset($result['pagination']['total'], $result['pagination']['per_page'])
                ? (int) ceil(
                    $result['pagination']['total'] /
                    max(1, $result['pagination']['per_page'])
                )
                : 1,
        ];

        return self::json(true, $message, $result['data'] ?? [], null, $meta, 200);
    }
}
