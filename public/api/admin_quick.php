<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';

use App\Core\Auth;
use App\Core\Security;
use App\Core\Validator;

$repo = repo();
$admin = Auth::requireApiAdmin($repo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Security::json(['ok' => false, 'error' => 'Method not allowed.'], 405);
}
Security::requireCsrf(true);

$body = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($body)) $body = $_POST;

$action = (string)($body['action'] ?? '');

try {
    if ($action === 'price_stock') {
        $id = (int)($body['product_id'] ?? 0);
        $priceStr = (string)($body['price'] ?? '');
        $stockStr = (string)($body['stock'] ?? '');
        $avail = !empty($body['is_available']);

        if ($err = Validator::validatePrice($priceStr)) {
            Security::json(['ok' => false, 'error' => $err], 422);
        }
        if ($err = Validator::validateStock($stockStr)) {
            Security::json(['ok' => false, 'error' => $err], 422);
        }
        $updated = $repo->quickUpdateProductPriceStock($id, (float)$priceStr, (int)$stockStr, $avail, (int)$admin['id']);
        Security::json(['ok' => true, 'message' => 'Product updated and logged to audit trail.', 'product' => $updated]);
    }

    if ($action === 'order_status') {
        $orderId = (int)($body['order_id'] ?? 0);
        $newStatus = trim((string)($body['status'] ?? ''));
        $updated = $repo->updateOrderStatus($orderId, $newStatus, (int)$admin['id']);
        Security::json(['ok' => true, 'message' => 'Order status updated to ' . $updated['status'] . ' and recorded in audit log.', 'order' => $updated]);
    }

    if ($action === 'member_status') {
        $memberId = (int)($body['member_id'] ?? 0);
        $newStatus = trim((string)($body['status'] ?? ''));
        $updated = $repo->updateMemberStatus($memberId, $newStatus, (int)$admin['id']);
        Security::json(['ok' => true, 'message' => 'Member status updated.', 'member' => $updated]);
    }

    Security::json(['ok' => false, 'error' => 'Unsupported admin action.'], 400);
} catch (\DomainException $e) {
    Security::json(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (\Throwable $e) {
    error_log('API admin_quick error: ' . $e->getMessage());
    Security::json(['ok' => false, 'error' => 'Unable to process admin request.'], 500);
}
