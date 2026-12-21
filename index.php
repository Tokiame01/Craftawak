<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

$repo = repo();
$filters = [
    'q'             => trim((string)($_GET['q'] ?? '')),
    'category_id'   => isset($_GET['category_id']) && $_GET['category_id'] !== '' ? (int)$_GET['category_id'] : null,
    'tag_id'        => isset($_GET['tag_id']) && $_GET['tag_id'] !== '' ? (int)$_GET['tag_id'] : null,
    'min_price'     => $_GET['min_price'] ?? '',
    'max_price'     => $_GET['max_price'] ?? '',
    'in_stock_only' => !empty($_GET['in_stock_only']),
    'sort'          => $_GET['sort'] ?? 'featured',
    'page'          => max(1, (int)($_GET['page'] ?? 1)),
    'per_page'      => 8,
];

$categories = $repo->getCategories(true);
$tags = $repo->getTags();
$catalog = $repo->searchProducts($filters);
$artisans = $repo->getArtisans();

render('store/home', [
    'title'      => 'Sarawak Craft Store',
    'categories' => $categories,
    'tags'       => $tags,
    'catalog'    => $catalog,
    'filters'    => $filters,
    'artisans'   => $artisans,
]);
