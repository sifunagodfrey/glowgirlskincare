<?php

declare(strict_types=1);

namespace Core\Services;

use PDO;

/**
 * --------------------------------------------------------------------------
 * NotificationEmailService
 * --------------------------------------------------------------------------
 *
 * Central email service for all platform transactional notifications.
 * Uses the existing MailService (Brevo) so no new dependencies needed.
 *
 * All methods are silent on failure — they log errors but never throw,
 * so a failed email never breaks the primary operation (order creation, etc).
 *
 * Usage pattern (same as AuthController):
 *
 *   MailConfigService::load($this->pdo);
 *   (new NotificationEmailService())->orderPlaced($order, $user);
 *
 * ─── Methods ───────────────────────────────────────────────────────────────
 *
 * Customer
 *   orderPlaced(array $order, array $user)
 *   orderStatusChanged(array $order, array $user, string $newStatus)
 *   loyaltyPointsEarned(array $user, int $points, float $kesValue, string $orderId)
 *   loyaltyTierChanged(array $user, array $oldTier, array $newTier)
 *   loyaltyPointsRedeemed(array $user, int $points, float $discountAmount, string $orderCode)
 *   walletTopUp(array $user, float $amount, string $method, float $newBalance)
 *   twoFactorCode(array $user, string $code)          ← called from AuthController
 *   accountUpdated(array $user)
 *   passwordChanged(array $user)
 *   paymentPreferenceUpdated(array $user, string $methodName)
 *
 * Auction
 *   bidPlaced(array $bid, array $auction, array $user)
 *   outbid(array $previousBid, array $auction, float $newAmount, array $user)
 *   auctionWon(array $auction, array $user, float $amount)
 *
 * Vendor
 *   productSubmitted(array $vendor, array $product)
 *   productApproved(array $vendor, array $product)
 *   productRejected(array $vendor, array $product, string $reason)
 *   productActivated(array $vendor, array $product)
 *   productDeactivated(array $vendor, array $product)
 *   productDeleted(array $vendor, array $product)
 *   vendorOrderReceived(array $vendor, array $order)
 *   vendorOrderShipped(array $vendor, array $order)   ← vendor confirms shipped
 *   subscriptionActivated(array $vendor, array $plan, string $expiresAt)
 *   subscriptionDowngraded(array $vendor, array $plan, int $deactivatedCount)
 *   subscriptionCancelled(array $vendor, array $freePlan)
 *   subscriptionPaymentFailed(array $vendor, array $plan)
 *
 * Contracts (B2B)
 *   contractOrderPlaced(array $order, array $contract, array $user)
 *   contractPaymentSuccess(array $order, array $contract, array $user)
 *   contractPaymentFailed(array $order, array $contract, array $user)
 *
 * Quotations (RFQ) — app-originated actions also email the acting user a
 * copy of their own action, which the website itself never does.
 *   quotationClientDecision(array $vendor, array $quotation, string $decision)
 *   quotationRequestConfirmation(array $user, array $quotation)
 *   quotationMessageConfirmation(array $user, array $quotation, string $message)
 *   quotationDecisionConfirmation(array $user, array $quotation, string $decision)
 *   quotationResponseConfirmation(array $vendor, array $quotation, array $response)
 *   quotationVendorMessageConfirmation(array $vendor, array $quotation, string $message)
 *
 */
class NotificationEmailService
{
    private MailService $mail;
    private string $siteName  = 'Isokoni';
    private string $siteUrl   = 'https://isokoni.com';
    private string $accentHex = '#8dc21f'; // Isokoni green

    public function __construct()
    {
        $this->mail = new MailService();
    }

    // ==========================================================
    // CUSTOMER — ORDER PLACED
    // ==========================================================

