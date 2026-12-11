<?php

use app\database\Seeder;

require __DIR__ . '/../bootstrap/app.php';

$seeder = new Seeder();
// $seeder->seedAll();
$seeder->seedTable('departments');
$seeder->seedTable('roles');
$seeder->seedTable('leavetypes');
$seeder->seedTable('users');
$seeder->seedTable('appliedleaves');
