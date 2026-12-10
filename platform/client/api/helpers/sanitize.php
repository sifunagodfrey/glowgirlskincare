<?php
declare(strict_types=1);

/**
 * Basic string sanitization to prevent XSS.
 */
function sanitize_string(string $value): string
{
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitize array recursively
 */
function sanitize_array(array $arr): array
{
    $clean = [];

    foreach ($arr as $key => $value) {
        if (is_array($value)) {
            $clean[$key] = sanitize_array($value);
        } elseif (is_string($value)) {
            $clean[$key] = sanitize_string($value);
        } else {
            $clean[$key] = $value;
        }
    }

    return $clean;
}

/**
 * Remove unwanted characters from phone numbers
 */
function sanitize_phone(string $phone): string
{
    return preg_replace('/\D+/', '', $phone);
}
