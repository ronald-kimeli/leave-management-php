<?php

namespace app\controllers;

use app\models\AppliedLeave;
use app\models\User;
use app\Responses\View;

class Controller
{
    public function __construct()
    {
        // Start the session if not already started
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }

        // What the dashboard shell (top bar, sidebar) shows; only worked out when a dashboard page is rendered.
        View::share('shell', fn() => $this->shell());
    }

    /** Role, name, menu and bell counts for the signed-in user. */
    protected function shell(): array
    {
        $role = $_SESSION['auth_role'] ?? 'employee';
        $user = $_SESSION['auth_user'] ?? [];

        // Bell: admins are told about requests waiting for a decision, employees about requests that were decided.
        if ($role === 'admin') {
            $alerts = AppliedLeave::model()->where(['status' => 'pending'])->count();
            $alertTitle = "$alerts pending leave request(s)";
        } else {
            $me = User::model()->where(['email' => $user['user_email'] ?? ''])->get('id')[0] ?? null;
            $alerts = $me
                ? AppliedLeave::model()->where(['applied_by' => $me->id])->count() - AppliedLeave::model()->where(['applied_by' => $me->id, 'status' => 'pending'])->count()
                : 0;
            $alertTitle = "$alerts of your leave request(s) have been decided";
        }

        $menu = array_values(array_filter(
            require __DIR__ . '/../../config/menu.php',
            fn(array $item) => in_array($role, $item['roles'], true)
        ));

        return [
            'role' => $role,
            'name' => $user['user_name'] ?? '',
            'menu' => $menu,
            'alerts' => $alerts,
            'alert_title' => $alertTitle,
        ];
    }

    public function setSessionVariable($key, $value)
    {
        // Set session variable
        $_SESSION[$key] = $value;
    }

    public function getSessionVariable($key)
    {
        // Get session variable
        return isset($_SESSION[$key]) ? $_SESSION[$key] : null;
    }

    public function destroySession()
    {
        // Destroy session
        session_destroy();
    }

    public function isLoggedIn()
    {
        // Check if user is logged in
        return isset($_SESSION['user_id']);
    }

    public function addMessage($type, $message)
    {
        // Add a message to be displayed in the view
        $_SESSION['messages'][] = ['type' => $type, 'message' => $message];
    }

    public function getMessages()
    {
        // Get messages to be displayed in the view
        $messages = isset($_SESSION['messages']) ? $_SESSION['messages'] : [];
        unset($_SESSION['messages']);
        return $messages;
    }

}
