<?php

namespace app\Auth;

use app\database\Database;

/** "Remember me": a cookie holding a random token whose hash is kept per device, so a signed-in user survives closing the browser. */
final class RememberMe
{
    private const string COOKIE = 'remember';
    private const int DAYS = 30;

    public static function issue(int $userId): void
    {
        $selector = bin2hex(random_bytes(9));
        $secret = bin2hex(random_bytes(32));
        $expires = time() + self::DAYS * 86400;

        self::db()->prepare('INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at) VALUES (?, ?, ?, ?)')
            ->execute([$userId, $selector, hash('sha256', $secret), date('Y-m-d H:i:s', $expires)]);
        self::cookie("$selector:$secret", $expires);
    }

    /** Who a valid cookie belongs to (email, name, role), or null. A cookie that does not check out is dropped. */
    public static function user(): ?array
    {
        [$selector, $secret] = [...explode(':', $_COOKIE[self::COOKIE] ?? ''), null, null];
        if (!$selector || !$secret) {
            return null;
        }

        $query = self::db()->prepare(<<<'SQL'
            SELECT t.user_id, t.token_hash, t.expires_at, u.email, u.verify_status,
                   CONCAT_WS(' ', u.first_name, u.last_name) AS name, r.name AS role
            FROM remember_tokens t
            JOIN users u ON u.id = t.user_id
            JOIN roles r ON r.id = u.role_id
            WHERE t.selector = ?
            SQL);
        $query->execute([$selector]);
        $row = $query->fetch(\PDO::FETCH_ASSOC);

        if (!$row || !hash_equals($row['token_hash'], hash('sha256', $secret))) {
            $row && self::revoke($row['user_id']); // right selector, wrong secret: treat the cookie as stolen
            self::forget();
            return null;
        }
        if ($row['expires_at'] < date('Y-m-d H:i:s') || $row['verify_status'] === 'pending') {
            self::forget();
            return null;
        }

        return ['email' => $row['email'], 'name' => $row['name'], 'role' => $row['role']];
    }

    /** Sign this device out of "remember me". */
    public static function forget(): void
    {
        $selector = explode(':', $_COOKIE[self::COOKIE] ?? '')[0];
        if ($selector !== '') {
            self::db()->prepare('DELETE FROM remember_tokens WHERE selector = ?')->execute([$selector]);
        }
        self::cookie('', time() - 3600);
        unset($_COOKIE[self::COOKIE]);
    }

    /** Every device of one user, e.g. after a password change. */
    public static function revoke(int $userId): void
    {
        self::db()->prepare('DELETE FROM remember_tokens WHERE user_id = ?')->execute([$userId]);
    }

    private static function cookie(string $value, int $expires): void
    {
        setcookie(self::COOKIE, $value, [
            'expires' => $expires,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => ($_SERVER['HTTPS'] ?? 'off') !== 'off',
        ]);
    }

    private static function db(): \PDO
    {
        return (new Database())->getConnection();
    }
}
