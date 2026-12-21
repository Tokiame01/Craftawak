<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Auth;
use App\Core\Security;
use App\Core\Validator;

$repo = repo();
$user = Auth::requireMember($repo, 'profile.php');
$errors = [];

$form = [
    'full_name'      => $user['full_name'],
    'contact_number' => $user['contact_number'],
    'address_line'   => $user['address_line'],
    'postcode'       => $user['postcode'],
    'city'           => $user['city'],
    'state'          => $user['state'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();
    foreach ($form as $k => $_) {
        $form[$k] = trim((string)($_POST[$k] ?? ''));
    }
    $newPw = (string)($_POST['password'] ?? '');
    $newPwConfirm = (string)($_POST['password_confirm'] ?? '');

    if ($e = Validator::validateFullName($form['full_name'])) $errors['full_name'] = $e;
    if ($e = Validator::validateContactNumber($form['contact_number'])) $errors['contact_number'] = $e;
    $errors = array_merge($errors, Validator::validateDeliveryAddress($form['address_line'], $form['postcode'], $form['city'], $form['state']));

    $updateData = [
        'full_name'      => $form['full_name'],
        'contact_number' => preg_replace('/[\s\-]/', '', $form['contact_number']),
        'address_line'   => $form['address_line'],
        'postcode'       => $form['postcode'],
        'city'           => $form['city'],
        'state'          => $form['state'],
    ];

    if ($newPw !== '' || $newPwConfirm !== '') {
        $pwErrs = Validator::validatePassword($newPw, $newPwConfirm);
        $errors = array_merge($errors, $pwErrs);
        if (empty($pwErrs)) {
            $updateData['password_hash'] = password_hash($newPw, PASSWORD_DEFAULT);
        }
    }

    if (empty($errors)) {
        $user = $repo->updateUserProfile((int)$user['id'], $updateData);
        $_SESSION['user_name'] = $user['full_name'];
        Security::flash('success', 'Your Craftawak profile has been updated.');
        Security::redirect('profile.php');
    }
}

render('member/profile', [
    'title'  => 'My Profile',
    'user'   => $user,
    'form'   => $form,
    'errors' => $errors,
]);
