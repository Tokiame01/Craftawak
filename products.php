<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';

use App\Core\Security;

try {
    $filters = [
        'q'             => $_GET['q'] ?? '',
        'category_id'   => isset($_GET['category_id']) && $_GET['category_id'] !== '' ? (int)$_GET['category_id'] : null,
        'tag_id'        => isset($_GET['tag_id']) && $_GET['tag_id'] !== '' ? (int)$_GET['tag_id'] : null,
        'min_price'     => $_GET['min_price'] ?? '',
        'max_price'     => $_GET['max_price'] ?? '',
        'in_stock_only' => !empty($_GET['in_stock_only']),
        'sort'          => $_GET['sort'] ?? 'featured',
        'page'          => max(1, (int)($_GET['page'] ?? 1)),
        'per_page'      => max(1, min(24, (int)($_GET['per_page'] ?? 8))),
    ];

    $result = repo()->searchProducts($filters);
    Security::json([
        'ok'   => true,
        'data' => $result,
    ]);
} catch (\Throwable $e) {
    error_log('API products error: ' . $e->getMessage());
    Security::json(['ok' => false, 'error' => 'Could not load Sarawak craft catalog.'], 500);
}
