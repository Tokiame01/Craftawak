<?php
declare(strict_types=1);

namespace App\Core;

use App\Repositories\MysqlRepository;

/**
 * Authentication & Role-Based Access Control (Section 5).
 * Every protected page and API endpoint checks session identity and role on the server.
 */
final class Auth
{
    public static function user(MysqlRepository $repo): ?array
    {
        $uid = $_SESSION['user_id'] ?? null;
        if (!$uid) return null;
        $user = $repo->getUserById((int)$uid);
        if (!$user || $user['status'] !== 'active') {
            self::logout();
            return null;
        }
        return $user;
    }

    public static function login(array $user, MysqlRepository $repo): void
    {
        $guestToken = Security::guestCartToken();
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $repo->mergeGuestCartToUser($guestToken, (int)$user['id']);
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        Security::startSession();
    }

    public static function requireMember(MysqlRepository $repo, ?string $returnTo = null): array
    {
        $user = self::user($repo);
        if (!$user) {
            Security::flash('info', 'Please sign in or register an account to continue.');
            $next = $returnTo ?? ($_SERVER['REQUEST_URI'] ?? 'index.php');
            Security::redirect('login.php?next=' . rawurlencode($next));
        }
        return $user;
    }

    public static function requireAdmin(MysqlRepository $repo): array
    {
        $user = self::user($repo);
        if (!$user) {
            Security::flash('info', 'Please sign in with an Administrator account.');
            Security::redirect('login.php?next=' . rawurlencode($_SERVER['REQUEST_URI'] ?? 'admin.php'));
        }
        if ($user['role'] !== 'admin') {
            http_response_code(403);
            Security::flash('error', 'Access denied: Administrator permission is required for that area.');
            Security::redirect('index.php');
        }
        return $user;
    }

    public static function requireApiAdmin(MysqlRepository $repo): array
    {
        $user = self::user($repo);
        if (!$user || $user['role'] !== 'admin') {
            Security::json(['ok' => false, 'error' => 'Forbidden: Administrator authorization required.'], 403);
        }
        return $user;
    }

    public static function requireApiMember(MysqlRepository $repo): array
    {
        $user = self::user($repo);
        if (!$user) {
            Security::json(['ok' => false, 'error' => 'Unauthorized: Please sign in first.'], 401);
        }
        return $user;
    }
}
