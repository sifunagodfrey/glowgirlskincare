<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V3\Vendor;

use PDO;
use Throwable;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Models\User;
use Isokoni\Api\Models\Vendor;
use Isokoni\Api\Models\VendorProduct;
use Core\Services\AdminNotificationService;
use Core\Services\NotificationEmailService;

/**
 * --------------------------------------------------------------------------
 * VendorProductStatusController (v3)
 * --------------------------------------------------------------------------
 *
 * Toggles a product's is_active flag WITHOUT resetting approval status —
 * distinct from VendorProductController::update() (which forces
 * re-approval) and ::destroy() (one-way deactivate only). Mirrors the web
 * dashboard's already-working Seller\ProductController::toggleStatus()
 * field-for-field, including its plan-limit enforcement and the
 * enforceActiveLimit() safety net that runs after every toggle.
 *
 * Route:
 *   POST /api/v3/vendor/products/{id}/toggle-status  [vendor]  → toggle()
 *
 */
class VendorProductStatusController
{
    private PDO           $pdo;
    private Vendor        $vendor;
    private VendorProduct $product;
    private User          $user;

    public function __construct(PDO $pdo)
    {
        $this->pdo     = $pdo;
        $this->vendor  = new Vendor($pdo);
        $this->product = new VendorProduct($pdo);
        $this->user    = new User($pdo);
    }

    public function toggle(array $request): string
    {
        try {

            $userId    = (int) ($request['auth']['id'] ?? 0);
            $productId = (int) ($request['params']['id'] ?? 0);

            if ($productId <= 0) {
                return Response::badRequest('Invalid product ID.');
            }

            // isk_products.vendor_id = isk_vendors.id, never isk_users.id —
            // getProductLimit() below correctly takes the raw user id itself
            // (it resolves the vendor internally), but every VendorProduct
            // model call needs the real vendor id.
            $vendorProfile = $this->vendor->findByUserId($userId);
            if (!$vendorProfile) {
                return Response::forbidden('No vendor profile found for this account.');
            }
            $vendorId = (int) $vendorProfile['id'];

            $product = $this->product->findByIdAndVendor($productId, $vendorId);

            if (!$product) {
                return Response::notFound('Product not found.');
            }

            $activating = !$product['is_active'];

            if ($activating) {
                $limit = $this->vendor->getProductLimit($userId);

                if ($limit === -1) {
                    return Response::forbidden(
                        'You do not have an active subscription plan. Please contact support to activate products.'
                    );
                }

                if ($limit > 0) {
                    $activeCount = $this->product->countActive($vendorId);

                    if ($activeCount >= $limit) {
                        return Response::forbidden(
                            "Your plan allows a maximum of {$limit} active product(s). " .
                            "You already have {$activeCount} active. Please deactivate another product before activating this one."
                        );
                    }
                }
            }

            $this->product->setActive($productId, $vendorId, $activating);

            // Safety net — runs after every toggle regardless of direction,
            // matching the website exactly (re-derives the limit fresh here
            // rather than reusing the one above, same as the source). Note
            // this deactivates ALL of the vendor's active products, not
            // just the excess, when over the limit — matches
            // Seller\ProductController::enforceActiveLimit() exactly
            // (confirmed via its own "Deactivated all active products."
            // log line), so an activation that looked successful a moment
            // ago (the pre-check above only sees a snapshot before this
            // runs) can still end up reverted by this same call.
            $this->product->enforceActiveLimit($vendorId, $this->vendor->getProductLimit($userId));

            // Read back the real, final state instead of assuming the
            // safety net above left it as requested — otherwise a vendor
            // whose activation got immediately reverted (e.g. it pushed
            // them over their plan's limit) would still be told "Product
            // activated" with is_active: true, with nothing indicating
            // the product is actually still off.
            $finalStmt = $this->pdo->prepare("SELECT is_active FROM isk_products WHERE id = ? AND vendor_id = ?");
            $finalStmt->execute([$productId, $vendorId]);
            $finalIsActive = (bool) $finalStmt->fetchColumn();

            // Everything below reports the REAL final state ($finalIsActive),
            // not the requested one ($activating) — they only differ in the
            // reverted-by-plan-limit case, but when they do, the vendor
            // should see "still deactivated" everywhere, not a false
            // "activated" success message, admin note, and email.
            $action   = $finalIsActive ? 'activated' : 'deactivated';
            $reverted = $activating && !$finalIsActive;

            try {
                $vendor       = $this->vendor->findByUserId($userId);
                $businessName = $vendor['business_name'] ?? 'A vendor';

                AdminNotificationService::notify(
                    $this->pdo,
                    "Product {$action}",
                    "{$businessName} has {$action} the product '{$product['name']}'.",
                    '/manage/products/' . $productId,
                    $userId
                );
            } catch (Throwable $e) {}

            try {
                $authUser       = $this->user->findById($userId) ?? [];
                $vendorProfile  = $this->vendor->findByUserId($userId) ?? [];
                $vendorForEmail = array_merge($vendorProfile, [
                    'email'      => $authUser['email']      ?? ($vendorProfile['email'] ?? ''),
                    'first_name' => $authUser['first_name'] ?? ($vendorProfile['business_name'] ?? 'Vendor'),
                ]);

                $emailService = new NotificationEmailService();
                if ($finalIsActive) {
                    $emailService->productActivated($vendorForEmail, ['id' => $productId, 'name' => $product['name']]);
                } else {
                    $emailService->productDeactivated($vendorForEmail, ['id' => $productId, 'name' => $product['name']]);
                }
            } catch (Throwable $e) {}

            $message = $reverted
                ? "Product could not stay active — it exceeds your plan's active product limit, so it and any other over-limit products were deactivated."
                : "Product {$action}.";

            return Response::success($message, [
                'id'        => $productId,
                'is_active' => $finalIsActive,
                'reverted'  => $reverted,
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to update product status.');
        }
    }
}
