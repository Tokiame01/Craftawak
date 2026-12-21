<?php
declare(strict_types=1);

namespace App\Core;

use App\Repositories\MysqlRepository;

/**
 * Server-Side Input Validation implementing every Section 5 Field Format Rule.
 * Returns an associative array of field => error message (empty array = valid).
 */
final class Validator
{
    /**
     * Full name: 3–100 characters; Unicode letters, spaces, and ' - . @ / only.
     */
    public static function validateFullName(string $val): ?string
    {
        $v = trim($val);
        $len = mb_strlen($v);
        if ($len < 3 || $len > 100) {
            return 'Full name must be between 3 and 100 characters.';
        }
        if (!preg_match("/^[\p{L}\s'\-.@\/]+$/u", $v)) {
            return "Full name may only contain letters, spaces, and ' - . @ /.";
        }
        return null;
    }

    /**
     * Email: Valid format; max 100 chars; unique (when $repo provided); stored lowercase.
     */
    public static function validateEmail(string $val, ?MysqlRepository $repo = null, ?int $excludeUserId = null): ?string
    {
        $v = strtolower(trim($val));
        if ($v === '' || mb_strlen($v) > 100 || !filter_var($v, FILTER_VALIDATE_EMAIL)) {
            return 'Enter a valid email address (max 100 characters), e.g. aminah@example.com.';
        }
        // Require a dot in the domain part (stricter than HTML5 default)
        $parts = explode('@', $v);
        if (count($parts) !== 2 || strpos($parts[1], '.') === false) {
            return 'Enter a complete email domain, e.g. aminah@example.com.';
        }
        if ($repo !== null) {
            $existing = $repo->getUserByEmail($v);
            if ($existing && ($excludeUserId === null || (int)$existing['id'] !== $excludeUserId)) {
                return 'This email address is already registered.';
            }
        }
        return null;
    }

    /**
     * Malaysian mobile: 01 plus 8–9 digits (+60 may replace the 0).
     */
    public static function validateContactNumber(string $val): ?string
    {
        $clean = preg_replace('/[\s\-]/', '', trim($val)) ?? '';
        if (!preg_match('/^(?:\+60|0)1[0-9]{8,9}$/', $clean)) {
            return 'Enter a valid Malaysian mobile number (01 followed by 8–9 digits, or +601...), e.g. 0128765432.';
        }
        return null;
    }

    /**
     * Delivery address: Address 10–200 chars; 5-digit postcode; city; state from official list.
     */
    public static function validateDeliveryAddress(string $address, string $postcode, string $city, string $state): array
    {
        $errors = [];
        $addr = trim($address);
        if (mb_strlen($addr) < 10 || mb_strlen($addr) > 200) {
            $errors['address_line'] = 'Delivery street address must be 10–200 characters.';
        }
        $pc = trim($postcode);
        if (!preg_match('/^\d{5}$/', $pc)) {
            $errors['postcode'] = 'Postcode must be exactly 5 digits (e.g. 94300).';
        }
        $ct = trim($city);
        if (mb_strlen($ct) < 2 || mb_strlen($ct) > 80 || !preg_match("/^[\p{L}\s'\-.]+$/u", $ct)) {
            $errors['city'] = 'Enter a valid city name (2–80 characters).';
        }
        if (!in_array(trim($state), MALAYSIAN_STATES, true)) {
            $errors['state'] = 'Select a valid Malaysian state from the list.';
        }
        return $errors;
    }

    /**
     * Password: 10–64 chars with uppercase, lowercase, number, and special character; confirmation must match.
     */
    public static function validatePassword(string $password, string $confirm): array
    {
        $errors = [];
        $len = strlen($password);
        if (
            $len < 10 || $len > 64 ||
            !preg_match('/[A-Z]/', $password) ||
            !preg_match('/[a-z]/', $password) ||
            !preg_match('/[0-9]/', $password) ||
            !preg_match('/[^A-Za-z0-9]/', $password)
        ) {
            $errors['password'] = 'Password must be 10–64 characters and include uppercase, lowercase, a number, and a special character.';
        }
        if ($password !== $confirm) {
            $errors['password_confirm'] = 'Password confirmation does not match.';
        }
        return $errors;
    }

