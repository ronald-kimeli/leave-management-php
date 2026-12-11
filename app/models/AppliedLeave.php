<?php

namespace app\models;

use app\support\BaseModel;
use app\models\User;
use app\database\Database;

class AppliedLeave extends BaseModel
{
    protected $tableName = 'appliedleaves';
    protected $fillable = ['applied_by', 'leavetype_id', 'description', 'from_date', 'to_date', 'status', 'remaining_days', 'approved_by', 'approved_at', 'seen_at'];

    /**
     * Define the 'applied_by' relationship method to fetch the associated User.
     *
     * @return User|null
     */
    public function applied_by()
    {
        return $this->belongsTo(User::class, 'applied_by');
    }

    /**
     * Define the 'leavetype_id' relationship method to fetch the associated LeaveType.
     *
     * @return LeaveType|null
     */
    public function leavetype()
    {
        return $this->belongsTo(LeaveType::class, 'leavetype_id');
    }

    /** The word shown for a stored status: an accepted leave is called approved. */
    public static function label(string $status): string
    {
        return ucfirst($status === 'accepted' ? 'approved' : $status);
    }

    /** Bell: a pending request for an admin (no id), or a decision for one employee, that has not been looked at yet. */
    public static function unseen(?int $employeeId = null): int
    {
        $stmt = (new Database())->getConnection()->prepare(
            'SELECT COUNT(*) FROM appliedleaves WHERE seen_at IS NULL AND ' . ($employeeId === null ? "status = 'pending'" : "applied_by = ? AND status <> 'pending'")
        );
        $stmt->execute($employeeId === null ? [] : [$employeeId]);

        return (int) $stmt->fetchColumn();
    }

    /** An employee has opened their list: every decision on it has now been seen. */
    public static function markDecisionsSeen(int $employeeId): void
    {
        (new Database())->getConnection()
            ->prepare("UPDATE appliedleaves SET seen_at = ? WHERE applied_by = ? AND status <> 'pending' AND seen_at IS NULL")
            ->execute([date('Y-m-d H:i:s'), $employeeId]);
    }

    public function totalDays(): int
    {
        return (new \DateTime($this->from_date))->diff(new \DateTime($this->to_date))->days + 1;
    }

    public function hasEnded(): bool
    {
        return new \DateTime() > new \DateTime($this->to_date);
    }

    public function daysLeft(): int
    {
        return (new \DateTime())->diff(new \DateTime($this->to_date))->days;
    }
}
