<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';

use App\Core\Security;
use App\Services\BusinessRules;

$repo = repo();
$user = current_user();
$userId = $user ? (int)$user['id'] : null;
$guestToken = Security::guestCartToken();

$buildSummary = static function (array $items) use ($user, $repo): array {
    $state = $user['state'] ?? 'Sarawak';
    $prior = $user ? $repo->countMemberNonCancelledOrders((int)$user['id']) : 0;
    $totals = BusinessRules::calculateTotals($items, $state, null, $prior);
    $count = 0;
    foreach ($items as $it) {
        $count += (int)$it['quantity'];
    }
    return [
        'items'  => $items,
        'count'  => $count,
        'totals' => $totals,
    ];
};

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $items = $repo->getCartItems($userId, $guestToken);
    Security::json(['ok' => true, 'cart' => $buildSummary($items)]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Security::json(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

Security::requireCsrf(true);

$raw = file_get_contents('php://input');
$body = json_decode((string)$raw, true);
if (!is_array($body)) {
    $body = $_POST;
}

$action = (string)($body['action'] ?? '');
$productId = (int)($body['product_id'] ?? 0);

$parseStrictPositiveInt = static function (mixed $raw): ?int {
    if (is_int($raw)) {
        return $raw >= 1 ? $raw : null;
    }
    if (is_string($raw)) {
        $trimmed = trim($raw);
        if ($trimmed !== '' && preg_match('/^[1-9]\d*$/', $trimmed)) {
            return (int)$trimmed;
        }
    }
    return null;
};

try {
    if ($action === 'add') {
        $delta = array_key_exists('quantity', $body) ? $parseStrictPositiveInt($body['quantity']) : 1;
        if ($delta === null) {
            throw new \DomainException('Quantity must be a whole integer of at least 1.');
        }
        $existingItems = $repo->getCartItems($userId, $guestToken);
        $currentQty = 0;
        foreach ($existingItems as $ei) {
            if ((int)$ei['product_id'] === $productId) {
                $currentQty = (int)$ei['quantity'];
                break;
            }
        }
        $items = $repo->setCartItem($userId, $guestToken, $productId, $currentQty + $delta);
        Security::json(['ok' => true, 'message' => 'Added to your Craftawak cart.', 'cart' => $buildSummary($items)]);
    }

    if ($action === 'update') {
        $qty = array_key_exists('quantity', $body) ? $parseStrictPositiveInt($body['quantity']) : null;
        if ($qty === null) {
            throw new \DomainException('Quantity must be a whole integer of at least 1. Use Remove to delete an item.');
        }
        $items = $repo->setCartItem($userId, $guestToken, $productId, $qty);
        Security::json(['ok' => true, 'message' => 'Cart quantity updated.', 'cart' => $buildSummary($items)]);
    }

    if ($action === 'remove') {
        $items = $repo->removeCartItem($userId, $guestToken, $productId);
        Security::json(['ok' => true, 'message' => 'Item removed from cart.', 'cart' => $buildSummary($items)]);
    }

    if ($action === 'clear') {
        $repo->clearCart($userId, $guestToken);
        Security::json(['ok' => true, 'message' => 'Cart cleared.', 'cart' => $buildSummary([])]);
    }

    Security::json(['ok' => false, 'error' => 'Unknown cart action.'], 400);
} catch (\DomainException $e) {
    Security::json(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (\Throwable $e) {
    error_log('API cart error: ' . $e->getMessage());
    Security::json(['ok' => false, 'error' => 'Unable to update cart right now.'], 500);
}
