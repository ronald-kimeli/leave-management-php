<?php
$table = [
    'title' => 'Applied Leave',
    'api' => '/admin/appliedleave',
    'columns' => [
        ['key' => 'id', 'label' => '#'],
        ['key1' => 'applied_by.first_name', 'key2' => 'applied_by.last_name', 'concat' => true, 'label' => 'Applied By'],
        ['key' => 'leavetype.name', 'label' => 'Leave Type'],
        ['key' => 'description', 'label' => 'Description', 'truncate' => true],
        ['key' => 'status', 'label' => 'Status', 'render' => 'leave-status'],
    ],
    'links' => ['show' => '/admin/appliedleave/show/', 'update' => '/admin/appliedleave/update/'],
];
require __DIR__ . '/../../partials/datatable.php';
