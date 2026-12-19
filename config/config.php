<?php
declare(strict_types=1);

/**
 * Craftawak Application Configuration
 * Loads optional .env overrides (ignored by Git) and connects to MariaDB/MySQL via PDO.
 */

define('ROOT_PATH', dirname(__DIR__));
define('STORAGE_PATH', ROOT_PATH . '/storage');
define('UPLOAD_PRODUCT_DIR', ROOT_PATH . '/public/uploads/products');

// Load key=value pairs from .env if present (never commit .env to Git)
(static function (): void {
    $envFile = ROOT_PATH . '/.env';
    if (!is_file($envFile) || !is_readable($envFile)) {
        return;
    }
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines)) {
        return;
    }
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
            continue;
        }
        [$key, $val] = explode('=', $trimmed, 2);
        $key = trim($key);
        $val = trim($val);
        if ($key === '') {
            continue;
        }
        if ((str_starts_with($val, '"') && str_ends_with($val, '"')) || (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
            $val = substr($val, 1, -1);
        }
        if (getenv($key) === false && !array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $val;
            putenv($key . '=' . $val);
        }
    }
})();

$env = static function (string $key, string $default = ''): string {
    $val = getenv($key);
    if ($val !== false) {
        return (string)$val;
    }
    return array_key_exists($key, $_ENV) ? (string)$_ENV[$key] : $default;
};

define('APP_ENV', $env('APP_ENV', 'development'));
date_default_timezone_set($env('APP_TIMEZONE', 'Asia/Kuching'));

// Database connection (MariaDB/MySQL via PDO)
define('DB_MODE', 'mysql');
define('DB_HOST', $env('DB_HOST', '127.0.0.1'));
define('DB_PORT', $env('DB_PORT', '3306'));
define('DB_NAME', $env('DB_NAME', 'craftawak'));
define('DB_USER', $env('DB_USER', 'root'));
define('DB_PASS', $env('DB_PASS', ''));

// Email settings (HTML receipts always saved to storage/emails/ + email_notifications table)
define('SMTP_ENABLED', filter_var($env('SMTP_ENABLED', 'false'), FILTER_VALIDATE_BOOLEAN));
define('MAIL_FROM_EMAIL', $env('MAIL_FROM', 'no-reply@craftawak.my'));
define('MAIL_FROM_NAME', $env('MAIL_FROM_NAME', 'Craftawak Marketplace'));

// Business rule constants
define('FREE_SHIPPING_THRESHOLD', 250.00);
define('WELCOME_VOUCHER_CODE', 'WELCOME10');
define('WELCOME_VOUCHER_AMOUNT', 10.00);
define('WELCOME_VOUCHER_MIN', 80.00);
define('PATRON_DISCOUNT_THRESHOLD', 500.00);
define('PATRON_DISCOUNT_RATE', 0.05);
define('PLATFORM_COMMISSION_RATE', 0.10);
define('MAX_QTY_PER_ITEM', 5);
define('LOW_STOCK_THRESHOLD', 5);

define('ORDER_STATUSES', [
    'Pending Payment',
    'Confirmed',
    'Processing',
    'Completed',
    'Cancelled',
    'Failed',
]);

define('ALLOWED_ORDER_TRANSITIONS', [
    'Pending Payment' => ['Confirmed', 'Cancelled', 'Failed'],
    'Confirmed'       => ['Processing', 'Cancelled'],
    'Processing'      => ['Completed', 'Cancelled'],
    'Completed'       => [],
    'Cancelled'       => [],
    'Failed'          => [],
]);

define('MALAYSIAN_STATES', [
    'Sarawak',
    'Sabah',
    'Wilayah Persekutuan Labuan',
    'Wilayah Persekutuan Kuala Lumpur',
    'Wilayah Persekutuan Putrajaya',
    'Johor',
    'Kedah',
    'Kelantan',
    'Melaka',
    'Negeri Sembilan',
    'Pahang',
    'Perak',
    'Perlis',
    'Pulau Pinang',
    'Selangor',
    'Terengganu',
]);

define('PAYMENT_METHODS', [
    'FPX Online Banking (Billplz)' => 'FPX Online Banking (Billplz — Simulated)',
    'DuitNow QR'                   => 'DuitNow QR (Simulated)',
    'Touch n Go / GrabPay'         => "Touch 'n Go / GrabPay E-Wallet (Simulated)",
    'Debit / Credit Card'          => 'Visa / Mastercard Debit or Credit Card (Simulated)',
]);