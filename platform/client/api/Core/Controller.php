<?php

declare(strict_types=1);

namespace Isokoni\Api\Core;

/**
 * --------------------------------------------------------------------------
 * Controller
 * --------------------------------------------------------------------------
 *
 * Base controller helper.
 *
 * Provides shortcuts that match existing Response methods.
 *
 */

abstract class Controller
{
    // ==========================================================
    // SUCCESS
    // ==========================================================

    protected function success(
        ?string $message = null,
        mixed $data = null,
        ?array $meta = null,
        int $statusCode = 200
    ): string {
        return Response::success($message, $data, $meta, $statusCode);
    }

    // ==========================================================
    // BAD REQUEST (400)
    // ==========================================================

    protected function badRequest(
        string $message = 'Bad request.',
        ?array $errors = null
    ): string {
        return Response::badRequest($message, $errors);
    }

    // ==========================================================
    // VALIDATION ERROR (422)
    // ==========================================================

    protected function validation(
        array $fields,
        string $message = 'Validation failed.'
    ): string {
        return Response::validationError($message, $fields);
    }

    // ==========================================================
    // UNAUTHORIZED (401)
    // ==========================================================

    protected function unauthorized(
        string $message = 'Unauthorized.'
    ): string {
        return Response::unauthorized($message);
    }

    // ==========================================================
    // FORBIDDEN (403)
    // ==========================================================

    protected function forbidden(
        string $message = 'Forbidden.'
    ): string {
        return Response::forbidden($message);
    }

    // ==========================================================
    // NOT FOUND (404)
    // ==========================================================

    protected function notFound(
        string $message = 'Not found.'
    ): string {
        return Response::notFound($message);
    }

    // ==========================================================
    // SERVER ERROR (500)
    // ==========================================================

    protected function serverError(
        string $message = 'Server error.'
    ): string {
        return Response::serverError($message);
    }

    // ==========================================================
    // PAGINATED
    // ==========================================================

    protected function paginated(
        array $result,
        ?string $message = null
    ): string {
        return Response::paginated($result, $message);
    }
}