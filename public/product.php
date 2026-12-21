<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

$repo = repo();
$slug = trim((string)($_GET['slug'] ?? ''));
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$product = $slug !== '' ? $repo->getProductBySlug($slug) : ($id > 0 ? $repo->getProductById($id) : null);
if (!$product) {
    http_response_code(404);
    render('store/not_found', ['title' => 'Craft Not Found']);
    exit;
}

$related = array_values(array_filter(
    $repo->searchProducts(['category_id' => $product['category_id'], 'per_page' => 5])['items'],
    static fn($p) => (int)$p['id'] !== (int)$product['id']
));

render('store/product', [
    'title'   => $product['name'],
    'product' => $product,
    'related' => array_slice($related, 0, 4),
]);
