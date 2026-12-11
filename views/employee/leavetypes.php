<?php
$table = [
    'title' => 'Leave Type',
    'api' => '/employee/leavetypes/index',
    'columns' => [
        ['key' => 'id', 'label' => '#'],
        ['key' => 'name', 'label' => 'Leave Type'],
        ['key' => 'description', 'label' => 'Description', 'truncate' => true],
    ],
    'links' => ['show' => '/employee/leavetypes/show/'],
];
require __DIR__ . '/../partials/datatable.php';
