<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Auth;
use App\Core\Security;
use App\Core\ProductImage;
use App\Core\Validator;

$repo = repo();
$admin = Auth::requireAdmin($repo);

$errors = [];
$editProduct = null;
if (!empty($_GET['edit'])) {
    $editProduct = $repo->getProductById((int)$_GET['edit']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();
    $formType = (string)($_POST['form_type'] ?? '');

    if ($formType === 'category') {
        $catId = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $name = trim((string)($_POST['cat_name'] ?? ''));
        $desc = trim((string)($_POST['cat_description'] ?? ''));
        if (mb_strlen($name) < 3 || mb_strlen($name) > 80) {
            Security::flash('error', 'Category name must be 3–80 characters.');
        } elseif (mb_strlen($desc) < 10 || mb_strlen($desc) > 500) {
            Security::flash('error', 'Category description must be 10–500 characters.');
        } else {
            try {
                $repo->saveCategory($catId, [
                    'name'        => $name,
                    'description' => $desc,
                    'sort_order'  => (int)($_POST['sort_order'] ?? 0),
                    'is_active'   => !empty($_POST['is_active']),
                ], (int)$admin['id']);
                Security::flash('success', 'Category saved and logged in the audit trail.');
                Security::redirect('admin_products.php');
            } catch (\DomainException $ex) {
                Security::flash('error', $ex->getMessage());
            }
        }
    }

    if ($formType === 'product') {
        $pid = !empty($_POST['product_id']) ? (int)$_POST['product_id'] : null;
        $errors = Validator::validateProduct($_POST, $repo, $pid);

        $uploadPath = null;
$file = $_FILES['product_image'] ?? null;

if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    try {
        if (!is_dir(UPLOAD_PRODUCT_DIR)
            && !mkdir(UPLOAD_PRODUCT_DIR, 0775, true)
            && !is_dir(UPLOAD_PRODUCT_DIR)) {
            throw new \RuntimeException('Image storage unavailable.');
        }

        $uploadPath = 'uploads/products/' .
            ProductImage::store($file, UPLOAD_PRODUCT_DIR);

    } catch (\DomainException $ex) {
        $errors['product_image'] = $ex->getMessage();
    } catch (\RuntimeException $ex) {
        $errors['product_image'] = 'Could not save uploaded image on the server.';
    }
}

        if (empty($errors)) {
            $existing = $pid ? $repo->getProductById($pid) : null;
            $imagePath = $uploadPath ?? ($existing['image_path'] ?? 'assets/images/crafts/textile-1.webp');
            try {
                $repo->saveProduct($pid, [
                    'category_id'         => (int)$_POST['category_id'],
                    'artisan_id'          => (int)$_POST['artisan_id'],
                    'name'                => trim((string)$_POST['name']),
                    'description'         => trim((string)$_POST['description']),
                    'price'               => (float)$_POST['price'],
                    'stock'               => (int)$_POST['stock'],
                    'image_path'          => $imagePath,
                    'is_available'        => !empty($_POST['is_available']),
                    'is_featured'         => !empty($_POST['is_featured']),
                    'low_stock_threshold' => max(1, (int)($_POST['low_stock_threshold'] ?? ($existing['low_stock_threshold'] ?? LOW_STOCK_THRESHOLD))),
                    'tag_ids'             => $_POST['tag_ids'] ?? [1],
                ], (int)$admin['id']);
                Security::flash('success', $pid ? 'Craft product updated and recorded in audit log.' : 'New Sarawak craft product added.');
                Security::redirect('admin_products.php');
            } catch (\DomainException $ex) {
                $errors['name'] = $ex->getMessage();
            }
        }
    }
}

$categories = $repo->getCategories(false);
$artisans = $repo->getArtisans();
$tags = $repo->getTags();
$productsResult = $repo->searchProducts(['include_unavailable' => true, 'per_page' => 48, 'page' => 1, 'sort' => 'newest']);

render('admin/products', [
    'title'        => 'Manage Products & Categories',
    'categories'   => $categories,
    'artisans'     => $artisans,
    'tags'         => $tags,
    'products'     => $productsResult['items'],
    'editProduct'  => $editProduct,
    'errors'       => $errors,
    'extraScripts' => '<script src="assets/js/admin.js?v=3"></script>',
]);
