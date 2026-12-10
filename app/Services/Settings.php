<?php

namespace app\Services;

use app\database\Database;

/** Central, admin-editable setup shared by every printed document: one typed row, defaults until it is first saved. */
final class Settings
{
    public const array DEFAULTS = [
        'org_name' => 'Leave Management System',
        'org_tagline' => '',
        'org_address' => '',
        'org_email' => '',
        'org_phone' => '',
        'logo' => '',
        'ref_prefix' => 'LV',
        'ref_digits' => '5',
        'doc_title' => 'Leave Certificate',
        'doc_footer' => 'Valid when the reference matches the system record.',
    ];

    private static ?array $cache = null;

    public static function all(): array
    {
        return self::$cache ??= self::stored() + self::DEFAULTS;
    }

    public static function get(string $key): string
    {
        return self::all()[$key];
    }

    public static function logoUrl(): string
    {
        return self::get('logo') ? '/uploads/' . self::get('logo') : '/assets/frontend/images/leave2-logo.webp';
    }

    /** e.g. LV-00042 */
    public static function reference(int $id): string
    {
        return sprintf('%s-%0' . (int) self::get('ref_digits') . 'd', self::get('ref_prefix'), $id);
    }

    /** One upsert on the single settings row (id 1); empty optional fields become NULL. */
    public static function save(array $values): void
    {
        $values = array_map(fn($v) => $v === '' ? null : $v, array_intersect_key($values, self::DEFAULTS));
        $cols = array_keys($values);
        $sql = sprintf(
            'INSERT INTO settings (id, %s) VALUES (1, %s) ON DUPLICATE KEY UPDATE %s',
            implode(', ', $cols),
            implode(', ', array_fill(0, count($cols), '?')),
            implode(', ', array_map(fn($c) => "$c = VALUES($c)", $cols)),
        );
        (new Database())->getConnection()->prepare($sql)->execute(array_values($values));
        self::$cache = null;
    }

    private static function stored(): array
    {
        try {
            $row = (new Database())->getConnection()->query('SELECT * FROM settings WHERE id = 1')->fetch(\PDO::FETCH_ASSOC);
        } catch (\PDOException) {
            $row = false; // not migrated yet: run on defaults
        }
        return array_map(strval(...), array_intersect_key($row ?: [], self::DEFAULTS));
    }
}
