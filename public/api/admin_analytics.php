<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';

use App\Core\Auth;
use App\Core\Security;

Auth::requireApiAdmin(repo());

try {
    $filters = [
        'date_from'   => $_GET['date_from'] ?? '',
        'date_to'     => $_GET['date_to'] ?? '',
        'category_id' => isset($_GET['category_id']) && $_GET['category_id'] !== '' ? (int)$_GET['category_id'] : null,
        'status'      => $_GET['status'] ?? '',
    ];
    $analytics = repo()->getDashboardAnalytics($filters);
    Security::json(['ok' => true, 'analytics' => $analytics]);
} catch (\Throwable $e) {
    error_log('API analytics error: ' . $e->getMessage());
    Security::json(['ok' => false, 'error' => 'Could not load dashboard analytics.'], 500);
}
