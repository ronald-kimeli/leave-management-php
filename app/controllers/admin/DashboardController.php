<?php
namespace app\controllers\admin;

use app\Auth\Auth;
use app\controllers\Controller;
use app\models\AppliedLeave;
use app\models\Department;
use app\models\LeaveType;
use app\models\User;
use app\Services\LeaveInsights;
use app\Responses\View;

class DashboardController extends Controller
{
    public function profile()
    {
        $email = Auth::email();
        $user = User::model()->where(['email' => $email])->get('first_name,last_name,email');
   
        $headerTitle = 'Admin Profile';
        return View::render('admin.profile', ['user' => $user], $headerTitle, $message = null, $messageCode = null, 200);
    }

    public function dashboard()
    {
        $insights = new LeaveInsights();
        $year = (int) date('Y');

        $viewData = [
            'employees' => User::model()->count(),
            'departments' => Department::model()->count(),
            'apply_leave' => AppliedLeave::model()->count(),
            'leave_type' => LeaveType::model()->count(),
            'status' => $insights->statusCounts(),
            'months' => $insights->daysByMonth($year),
            'pending' => $insights->latest(5, 'pending'),
            'away' => $insights->onLeaveToday(),
            'year' => $year,
            'name' => strtok(Auth::name(), ' '),
        ];

        return View::render('admin.dashboard', $viewData, 'Admin Dashboard', $_SESSION['message'] ?? null, $_SESSION['message_code'] ?? null, 200);
    }

    public function logout()
    {
        Auth::logout();
        echo json_encode(['status' => 'success', 'message' => 'Logged out successfully', 'redirect' => '/login']);
        exit;
    }
}
