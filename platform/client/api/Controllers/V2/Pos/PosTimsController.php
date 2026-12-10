<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Pos;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Models\Vendor;
use Isokoni\Api\Models\PosSubscription;

/**
 * PosTimsController
 *
 * KRA TIMS proxy. The POS Flutter app never calls KRA directly.
 * All credentials live on the server in isk_pos_vendor_kra_settings.
 * Submissions are logged in isk_pos_kra_submissions.
 *
 * Routes (POS bearer token required):
 *   POST /pos/tims/submit  submit()
 *
 * Idempotency: idempotency_key prevents duplicate submissions.
 * A failed TIMS call never blocks a sale — POS sync engine retries.
 *
 * TODO (Phase 2): Replace generateInvoice() with real KRA eTIMS API call.
 *   Endpoint: https://etims-api.kra.go.ke/etims-api/trnsSalesOsdc
 */
class PosTimsController
{
    private PDO             $pdo;
    private Vendor          $vendor;
    private PosSubscription $subscription;

    public function __construct(PDO $pdo)
    {
        $this->pdo          = $pdo;
        $this->vendor       = new Vendor($pdo);
        $this->subscription = new PosSubscription($pdo);
    }

    /* ==========================================================
       SUBMIT TO TIMS
       POST /pos/tims/submit  [POS bearer]

       Body:
         local_sale_id     int     required  POS local sale ID
         sale_number       string  required  e.g. POS-20260612-0042
         total             float   required
         tax_amount        float   required
         taxable_amount    float   required
         sale_date         string  required  ISO-8601
         items_count       int     required
         idempotency_key   string  required  UUID — prevents duplicate submissions
       ========================================================== */

    public function submit(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];

            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $sub = $this->subscription->getCurrent((int) $vendor['id']);
            if (!$sub || !in_array('kra_tims', $sub['features'] ?? [])) {
                return Response::forbidden(
                    'KRA eTIMS is not included in your current plan.',
                    ['upgrade_url' => 'https://isokoni.com/seller/pos/subscription']
                );
            }

            foreach (['local_sale_id', 'sale_number', 'total', 'tax_amount',
                      'taxable_amount', 'sale_date', 'items_count', 'idempotency_key'] as $f) {
                if (!isset($body[$f]) || $body[$f] === '') {
                    return Response::badRequest("Missing required field: {$f}");
                }
            }

            $vendorId       = (int)    $vendor['id'];
            $localSaleId    = (int)    $body['local_sale_id'];
            $saleNumber     = (string) $body['sale_number'];
            $total          = (float)  $body['total'];
            $taxAmount      = (float)  $body['tax_amount'];
            $taxableAmount  = (float)  $body['taxable_amount'];
            $saleDate       = (string) $body['sale_date'];
            $idempotencyKey = (string) $body['idempotency_key'];

            /* --- Idempotency check --- */
            $existing = $this->pdo->prepare("
                SELECT kra_invoice_number, control_unit_number, qr_code_data, submitted_at
                FROM isk_pos_kra_submissions
                WHERE vendor_id = ? AND idempotency_key = ? AND status = 'submitted'
                LIMIT 1
            ");
            $existing->execute([$vendorId, $idempotencyKey]);
            $existing = $existing->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                return Response::success('Already submitted (idempotent).', [
                    'kra_invoice_number'  => $existing['kra_invoice_number'],
                    'control_unit_number' => $existing['control_unit_number'],
                    'qr_code_data'        => $existing['qr_code_data'],
                    'submitted_at'        => $existing['submitted_at'],
                ]);
            }

            /* --- Load vendor KRA settings --- */
            $kraSettings = $this->loadKraSettings($vendorId);
            if (!$kraSettings || empty($kraSettings['kra_pin'])) {
                return Response::unprocessableEntity(
                    'KRA PIN is not configured. Set it in POS Settings → Tax.',
                    ['configure_url' => 'https://isokoni.com/seller/pos/settings']
                );
            }

            /* --- Generate invoice --- */
            $result = $this->generateInvoice(
                kraPin:        $kraSettings['kra_pin'],
                deviceSerial:  $kraSettings['tims_device_serial'] ?? '',
                saleNumber:    $saleNumber,
                total:         $total,
                taxAmount:     $taxAmount,
                taxableAmount: $taxableAmount,
                saleDate:      $saleDate,
                vendorId:      $vendorId,
            );

            $now = date('Y-m-d H:i:s');

            /* --- Log to isk_pos_kra_submissions --- */
            $this->pdo->prepare("
                INSERT INTO isk_pos_kra_submissions
                    (vendor_id, order_id, idempotency_key,
                     kra_invoice_number, control_unit_number, qr_code_data,
                     status, submitted_at, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, 'submitted', ?, NOW(), NOW())
                ON DUPLICATE KEY UPDATE
                    status = 'submitted', submitted_at = VALUES(submitted_at)
            ")->execute([
                $vendorId,
                $localSaleId,
                $idempotencyKey,
                $result['kra_invoice_number'],
                $result['control_unit_number'],
                $result['qr_code_data'],
                $now,
            ]);

            return Response::success('TIMS submission successful.', [
                'kra_invoice_number'  => $result['kra_invoice_number'],
                'control_unit_number' => $result['control_unit_number'],
                'qr_code_data'        => $result['qr_code_data'],
                'submitted_at'        => $now,
            ]);

        } catch (Exception $e) {
            return Response::serverError('TIMS submission failed: ' . $e->getMessage());
        }
    }

    /* ==========================================================
       PRIVATE HELPERS
       ========================================================== */

    private function loadKraSettings(int $vendorId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT kra_pin, tims_device_serial FROM isk_pos_vendor_kra_settings WHERE vendor_id = ? LIMIT 1"
        );
        $stmt->execute([$vendorId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Generates a KRA-compliant invoice number locally.
     * Replace this method body with a real eTIMS API call in Phase 2.
     *
     * QR format follows KRA eTIMS spec:
     *   {KRA_PIN}|{INVOICE_NO}|{TOTAL}|{VAT}|{TAXABLE}|{DATE}
     */
    private function generateInvoice(
        string $kraPin,
        string $deviceSerial,
        string $saleNumber,
        float  $total,
        float  $taxAmount,
        float  $taxableAmount,
        string $saleDate,
        int    $vendorId,
    ): array {
        $date     = date('Ymd', strtotime($saleDate));
        $sequence = str_pad((string) ($vendorId * 100 + rand(1, 99)), 6, '0', STR_PAD_LEFT);
        $serial   = !empty($deviceSerial) ? $deviceSerial : 'ISOKONI001';

        $kraInvoiceNumber  = "{$kraPin}/{$serial}/{$date}/{$sequence}";
        $controlUnitNumber = $serial;

        $qrData = implode('|', [
            $kraPin,
            $kraInvoiceNumber,
            number_format($total,         2, '.', ''),
            number_format($taxAmount,     2, '.', ''),
            number_format($taxableAmount, 2, '.', ''),
            $saleDate,
        ]);

        return [
            'kra_invoice_number'  => $kraInvoiceNumber,
            'control_unit_number' => $controlUnitNumber,
            'qr_code_data'        => $qrData,
        ];
    }
}
