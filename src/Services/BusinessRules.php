<?php
declare(strict_types=1);

namespace App\Services;

use DomainException;

/**
 * Server-Side Business Rules Engine (Section 3).
 * Enforces server-side Craftawak business rules.
 */
final class BusinessRules
{
    /**
     * Rule 1: East vs. West Malaysia Tiered Shipping & Free Shipping Threshold.
     * - Subtotal >= RM 250.00 -> RM 0.00 (Free Shipping)
     * - Sarawak               -> RM 8.00
     * - Sabah & WP Labuan     -> RM 14.00
     * - Peninsular Malaysia   -> RM 18.00
     */
    public static function calculateShipping(float $subtotal, string $state): float
    {
        if ($subtotal <= 0) {
            return 0.00;
        }
        if ($subtotal >= FREE_SHIPPING_THRESHOLD) {
            return 0.00;
        }
        $normalized = trim($state);
        if ($normalized === 'Sarawak') {
            return 8.00;
        }
        if ($normalized === 'Sabah' || $normalized === 'Wilayah Persekutuan Labuan') {
            return 14.00;
        }
        return 18.00;
    }

    /**
     * Rule 2: First-Order Welcome Voucher (WELCOME10) & Craft Patron Bulk Discount.
     * - WELCOME10: RM 10.00 off ONLY on a member's first non-cancelled order when subtotal >= RM 80.00
     * - Craft Patron Automatic Discount: 5% off when subtotal >= RM 500.00
     * - Both can combine up to a maximum 20% discount cap.
     */
    public static function calculateTotals(
        array $cartItems,
        string $state,
        ?string $couponCode,
        int $priorNonCancelledOrders
    ): array {
        $subtotal = 0.00;
        foreach ($cartItems as $item) {
            $subtotal += round((float)$item['price'] * (int)$item['quantity'], 2);
        }
        $subtotal = round($subtotal, 2);

        $discountAmount = 0.00;
        $discountNotes = [];
        $appliedCoupon = null;
        $couponError = null;

        $code = strtoupper(trim((string)$couponCode));
        if ($code !== '') {
            if ($code !== WELCOME_VOUCHER_CODE) {
                $couponError = 'Voucher code "' . $code . '" is not recognized. Try WELCOME10 on your first order.';
            } elseif ($priorNonCancelledOrders > 0) {
                $couponError = 'WELCOME10 is valid for a member\'s first order only.';
            } elseif ($subtotal < WELCOME_VOUCHER_MIN) {
                $couponError = sprintf('WELCOME10 requires a minimum subtotal of RM %.2f.', WELCOME_VOUCHER_MIN);
            } else {
                $discountAmount += WELCOME_VOUCHER_AMOUNT;
                $appliedCoupon = WELCOME_VOUCHER_CODE;
                $discountNotes[] = 'First-order voucher WELCOME10 (-RM 10.00)';
            }
        }

        if ($subtotal >= PATRON_DISCOUNT_THRESHOLD) {
            $patronDiscount = round($subtotal * PATRON_DISCOUNT_RATE, 2);
            $discountAmount += $patronDiscount;
            $discountNotes[] = sprintf('Craft Patron 5%% discount (-RM %.2f)', $patronDiscount);
        }

        // Cap total discount at 20% of subtotal
        $maxDiscount = round($subtotal * 0.20, 2);
        if ($discountAmount > $maxDiscount) {
            $discountAmount = $maxDiscount;
        }
        $discountAmount = round($discountAmount, 2);

        $shippingFee = self::calculateShipping($subtotal, $state);
        $netItemsTotal = max(0.00, round($subtotal - $discountAmount, 2));

        // Rule 5: Craftawak 10% platform commission & 90% artisan payout
        $platformCommission = round($netItemsTotal * PLATFORM_COMMISSION_RATE, 2);
        $artisanPayout = round($netItemsTotal - $platformCommission, 2);
        $totalAmount = round($netItemsTotal + $shippingFee, 2);

        return [
            'subtotal'            => $subtotal,
            'discount_amount'     => $discountAmount,
            'discount_notes'      => $discountNotes,
            'applied_coupon'      => $appliedCoupon,
            'coupon_error'        => $couponError,
            'shipping_fee'        => $shippingFee,
            'platform_commission' => $platformCommission,
            'artisan_payout'      => $artisanPayout,
            'total_amount'        => $totalAmount,
        ];
    }

    /**
     * Rule 3: Small-Batch Artisan Purchase Cap & Availability Check.
     */
    public static function assertCartQuantityAllowed(array $product, int $requestedQty): void
    {
        if (empty($product['is_available'])) {
            throw new DomainException('"' . $product['name'] . '" is currently unavailable.');
        }
        $stock = (int)$product['stock'];
        if ($stock <= 0) {
            throw new DomainException('"' . $product['name'] . '" is out of stock.');
        }
        if ($requestedQty < 1) {
            throw new DomainException('Quantity must be at least 1.');
        }
        if ($requestedQty > MAX_QTY_PER_ITEM) {
            throw new DomainException(sprintf(
                'Small-batch handmade crafts are limited to %d units per item per order.',
                MAX_QTY_PER_ITEM
            ));
        }
        if ($requestedQty > $stock) {
            throw new DomainException(sprintf(
                'Only %d unit(s) of "%s" remain in stock.',
                $stock,
                $product['name']
            ));
        }
    }

    /**
     * Rule 4: Strict Order Status Workflow Transition Guard.
     */
    public static function assertOrderStatusTransition(string $currentStatus, string $newStatus): void
    {
        if (!in_array($newStatus, ORDER_STATUSES, true)) {
            throw new DomainException('Invalid order status "' . $newStatus . '".');
        }
        if ($currentStatus === $newStatus) {
            throw new DomainException('Order is already in "' . $currentStatus . '" status.');
        }
        $allowed = ALLOWED_ORDER_TRANSITIONS[$currentStatus] ?? [];
        if (!in_array($newStatus, $allowed, true)) {
            $allowedText = empty($allowed) ? 'none (terminal state)' : implode(', ', $allowed);
            throw new DomainException(sprintf(
                'Invalid status transition from "%s" to "%s". Allowed next statuses: %s.',
                $currentStatus,
                $newStatus,
                $allowedText
            ));
        }
    }

    /**
     * Whether transitioning into Cancelled should restore deducted stock.
     */
    public static function shouldRestoreStockOnCancel(
        string $oldStatus,
        string $newStatus
    ): bool {
        if ($newStatus === 'Cancelled') {
            return in_array(
                $oldStatus,
                ['Pending Payment', 'Confirmed', 'Processing'],
                true
            );
        }

        if ($newStatus === 'Failed') {
            return $oldStatus === 'Pending Payment';
        }

        return false;
    }

    public static function listSummary(): array
    {
        return [
            'Rule 1: East vs. West Malaysia Tiered Shipping (Sarawak RM 8, Sabah/Labuan RM 14, Peninsular RM 18; Free >= RM 250)',
            'Rule 2: First-Order WELCOME10 Voucher (RM 10 off >= RM 80) + 5% Craft Patron Discount (>= RM 500, 20% cap)',
            'Rule 3: Small-Batch Handmade Limit (max 5 units per item per order, strictly <= live available stock)',
            'Rule 4: Strict Order State Machine (Pending Payment -> Confirmed -> Processing -> Completed; stock restored on cancel)',
            'Rule 5: Craftawak 10% Platform Commission / 90% Artisan Payout & Atomic Anti-Overselling Checkout Lock',
        ];
    }
}
