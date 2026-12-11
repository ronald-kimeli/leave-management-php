<?php

namespace app\Auth;

/** The only code that reads or writes the signed-in user in the session. */
final class Auth
{
    /** Seconds idle before sign-out; autologout.js gets the same value from the page. */
    public const int IDLE_TIMEOUT = 900;

    public static function start(): void
    {
        if (session_status() !== PHP_SESSION_NONE) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params([
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => ($_SERVER['HTTPS'] ?? 'off') !== 'off',
        ]);
        session_start();

        if (!self::check() && $user = RememberMe::user()) {
            self::login($user['email'], $user['name'], $user['role'], remembered: true);
        }
    }

    public static function login(string $email, string $name, string $role, bool $remembered = false): void
    {
        session_regenerate_id(true); // a planted session id is useless after sign-in
        $_SESSION = [
            'auth' => true,
            'auth_role' => $role,
            'auth_user' => ['user_email' => $email, 'user_name' => $name],
            'last_activity' => time(),
            'remembered' => $remembered,
        ];
    }

    public static function logout(): void
    {
        RememberMe::forget();
        $_SESSION = [];
        session_regenerate_id(true);
    }

    public static function check(): bool
    {
        return !empty($_SESSION['auth']);
    }

    public static function role(): ?string
    {
        return $_SESSION['auth_role'] ?? null;
    }

    public static function email(): ?string
    {
        return $_SESSION['auth_user']['user_email'] ?? null;
    }

    public static function name(): string
    {
        return $_SESSION['auth_user']['user_name'] ?? '';
    }

    public static function home(): string
    {
        return '/' . self::role() . '/dashboard';
    }

    /** Signed in through "remember me": such a session is not signed out for being idle. */
    public static function remembered(): bool
    {
        return !empty($_SESSION['remembered']);
    }

    public static function idleFor(): int
    {
        return time() - ($_SESSION['last_activity'] ?? time());
    }

    public static function touch(): void
    {
        $_SESSION['last_activity'] = time();
    }
}
