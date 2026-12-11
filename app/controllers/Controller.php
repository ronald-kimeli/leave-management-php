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

        // Bell: admins are told about new requests, employees about decisions on theirs, until they have looked at them.
        if ($role === 'admin') {
            $alerts = AppliedLeave::unseen();
            $alertTitle = "$alerts new leave request(s)";
        } else {
            $me = User::model()->where(['email' => Auth::email()])->get('id')[0] ?? null;
            $alerts = $me ? AppliedLeave::unseen($me->id) : 0;
            $alertTitle = "$alerts new decision(s) on your leave requests";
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
