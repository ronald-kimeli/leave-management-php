<?php
$table = [
    'title' => 'Applied Leave',
    'api' => '/employee/appliedleaves/index',
    'add' => '/employee/applyleave',
    'columns' => [
        ['key' => 'id', 'label' => '#'],
        ['key' => 'leavetype.name', 'label' => 'Leave Type'],
        ['key' => 'description', 'label' => 'Description', 'truncate' => true],
        ['key' => 'from_date', 'label' => 'From'],
        ['key' => 'to_date', 'label' => 'To'],
        ['key' => 'status', 'label' => 'Status', 'render' => 'status-pill'],
        ['key' => 'actions', 'label' => 'Actions', 'render' => 'row-actions', 'buttons' => [
            ['icon' => 'printer', 'tone' => 'secondary', 'text' => 'Print', 'url' => '/employee/appliedleave/print/', 'only' => ['status' => 'accepted']],
        ]],
    ],
];
require __DIR__ . '/../partials/datatable.php';