    /**
     * Product fields: Name 3–100 unique within category; description 20–1000;
     * Price > 0 up to 99,999.99 (max 2 decimals); Stock whole integer 0–9,999.
     */
    public static function validateProduct(array $input, MysqlRepository $repo, ?int $excludeId = null): array
    {
        $errors = [];
        $name = trim((string)($input['name'] ?? ''));
        $catId = (int)($input['category_id'] ?? 0);
        $artId = (int)($input['artisan_id'] ?? 0);
        $desc = trim((string)($input['description'] ?? ''));
        $priceStr = trim((string)($input['price'] ?? ''));
        $stockStr = trim((string)($input['stock'] ?? ''));

        if ($catId <= 0 || !$repo->getCategoryById($catId)) {
            $errors['category_id'] = 'Select a valid craft category.';
        }
        if ($artId <= 0) {
            $errors['artisan_id'] = 'Select a verified Sarawak artisan.';
        }
        if (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
            $errors['name'] = 'Product name must be 3–100 characters.';
        } elseif ($catId > 0 && $repo->productNameExistsInCategory($catId, $name, $excludeId)) {
            $errors['name'] = 'A product with this name already exists in the selected category.';
        }
        if (mb_strlen($desc) < 20 || mb_strlen($desc) > 1000) {
            $errors['description'] = 'Product description must be 20–1000 characters.';
        }

        if ($err = self::validatePrice($priceStr)) {
            $errors['price'] = $err;
        }
        if ($err = self::validateStock($stockStr)) {
            $errors['stock'] = $err;
        }
        return $errors;
    }

    public static function validatePrice(string $priceStr): ?string
    {
        if (!preg_match('/^\d{1,5}(?:\.\d{1,2})?$/', trim($priceStr))) {
            return 'Price must be a valid RM amount up to 99,999.99 with at most 2 decimal places.';
        }
        $val = (float)$priceStr;
        if ($val <= 0 || $val > 99999.99) {
            return 'Price must be above RM 0.00 and at most RM 99,999.99.';
        }
        return null;
    }

    public static function validateStock(string $stockStr): ?string
    {
        if (!preg_match('/^\d{1,4}$/', trim($stockStr))) {
            return 'Stock must be a whole number between 0 and 9,999.';
        }
        $val = (int)$stockStr;
        if ($val < 0 || $val > 9999) {
            return 'Stock must be between 0 and 9,999.';
        }
        return null;
    }

    /**
     * Product image upload: JPG, PNG, or WebP; max 2 MB; renamed by server on upload.
     * Returns ['path' => relative_public_path] or ['error' => message].
     */
    public static function handleProductImageUpload(?array $file, string $productName): array
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['path' => null];
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return ['error' => 'Image upload failed. Please try again.'];
        }
        if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
            return ['error' => 'Product image must not exceed 2 MB.'];
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];
        if (!isset($allowed[$mime])) {
            return ['error' => 'Only JPG, PNG, or WebP images are permitted.'];
        }
        
        if (@getimagesize($file['tmp_name']) === false) {
            return ['error' => 'Uploaded file is not a valid image.'];
        }

        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $productName) ?? 'craft', '-'));
        $slug = substr($slug ?: 'craft', 0, 40);
        $filename = sprintf('%s-%s.%s', $slug, bin2hex(random_bytes(5)), $allowed[$mime]);
        if (!is_dir(UPLOAD_PRODUCT_DIR)) {
            mkdir(UPLOAD_PRODUCT_DIR, 0775, true);
        }
        $dest = UPLOAD_PRODUCT_DIR . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            return ['error' => 'Could not save uploaded image on the server.'];
        }
        return ['path' => 'uploads/products/' . $filename];
    }
}
