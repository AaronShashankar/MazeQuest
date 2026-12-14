<?php

declare(strict_types=1);

namespace App\Http;

use App\Repositories\AdminRepository;
use App\Repositories\UserRepository;

// Player and admin identities coexist in the same browser session, with
// separate account versions so either role can expire independently.
final class Auth
{
    /** @var array<string, bool> check() results for this request, by guard */
    private static array $checked = [];

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) return;
        session_set_cookie_params([
            'path'     => base_path() === '' ? '/' : base_path() . '/',
            'httponly' => true,
            'samesite' => 'Lax',   // cross-site POSTs don't carry the cookie (basic CSRF protection)
            'secure'   => !empty($_SERVER['HTTPS']),
        ]);
        session_start();
    }

    public static function loginPlayer(array $user): void
    {
        self::migrateLegacySession();
        self::fresh();
        $_SESSION['player_id'] = (int) $user['id'];
        $_SESSION['player_username'] = $user['username'];
        $_SESSION['player_auth_version'] = (int) ($user['auth_version'] ?? 0);
    }

    public static function loginAdmin(array $admin): void
    {
        self::migrateLegacySession();
        self::fresh();
        $_SESSION['admin_id'] = (int) $admin['admin_id'];
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['admin_auth_version'] = (int) ($admin['auth_version'] ?? 0);
    }

    // After this role changed its password, keep it signed in at the new version.
    public static function setVersion(string $guard, int $version): void
    {
        $_SESSION[$guard . '_auth_version'] = $version;
    }

    // Is the session signed in as $guard ('player' or 'admin'), and does that
    // account still exist, stay active, and have the same auth_version?
    // A stale role identity is removed without affecting the other role.
    public static function check(string $guard): bool
    {
        if (isset(self::$checked[$guard])) return self::$checked[$guard];

        self::migrateLegacySession();

        $id = $guard === 'player' ? self::playerId() : self::adminId();
        if ($id === null) return self::$checked[$guard] = false;   // not signed in as this role: leave the session alone

        $row = $guard === 'player' ? (new UserRepository())->find($id) : (new AdminRepository())->find($id);
        $valid = $row !== null
            && (int) ($row['auth_version'] ?? 0) === (int) ($_SESSION[$guard . '_auth_version'] ?? 0)
            && ($guard !== 'player' || (int) $row['is_active'] === 1);

        if (!$valid) self::logout($guard);   // signed in as this role, but stale
        return self::$checked[$guard] = $valid;
    }

    public static function logout(string $guard): void
    {
        if (!in_array($guard, ['player', 'admin'], true)) return;
        unset(
            $_SESSION[$guard . '_id'],
            $_SESSION[$guard . '_username'],
            $_SESSION[$guard . '_auth_version']
        );
        self::$checked[$guard] = false;
    }

    public static function playerId(): ?int { return isset($_SESSION['player_id']) ? (int) $_SESSION['player_id'] : null; }
    public static function adminId(): ?int  { return isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : null; }

    // New session ID on every login while preserving the other role's identity.
    private static function fresh(): void
    {
        session_regenerate_id(true);
        self::$checked = [];
    }

    // Older sessions used one auth_version key and could contain only one role.
    // Move that version into the matching role slot before any login or check.
    private static function migrateLegacySession(): void
    {
        if (!array_key_exists('auth_version', $_SESSION)) return;

        $version = (int) $_SESSION['auth_version'];
        if (isset($_SESSION['player_id']) && !isset($_SESSION['player_auth_version'])) {
            $_SESSION['player_auth_version'] = $version;
            if (isset($_SESSION['username'])) $_SESSION['player_username'] = $_SESSION['username'];
        }
        if (isset($_SESSION['admin_id']) && !isset($_SESSION['admin_auth_version'])) {
            $_SESSION['admin_auth_version'] = $version;
            if (isset($_SESSION['username'])) $_SESSION['admin_username'] = $_SESSION['username'];
        }
        unset($_SESSION['auth_version'], $_SESSION['username']);
    }
}
