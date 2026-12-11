<?php
$table = [
    'title' => 'Department',
    'api' => '/departments',
    'add' => '/admin/department/create',
    'columns' => [
        ['key' => 'id', 'label' => '#'],
        ['key' => 'name', 'label' => 'Name'],
        ['key' => 'description', 'label' => 'Description', 'truncate' => true],
    ],
    'links' => ['show' => '/admin/department/show/', 'update' => '/admin/department/update/', 'delete' => '/admin/department/delete/'],
];
require __DIR__ . '/../../partials/datatable.php';
