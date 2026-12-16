<?php
// Copy this file to config.php and replace the database/payment values.
return [
    'db' => [
        'host' => 'localhost',
        'name' => 'YOUR_DATABASE_NAME',
        'user' => 'YOUR_DATABASE_USER',
        'pass' => 'YOUR_DATABASE_PASSWORD',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'url' => 'https://your-domain.example/SMM-Pannel',
        'name' => 'تورک سرویس',
        'timezone' => 'Asia/Tehran',
        'session_secure' => true,
    ],
    'payments' => [
        'zibal' => [
            'enabled' => false,
            'merchant' => 'YOUR_ZIBAL_MERCHANT',
        ],
        'zarinpal' => [
            'enabled' => false,
            'merchant' => '',
        ],
    ],
];
