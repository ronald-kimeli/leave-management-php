<?php
$table = [
    'title' => 'Leave Type',
    'api' => '/admin/leavetypes/index',
    'add' => '/admin/leavetype/create',
    'columns' => [
        ['key' => 'id', 'label' => '#'],
        ['key' => 'name', 'label' => 'Leave Type'],
        ['key' => 'description', 'label' => 'Description', 'truncate' => true],
    ],
    'links' => ['show' => '/admin/leavetype/show/', 'update' => '/admin/leavetype/update/', 'delete' => '/admin/leavetype/delete/'],
];
require __DIR__ . '/../../partials/datatable.php';
