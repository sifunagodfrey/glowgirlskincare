<?php

/*
 * PosSettingsMpesaController
 *
 * POS app endpoints for the store's M-Pesa STK push settings.
 *
 * Routes (POS bearer token required):
 *   GET  /pos/settings/mpesa   index()  settings summary for the settings screen
 *                                       and to decide whether "Send STK" is shown
 *   POST /pos/settings/mpesa   save()   store settings from the POS app
 *   POST /pos/settings/mpesa/c2b-register  registerC2b()  enable direct till
 *                                       payment alerts (own credentials only)
 *
 * Two modes are supported (see PosMpesaSettingsService):
 *   own_credentials    vendor's Daraja consumer key, secret, shortcode, passkey
 *   isokoni_shortcode  vendor's till or paybill number only
 *
 * Credentials are never returned; the response carries has_* flags and
 * masked hints only.
 */

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Pos;

use PDO;
use Throwable;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Models\Vendor;
use Isokoni\Api\Core\Services\PosMpesaSettingsService;
use Isokoni\Api\Core\Payments\Gateways\VendorMpesaException;

class PosSettingsMpesaController
{
    private Vendor $vendor;
    private PosMpesaSettingsService $settings;

    public function __construct(PDO $pdo)
    {
        $this->vendor   = new Vendor($pdo);
        $this->settings = new PosMpesaSettingsService($pdo);
    }

    public function index(array $request): string
    {
        try {
            $vendor = $this->vendor->findByUserId((int) ($request['auth']['id'] ?? 0));
            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

            $summary = $this->settings->summary((int) $vendor['id']);

            return Response::success(
                $summary['configured'] ? 'M-Pesa configuration status.' : 'M-Pesa not configured.',
                $summary
            );
        } catch (VendorMpesaException $e) {
            return Response::badRequest($e->getMessage());
        } catch (Throwable $e) {
            error_log('[PosSettingsMpesaController::index] ' . $e->getMessage());
            return Response::serverError('Failed to fetch M-Pesa settings.');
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
            error_log('[PosSettingsMpesaController::save] ' . $e->getMessage());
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
            error_log('[PosSettingsMpesaController::registerC2b] ' . $e->getMessage());
            return Response::serverError('Could not enable till payment alerts.');
        }
    }
}
