<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Auth;

$repo = repo();
$user = Auth::requireMember($repo, 'orders.php');
$orders = $repo->getOrdersByUser((int)$user['id']);

render('member/orders', [
    'title'  => 'My Orders',
    'user'   => $user,
    'orders' => $orders,
]);
