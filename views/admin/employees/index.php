<?php
$table = [
    'title' => 'Employees',
    'api' => '/admin/employees/index',
    'add' => '/admin/employee/create',
    'columns' => [
        ['key' => 'id', 'label' => '#'],
        ['key1' => 'first_name', 'key2' => 'last_name', 'concat' => true, 'label' => 'Name'],
        ['key' => 'department.name', 'label' => 'Department'],
        ['key' => 'verify_status', 'label' => 'Status', 'render' => 'status-pill'],
        ['key' => 'role.name', 'label' => 'Role'],
    ],
    'links' => ['show' => '/admin/employee/show/', 'update' => '/admin/employee/update/', 'delete' => '/admin/employee/delete/'],
];
require __DIR__ . '/../../partials/datatable.php';
