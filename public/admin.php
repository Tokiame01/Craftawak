<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Auth;
use App\Services\BusinessRules;

$repo = repo();
Auth::requireAdmin($repo);

$analytics = $repo->getDashboardAnalytics([]);
$categories = $repo->getCategories(false);

render('admin/dashboard', [
    'title'         => 'Admin Dashboard',
    'analytics'     => $analytics,
    'categories'    => $categories,
    'businessRules' => BusinessRules::listSummary(),
    'extraScripts'  => '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script><script src="assets/js/admin.js?v=3"></script>',
]);
