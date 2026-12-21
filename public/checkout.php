<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Auth;
use App\Core\Security;
use App\Core\Validator;
use App\Services\BusinessRules;
use App\Services\MailerService;

$repo = repo();
$user = Auth::requireMember($repo, 'checkout.php');
$items = $repo->getCartItems((int)$user['id'], Security::guestCartToken());

if (empty($items)) {
    Security::flash('info', 'Your cart is empty. Add Sarawak crafts before checking out.');
    Security::redirect('catalog.php');
}

$errors = [];
$form = [
    'shipping_name'     => $user['full_name'],
    'shipping_phone'    => $user['contact_number'],
    'shipping_address'  => $user['address_line'],
    'shipping_postcode' => $user['postcode'],
    'shipping_city'     => $user['city'],
    'shipping_state'    => $user['state'],
    'payment_method'    => array_key_first(PAYMENT_METHODS),
    'coupon_code'       => '',
    'notes'             => '',
    'payment_outcome'   => 'success',
];

$priorOrders = $repo->countMemberNonCancelledOrders((int)$user['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();
    foreach ($form as $k => $_) {
        $form[$k] = trim((string)($_POST[$k] ?? $form[$k]));
    }

    if ($e = Validator::validateFullName($form['shipping_name'])) $errors['shipping_name'] = $e;
    if ($e = Validator::validateContactNumber($form['shipping_phone'])) $errors['shipping_phone'] = $e;
    $addrErrs = Validator::validateDeliveryAddress(
        $form['shipping_address'],
        $form['shipping_postcode'],
        $form['shipping_city'],
        $form['shipping_state']
    );
    if (isset($addrErrs['address_line'])) $errors['shipping_address'] = $addrErrs['address_line'];
    if (isset($addrErrs['postcode'])) $errors['shipping_postcode'] = $addrErrs['postcode'];
    if (isset($addrErrs['city'])) $errors['shipping_city'] = $addrErrs['city'];
    if (isset($addrErrs['state'])) $errors['shipping_state'] = $addrErrs['state'];

    if (!array_key_exists($form['payment_method'], PAYMENT_METHODS)) {
        $errors['payment_method'] = 'Select a valid Malaysian payment method.';
    }
    if (!in_array($_POST['payment_outcome'] ?? null, ['success', 'pending', 'fail'], true)) {
        $errors['checkout'] = 'Please select a valid simulated payment outcome.';
    }

    if (empty($errors)) {
        $order = null;
        try {
            $order = $repo->createOrderAtomic((int)$user['id'], $form, $form['payment_outcome']);
        } catch (\DomainException $ex) {
            $errors['checkout'] = $ex->getMessage();
        } catch (\Throwable $ex) {
            error_log('Checkout error: ' . $ex->getMessage());
            $errors['checkout'] = 'We could not confirm your order. Check your order history before trying again.';
        }

        if ($order !== null) {
            // The order is committed. A mail error must not send the buyer back to checkout.
            Security::flash('success', 'Order ' . $order['order_number'] . ' placed (' . $order['status'] . ').');
            try {
                $mailResult = MailerService::sendOrderConfirmation($order, $repo);
            } catch (\Throwable $ex) {
                $mailResult = false;
                error_log('Order email error for order ' . (int)$order['id'] . ' (' . get_class($ex) . ')');
            }

            if ($mailResult === false) {
                Security::flash('info', 'We could not confirm email delivery. Save this receipt. You do not need to place another order.');
            }
            Security::redirect('receipt.php?id=' . (int)$order['id']);
        }
    }
}

$totals = BusinessRules::calculateTotals($items, $form['shipping_state'], $form['coupon_code'] ?: null, $priorOrders);

render('member/checkout', [
    'title'       => 'Checkout & Payment',
    'user'        => $user,
    'items'       => $items,
    'form'        => $form,
    'errors'      => $errors,
    'totals'      => $totals,
    'priorOrders' => $priorOrders,
]);
