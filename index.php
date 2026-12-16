<?php
declare(strict_types=1);

$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('ابتدا فایل config.example.php را به config.php تغییر نام دهید و اطلاعات هاست را در آن وارد کنید.');
}

$config = require $configFile;
if (!is_array($config) || empty($config['db']) || empty($config['app'])) {
    http_response_code(500);
    exit('ساختار فایل config.php معتبر نیست.');
}

date_default_timezone_set($config['app']['timezone'] ?? 'Asia/Tehran');
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => (bool)($config['app']['session_secure'] ?? $isHttps),
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

require __DIR__ . '/app.php';
render();
