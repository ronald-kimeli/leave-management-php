<?php

namespace app\controllers;

use app\Auth\Auth;
use app\models\AppliedLeave;
use app\models\User;
use app\Responses\View;

class Controller
{
    public function __construct()
    {
        Auth::start();

        // What the dashboard shell (top bar, sidebar) shows; only worked out when a dashboard page is rendered.
        View::share('shell', fn() => $this->shell());
    }

    /** Role, name, menu and bell counts for the signed-in user. */
    protected function shell(): array
    {
        $role = Auth::role() ?? 'employee';

        // Bell: admins are told about requests waiting for a decision, employees about requests that were decided.
        if ($role === 'admin') {
            $alerts = AppliedLeave::model()->where(['status' => 'pending'])->count();
            $alertTitle = "$alerts pending leave request(s)";
        } else {
            $me = User::model()->where(['email' => Auth::email()])->get('id')[0] ?? null;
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
            'name' => Auth::name(),
            'menu' => $menu,
            'alerts' => $alerts,
            'alert_title' => $alertTitle,
        ];
    }
}
