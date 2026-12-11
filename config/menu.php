<?php
// Sidebar entries. A `children` list makes a collapsible group; `match` lists the URL stems that keep the group open.
return [
    ['label' => 'Dashboard', 'icon' => 'bi bi-columns-gap', 'path' => 'dashboard', 'roles' => ['admin', 'employee']],
    [
        'label' => 'Employees', 'icon' => 'fas fa-users', 'roles' => ['admin'], 'match' => ['employee'],
        'children' => [
            ['label' => 'View employees', 'icon' => 'bi bi-list-ul', 'path' => 'employees'],
            ['label' => 'Add employee', 'icon' => 'bi bi-person-plus', 'path' => 'employee/create'],
        ],
    ],
    [
        'label' => 'Departments', 'icon' => 'bi bi-diagram-3-fill', 'roles' => ['admin'], 'match' => ['department'],
        'children' => [
            ['label' => 'View departments', 'icon' => 'bi bi-list-ul', 'path' => 'departments'],
            ['label' => 'Add department', 'icon' => 'bi bi-plus-square', 'path' => 'department/create'],
        ],
    ],
    ['label' => 'Department', 'icon' => 'bi bi-building-check', 'path' => 'department', 'roles' => ['employee']],
    ['label' => 'Applied Leaves', 'icon' => 'bi bi-person-fill-check', 'path' => 'appliedleaves', 'roles' => ['admin']],
    [
        'label' => 'Applied Leaves', 'icon' => 'bi bi-person-fill-check', 'roles' => ['employee'], 'match' => ['appliedleaves', 'applyleave'],
        'children' => [
            ['label' => 'My leaves', 'icon' => 'bi bi-list-ul', 'path' => 'appliedleaves'],
            ['label' => 'Apply for leave', 'icon' => 'bi bi-calendar-plus', 'path' => 'applyleave'],
        ],
    ],
    [
        'label' => 'Leave Types', 'icon' => 'bi bi-list-ol', 'roles' => ['admin'], 'match' => ['leavetype'],
        'children' => [
            ['label' => 'View leave types', 'icon' => 'bi bi-list-ul', 'path' => 'leavetypes'],
            ['label' => 'Add leave type', 'icon' => 'bi bi-plus-square', 'path' => 'leavetype/create'],
        ],
    ],
    ['label' => 'Leave Types', 'icon' => 'bi bi-list-ol', 'path' => 'leavetypes', 'roles' => ['employee']],
    ['label' => 'Settings', 'icon' => 'bi bi-gear-fill', 'path' => 'settings', 'roles' => ['admin']],
];
