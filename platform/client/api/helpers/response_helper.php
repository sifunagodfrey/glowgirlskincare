<?php
declare(strict_types=1);

/**
 * JSON success response
 */
function api_success(string $message, array $data = [], int $status = 200): string
{
    http_response_code($status);

    return json_encode([
        'success' => true,
        'message' => $message,
        'data'    => $data
    ], JSON_PRETTY_PRINT);
}

/**
 * JSON error response
 */
function api_error(string $message, int $status = 400, array $extra = []): string
{
    http_response_code($status);

    return json_encode([
        'success' => false,
        'message' => $message,
        'errors'  => $extra
    ], JSON_PRETTY_PRINT);
}
