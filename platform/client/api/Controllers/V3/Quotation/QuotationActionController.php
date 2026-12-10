<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V3\Quotation;

use PDO;
use Throwable;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Models\Quotation;
use Isokoni\Api\Models\User;
use Core\Services\NotificationEmailService;
use Core\Services\AdminNotificationService;

/**
 * --------------------------------------------------------------------------
 * QuotationActionController (v3)
 * --------------------------------------------------------------------------
 *
 * Customer accept/reject of a vendor's quotation (RFQ) response. Mirrors
 * the web client portal's already-working Client\QuotationController::
 * accept()/reject().
 *
 * Routes:
 *   POST /api/v3/quotations/{id}/accept  [auth]  → accept()
 *   POST /api/v3/quotations/{id}/reject  [auth]  → reject()
 *
 */
class QuotationActionController
{
    private PDO        $pdo;
    private Quotation  $quotation;
    private User       $user;

    public function __construct(PDO $pdo)
    {
        $this->pdo       = $pdo;
        $this->quotation = new Quotation($pdo);
        $this->user      = new User($pdo);
    }

    public function accept(array $request): string
    {
        try {

            $userId      = (int) ($request['auth']['id'] ?? 0);
            $quotationId = (int) ($request['params']['id'] ?? 0);

            if ($quotationId <= 0) {
                return Response::badRequest('Invalid quotation ID.');
            }

            $reason  = '';
            $updated = $this->quotation->accept($userId, $quotationId, $reason);

            if (!$updated) {
                return Response::badRequest($reason ?: 'Unable to accept this quotation.');
            }

            $this->notifySideEffects('accepted', $updated, $userId);

            return Response::success(
                'You have accepted this quotation. Our team will be in touch shortly.',
                $updated
            );

        } catch (Exception $e) {
            return Response::serverError('Failed to accept quotation.');
        }
    }

    public function reject(array $request): string
    {
        try {

            $userId      = (int) ($request['auth']['id'] ?? 0);
            $quotationId = (int) ($request['params']['id'] ?? 0);

            if ($quotationId <= 0) {
                return Response::badRequest('Invalid quotation ID.');
            }

            $reason  = '';
            $updated = $this->quotation->reject($userId, $quotationId, $reason);

            if (!$updated) {
                return Response::badRequest($reason ?: 'Unable to reject this quotation.');
            }

            $this->notifySideEffects('rejected', $updated, $userId);

            return Response::success('Quotation has been declined.', $updated);

        } catch (Exception $e) {
            return Response::serverError('Failed to reject quotation.');
        }
    }

    // ==========================================================
    // SIDE EFFECTS — email every assigned vendor + notify admin
    // Never allowed to break the main request if they fail.
    // ==========================================================

    private function notifySideEffects(string $decision, array $quotation, int $userId): void
    {
        try {
            $mailer = new NotificationEmailService();
            foreach ($this->quotation->getResponseVendors((int) $quotation['id']) as $vendor) {
                $mailer->quotationClientDecision($vendor, $quotation, $decision);
            }
        } catch (Throwable $e) {}

        try {
            // Copy to the acting customer — the website never emails the
            // actor back, only the vendors; the app additionally does.
            $customer = $this->user->findById($userId) ?? [];
            (new NotificationEmailService())->quotationDecisionConfirmation(
                $customer,
                $quotation,
                $decision
            );
        } catch (Throwable $e) {}

        try {
            // The JWT payload only carries {id, email, role_id} — never
            // first_name — so a real lookup is needed for personalization.
            $customer = $this->user->findById($userId) ?? [];
            $name     = $customer['first_name'] ?? 'A customer';

            AdminNotificationService::notify(
                $this->pdo,
                "Quotation {$decision} by customer",
                "{$name} has {$decision} quotation #{$quotation['id']}.",
                '/manage/quotations/' . $quotation['id'],
                $userId
            );
        } catch (Throwable $e) {}
    }
}
