<?php

namespace app\Services;

use app\models\AppliedLeave;

/** What the printed leave form says, worked out once so the template only has to print it. */
final class LeaveDocument
{
    public static function for(AppliedLeave $leave): array
    {
        $h = fn(?string $text): string => htmlspecialchars((string) $text, ENT_QUOTES);
        $user = $leave->applied_by;
        $from = new \DateTimeImmutable($leave->from_date);
        $to = new \DateTimeImmutable($leave->to_date);
        $days = $from->diff($to)->days + 1;
        $name = trim("$user->first_name $user->last_name");

        $who = "<b>{$h($name)}</b>";
        $what = "<b>$days " . ($days === 1 ? 'day' : 'days') . "</b> of <b>{$h($leave->leavetype->name)}</b> leave, from {$from->format('j M Y')} to {$to->format('j M Y')}";

        return [
            'ref' => sprintf('LV-%05d', $leave->id),
            'status' => ucfirst($leave->status),
            'title' => $leave->status === 'accepted' ? 'Leave Certificate' : 'Leave Application',
            'lead' => match ($leave->status) {
                'accepted' => "This is to certify that $who has been granted $what.",
                'rejected' => "$who applied for $what. The application was not approved.",
                default => "$who has applied for $what. The application is waiting for a decision.",
            },
            'facts' => [
                'Employee' => $name,
                'Email' => $user->email,
                'Department' => $user->department?->name,
                'Leave type' => $leave->leavetype->name,
                'From' => $from->format('j M Y'),
                'To' => $to->format('j M Y'),
                'Total days' => $days,
                'Applied on' => $leave->created_at ? (new \DateTimeImmutable($leave->created_at))->format('j M Y') : '',
            ],
            'reason' => $leave->description,
            'employee' => $name,
        ];
    }
}