    public function orderPlaced(array $order, array $user): void
    {
        $name      = htmlspecialchars($user['first_name'] ?? 'Customer', ENT_QUOTES);
        $orderCode = htmlspecialchars($order['order_code'] ?? '#', ENT_QUOTES);
        $total     = 'KES ' . number_format((float)($order['total'] ?? 0), 2);
        $items     = $order['items'] ?? [];

        $itemRows = '';
        foreach ($items as $item) {
            $iName = htmlspecialchars($item['name'] ?? '', ENT_QUOTES);
            $qty   = (int)($item['quantity'] ?? 1);
            $price = 'KES ' . number_format((float)($item['price'] ?? 0), 2);
            $itemRows .= "
                <tr>
                    <td style='padding:8px 0;border-bottom:1px solid #eee;'>{$iName}</td>
                    <td style='padding:8px 0;border-bottom:1px solid #eee;text-align:center;'>{$qty}</td>
                    <td style='padding:8px 0;border-bottom:1px solid #eee;text-align:right;'>{$price}</td>
                </tr>";
        }

        $html = $this->wrap("Order Confirmed — {$orderCode}", "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Your order has been placed successfully. Here's your summary:</p>

            <div style='background:#f9f9f9;border-radius:8px;padding:16px;margin:16px 0;'>
                <table width='100%' cellpadding='0' cellspacing='0'>
                    <tr>
                        <th align='left' style='padding-bottom:8px;border-bottom:2px solid #ddd;'>Product</th>
                        <th align='center' style='padding-bottom:8px;border-bottom:2px solid #ddd;'>Qty</th>
                        <th align='right' style='padding-bottom:8px;border-bottom:2px solid #ddd;'>Price</th>
                    </tr>
                    {$itemRows}
                </table>
                <p style='text-align:right;margin-top:12px;font-size:16px;'>
                    <strong>Total: {$total}</strong>
                </p>
            </div>

            <p>Order Reference: <strong>{$orderCode}</strong></p>
            <p>Payment Status: <strong>" . htmlspecialchars(ucfirst($order['payment_status'] ?? 'pending'), ENT_QUOTES) . "</strong></p>
            <p>We'll notify you once your order is processed and shipped.</p>
            <p>You can track your order in the Isokoni app under <strong>My Orders</strong>.</p>
        ");

        $this->send($user['email'] ?? '', "Order Confirmed — {$orderCode}", $html);
    }

    // ==========================================================
    // CUSTOMER — ORDER STATUS CHANGED
    // ==========================================================

    public function orderStatusChanged(array $order, array $user, string $newStatus): void
    {
        $name      = htmlspecialchars($user['first_name'] ?? 'Customer', ENT_QUOTES);
        $orderCode = htmlspecialchars($order['order_code'] ?? '#', ENT_QUOTES);
        $statusLabel = ucwords(str_replace('_', ' ', $newStatus));

        $statusEmoji = match ($newStatus) {
            'processing'  => '⚙️',
            'in_transit'  => '🚚',
            'delivered'   => '📦',
            'completed'   => '✅',
            'cancelled'   => '❌',
            default       => '🔔',
        };

        $html = $this->wrap("Order Update — {$orderCode}", "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Your order <strong>{$orderCode}</strong> has been updated:</p>

            <div style='background:{$this->accentHex};border-radius:8px;padding:20px;text-align:center;margin:16px 0;'>
                <span style='font-size:32px;'>{$statusEmoji}</span>
                <p style='color:#fff;font-size:18px;font-weight:700;margin:8px 0 0;'>{$statusLabel}</p>
            </div>

            <p>Track your order in the app under <strong>My Orders</strong> for real-time updates.</p>
        ");

        $this->send($user['email'] ?? '', "Order Update — {$orderCode}: {$statusLabel}", $html);
    }

    // ==========================================================
    // CUSTOMER — LOYALTY POINTS EARNED
    // ==========================================================

    public function loyaltyPointsEarned(array $user, int $points, float $kesValue, string $orderId): void
    {
        $name = htmlspecialchars($user['first_name'] ?? 'Customer', ENT_QUOTES);

        $html = $this->wrap('You earned loyalty points! ⭐', "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>You've earned loyalty points for your recent order!</p>

            <div style='background:#f9f9f9;border-radius:8px;padding:20px;text-align:center;margin:16px 0;'>
                <p style='font-size:36px;color:{$this->accentHex};font-weight:900;margin:0;'>+{$points} pts</p>
                <p style='color:#666;margin:4px 0 0;'>= KES " . number_format($kesValue, 2) . " discount value</p>
            </div>

            <p>Order Reference: <strong>" . htmlspecialchars($orderId, ENT_QUOTES) . "</strong></p>
            <p>Use your points at checkout to get discounts on future orders.
               View your balance in the app under <strong>Loyalty Points</strong>.</p>
        ");

        $this->send($user['email'] ?? '', 'You earned ' . $points . ' loyalty points! ⭐', $html);
    }

    // ==========================================================
    // CUSTOMER — LOYALTY TIER CHANGED
    // ==========================================================

    public function loyaltyTierChanged(array $user, array $oldTier, array $newTier): void
    {
        $name    = htmlspecialchars($user['first_name'] ?? 'Customer', ENT_QUOTES);
        $oldName = htmlspecialchars($oldTier['name'] ?? '', ENT_QUOTES);
        $newName = htmlspecialchars($newTier['name'] ?? '', ENT_QUOTES);
        $upgrade = (float) ($newTier['min_points'] ?? 0) > (float) ($oldTier['min_points'] ?? 0);

        $headline = $upgrade ? 'You leveled up! 🎉' : 'Your loyalty tier has changed';

        $html = $this->wrap($headline, "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Your loyalty tier has changed from <strong>{$oldName}</strong> to <strong>{$newName}</strong>.</p>

            <div style='background:#f9f9f9;border-radius:8px;padding:20px;text-align:center;margin:16px 0;'>
                <p style='font-size:24px;color:{$this->accentHex};font-weight:900;margin:0;'>{$newName}</p>
            </div>

            <p>View your tier benefits and points balance in the app under
               <strong>Loyalty Points</strong>.</p>
        ");

        $this->send($user['email'] ?? '', $headline . ' Now: ' . $newName, $html);
    }

    // ==========================================================
    // CUSTOMER — LOYALTY POINTS REDEEMED
    // ==========================================================

    public function loyaltyPointsRedeemed(array $user, int $points, float $discountAmount, string $orderCode): void
    {
        $name = htmlspecialchars($user['first_name'] ?? 'Customer', ENT_QUOTES);

        $html = $this->wrap('Loyalty Points Redeemed', "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>You've redeemed loyalty points on your recent order!</p>

            <div style='background:#f9f9f9;border-radius:8px;padding:20px;text-align:center;margin:16px 0;'>
                <p style='font-size:36px;color:{$this->accentHex};font-weight:900;margin:0;'>-{$points} pts</p>
                <p style='color:#666;margin:4px 0 0;'>= KES " . number_format($discountAmount, 2) . " discount applied</p>
            </div>

            <p>Order Reference: <strong>" . htmlspecialchars($orderCode, ENT_QUOTES) . "</strong></p>
        ");

        $this->send($user['email'] ?? '', 'Loyalty Points Redeemed — Order ' . $orderCode, $html);
    }

    // ==========================================================
    // CUSTOMER — WALLET TOP UP
    // ==========================================================

    public function walletTopUp(array $user, float $amount, string $method, float $newBalance): void
    {
        $name = htmlspecialchars($user['first_name'] ?? 'Customer', ENT_QUOTES);

        $html = $this->wrap('Wallet Top-Up Successful 💰', "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Your Isokoni wallet has been topped up successfully.</p>

            <div style='background:{$this->accentHex};border-radius:8px;padding:20px;text-align:center;margin:16px 0;'>
                <p style='color:#fff;font-size:14px;margin:0;'>Amount Added</p>
                <p style='color:#fff;font-size:32px;font-weight:900;margin:4px 0;'>KES " . number_format($amount, 2) . "</p>
                <p style='color:rgba(255,255,255,0.8);font-size:12px;margin:0;'>via {$method}</p>
            </div>

            <p>New Balance: <strong>KES " . number_format($newBalance, 2) . "</strong></p>
            <p>You can use your wallet balance to pay for orders at checkout.</p>
        ");

        $this->send($user['email'] ?? '', 'Wallet Top-Up: KES ' . number_format($amount, 2), $html);
    }

    // ==========================================================
    // CUSTOMER — TWO-FACTOR AUTHENTICATION CODE
    // Called from AuthController login when 2FA is enabled
    // ==========================================================

    public function twoFactorCode(array $user, string $code): void
    {
        $name = htmlspecialchars($user['first_name'] ?? 'User', ENT_QUOTES);

        $html = $this->wrap('Your Login Verification Code', "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>A login attempt was made on your Isokoni account.
               Use the code below to complete your sign-in:</p>

            <div style='background:#f5f5f5;border-radius:8px;padding:24px;text-align:center;margin:16px 0;'>
                <p style='font-size:40px;font-weight:900;letter-spacing:10px;color:#333;margin:0;'>{$code}</p>
                <p style='color:#888;font-size:12px;margin:8px 0 0;'>Expires in 10 minutes</p>
            </div>

            <p style='color:#e53935;font-size:13px;'>
                ⚠️ If you did not initiate this login, please change your password immediately.
            </p>
        ");

        $this->send($user['email'] ?? '', 'Isokoni Login Code: ' . $code, $html);
    }

    // ==========================================================
    // CUSTOMER — ACCOUNT DETAILS UPDATED
    // ==========================================================

    public function accountUpdated(array $user): void
    {
        $name = htmlspecialchars($user['first_name'] ?? 'Customer', ENT_QUOTES);

        $html = $this->wrap('Account Details Updated', "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Your Isokoni account details were just updated successfully.</p>
            <p>If you didn't make this change, please contact support immediately.</p>
        ");

        $this->send($user['email'] ?? '', 'Your Isokoni Account Was Updated', $html);
    }

    // ==========================================================
    // CUSTOMER — PASSWORD CHANGED
    // ==========================================================

    public function passwordChanged(array $user): void
    {
        $name = htmlspecialchars($user['first_name'] ?? 'Customer', ENT_QUOTES);

        $html = $this->wrap('Password Changed', "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Your Isokoni account password was just changed successfully.</p>
            <p style='color:#e53935;font-size:13px;'>
                ⚠️ If you did not make this change, please contact support immediately.
            </p>
        ");

        $this->send($user['email'] ?? '', 'Your Isokoni Password Was Changed', $html);
    }

    // ==========================================================
    // CUSTOMER — PREFERRED PAYMENT METHOD UPDATED
    // ==========================================================

    public function paymentPreferenceUpdated(array $user, string $methodName): void
    {
        $name   = htmlspecialchars($user['first_name'] ?? 'Customer', ENT_QUOTES);
        $method = htmlspecialchars($methodName, ENT_QUOTES);

        $html = $this->wrap('Preferred Payment Method Updated', "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Your preferred payment method has been updated to <strong>{$method}</strong>.
               This will now be pre-selected automatically at checkout.</p>
            <p>If you didn't make this change, please contact support immediately.</p>
        ");

        $this->send($user['email'] ?? '', 'Preferred Payment Method Updated', $html);
    }

    // ==========================================================
    // AUCTION — BID PLACED
    // ==========================================================

    public function bidPlaced(array $bid, array $auction, array $user): void
    {
        $name    = htmlspecialchars($user['first_name'] ?? 'Bidder', ENT_QUOTES);
        $title   = htmlspecialchars($auction['title'] ?? 'Auction', ENT_QUOTES);
        $amount  = 'KES ' . number_format((float)($bid['bid_amount'] ?? 0), 2);
        $endTime = $auction['end_time'] ?? 'TBD';

        $html = $this->wrap("Bid Placed — {$title}", "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Your bid has been placed successfully!</p>

            <div style='background:#f9f9f9;border-radius:8px;padding:16px;margin:16px 0;'>
                <p style='margin:0 0 8px;'><strong>Auction:</strong> {$title}</p>
                <p style='margin:0 0 8px;'><strong>Your Bid:</strong>
                    <span style='color:{$this->accentHex};font-size:20px;font-weight:700;'>{$amount}</span>
                </p>
                <p style='margin:0;'><strong>Ends:</strong> {$endTime}</p>
            </div>

            <p>You will be notified if you are outbid. Good luck! 🏆</p>
        ");

        $this->send($user['email'] ?? '', "Bid Confirmed — {$title}", $html);
    }

    // ==========================================================
    // AUCTION — COMMENT PENDING APPROVAL
    // ==========================================================

    public function commentPendingApproval(array $comment, array $auction, array $user): void
    {
        $name    = htmlspecialchars($user['first_name'] ?? 'there', ENT_QUOTES);
        $title   = htmlspecialchars($auction['title'] ?? 'Auction', ENT_QUOTES);
        $text    = htmlspecialchars($comment['comment'] ?? '', ENT_QUOTES);

        $html = $this->wrap("Comment Submitted — {$title}", "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Your comment on an auction has been submitted and is awaiting admin approval before it appears publicly.</p>

            <div style='background:#f9f9f9;border-radius:8px;padding:16px;margin:16px 0;'>
                <p style='margin:0 0 8px;'><strong>Auction:</strong> {$title}</p>
                <p style='margin:0;'><strong>Your comment:</strong> \"{$text}\"</p>
            </div>

            <p>We'll review it shortly — no action is needed from you.</p>
        ");

        $this->send($user['email'] ?? '', "Comment Submitted for Approval — {$title}", $html);
    }

    // ==========================================================
    // AUCTION — OUTBID NOTIFICATION
    // ==========================================================

    public function outbid(array $previousBid, array $auction, float $newAmount, array $user): void
    {
        $name     = htmlspecialchars($user['first_name'] ?? 'Bidder', ENT_QUOTES);
        $title    = htmlspecialchars($auction['title'] ?? 'Auction', ENT_QUOTES);
        $newBid   = 'KES ' . number_format($newAmount, 2);
        $yourBid  = 'KES ' . number_format((float)($previousBid['bid_amount'] ?? 0), 2);
        $endTime  = $auction['end_time'] ?? 'TBD';
        $auctionId = (int)($auction['id'] ?? 0);

        $html = $this->wrap("You've been outbid — {$title}", "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Someone has placed a higher bid on an auction you're watching.</p>

            <div style='background:#fff3cd;border:1px solid #ffc107;border-radius:8px;padding:16px;margin:16px 0;'>
                <p style='margin:0 0 6px;'><strong>Auction:</strong> {$title}</p>
                <p style='margin:0 0 6px;'>Your bid: <span style='text-decoration:line-through;color:#999;'>{$yourBid}</span></p>
                <p style='margin:0;'>Highest bid: <strong style='color:#e53935;font-size:18px;'>{$newBid}</strong></p>
            </div>

            <p>Auction ends: <strong>{$endTime}</strong></p>
            <p>Open the Isokoni app to place a higher bid before time runs out!</p>
        ");

        $this->send($user['email'] ?? '', "You've been outbid on {$title}", $html);
    }

    // ==========================================================
    // AUCTION — WON
    // ==========================================================

    public function auctionWon(array $auction, array $user, float $amount): void
    {
        $name    = htmlspecialchars($user['first_name'] ?? 'Winner', ENT_QUOTES);
        $title   = htmlspecialchars($auction['title'] ?? 'Auction', ENT_QUOTES);
        $winAmt  = 'KES ' . number_format($amount, 2);

        $html = $this->wrap("🏆 You Won — {$title}", "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Congratulations! You are the winning bidder on:</p>

            <div style='background:{$this->accentHex};border-radius:8px;padding:20px;text-align:center;margin:16px 0;'>
                <p style='color:#fff;font-size:20px;font-weight:700;margin:0;'>🎉 {$title}</p>
                <p style='color:rgba(255,255,255,0.9);font-size:28px;font-weight:900;margin:8px 0 0;'>{$winAmt}</p>
            </div>

            <p>Please complete your checkout in the Isokoni app to claim your item.
               The checkout window is time-limited — don't miss it!</p>
            <p>Go to <strong>My Auctions → Won Auctions</strong> to proceed.</p>
        ");

        $this->send($user['email'] ?? '', "🏆 You Won: {$title}", $html);
    }

    // ==========================================================
    // VENDOR — PRODUCT SUBMITTED FOR APPROVAL
    // ==========================================================

    public function productSubmitted(array $vendor, array $product): void
    {
        $name    = htmlspecialchars($vendor['first_name'] ?? 'Vendor', ENT_QUOTES);
        $prodName = htmlspecialchars($product['name'] ?? '', ENT_QUOTES);

        $html = $this->wrap('Product Submitted for Review', "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Your product has been submitted and is pending review by our team.</p>

            <div style='background:#f9f9f9;border-radius:8px;padding:16px;margin:16px 0;'>
                <p style='margin:0 0 6px;'><strong>Product:</strong> {$prodName}</p>
                <p style='margin:0;'><strong>Status:</strong>
                    <span style='color:orange;font-weight:700;'>Pending Review</span>
                </p>
            </div>

            <p>You'll receive an email once the review is complete (usually within 24 hours).</p>
            <p>Manage your products in the Isokoni Seller app.</p>
        ");

        $this->send($vendor['email'] ?? '', "Product Submitted: {$prodName}", $html);
    }

    // ==========================================================
    // VENDOR — PRODUCT APPROVED
    // ==========================================================

    public function productApproved(array $vendor, array $product): void
    {
        $name     = htmlspecialchars($vendor['first_name'] ?? 'Vendor', ENT_QUOTES);
        $prodName = htmlspecialchars($product['name'] ?? '', ENT_QUOTES);

        $html = $this->wrap('✅ Product Approved', "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Great news! Your product has been approved and is now live on the marketplace.</p>

            <div style='background:#e8f5e9;border-radius:8px;padding:16px;margin:16px 0;'>
                <p style='margin:0 0 6px;'><strong>Product:</strong> {$prodName}</p>
                <p style='margin:0;'><strong>Status:</strong>
                    <span style='color:#2e7d32;font-weight:700;'>✅ Approved & Live</span>
                </p>
            </div>

            <p>Customers can now see and purchase your product on Isokoni.</p>
        ");

        $this->send($vendor['email'] ?? '', "Product Approved: {$prodName}", $html);
    }

    // ==========================================================
    // VENDOR — PRODUCT REJECTED
    // ==========================================================

    public function productRejected(array $vendor, array $product, string $reason): void
    {
        $name     = htmlspecialchars($vendor['first_name'] ?? 'Vendor', ENT_QUOTES);
        $prodName = htmlspecialchars($product['name'] ?? '', ENT_QUOTES);
        $reason   = htmlspecialchars($reason, ENT_QUOTES);

        $html = $this->wrap('Product Needs Changes', "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Your product requires some changes before it can be published.</p>

            <div style='background:#ffeaea;border:1px solid #f44336;border-radius:8px;padding:16px;margin:16px 0;'>
                <p style='margin:0 0 6px;'><strong>Product:</strong> {$prodName}</p>
                <p style='margin:0 0 6px;'><strong>Status:</strong>
                    <span style='color:#c62828;font-weight:700;'>Requires Changes</span>
                </p>
                <p style='margin:8px 0 0;'><strong>Reviewer Notes:</strong><br>{$reason}</p>
            </div>

            <p>Please update your product in the Seller app and resubmit for review.</p>
        ");

        $this->send($vendor['email'] ?? '', "Product Needs Changes: {$prodName}", $html);
    }

    // ==========================================================
    // VENDOR — PRODUCT ACTIVATED / DEACTIVATED
    // ==========================================================

    public function productActivated(array $vendor, array $product): void
    {
        $name     = htmlspecialchars($vendor['first_name'] ?? 'Vendor', ENT_QUOTES);
        $prodName = htmlspecialchars($product['name'] ?? '', ENT_QUOTES);

        $html = $this->wrap('Product Activated', "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Your product is now active and visible to customers on the marketplace.</p>

            <div style='background:#e8f5e9;border-radius:8px;padding:16px;margin:16px 0;'>
                <p style='margin:0 0 6px;'><strong>Product:</strong> {$prodName}</p>
                <p style='margin:0;'><strong>Status:</strong>
                    <span style='color:#2e7d32;font-weight:700;'>Active</span>
                </p>
            </div>

            <p>Manage your products in the Isokoni Seller app.</p>
        ");

        $this->send($vendor['email'] ?? '', "Product Activated: {$prodName}", $html);
    }

    public function productDeactivated(array $vendor, array $product): void
    {
        $name     = htmlspecialchars($vendor['first_name'] ?? 'Vendor', ENT_QUOTES);
        $prodName = htmlspecialchars($product['name'] ?? '', ENT_QUOTES);

        $html = $this->wrap('Product Deactivated', "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Your product has been deactivated and is no longer visible to customers.</p>

            <div style='background:#f9f9f9;border-radius:8px;padding:16px;margin:16px 0;'>
                <p style='margin:0 0 6px;'><strong>Product:</strong> {$prodName}</p>
                <p style='margin:0;'><strong>Status:</strong>
                    <span style='color:#666;font-weight:700;'>Inactive</span>
                </p>
            </div>

            <p>You can reactivate it any time from the Isokoni Seller app, subject to your plan's active product limit.</p>
        ");

        $this->send($vendor['email'] ?? '', "Product Deactivated: {$prodName}", $html);
    }

    // ==========================================================
    // VENDOR — PRODUCT DELETED
    // ==========================================================

    public function productDeleted(array $vendor, array $product): void
    {
        $name     = htmlspecialchars($vendor['first_name'] ?? 'Vendor', ENT_QUOTES);
        $prodName = htmlspecialchars($product['name'] ?? '', ENT_QUOTES);

        $html = $this->wrap('Product Removed', "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Your product has been removed from your store and is no longer visible to customers.</p>

            <div style='background:#f9f9f9;border-radius:8px;padding:16px;margin:16px 0;'>
                <p style='margin:0;'><strong>Product:</strong> {$prodName}</p>
            </div>

            <p>If this wasn't you, please contact Isokoni support immediately.</p>
        ");

        $this->send($vendor['email'] ?? '', "Product Removed: {$prodName}", $html);
    }

    // ==========================================================
    // VENDOR — ORDER RECEIVED
    // ==========================================================

    public function vendorOrderReceived(array $vendor, array $order): void
    {
        $name      = htmlspecialchars($vendor['first_name'] ?? 'Vendor', ENT_QUOTES);
        $orderCode = htmlspecialchars($order['order_code'] ?? '#', ENT_QUOTES);
        $items     = $order['items'] ?? [];
        $total     = 'KES ' . number_format((float)($order['vendor_total'] ?? $order['total'] ?? 0), 2);

        $itemList = '';
        foreach ($items as $item) {
            $iName = htmlspecialchars($item['name'] ?? '', ENT_QUOTES);
            $qty   = (int)($item['quantity'] ?? 1);
            $itemList .= "<li>{$iName} × {$qty}</li>";
        }

        $html = $this->wrap("New Order — {$orderCode}", "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>You have received a new order!</p>

            <div style='background:#f9f9f9;border-radius:8px;padding:16px;margin:16px 0;'>
                <p style='margin:0 0 8px;'><strong>Order:</strong> {$orderCode}</p>
                <p style='margin:0 0 8px;'><strong>Your Items:</strong></p>
                <ul style='margin:0 0 8px;padding-left:18px;'>{$itemList}</ul>
                <p style='margin:0;'><strong>Your Earnings:</strong>
                    <span style='color:{$this->accentHex};font-size:18px;font-weight:700;'>{$total}</span>
                </p>
            </div>

            <p>Log in to the Seller app to process this order and update the shipping status.</p>
        ");

        $this->send($vendor['email'] ?? '', "New Order Received: {$orderCode}", $html);
    }

    // ==========================================================
    // VENDOR — ORDER SHIPPED (vendor confirms dispatch)
    // ==========================================================

    public function vendorOrderShipped(array $vendor, array $order): void
    {
        $name      = htmlspecialchars($vendor['first_name'] ?? 'Vendor', ENT_QUOTES);
        $orderCode = htmlspecialchars($order['order_code'] ?? '#', ENT_QUOTES);

        $html = $this->wrap("Order Marked as Shipped", "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Order <strong>{$orderCode}</strong> has been marked as shipped.
               The customer has been notified.</p>

            <p>If you need to update the order status, go to
               <strong>My Orders</strong> in the Seller app.</p>
        ");

        $this->send($vendor['email'] ?? '', "Order Shipped: {$orderCode}", $html);
    }

    // ==========================================================
    // VENDOR — SUBSCRIPTION ACTIVATED / UPGRADED
    // ==========================================================

    public function subscriptionActivated(array $vendor, array $plan, string $expiresAt): void
    {
        $name     = htmlspecialchars($vendor['first_name'] ?? 'Vendor', ENT_QUOTES);
        $planName = htmlspecialchars($plan['name'] ?? 'Plan', ENT_QUOTES);
        $limit    = (int)($plan['product_limit'] ?? 0);
        $limitStr = $limit === 0 ? 'Unlimited' : (string)$limit;

        $html = $this->wrap("Subscription Activated — {$planName}", "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Your subscription has been activated successfully!</p>

            <div style='background:{$this->accentHex};border-radius:8px;padding:20px;margin:16px 0;'>
                <p style='color:#fff;font-size:20px;font-weight:700;margin:0;'>{$planName}</p>
                <p style='color:rgba(255,255,255,0.9);margin:6px 0 0;font-size:13px;'>
                    Product limit: {$limitStr}<br>
                    Valid until: " . htmlspecialchars($expiresAt, ENT_QUOTES) . "
                </p>
            </div>

            <p>You can now list up to {$limitStr} active products on the marketplace.
               Manage your store in the Isokoni Seller app.</p>
        ");

        $this->send($vendor['email'] ?? '', "Subscription Activated: {$planName}", $html);
    }

    // ==========================================================
    // VENDOR — SUBSCRIPTION DOWNGRADED
    // ==========================================================

    public function subscriptionDowngraded(array $vendor, array $plan, int $deactivatedCount): void
    {
        $name     = htmlspecialchars($vendor['first_name'] ?? 'Vendor', ENT_QUOTES);
        $planName = htmlspecialchars($plan['name'] ?? 'Plan', ENT_QUOTES);
        $limit    = (int)($plan['product_limit'] ?? 0);
        $limitStr = $limit === 0 ? 'Unlimited' : (string)$limit;

        $notice = $deactivatedCount > 0
            ? "<p style='color:#e53935;'>⚠️ <strong>{$deactivatedCount} product(s)</strong> were deactivated
               because they exceeded the new plan limit of {$limitStr} products.
               You can reactivate them one by one within your new limit from the Seller app.</p>"
            : '';

        $html = $this->wrap("Plan Changed to {$planName}", "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Your subscription has been changed to <strong>{$planName}</strong>.</p>
            {$notice}
            <p>Manage your active products under <strong>My Products</strong> in the Seller app.</p>
        ");

        $this->send($vendor['email'] ?? '', "Plan Changed: {$planName}", $html);
    }

    // ==========================================================
    // VENDOR — SUBSCRIPTION CANCELLED (instant revert to Free plan)
    // ==========================================================

    public function subscriptionCancelled(array $vendor, array $freePlan): void
    {
        $name     = htmlspecialchars($vendor['first_name'] ?? 'Vendor', ENT_QUOTES);
        $planName = htmlspecialchars($freePlan['name'] ?? 'Free Plan', ENT_QUOTES);

        $html = $this->wrap('Subscription Cancelled', "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Your subscription has been cancelled as requested.</p>

            <div style='background:#f9f9f9;border-radius:8px;padding:16px;margin:16px 0;'>
                <p style='margin:0;'>You've been moved to the
                    <strong>{$planName}</strong> immediately.</p>
            </div>

            <p>You can subscribe to a paid plan again at any time from the
               Isokoni Seller app.</p>
        ");

        $this->send($vendor['email'] ?? '', 'Subscription Cancelled', $html);
    }

    // ==========================================================
    // VENDOR — SUBSCRIPTION PAYMENT FAILED
    // ==========================================================

    public function subscriptionPaymentFailed(array $vendor, array $plan): void
    {
        $name     = htmlspecialchars($vendor['first_name'] ?? 'Vendor', ENT_QUOTES);
        $planName = htmlspecialchars($plan['name'] ?? 'Plan', ENT_QUOTES);

        $html = $this->wrap('Subscription Payment Failed', "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>We couldn't confirm your M-Pesa payment for the <strong>{$planName}</strong> plan.</p>

            <div style='background:#ffeaea;border:1px solid #f44336;border-radius:8px;padding:16px;margin:16px 0;'>
                <p style='margin:0;'>Your subscription was <strong>not</strong> changed.
                   You remain on your current plan.</p>
            </div>

            <p>If money was deducted from your M-Pesa account, it will be reversed automatically.
               You can try subscribing again any time from the Isokoni Seller app.</p>
        ");

        $this->send($vendor['email'] ?? '', "Payment Failed: {$planName}", $html);
    }


    // ==========================================================
    // CUSTOMER — WALLET WITHDRAWAL SUBMITTED
    // ==========================================================

    public function withdrawSubmitted(array $user, float $amount, string $method, string $reference): void
    {
        $name = htmlspecialchars($user['first_name'] ?? 'Customer', ENT_QUOTES);

        $html = $this->wrap('Withdrawal Request Submitted', "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Your wallet withdrawal request has been received.</p>

            <div style='background:#f9f9f9;border-radius:8px;padding:16px;margin:16px 0;'>
                <p style='margin:0 0 6px;'><strong>Amount:</strong> KES " . number_format($amount, 2) . "</p>
                <p style='margin:0 0 6px;'><strong>Method:</strong> " . htmlspecialchars($method, ENT_QUOTES) . "</p>
                <p style='margin:0;'><strong>Reference:</strong> " . htmlspecialchars($reference, ENT_QUOTES) . "</p>
            </div>

            <p>Withdrawals are processed within 1–2 business days.</p>
        ");

        $this->send($user['email'] ?? '', 'Withdrawal Request Received — ' . $reference, $html);
    }

    // ==========================================================
    // CUSTOMER — RETURN REQUEST SUBMITTED
    // ==========================================================

    public function returnRequested(array $order, array $user): void
    {
        $name      = htmlspecialchars($user['first_name'] ?? 'Customer', ENT_QUOTES);
        $orderCode = htmlspecialchars($order['order_code'] ?? '#', ENT_QUOTES);

        $html = $this->wrap("Return Requested — {$orderCode}", "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>We've received your return request for order <strong>{$orderCode}</strong>.</p>

            <div style='background:#f9f9f9;border-radius:8px;padding:16px;margin:16px 0;'>
                <p style='margin:0;'><strong>Status:</strong>
                    <span style='color:orange;font-weight:700;'>Requested — Awaiting Review</span>
                </p>
            </div>

            <p>Our team will review your request and get back to you shortly.</p>
        ");

        $this->send($user['email'] ?? '', "Return Requested — {$orderCode}", $html);
    }

    // ==========================================================
    // CUSTOMER — CONTRACT ACCESS GRANTED
    // ==========================================================

    /**
     * $tempPassword is only non-null for brand-new accounts created by the
     * grant flow — an existing user keeps their existing password.
     */
    public function contractAccessGranted(array $contract, array $user, string $role, ?string $tempPassword): void
    {
        $name  = htmlspecialchars($user['first_name'] ?? 'there', ENT_QUOTES);
        $title = htmlspecialchars($contract['contract_title'] ?? 'a contract', ENT_QUOTES);
        $roleLabel = ucfirst($role);

        $credentials = $tempPassword
            ? "
                <div style='background:#fff3cd;border:1px solid #ffc107;border-radius:8px;padding:16px;margin:16px 0;'>
                    <p style='margin:0 0 6px;'><strong>Your login email:</strong> " . htmlspecialchars($user['email'] ?? '', ENT_QUOTES) . "</p>
                    <p style='margin:0;'><strong>Temporary password:</strong> " . htmlspecialchars($tempPassword, ENT_QUOTES) . "</p>
                    <p style='margin:8px 0 0;font-size:12px;color:#856404;'>Please log in and change this password as soon as possible.</p>
                </div>"
            : '';

        $html = $this->wrap("Contract Access Granted — {$title}", "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>You've been given <strong>{$roleLabel}</strong> access to the following contract:</p>

            <div style='background:#e8f5e9;border-radius:8px;padding:16px;margin:16px 0;'>
                <p style='margin:0;'><strong>Contract:</strong> {$title}</p>
            </div>
            {$credentials}
            <p>You can now view and act on this contract in the Isokoni app.</p>
        ");

        $this->send($user['email'] ?? '', "Contract Access Granted — {$title}", $html);
    }

    // ==========================================================
    // CUSTOMER — CONTRACT ACCEPTED
    // ==========================================================

    public function contractAccepted(array $contract, array $user): void
    {
        $name  = htmlspecialchars($user['first_name'] ?? 'Customer', ENT_QUOTES);
        $title = htmlspecialchars($contract['contract_title'] ?? 'Your contract', ENT_QUOTES);
        $ref   = htmlspecialchars($contract['contract_reference'] ?? '#', ENT_QUOTES);

        $html = $this->wrap("Contract Accepted — {$ref}", "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>You've accepted the following contract. It's now active and ready to order against.</p>

            <div style='background:#e8f5e9;border-radius:8px;padding:16px;margin:16px 0;'>
                <p style='margin:0 0 6px;'><strong>Contract:</strong> {$title}</p>
                <p style='margin:0;'><strong>Reference:</strong> {$ref}</p>
            </div>

            <p>You can now place orders under this contract's pricing in the Isokoni app.</p>
        ");

        $this->send($user['email'] ?? '', "Contract Accepted — {$ref}", $html);
    }

    // ==========================================================
    // CUSTOMER — CONTRACT REJECTED
    // ==========================================================

    public function contractRejected(array $contract, array $user): void
    {
        $name  = htmlspecialchars($user['first_name'] ?? 'Customer', ENT_QUOTES);
        $title = htmlspecialchars($contract['contract_title'] ?? 'Your contract', ENT_QUOTES);
        $ref   = htmlspecialchars($contract['contract_reference'] ?? '#', ENT_QUOTES);

        $html = $this->wrap("Contract Declined — {$ref}", "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>You've declined the following contract. It will not become active.</p>

            <div style='background:#f9f9f9;border-radius:8px;padding:16px;margin:16px 0;'>
                <p style='margin:0 0 6px;'><strong>Contract:</strong> {$title}</p>
                <p style='margin:0;'><strong>Reference:</strong> {$ref}</p>
            </div>

            <p>If this was a mistake, contact support to have a new contract issued.</p>
        ");

        $this->send($user['email'] ?? '', "Contract Declined — {$ref}", $html);
    }

    // ==========================================================
    // CUSTOMER — CONTRACT ORDER PLACED
    // ==========================================================

    public function contractOrderPlaced(array $order, array $contract, array $user): void
    {
        $name  = htmlspecialchars($user['first_name'] ?? 'Customer', ENT_QUOTES);
        $ref   = htmlspecialchars($order['order_reference'] ?? '#', ENT_QUOTES);
        $title = htmlspecialchars($contract['contract_title'] ?? 'your contract', ENT_QUOTES);
        $total = 'KES ' . number_format((float) ($order['total_amount'] ?? 0), 2);
        $items = $order['items'] ?? [];

        $itemRows = '';
        foreach ($items as $item) {
            $iName = htmlspecialchars($item['product_name'] ?? '', ENT_QUOTES);
            $qty   = (int) ($item['quantity'] ?? 1);
            $price = 'KES ' . number_format((float) ($item['unit_price'] ?? 0), 2);
            $itemRows .= "
                <tr>
                    <td style='padding:8px 0;border-bottom:1px solid #eee;'>{$iName}</td>
                    <td style='padding:8px 0;border-bottom:1px solid #eee;text-align:center;'>{$qty}</td>
                    <td style='padding:8px 0;border-bottom:1px solid #eee;text-align:right;'>{$price}</td>
                </tr>";
        }

        $html = $this->wrap("Order Placed — {$ref}", "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Your order under contract <strong>{$title}</strong> has been placed successfully:</p>

            <div style='background:#f9f9f9;border-radius:8px;padding:16px;margin:16px 0;'>
                <table width='100%' cellpadding='0' cellspacing='0'>
                    <tr>
                        <th align='left' style='padding-bottom:8px;border-bottom:2px solid #ddd;'>Product</th>
                        <th align='center' style='padding-bottom:8px;border-bottom:2px solid #ddd;'>Qty</th>
                        <th align='right' style='padding-bottom:8px;border-bottom:2px solid #ddd;'>Price</th>
                    </tr>
                    {$itemRows}
                </table>
                <p style='text-align:right;margin-top:12px;font-size:16px;'>
                    <strong>Total: {$total}</strong>
                </p>
            </div>

            <p>Order Reference: <strong>{$ref}</strong></p>
            <p>Payment Status: <strong>Unpaid</strong> — pay via M-Pesa or Cash on
               Delivery in the Isokoni app to complete your order.</p>
        ");

        $this->send($user['email'] ?? '', "Order Placed — {$ref}", $html);
    }

    // ==========================================================
    // CUSTOMER — CONTRACT PAYMENT SUCCEEDED
    // ==========================================================

    public function contractPaymentSuccess(array $order, array $contract, array $user): void
    {
        $name  = htmlspecialchars($user['first_name'] ?? 'Customer', ENT_QUOTES);
        $ref   = htmlspecialchars($order['order_reference'] ?? '#', ENT_QUOTES);
        $title = htmlspecialchars($contract['contract_title'] ?? 'your contract', ENT_QUOTES);
        $total = 'KES ' . number_format((float) ($order['total_amount'] ?? 0), 2);

        $html = $this->wrap("Payment Received — {$ref}", "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>We've received your payment for the following order under
               <strong>{$title}</strong>:</p>

            <div style='background:#e8f5e9;border-radius:8px;padding:16px;margin:16px 0;'>
                <p style='margin:0 0 6px;'><strong>Order:</strong> {$ref}</p>
                <p style='margin:0;'><strong>Amount Paid:</strong> {$total}</p>
            </div>

            <p>An invoice has been generated and is available in the Isokoni
               app under this order's details.</p>
        ");

        $this->send($user['email'] ?? '', "Payment Received — {$ref}", $html);
    }

    // ==========================================================
    // CUSTOMER — CONTRACT PAYMENT FAILED
    // ==========================================================

    public function contractPaymentFailed(array $order, array $contract, array $user): void
    {
        $name  = htmlspecialchars($user['first_name'] ?? 'Customer', ENT_QUOTES);
        $ref   = htmlspecialchars($order['order_reference'] ?? '#', ENT_QUOTES);
        $title = htmlspecialchars($contract['contract_title'] ?? 'your contract', ENT_QUOTES);

        $html = $this->wrap("Payment Failed — {$ref}", "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Your M-Pesa payment for the following order under
               <strong>{$title}</strong> was not completed:</p>

            <div style='background:#ffeaea;border-radius:8px;padding:16px;margin:16px 0;'>
                <p style='margin:0;'><strong>Order:</strong> {$ref}</p>
            </div>

            <p>Please try again from the Isokoni app.</p>
        ");

        $this->send($user['email'] ?? '', "Payment Failed — {$ref}", $html);
    }

    // ==========================================================
    // VENDOR — CUSTOMER'S DECISION ON A QUOTATION
    // ==========================================================

    public function quotationClientDecision(array $vendor, array $quotation, string $decision): void
    {
        $name    = htmlspecialchars($vendor['first_name'] ?? 'Vendor', ENT_QUOTES);
        $subject = htmlspecialchars($quotation['subject'] ?? 'Quotation', ENT_QUOTES);
        $label   = ucfirst($decision); // 'Accepted' or 'Rejected'
        $color   = $decision === 'accepted' ? '#2e7d32' : '#c62828';
        $bg      = $decision === 'accepted' ? '#e8f5e9' : '#ffeaea';

        $html = $this->wrap("Quotation {$label} — {$subject}", "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>The customer has made a decision on the following request for quotation:</p>

            <div style='background:{$bg};border-radius:8px;padding:16px;margin:16px 0;'>
                <p style='margin:0 0 6px;'><strong>Request:</strong> {$subject}</p>
                <p style='margin:0;'><strong>Decision:</strong>
                    <span style='color:{$color};font-weight:700;'>{$label}</span>
                </p>
            </div>

            <p>Check the Seller app for details under <strong>Quotations</strong>.</p>
        ");

        $this->send($vendor['email'] ?? '', "Quotation {$label} — {$subject}", $html);
    }

    // ==========================================================
    // CUSTOMER — QUOTATION REQUEST SUBMITTED (copy to the requester)
    // ==========================================================

    public function quotationRequestConfirmation(array $user, array $quotation): void
    {
        $name    = htmlspecialchars($user['first_name'] ?? 'Customer', ENT_QUOTES);
        $subject = htmlspecialchars($quotation['subject'] ?? 'Quotation', ENT_QUOTES);

        $html = $this->wrap('Quotation Request Received', "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>We've received your request for quotation:</p>

            <div style='background:#f5f5f5;border-radius:8px;padding:16px;margin:16px 0;'>
                <p style='margin:0;'><strong>Request:</strong> {$subject}</p>
            </div>

            <p>Our team will match you with suitable vendors and you'll be
               notified as soon as a response is available.</p>
        ");

        $this->send($user['email'] ?? '', "Quotation Request Received — {$subject}", $html);
    }

    // ==========================================================
    // CUSTOMER — MESSAGE SENT ON A QUOTATION (copy to the sender)
    // ==========================================================

    public function quotationMessageConfirmation(array $user, array $quotation, string $message): void
    {
        $name    = htmlspecialchars($user['first_name'] ?? 'Customer', ENT_QUOTES);
        $subject = htmlspecialchars($quotation['subject'] ?? 'Quotation', ENT_QUOTES);
        $body    = nl2br(htmlspecialchars($message, ENT_QUOTES));

        $html = $this->wrap('Your Message Was Sent', "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Your message on the following quotation request has been sent
               to our team:</p>

            <div style='background:#f5f5f5;border-radius:8px;padding:16px;margin:16px 0;'>
                <p style='margin:0 0 8px;'><strong>Request:</strong> {$subject}</p>
                <p style='margin:0;color:#555;'>{$body}</p>
            </div>

            <p>We'll get back to you as soon as possible.</p>
        ");

        $this->send($user['email'] ?? '', "Message Sent — {$subject}", $html);
    }

    // ==========================================================
    // CUSTOMER — ACCEPT/REJECT DECISION CONFIRMATION (copy to the customer)
    // ==========================================================

    public function quotationDecisionConfirmation(array $user, array $quotation, string $decision): void
    {
        $name    = htmlspecialchars($user['first_name'] ?? 'Customer', ENT_QUOTES);
        $subject = htmlspecialchars($quotation['subject'] ?? 'Quotation', ENT_QUOTES);
        $label   = ucfirst($decision); // 'Accepted' or 'Rejected'
        $color   = $decision === 'accepted' ? '#2e7d32' : '#c62828';
        $bg      = $decision === 'accepted' ? '#e8f5e9' : '#ffeaea';

        $html = $this->wrap("You {$label} a Quotation", "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>This confirms your decision on the following request for quotation:</p>

            <div style='background:{$bg};border-radius:8px;padding:16px;margin:16px 0;'>
                <p style='margin:0 0 6px;'><strong>Request:</strong> {$subject}</p>
                <p style='margin:0;'><strong>Your decision:</strong>
                    <span style='color:{$color};font-weight:700;'>{$label}</span>
                </p>
            </div>

            <p>You can review the full details any time under
               <strong>My Quotations</strong>.</p>
        ");

        $this->send($user['email'] ?? '', "You {$label} a Quotation — {$subject}", $html);
    }

    // ==========================================================
    // VENDOR — RESPONSE SUBMITTED (copy to the vendor)
    // ==========================================================

    public function quotationResponseConfirmation(array $vendor, array $quotation, array $response): void
    {
        $name    = htmlspecialchars($vendor['first_name'] ?? 'Vendor', ENT_QUOTES);
        $subject = htmlspecialchars($quotation['subject'] ?? 'Quotation', ENT_QUOTES);
        $price   = isset($response['total_price'])
            ? number_format((float) $response['total_price'], 2)
            : '0.00';

        $html = $this->wrap('Your Response Was Submitted', "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Your response to the following quotation request has been
               submitted and is awaiting admin review:</p>

            <div style='background:#f5f5f5;border-radius:8px;padding:16px;margin:16px 0;'>
                <p style='margin:0 0 6px;'><strong>Request:</strong> {$subject}</p>
                <p style='margin:0;'><strong>Your price:</strong> KES {$price}</p>
            </div>

            <p>Check the Seller app under <strong>Quotations</strong> for
               updates.</p>
        ");

        $this->send($vendor['email'] ?? '', "Response Submitted — {$subject}", $html);
    }

    // ==========================================================
    // VENDOR — MESSAGE SENT ON A QUOTATION (copy to the sender)
    // ==========================================================

    public function quotationVendorMessageConfirmation(array $vendor, array $quotation, string $message): void
    {
        $name    = htmlspecialchars($vendor['first_name'] ?? 'Vendor', ENT_QUOTES);
        $subject = htmlspecialchars($quotation['subject'] ?? 'Quotation', ENT_QUOTES);
        $body    = nl2br(htmlspecialchars($message, ENT_QUOTES));

        $html = $this->wrap('Your Message Was Sent', "
            <p>Hi <strong>{$name}</strong>,</p>
            <p>Your message on the following quotation request has been sent
               to our team:</p>

            <div style='background:#f5f5f5;border-radius:8px;padding:16px;margin:16px 0;'>
                <p style='margin:0 0 8px;'><strong>Request:</strong> {$subject}</p>
                <p style='margin:0;color:#555;'>{$body}</p>
            </div>

            <p>We'll get back to you as soon as possible.</p>
        ");

        $this->send($vendor['email'] ?? '', "Message Sent — {$subject}", $html);
    }

    // ==========================================================
    // PUBLIC SEND_RAW — for simple one-off emails
    // ==========================================================

    public function send_raw(string $to, string $subject, string $body): void
    {
        $html = $this->wrap($subject, $body);
        $this->send($to, $subject, $html);
    }

    // ==========================================================
    // PRIVATE HELPERS
    // ==========================================================

    /**
     * Send — silent on failure (logs but never throws).
     */
    private function send(string $to, string $subject, string $html): void
    {
        if (empty(trim($to))) {
            return;
        }
        $result = $this->mail->send($to, $subject, $html);
        if (!($result['success'] ?? false)) {
            $this->log("Failed to send [{$subject}] to [{$to}]: " . ($result['message'] ?? ''));
        }
    }

    /**
     * Wrap email body in a consistent branded template.
     */
    private function wrap(string $heading, string $body): string
    {
        return "
        <!DOCTYPE html>
        <html>
        <body style='margin:0;padding:0;background:#f4f4f4;font-family:Arial,sans-serif;'>
            <table width='100%' cellpadding='0' cellspacing='0' style='background:#f4f4f4;padding:24px 0;'>
                <tr><td align='center'>
                    <table width='600' cellpadding='0' cellspacing='0'
                           style='max-width:600px;background:#ffffff;border-radius:10px;overflow:hidden;'>
                        <!-- Header -->
                        <tr>
                            <td style='background:{$this->accentHex};padding:24px;text-align:center;'>
                                <h1 style='color:#fff;margin:0;font-size:24px;font-weight:900;letter-spacing:1px;'>
                                    {$this->siteName}
                                </h1>
                                <p style='color:rgba(255,255,255,0.85);margin:4px 0 0;font-size:13px;'>
                                    " . htmlspecialchars($heading, ENT_QUOTES) . "
                                </p>
                            </td>
                        </tr>
                        <!-- Body -->
                        <tr>
                            <td style='padding:28px 32px;color:#333;font-size:14px;line-height:1.6;'>
                                {$body}
                            </td>
                        </tr>
                        <!-- Footer -->
                        <tr>
                            <td style='background:#f9f9f9;padding:16px 32px;text-align:center;
                                       color:#999;font-size:11px;border-top:1px solid #eee;'>
                                <p style='margin:0;'>
                                    © " . date('Y') . " {$this->siteName} Marketplace. All rights reserved.<br>
                                    This is an automated message — please do not reply to this email.
                                </p>
                            </td>
                        </tr>
                    </table>
                </td></tr>
            </table>
        </body>
        </html>";
    }

    private function log(string $message): void
    {
        $logDir  = __DIR__ . '/../../storage/logs';
        $logFile = $logDir . '/mail.log';
        if (!is_dir($logDir)) mkdir($logDir, 0775, true);
        file_put_contents(
            $logFile,
            '[' . date('Y-m-d H:i:s') . '] NotificationEmailService: ' . $message . PHP_EOL,
            FILE_APPEND
        );
    }
}
