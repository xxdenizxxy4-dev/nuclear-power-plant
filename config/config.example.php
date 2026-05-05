<?php
return [
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'your_database_name',
        'user' => 'your_database_user',
        'pass' => 'your_database_password',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'base_url' => '',
        'upload_dir' => __DIR__ . '/../uploads',
        'max_upload_size' => 10 * 1024 * 1024,
    ],
];
