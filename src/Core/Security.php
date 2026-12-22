<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Security Helpers: Session hardening, CSRF tokens, XSS escaping,
 * HTTP security headers (including CSP), and safe JSON/redirect helpers.
 */
final class Security
{
    public static function sendHeaders(): void
    {
        if (headers_sent()) return;
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header("Permissions-Policy: geolocation=(), microphone=(), camera=()");
        header(
            "Content-Security-Policy: default-src 'self'; "
            . "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; "
            . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
            . "font-src 'self' https://fonts.gstatic.com; "
            . "img-src 'self' data:; "
            . "frame-ancestors 'self';"
        );
    }

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) return;

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443)
            || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_name('CRAFTAWAK_SID');
        session_start();

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        if (empty($_SESSION['guest_cart_token'])) {
            $_SESSION['guest_cart_token'] = bin2hex(random_bytes(16));
        }
    }

    public static function csrfToken(): string
    {
        return (string)($_SESSION['csrf_token'] ?? '');
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(self::csrfToken()) . '">';
    }

    public static function verifyCsrf(?string $token = null): bool
    {
        $sessionToken = (string)($_SESSION['csrf_token'] ?? '');
        if ($sessionToken === '') return false;
        $submitted = $token
            ?? ($_POST['csrf_token'] ?? null)
            ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)
            ?? '';
        return is_string($submitted) && hash_equals($sessionToken, $submitted);
    }

    public static function requireCsrf(bool $json = false): void
    {
        if (!self::verifyCsrf()) {
            http_response_code(403);
            if ($json) {
                self::json(['ok' => false, 'error' => 'Invalid or expired security token (CSRF). Please refresh and try again.'], 403);
            }
            self::flash('error', 'Security verification failed (CSRF token mismatch). Please try submitting the form again.');
            $back = $_SERVER['HTTP_REFERER'] ?? 'index.php';
            header('Location: ' . $back);
            exit;
        }
    }

    public static function guestCartToken(): string
    {
        return (string)($_SESSION['guest_cart_token'] ?? 'guest');
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
    }

    public static function pullFlashes(): array
    {
        $flashes = $_SESSION['flashes'] ?? [];
        unset($_SESSION['flashes']);
        return $flashes;
    }

    public static function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }
}
