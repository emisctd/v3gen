<?php
define('DB_FILE', __DIR__ . '/../v3gen.db');
define('WEEKLY_AMOUNT', 200000);

$ACCOUNTS = [
    'admin'     => ['password' => 'a2root', 'role' => 'admin'],
    'user2read' => ['password' => 'guest',  'role' => 'user'],
];
