<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

$logDir = STORAGE_PATH . '/logs';
if (!is_dir($logDir)) {
    mkdir($logDir, 0775, true);
}
ini_set('log_errors', '1');
ini_set('error_log', $logDir . '/app.log');

if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED);
} else {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

set_exception_handler(static function (\Throwable $e): void {
    error_log(sprintf('[%s] %s in %s:%d', get_class($e), $e->getMessage(), $e->getFile(), $e->getLine()));
    if (!headers_sent()) {
        http_response_code(500);
    }

    if (APP_ENV === 'production') {
        if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'A server error occurred. Please try again.']);
            exit;
        }
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Service Error | Craftawak</title></head>'
           . '<body style="font-family:sans-serif;max-width:520px;margin:4rem auto;padding:1rem;">'
           . '<h1>Something went wrong</h1><p>We could not complete your request right now. Please try again shortly.</p>'
           . '<p><a href="index.php">Return to Craftawak</a></p></body></html>';
        exit;
    }

    echo '<pre>' . htmlspecialchars((string)$e, ENT_QUOTES, 'UTF-8') . '</pre>';
    exit;
});

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) return;
    $rel = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = ROOT_PATH . '/src/' . $rel . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

use App\Core\Auth;
use App\Core\Security;
use App\Repositories\MysqlRepository;

Security::sendHeaders();
Security::startSession();

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rm(float|int|string $amount): string
{
    return 'RM ' . number_format((float)$amount, 2);
}

function repo(): MysqlRepository
{
    static $instance = null;
    return $instance ??= new MysqlRepository();
}

function current_user(): ?array
{
    return Auth::user(repo());
}

function cart_count(): int
{
    $user = current_user();
    $items = repo()->getCartItems($user ? (int)$user['id'] : null, Security::guestCartToken());
    $sum = 0;
    foreach ($items as $it) {
        $sum += (int)$it['quantity'];
    }
    return $sum;
}

function status_badge_class(string $status): string
{
    return match ($status) {
        'Completed'           => 'badge--success',
        'Confirmed'           => 'badge--info',
        'Processing'          => 'badge--gold',
        'Pending Payment'     => 'badge--warn',
        'Cancelled', 'Failed' => 'badge--danger',
        'active'              => 'badge--success',
        'suspended'           => 'badge--danger',
        default               => 'badge--neutral',
    };
}

function render(string $view, array $vars = [], string $layout = 'main'): void
{
    extract($vars, EXTR_SKIP);
    $viewFile = ROOT_PATH . '/src/Views/' . $view . '.php';
    ob_start();
    require $viewFile;
    $content = ob_get_clean();
    require ROOT_PATH . '/src/Views/layouts/' . $layout . '.php';
}
