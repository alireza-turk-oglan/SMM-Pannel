<?php
return [
  'db' => ['host' => '127.0.0.1', 'name' => 'SMM_Pannel', 'user' => 'root', 'pass' => '', 'charset' => 'utf8mb4'],
  'app' => ['url' => 'http://localhost/SMM-Pannel/My-sourse', 'name' => 'ترک سرویس', 'timezone' => 'Asia/Tehran', 'session_secure' => false],
  'payments' => [
    'zibal' => ['enabled' => true, 'merchant' => 'zibal'],
    'zarinpal' => ['enabled' => false, 'merchant' => ''],
  ],
];
