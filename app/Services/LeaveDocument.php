<?php

namespace app\Services;

use app\database\Database;

/** The printed leave certificate, read in one query. Only accepted leaves have one. */
final class LeaveDocument
{
    /** Pass the employee's email to limit the lookup to their own leaves. */
    public static function for(int $id, ?string $ownerEmail = null): ?array
    {
        $query = (new Database())->getConnection()->prepare(<<<'SQL'
            SELECT l.id, l.description AS reason, l.from_date, l.`to_date`, l.created_at,
                   COALESCE(l.approved_at, l.updated_at) AS approved_on,
                   t.name AS type, d.name AS department, u.email,
                   CONCAT_WS(' ', u.first_name, u.last_name) AS employee,
                   CONCAT_WS(' ', a.first_name, a.last_name) AS approver
            FROM appliedleaves l
            JOIN users u ON u.id = l.applied_by
            JOIN leavetypes t ON t.id = l.leavetype_id
            LEFT JOIN departments d ON d.id = u.department_id
            LEFT JOIN users a ON a.id = l.approved_by
            WHERE l.id = ? AND l.status = 'accepted' AND (? IS NULL OR u.email = ?)
            SQL);
        $query->execute([$id, $ownerEmail, $ownerEmail]);

        if (!$row = $query->fetch(\PDO::FETCH_ASSOC)) {
            return null;
        }

        [$from, $to] = [new \DateTimeImmutable($row['from_date']), new \DateTimeImmutable($row['to_date'])];
        $day = fn(?string $when): string => date('Y-m-d', strtotime($when ?? 'now'));

        return [
            'ref' => Settings::reference($row['id']),
            'title' => Settings::get('doc_title'),
            'footer' => Settings::get('doc_footer'),
            'logo' => Settings::logoUrl(),
            'org' => Settings::get('org_name'),
            'tagline' => Settings::get('org_tagline'),
            'contact' => implode(' · ', array_filter([Settings::get('org_address'), Settings::get('org_email'), Settings::get('org_phone')])),
            'employee' => $row['employee'],
            'email' => $row['email'],
            'department' => $row['department'],
            'type' => $row['type'],
            'reason' => $row['reason'],
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'days' => $from->diff($to)->days + 1,
            'resume' => $to->modify('+1 weekday')->format('Y-m-d'),
            'applied_on' => $day($row['created_at']),
            'approver' => $row['approver'] ?: 'Administrator',
            'approved_on' => $day($row['approved_on']),
            'issued' => $day(null),
        ];
    }
}
