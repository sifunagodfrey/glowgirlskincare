<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers;

use PDO;
use Exception;
use Throwable;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Core\Auth;
use Isokoni\Api\Models\User;
use Isokoni\Api\Models\PaymentPreference;
use Core\Services\MailConfigService;
use Core\Services\NotificationEmailService;

/**
 * --------------------------------------------------------------------------
 * AccountController
 * --------------------------------------------------------------------------
 *
 * Purpose:
 * Manages authenticated user account dashboard and settings.
 *
 * Responsibilities:
 * - Dashboard summary
 * - Retrieve account settings
 * - Update profile details
 * - Manage payment preferences
 *
 * Authentication:
 * - Required (JWT middleware)
 *
 */

class AccountController
{
    private PDO $pdo;
    private User $user;
    private PaymentPreference $paymentPreference;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->user = new User($pdo);
        $this->paymentPreference = new PaymentPreference($pdo);
    }

    // --------------------------------------------------------------------------
    // Dashboard Summary
    // GET /account/dashboard
    // --------------------------------------------------------------------------

    public function dashboard(array $request): void
    {
        $userId = Auth::id($request);

        if (!$userId) {
            echo Response::unauthorized();
            return;
        }

        try {

            $data = $this->user->getDashboardSummary($userId);

            echo Response::success(
                'Dashboard loaded successfully.',
                $data
            );

        } catch (Exception $e) {
            echo Response::serverError('Failed to load dashboard.');
        }
    }

    // --------------------------------------------------------------------------
    // Get Account Settings
    // GET /account/settings
    // --------------------------------------------------------------------------

    public function settings(array $request): void
    {
        $userId = Auth::id($request);

        if (!$userId) {
            echo Response::unauthorized();
            return;
        }

        try {

            $data = $this->user->getAccountSettings($userId);

            echo Response::success(
                'Account settings fetched successfully.',
                $data
            );

        } catch (Exception $e) {
            echo Response::serverError('Failed to fetch account settings.');
        }
    }

    // --------------------------------------------------------------------------
    // Update Account Settings
    // PUT /account/settings
    // --------------------------------------------------------------------------

    public function updateSettings(array $request): void
    {
        $userId = Auth::id($request);

        if (!$userId) {
            echo Response::unauthorized();
            return;
        }

        $input = json_decode(
            file_get_contents('php://input'),
            true
        ) ?? [];

        // -------------------
        // Validation
        // -------------------

        $validation = Validator::validate($input, [
            'first_name'     => 'required|max:100',
            'email'          => 'required|email|max:100',
            'phone'          => 'nullable|string|max:20',
            'gender'         => 'nullable|in:male,female,other',

            // Address fields — mirrors the real isk_user_profiles columns
            // (county, delivery_location); county_id/location_id/city were
            // never real columns.
            'address_line_1'    => 'nullable|string|max:255',
            'county'            => 'nullable|string|max:100',
            'delivery_location' => 'nullable|string|max:150',
            'postal_code'       => 'nullable|string|max:20',
        ]);

        if (!$validation['valid']) {
            echo Response::validationError(
                'Validation failed.',
                array_keys($validation['errors'])
            );
            return;
        }

        try {

            $this->user->updateAccountSettings(
                $userId,
                $input
            );

            try {
                MailConfigService::load($this->pdo);
                (new NotificationEmailService())->accountUpdated([
                    'first_name' => $input['first_name'] ?? null,
                    'email'      => $input['email'] ?? null,
                ]);
            } catch (Throwable $e) {}

            echo Response::success(
                'Account settings updated successfully.'
            );

        } catch (Exception $e) {
            echo Response::serverError('Failed to update account settings.');
        }
    }

    // --------------------------------------------------------------------------
    // Get Payment Settings
    // GET /account/payment-settings
    // --------------------------------------------------------------------------

    public function paymentSettings(array $request): void
    {
        $userId = Auth::id($request);

        if (!$userId) {
            echo Response::unauthorized();
            return;
        }

        try {

            $data = $this->paymentPreference->getPaymentSettings($userId);

            echo Response::success(
                'Payment settings loaded successfully.',
                $data
            );

        } catch (Exception $e) {
            echo Response::serverError('Failed to fetch payment settings.');
        }
    }

    // --------------------------------------------------------------------------
    // Update Payment Settings
    // PUT /account/payment-settings
    // --------------------------------------------------------------------------

    public function updatePaymentSettings(array $request): void
    {
        $userId = Auth::id($request);

        if (!$userId) {
            echo Response::unauthorized();
            return;
        }

        $input = json_decode(
            file_get_contents('php://input'),
            true
        ) ?? [];

        $validation = Validator::validate($input, [
            'payment_method_id' => 'required|integer',
            'details'           => 'nullable|array',
        ]);

        if (!$validation['valid']) {
            echo Response::validationError(
                'Validation failed.',
                array_keys($validation['errors'])
            );
            return;
        }

        try {

            $this->paymentPreference->updatePaymentPreference(
                $userId,
                (int) $input['payment_method_id'],
                $input['details'] ?? null
            );

            try {
                $user       = $this->user->findById($userId);
                $methodName = $this->paymentPreference->getMethodName((int) $input['payment_method_id']);

                if ($user && $methodName) {
                    MailConfigService::load($this->pdo);
                    (new NotificationEmailService())->paymentPreferenceUpdated($user, $methodName);
                }
            } catch (Throwable $e) {}

            echo Response::success(
                'Payment preference updated successfully.'
            );

        } catch (Exception $e) {
            echo Response::serverError('Failed to update payment preference.');
        }
    }
    // --------------------------------------------------------------------------
// Change Password
// PUT /account/change-password
// --------------------------------------------------------------------------

public function changePassword(array $request): void
{
    $userId = Auth::id($request);

    if (!$userId) {
        echo Response::unauthorized();
        return;
    }

    $input = json_decode(
        file_get_contents('php://input'),
        true
    ) ?? [];

    // -------------------
    // Validation
    // -------------------

    $validation = Validator::validate($input, [
        'current_password' => 'required',
        'new_password'     => 'required|min:6',
    ]);

    if (!$validation['valid']) {
        echo Response::validationError(
            'Validation failed.',
            array_keys($validation['errors'])
        );
        return;
    }

    try {

        $user = $this->user->findById($userId);

        if (!$user) {
            echo Response::notFound('User not found.');
            return;
        }

        // -------------------
        // Verify current password
        // -------------------

        if (!password_verify($input['current_password'], $user['password'])) {
            echo Response::validationError(
                    'Current password is incorrect.',
                    ['current_password']
                );
            return;
        }

        // -------------------
        // Update password
        // -------------------

        $hashed = password_hash($input['new_password'], PASSWORD_DEFAULT);

        $this->user->updatePassword(
            $userId,
            $hashed
        );

        try {
            MailConfigService::load($this->pdo);
            (new NotificationEmailService())->passwordChanged($user);
        } catch (Throwable $e) {}

        echo Response::success(
            'Password changed successfully.'
        );

    } catch (Exception $e) {
        echo Response::serverError('Failed to change password.');
    }
}
}