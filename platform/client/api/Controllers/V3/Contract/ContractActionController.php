<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V3\Contract;

use PDO;
use Throwable;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\ContractCustomer;
use Isokoni\Api\Models\ContractMessage;
use Isokoni\Api\Models\User;
use Core\Services\NotificationEmailService;
use Core\Services\AdminNotificationService;

/**
 * --------------------------------------------------------------------------
 * ContractActionController (v3)
 * --------------------------------------------------------------------------
 *
 * Customer accept/reject of a pending B2B contract. Mirrors the web client
 * portal's already-working Client\Contract\DashboardController@accept/@reject
 * (routes/client.php) — this just exposes the same mutation over the mobile API.
 *
 * Routes:
 *   POST /api/v3/contract/{id}/accept  [auth]  → accept()
 *   POST /api/v3/contract/{id}/reject  [auth]  → reject()
 *
 * Related Model:
 *   ContractCustomer.php (accept()/reject() methods)
 *
 */
class ContractActionController
{
    private PDO $pdo;
    private ContractCustomer $contract;
    private ContractMessage $message;
    private User $user;

    public function __construct(PDO $pdo)
    {
        $this->pdo      = $pdo;
        $this->contract = new ContractCustomer($pdo);
        $this->message  = new ContractMessage($pdo);
        $this->user     = new User($pdo);
    }

    // ==========================================================
    // ACCEPT
    // POST /contract/{id}/accept  [auth]
    // ==========================================================

    public function accept(array $request): string
    {
        try {

            $userId     = (int) ($request['auth']['id'] ?? 0);
            $contractId = (int) ($request['params']['id'] ?? 0);

            if ($contractId <= 0) {
                return Response::badRequest('Invalid contract ID.');
            }

            $reason  = '';
            $updated = $this->contract->accept($contractId, $userId, $reason);

            if (!$updated) {
                return Response::badRequest($reason ?: 'Unable to accept this contract.');
            }

            $this->notifySideEffects('accepted', $updated, $userId);

            return Response::success('Contract accepted. You can now place orders against it.', $updated);

        } catch (Exception $e) {
            return Response::serverError('Failed to accept contract.');
        }
    }

    // ==========================================================
    // REJECT
    // POST /contract/{id}/reject  [auth]
    // ==========================================================

    public function reject(array $request): string
    {
        try {

            $userId     = (int) ($request['auth']['id'] ?? 0);
            $contractId = (int) ($request['params']['id'] ?? 0);

            if ($contractId <= 0) {
                return Response::badRequest('Invalid contract ID.');
            }

            $reason  = '';
            $updated = $this->contract->reject($contractId, $userId, $reason);

            if (!$updated) {
                return Response::badRequest($reason ?: 'Unable to reject this contract.');
            }

            $this->notifySideEffects('rejected', $updated, $userId);

            return Response::success('Contract declined.', $updated);

        } catch (Exception $e) {
            return Response::serverError('Failed to reject contract.');
        }
    }

    // ==========================================================
    // SEND MESSAGE (customer -> admin)
    // POST /contract/{id}/messages  [auth]
    // Body: { subject?: string, message: string }
    // ==========================================================

    /**
     * Mirrors Client\Contract\MessageController::store() — owner-only
     * (same strict ownership check as accept/reject, not the broader
     * accessibleBy() scope used for viewing). No customer email is sent
     * here, matching the web version exactly — only an admin alert.
     */
    public function sendMessage(array $request): string
    {
        try {

            $userId     = (int) ($request['auth']['id'] ?? 0);
            $contractId = (int) ($request['params']['id'] ?? 0);
            $body       = $request['body'] ?? [];

            if ($contractId <= 0) {
                return Response::badRequest('Invalid contract ID.');
            }

            $validation = Validator::validate($body, [
                'subject' => 'nullable|max:255',
                'message' => 'required',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            $contract = $this->contract->findByIdAndUser($contractId, $userId);

            if (!$contract) {
                return Response::notFound('Contract not found.');
            }

            $messageId = $this->message->create(
                $contractId,
                $body['subject'] ?? null,
                (string) $body['message']
            );

            try {
                $user = $this->user->findById($userId) ?? [];
                $name = $user['first_name'] ?? 'A customer';

                AdminNotificationService::notify(
                    $this->pdo,
                    'New contract message from customer',
                    "{$name} has sent a new message regarding contract #{$contractId}.",
                    '/manage/contracts/customers/' . $userId,
                    $userId
                );
            } catch (Throwable $e) {}

            return Response::success('Message sent successfully.', ['id' => $messageId]);

        } catch (Exception $e) {
            return Response::serverError('Failed to send message.');
        }
    }

    // ==========================================================
    // SIDE EFFECTS — email + admin alert
    // Never allowed to break the main request if they fail.
    // ==========================================================

    private function notifySideEffects(string $action, array $contract, int $userId): void
    {
        // Look up the full user record — the JWT payload only carries
        // {id, email, role_id}, never first_name, so personalization
        // needs a real lookup rather than relying on $request['auth'].
        $user = $this->user->findById($userId) ?? [];

        try {
            $mailer = new NotificationEmailService();
            if ($action === 'accepted') {
                $mailer->contractAccepted($contract, $user);
            } else {
                $mailer->contractRejected($contract, $user);
            }
        } catch (Throwable $e) {}

        try {
            $name = $user['first_name'] ?? 'A customer';
            $ref  = $contract['contract_reference'] ?? $contract['id'] ?? '';

            AdminNotificationService::notify(
                $this->pdo,
                "Contract {$action} by customer",
                "{$name} {$action} contract {$ref}.",
                '/manage/contracts/' . ($contract['id'] ?? ''),
                $userId
            );
        } catch (Throwable $e) {}
    }
}
