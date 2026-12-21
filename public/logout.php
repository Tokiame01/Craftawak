<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Auth;
use App\Core\Security;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();
    Auth::logout();
    Security::flash('success', 'You have been securely signed out.');
}
Security::redirect('index.php');
