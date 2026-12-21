<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Security;
use App\Services\BusinessRules;

$repo = repo();
$user = current_user();
$items = $repo->getCartItems($user ? (int)$user['id'] : null, Security::guestCartToken());
$state = $user['state'] ?? 'Sarawak';
$prior = $user ? $repo->countMemberNonCancelledOrders((int)$user['id']) : 0;
$totals = BusinessRules::calculateTotals($items, $state, null, $prior);

render('store/cart', [
    'title'  => 'Shopping Cart',
    'items'  => $items,
    'totals' => $totals,
    'state'  => $state,
    'user'   => $user,
]);
