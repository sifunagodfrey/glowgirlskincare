<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Core\Auth;
use Isokoni\Api\Models\Address;

/**
 * --------------------------------------------------------------------------
 * AddressController
 * --------------------------------------------------------------------------
 *
 * Purpose:
 * Handles customer address management.
 *
 * Notes:
 * - Addresses stored in isk_user_profiles
 * - One address per user
 *
 */

class AddressController
{
    private Address $address;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->address = new Address($pdo);
    }

    // --------------------------------------------------------------------------
    // Get Address
    // GET /addresses
    // --------------------------------------------------------------------------

    public function index(array $request): void
    {
        $userId = Auth::id($request);

        if (!$userId) {
            echo Response::unauthorized();
            return;
        }

        try {

            $address = $this->address->getAddress($userId);

            echo Response::success(
                'Address fetched successfully.',
                $address
            );

        } catch (Exception $e) {
            echo Response::serverError('Failed to fetch address.');
        }
    }

    // --------------------------------------------------------------------------
    // Create / Update Address
    // POST /addresses
    // PUT /addresses
    // --------------------------------------------------------------------------

    public function store(array $request): void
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
            'street_address'    => 'required|max:255',
            'delivery_location' => 'required|max:150',
            'county'            => 'required|max:100',
            'country'           => 'required|max:100',
        ]);

        if (!$validation['valid']) {
            echo Response::validationError(
                'Validation failed.',
                array_keys($validation['errors'])
            );
            return;
        }

        try {

            $this->address->saveAddress($userId, $input);

            echo Response::success(
                'Address saved successfully.'
            );

        } catch (Exception $e) {
            echo Response::serverError('Failed to save address.');
        }
    }

    // --------------------------------------------------------------------------
    // Update Address
    // PUT /addresses
    // --------------------------------------------------------------------------

    public function update(array $request, array $params): void
    {
        $this->store($request);
    }

    // --------------------------------------------------------------------------
    // Delete Address
    // DELETE /addresses
    // --------------------------------------------------------------------------

    public function destroy(array $request, array $params): void
    {
        $userId = Auth::id($request);

        if (!$userId) {
            echo Response::unauthorized();
            return;
        }

        try {

            $this->address->deleteAddress($userId);

            echo Response::success(
                'Address removed successfully.'
            );

        } catch (Exception $e) {
            echo Response::serverError('Failed to delete address.');
        }
    }
}