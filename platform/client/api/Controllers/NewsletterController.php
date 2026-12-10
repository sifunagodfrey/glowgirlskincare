<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Core\Auth;
use Isokoni\Api\Models\Newsletter;

/**
 * --------------------------------------------------------------------------
 * NewsletterController
 * --------------------------------------------------------------------------
 *
 * Purpose:
 * Handles newsletter subscription and preference management.
 *
 * Rules:
 * - No business logic here
 * - Only calls Model
 *
 */

class NewsletterController
{
    private Newsletter $newsletter;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->newsletter = new Newsletter($pdo);
    }

    // --------------------------------------------------------------------------
    // Public Subscribe
    // POST /newsletters/subscribe
    // --------------------------------------------------------------------------

    public function subscribe(array $request): void
    {
        $input = json_decode(
            file_get_contents('php://input'),
            true
        ) ?? [];

        $validation = Validator::validate($input, [
            'email' => 'required|email|max:150',
        ]);

        if (! $validation['valid']) {
            echo Response::validationError(
                'Validation failed.',
                array_keys($validation['errors'])
            );
            return;
        }

        try {

            $this->newsletter->subscribe($input['email']);

            echo Response::success(
                'Subscribed successfully.'
            );

        } catch (Exception $e) {
            echo Response::serverError('Failed to subscribe.');
        }
    }

    // --------------------------------------------------------------------------
    // Get Preferences (Authenticated)
    // GET /newsletter/preferences
    // --------------------------------------------------------------------------

    public function preferences(array $request): void
    {
        $userId = Auth::id($request);

        if (!$userId) {
            echo Response::unauthorized();
            return;
        }

        try {

            $data = $this->newsletter->getPreferences($userId);

            echo Response::success(
                'Preferences fetched successfully.',
                $data
            );

        } catch (Exception $e) {
            echo Response::serverError('Failed to fetch preferences.');
        }
    }

    // --------------------------------------------------------------------------
    // Update Preferences (Authenticated)
    // PUT /newsletter/preferences
    // --------------------------------------------------------------------------

    public function updatePreferences(array $request): void
    {
        $userId = Auth::id($request);

        if (!$userId) {
            echo Response::unauthorized();
            return;
        }

        // -------------------
        // Use parsed body from Router
        // -------------------
        $input = $request['body'] ?? [];

        $validation = Validator::validate($input, [
            'receive_promotions'    => 'nullable|boolean',
            'receive_suggestions'   => 'nullable|boolean',
            'receive_order_updates' => 'nullable|boolean',
            'receive_news_updates'  => 'nullable|boolean',
        ]);

        if (! $validation['valid']) {
            echo Response::validationError(
                'Validation failed.',
                array_keys($validation['errors'])
            );
            return;
        }

        try {

            $this->newsletter->updatePreferences(
                $userId,
                $input
            );

            echo Response::success(
                'Preferences updated successfully.'
            );

        } catch (Exception $e) {
            echo Response::serverError('Failed to update preferences.');
        }
    }
}