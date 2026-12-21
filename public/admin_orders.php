<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Auth;
use App\Core\Security;

$repo = repo();
$admin = Auth::requireAdmin($repo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();
    $orderId = (int)($_POST['order_id'] ?? 0);
    $newStatus = trim((string)($_POST['new_status'] ?? ''));
    try {
        $updated = $repo->updateOrderStatus($orderId, $newStatus, (int)$admin['id']);
        Security::flash('success', 'Order ' . $updated['order_number'] . ' updated to "' . $updated['status'] . '" and recorded in the audit log.');
    } catch (\DomainException $ex) {
        Security::flash('error', 'Transition rejected. ' . $ex->getMessage());
    } catch (\Throwable $ex) {
        error_log('Order update error for order ' . $orderId . ' (' . get_class($ex) . ')');
        Security::flash('error', 'Could not confirm this update. Check the order and audit log before retrying.');
    }
    Security::redirect('admin_orders.php?' . http_build_query($_GET));
}

$filters = [
    'q'         => trim((string)($_GET['q'] ?? '')),
    'status'    => trim((string)($_GET['status'] ?? '')),
    'date_from' => trim((string)($_GET['date_from'] ?? '')),
    'date_to'   => trim((string)($_GET['date_to'] ?? '')),
];
$orders = $repo->listOrders($filters);

render('admin/orders', [
    'title'   => 'Manage Orders & Transactions',
    'orders'  => $orders,
    'filters' => $filters,
]);
