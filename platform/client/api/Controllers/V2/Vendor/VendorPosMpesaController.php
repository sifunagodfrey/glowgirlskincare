<?php

/*
 * VendorPosMpesaController
 *
 * Vendor web/mobile API for the POS M-Pesa settings of the signed-in vendor.
 *
 * Routes (vendor middleware):
 *   GET  /vendor/pos/mpesa   show()   settings summary, credentials never returned
 *   POST /vendor/pos/mpesa   save()   store settings for either mode
 *   POST /vendor/pos/mpesa/c2b-register  registerC2b()  enable direct till payment alerts
 *
 * Storage and validation live in PosMpesaSettingsService, which the POS app
 * endpoint (/pos/settings/mpesa) shares.
 */

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Vendor;

use PDO;
use Throwable;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Models\Vendor;
use Isokoni\Api\Core\Services\PosMpesaSettingsService;
use Isokoni\Api\Core\Payments\Gateways\VendorMpesaException;

class VendorPosMpesaController
{
    private Vendor $vendor;
    private PosMpesaSettingsService $settings;

    public function __construct(PDO $pdo)
    {
        $this->vendor   = new Vendor($pdo);
        $this->settings = new PosMpesaSettingsService($pdo);
    }

    public function show(array $request): string
    {
        try {
            $vendor = $this->vendor->findByUserId((int) ($request['auth']['id'] ?? 0));
            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

            $summary = $this->settings->summary((int) $vendor['id']);

            return Response::success(
                $summary['configured'] ? 'M-Pesa configuration fetched.' : 'M-Pesa not configured.',
                $summary
            );
        } catch (VendorMpesaException $e) {
            return Response::badRequest($e->getMessage());
        } catch (Throwable $e) {
            error_log('[VendorPosMpesaController::show] ' . $e->getMessage());
            return Response::serverError('Failed to load M-Pesa settings.');
        }
    }

    public function save(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

            $summary = $this->settings->save((int) $vendor['id'], $userId, $request['body'] ?? []);

            return Response::success('M-Pesa settings saved.', $summary);
        } catch (VendorMpesaException $e) {
            return Response::badRequest($e->getMessage());
        } catch (Throwable $e) {
            error_log('[VendorPosMpesaController::save] ' . $e->getMessage());
            return Response::serverError('Failed to save M-Pesa settings.');
        }
    }

    /*
     * Register C2B confirmation URLs so payments made straight to the
     * till/paybill appear in the POS payments inbox (own credentials only).
     */
    public function registerC2b(array $request): string
    {
        try {
            $vendor = $this->vendor->findByUserId((int) ($request['auth']['id'] ?? 0));
            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

            $result  = $this->settings->registerC2b((int) $vendor['id']);
            $summary = $this->settings->summary((int) $vendor['id']);

            return $result['registered']
                ? Response::success('Till payment alerts enabled.', $summary)
                : Response::badRequest('Safaricom did not accept the registration: ' . $result['message']);
        } catch (VendorMpesaException $e) {
            return Response::badRequest($e->getMessage());
        } catch (Throwable $e) {
            error_log('[VendorPosMpesaController::registerC2b] ' . $e->getMessage());
            return Response::serverError('Could not enable till payment alerts.');
        }
    }
}
