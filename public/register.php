<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Auth;
use App\Core\Security;
use App\Core\Validator;

$repo = repo();
if (current_user()) {
    Security::redirect('index.php');
}

$errors = [];
$old = [
    'full_name'      => '',
    'email'          => '',
    'contact_number' => '',
    'address_line'   => '',
    'postcode'       => '',
    'city'           => '',
    'state'          => 'Sarawak',
];
$next = $_GET['next'] ?? $_POST['next'] ?? 'index.php';
if (!is_string($next) || preg_match('#^(?:https?:)?//#i', $next)) {
    $next = 'index.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();

    foreach ($old as $k => $_) {
        $old[$k] = trim((string)($_POST[$k] ?? ''));
    }
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['password_confirm'] ?? '');

    if ($e = Validator::validateFullName($old['full_name'])) $errors['full_name'] = $e;
    if ($e = Validator::validateEmail($old['email'], $repo)) $errors['email'] = $e;
    if ($e = Validator::validateContactNumber($old['contact_number'])) $errors['contact_number'] = $e;
    $errors = array_merge($errors, Validator::validateDeliveryAddress($old['address_line'], $old['postcode'], $old['city'], $old['state']));
    $errors = array_merge($errors, Validator::validatePassword($password, $confirm));

    if (empty($errors)) {
        try {
            $user = $repo->createUser([
                'full_name'      => $old['full_name'],
                'email'          => strtolower($old['email']),
                'contact_number' => preg_replace('/[\s\-]/', '', $old['contact_number']),
                'address_line'   => $old['address_line'],
                'postcode'       => $old['postcode'],
                'city'           => $old['city'],
                'state'          => $old['state'],
                'password_hash'  => password_hash($password, PASSWORD_DEFAULT),
                'role'           => 'member',
            ]);
            Auth::login($user, $repo);
            Security::flash('success', 'Welcome to Craftawak, ' . $user['full_name'] . '! Use code WELCOME10 for RM 10 off your first craft order RM 80+.');
            Security::redirect($next);
        } catch (\DomainException $ex) {
            $errors['email'] = $ex->getMessage();
        }
    }
}

render('auth/register', [
    'title'  => 'Create Member Account',
    'errors' => $errors,
    'old'    => $old,
    'next'   => $next,
]);
