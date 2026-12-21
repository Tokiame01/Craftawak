<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Auth;
use App\Core\Security;

$repo = repo();
$user = Auth::requireMember($repo, 'orders.php');
$orderId = (int)($_GET['id'] ?? 0);

// Strict authorization check: members can only view their own orders; admins can view any
$restrictUserId = ($user['role'] === 'admin') ? null : (int)$user['id'];
$order = $repo->getOrderById($orderId, $restrictUserId);

if (!$order) {
    http_response_code(404);
    Security::flash('error', 'Order receipt not found or you do not have permission to view it.');
    Security::redirect('orders.php');
}

$emailRecord = $repo->getEmailByOrderId((int)$order['id']);

render('member/receipt', [
    'title'       => 'Order Receipt ' . $order['order_number'],
    'order'       => $order,
    'emailRecord' => $emailRecord,
]);
