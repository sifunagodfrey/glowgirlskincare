<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V3\Contract;

use PDO;
use Throwable;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\ContractCustomer;
use Isokoni\Api\Models\ContractUserAccess;
use Core\Services\NotificationEmailService;
use Core\Services\AdminNotificationService;

/**
 * --------------------------------------------------------------------------
 * ContractAccessController (v3)
 * --------------------------------------------------------------------------
 *
 * Contract OWNER invites/revokes other users' access to a shared B2B
 * contract. Mirrors the web client portal's already-working
 * ContractAccessService::grant() and
 * Client\Contract\DashboardController::destroyAccess() — both strictly
 * owner-only (matches Contract::where('user_id', Auth::id())), not the
 * broader accessibleBy() scope granted users get for viewing.
 *
 * Routes:
 *   GET    /api/v3/contract/{id}/access             [auth]  → index()
 *   POST   /api/v3/contract/{id}/access             [auth]  → store()
 *   DELETE /api/v3/contract/{id}/access/{accessId}  [auth]  → destroy()
 *
 */
class ContractAccessController
{
    private PDO $pdo;
    private ContractCustomer   $contract;
    private ContractUserAccess $access;

    public function __construct(PDO $pdo)
    {
        $this->pdo      = $pdo;
        $this->contract = new ContractCustomer($pdo);
        $this->access   = new ContractUserAccess($pdo);
    }

    // ==========================================================
    // LIST ACCESS (owner only)
    // ==========================================================

    public function index(array $request): string
    {
        try {

            $userId     = (int) ($request['auth']['id'] ?? 0);
            $contractId = (int) ($request['params']['id'] ?? 0);

            if ($contractId <= 0) {
                return Response::badRequest('Invalid contract ID.');
            }

            if (!$this->contract->findByIdAndUser($contractId, $userId)) {
                return Response::notFound('Contract not found.');
            }

            return Response::success(
                'Contract access list fetched.',
                $this->access->listByContract($contractId)
            );

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch contract access list.');
        }
    }

    // ==========================================================
    // GRANT ACCESS (owner only)
    // Body: { email: string, role: "manager"|"admin" }
    // ==========================================================

    public function store(array $request): string
    {
        try {

            $userId     = (int) ($request['auth']['id'] ?? 0);
            $contractId = (int) ($request['params']['id'] ?? 0);
            $body       = $request['body'] ?? [];

            if ($contractId <= 0) {
                return Response::badRequest('Invalid contract ID.');
            }

            $validation = Validator::validate($body, [
                'email' => 'required|email',
                'role'  => 'required|in:manager,admin',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            $contract = $this->contract->findByIdAndUser($contractId, $userId);

            if (!$contract) {
                return Response::notFound('Contract not found.');
            }

            $result = $this->access->grant(
                $contractId,
                $userId,
                (string) $body['email'],
                (string) $body['role']
            );

            if (!$result['ok']) {
                return Response::badRequest($result['message']);
            }

            try {
                (new NotificationEmailService())->contractAccessGranted(
                    $contract,
                    $result['user'],
                    (string) $body['role'],
                    $result['temp_password']
                );
            } catch (Throwable $e) {}

            return Response::success($result['message'], ['access_id' => $result['access_id']]);

        } catch (Exception $e) {
            return Response::serverError('Failed to grant contract access.');
        }
    }

    // ==========================================================
    // REVOKE ACCESS (owner only)
    // ==========================================================

    public function destroy(array $request): string
    {
        try {

            $userId     = (int) ($request['auth']['id'] ?? 0);
            $contractId = (int) ($request['params']['id'] ?? 0);
            $accessId   = (int) ($request['params']['accessId'] ?? 0);

            if ($contractId <= 0 || $accessId <= 0) {
                return Response::badRequest('Invalid contract or access ID.');
            }

            if (!$this->contract->findByIdAndUser($contractId, $userId)) {
                return Response::notFound('Contract not found.');
            }

            $revoked = $this->access->revoke($contractId, $accessId);

            if (!$revoked) {
                return Response::notFound('Access record not found.');
            }

            try {
                AdminNotificationService::notify(
                    $this->pdo,
                    'Contract access revoked',
                    "Access record #{$accessId} was revoked on contract #{$contractId}.",
                    '/manage/contracts/' . $contractId,
                    $userId
                );
            } catch (Throwable $e) {}

            return Response::success('Access revoked successfully.');

        } catch (Exception $e) {
            return Response::serverError('Failed to revoke contract access.');
        }
    }
}
