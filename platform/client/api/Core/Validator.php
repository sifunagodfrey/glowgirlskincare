<?php

declare(strict_types=1);

namespace Isokoni\Api\Core;

/**
 * --------------------------------------------------------------------------
 * Validator
 * --------------------------------------------------------------------------
 *
 * Lightweight validation helper for API request data.
 *
 * Example:
 *  [
 *      'email'    => 'required|email',
 *      'password' => 'required|min:6',
 *      'type'     => 'nullable|in:simple,bulk,variant'
 *  ]
 *
 * Returns:
 *  [
 *      'valid'  => bool,
 *      'errors' => array
 *  ]
 *
 */

class Validator
{
    // ==========================================================
    // MAIN VALIDATION METHOD
    // ==========================================================

    public static function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $ruleString) {

            $rulesList = explode('|', $ruleString);
            $value     = $data[$field] ?? null;

            $isNullable = in_array('nullable', $rulesList, true);

            // If nullable and empty, skip further validation
            if ($isNullable && ($value === null || $value === '')) {
                continue;
            }

            foreach ($rulesList as $rule) {

                $rule = trim($rule);

                // -------------------
                // REQUIRED
                // -------------------
                if ($rule === 'required') {
                    if ($value === null || $value === '' || (is_array($value) && empty($value))) {
                        $errors[$field][] = "The {$field} field is required.";
                    }
                }

                // -------------------
                // EMAIL
                // -------------------
                elseif ($rule === 'email') {
                    if ($value !== null && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        $errors[$field][] = "The {$field} must be a valid email address.";
                    }
                }

                // -------------------
                // INTEGER
                // -------------------
                elseif ($rule === 'integer') {
                    if ($value !== null && filter_var($value, FILTER_VALIDATE_INT) === false) {
                        $errors[$field][] = "The {$field} must be an integer.";
                    }
                }

                // -------------------
                // NUMERIC
                // -------------------
                elseif ($rule === 'numeric') {
                    if ($value !== null && !is_numeric($value)) {
                        $errors[$field][] = "The {$field} must be numeric.";
                    }
                }

                // -------------------
                // BOOLEAN
                // -------------------
                elseif ($rule === 'boolean') {
                    if (!in_array($value, [true, false, 0, 1, '0', '1'], true)) {
                        $errors[$field][] = "The {$field} must be boolean.";
                    }
                }

                // -------------------
                // ARRAY
                // -------------------
                elseif ($rule === 'array') {
                    if (!is_array($value)) {
                        $errors[$field][] = "The {$field} must be an array.";
                    }
                }

                // -------------------
                // MIN
                //
                // is_string() and is_numeric() are not mutually
                // exclusive — a numeric-looking string like a phone
                // number ("0710444637") satisfies both. These used to
                // be two independent ifs, so a numeric string ALSO got
                // checked as a raw number: "0710444637" was compared as
                // 710444637 against $min, wrongly failing/passing
                // regardless of its actual character length. Every HTTP
                // input arrives as a string, so string-length must take
                // priority; the numeric branch now only ever applies to
                // a genuine int/float value (never JSON/form input).
                // -------------------
                elseif (str_starts_with($rule, 'min:')) {
                    $min = (int) substr($rule, 4);

                    if (is_string($value)) {
                        if (mb_strlen($value) < $min) {
                            $errors[$field][] = "The {$field} must be at least {$min} characters.";
                        }
                    } elseif (is_numeric($value) && $value < $min) {
                        $errors[$field][] = "The {$field} must be at least {$min}.";
                    }
                }

                // -------------------
                // MAX — same is_string()/is_numeric() overlap bug as MIN
                // above (a phone number like "0710444637" was compared
                // as 710444637 > $max and always failed 'max:20').
                // -------------------
                elseif (str_starts_with($rule, 'max:')) {
                    $max = (int) substr($rule, 4);

                    if (is_string($value)) {
                        if (mb_strlen($value) > $max) {
                            $errors[$field][] = "The {$field} may not exceed {$max} characters.";
                        }
                    } elseif (is_numeric($value) && $value > $max) {
                        $errors[$field][] = "The {$field} may not exceed {$max}.";
                    }
                }

                // -------------------
                // IN
                // -------------------
                elseif (str_starts_with($rule, 'in:')) {
                    $allowed = explode(',', substr($rule, 3));

                    if (!in_array((string)$value, $allowed, true)) {
                        $errors[$field][] = "The {$field} must be one of: " . implode(', ', $allowed) . ".";
                    }
                }
            }
        }

        return [
            'valid'  => empty($errors),
            'errors' => $errors,
        ];
    }

    // ==========================================================
    // QUICK REQUIRED CHECK (Helper)
    // ==========================================================

    public static function required(mixed $value, string $message = 'Field is required.'): void
    {
        if ($value === null || $value === '') {
            Response::badRequest($message);
        }
    }
}