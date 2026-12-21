<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Auth;
use App\Core\Security;

$repo = repo();
if (current_user()) {
    Security::redirect('index.php');
}

$error = null;
$email = '';
$next = $_GET['next'] ?? $_POST['next'] ?? 'index.php';
if (!is_string($next) || preg_match('#^(?:https?:)?//#i', $next)) {
    $next = 'index.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');

    $user = $repo->getUserByEmail($email);
    if (!$user || !password_verify($password, $user['password_hash'])) {
        $error = 'Invalid email address or password. Please try again.';
    } elseif ($user['status'] !== 'active') {
        $error = 'This account has been suspended. Please contact Craftawak support.';
    } else {
        Auth::login($user, $repo);
        Security::flash('success', 'Signed in as ' . $user['full_name'] . '.');
        if ($user['role'] === 'admin' && ($next === 'index.php' || $next === '')) {
            Security::redirect('admin.php');
        }
        Security::redirect($next);
    }
}

render('auth/login', [
    'title' => 'Sign In',
    'error' => $error,
    'email' => $email,
    'next'  => $next,
]);
