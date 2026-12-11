<?php
$table = [
    'title' => 'Applied Leave',
    'api' => '/admin/appliedleave',
    'columns' => [
        ['key' => 'id', 'label' => '#'],
        ['key1' => 'applied_by.first_name', 'key2' => 'applied_by.last_name', 'concat' => true, 'label' => 'Applied By'],
        ['key' => 'leavetype.name', 'label' => 'Leave Type'],
        ['key' => 'description', 'label' => 'Description', 'truncate' => true],
        ['key' => 'status', 'label' => 'Status', 'render' => 'status-pill'],
        ['key' => 'actions', 'label' => 'Actions', 'render' => 'row-actions', 'buttons' => [
            ['icon' => 'printer', 'tone' => 'secondary', 'text' => 'Print', 'url' => '/admin/appliedleave/print/', 'only' => ['status' => 'accepted']],
            ['icon' => 'eye', 'tone' => 'info', 'text' => 'View', 'url' => '/admin/appliedleave/show/'],
            ['icon' => 'pencil-square', 'tone' => 'warning', 'text' => 'Edit', 'url' => '/admin/appliedleave/update/'],
        ]],
    ],
];
require __DIR__ . '/../../partials/datatable.php';
