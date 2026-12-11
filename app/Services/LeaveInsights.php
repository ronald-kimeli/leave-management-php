<?php

namespace app\Services;

use app\database\Database;
use PDO;

/** Leave figures for the dashboards. Give it a user id for one employee's numbers; leave it out for everyone's. */
final class LeaveInsights
{
    private PDO $db;

    public function __construct(private readonly ?int $userId = null)
    {
        $this->db = (new Database())->getConnection();
    }

    /** @return array{pending: int, accepted: int, rejected: int} */
    public function statusCounts(): array
    {
        $rows = $this->fetch('SELECT a.status, COUNT(*) AS n FROM appliedleaves a WHERE 1=1 {user} GROUP BY a.status');

        return array_map(intval(...), array_column($rows, 'n', 'status') + ['pending' => 0, 'accepted' => 0, 'rejected' => 0]);
    }

    /** Days of accepted leave in each month of the year (counted in the month the leave starts), January first. */
    public function daysByMonth(int $year): array
    {
        $rows = $this->fetch(
            "SELECT MONTH(a.from_date) AS m, SUM(DATEDIFF(a.to_date, a.from_date) + 1) AS d FROM appliedleaves a
             WHERE a.status = 'accepted' AND YEAR(a.from_date) = ? {user} GROUP BY m",
            [$year],
        );
        $days = array_column($rows, 'd', 'm');

        return array_map(fn(int $m) => (int) ($days[$m] ?? 0), range(1, 12));
    }

    /** Who is away today; pass a department id to look at one team. */
    public function onLeaveToday(?int $departmentId = null): array
    {
        $sql = "SELECT CONCAT(u.first_name, ' ', u.last_name) AS name, t.name AS type
                FROM appliedleaves a JOIN users u ON u.id = a.applied_by JOIN leavetypes t ON t.id = a.leavetype_id
                WHERE a.status = 'accepted' AND CURDATE() BETWEEN a.from_date AND a.to_date";
        $stmt = $this->db->prepare($sql . ($departmentId ? ' AND u.department_id = ?' : '') . ' ORDER BY u.first_name');
        $stmt->execute($departmentId ? [$departmentId] : []);

        return $stmt->fetchAll();
    }

    public function latest(int $limit, ?string $status = null): array
    {
        return $this->fetch(
            "SELECT a.id, a.status, a.from_date, a.to_date, CONCAT(u.first_name, ' ', u.last_name) AS name, t.name AS type
             FROM appliedleaves a JOIN users u ON u.id = a.applied_by JOIN leavetypes t ON t.id = a.leavetype_id
             WHERE 1=1 " . ($status ? 'AND a.status = ?' : '') . " {user} ORDER BY a.id DESC LIMIT $limit",
            $status ? [$status] : [],
        );
    }

    /** Leave dates for the mini calendar. */
    public function events(): array
    {
        return $this->fetch(
            "SELECT a.from_date AS `from`, a.to_date AS `to`, a.status, t.name AS label
             FROM appliedleaves a JOIN leavetypes t ON t.id = a.leavetype_id WHERE a.status <> 'rejected' {user}",
        );
    }

    /** {user} marks where an employee's own filter goes; it must come after every other placeholder. */
    private function fetch(string $sql, array $params = []): array
    {
        if ($this->userId !== null) {
            $params[] = $this->userId;
        }
        $stmt = $this->db->prepare(str_replace('{user}', $this->userId !== null ? 'AND a.applied_by = ?' : '', $sql));
        $stmt->execute($params);

        return $stmt->fetchAll();
    }
}
