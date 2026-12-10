<?php

namespace app\controllers\employee;

use app\Auth\Auth;
use app\Responses\View;
use app\models\LeaveType;
use app\models\Department;
use app\models\AppliedLeave;
use app\controllers\Controller;
use app\models\User;
use app\Services\LeaveInsights;

class DashboardController extends Controller
{
    public function employeeDashboard()
    {
        $user = User::model()->where(['email' => Auth::email()])->get()[0];
        $insights = new LeaveInsights($user->id);
        $year = (int) date('Y');
        $status = $insights->statusCounts();

        $viewData = [
            'apply_leave' => array_sum($status),
            'leave_type' => LeaveType::model()->count(),
            'status' => $status,
            'months' => $insights->daysByMonth($year),
            'recent' => $insights->latest(5),
            'events' => $insights->events(),
            'away' => $insights->onLeaveToday($user->department_id),
            'year' => $year,
            'name' => $user->first_name,
        ];

        return View::render('employee.dashboard', $viewData, 'Dashboard', $_SESSION['message'] ?? null, $_SESSION['message_code'] ?? null, 200);
    }

    public function logout($data)
    {
        if (isset($data['logout_btn'])) {
            Auth::logout();
            View::redirect("/", "Logged out successfully", "success", 302);
        }
    }

}
