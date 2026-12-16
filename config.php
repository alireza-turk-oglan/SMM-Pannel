<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


return [
  'db' => ['host' => 'localhost', 'name' => 'turkserv_SMM-Pannel', 'user' => 'turkserv_smm-user', 'pass' => 'F#5D>Uene)_G]lL', 'charset' => 'utf8mb4'],
  'app' => ['url' => 'https://tools.turk-service.ir/SMM-Pannel', 'name' => 'تورک سرویس', 'timezone' => 'Asia/Tehran', 'session_secure' => true],
  'payments' => [
    'zibal' => ['enabled' => true, 'merchant' => 'zibal'],
    'zarinpal' => ['enabled' => false, 'merchant' => ''],
  ],
];


die();

return [
  'db' => ['host' => '127.0.0.1', 'name' => 'SMM_Pannel', 'user' => 'root', 'pass' => '', 'charset' => 'utf8mb4'],
  'app' => ['url' => 'http://localhost/SMM-Pannel', 'name' => 'تورک سرویس', 'timezone' => 'Asia/Tehran', 'session_secure' => true],
  'payments' => [
    'zibal' => ['enabled' => true, 'merchant' => 'zibal'],
    'zarinpal' => ['enabled' => false, 'merchant' => ''],
  ],
];
