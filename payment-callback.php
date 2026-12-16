<?php
declare(strict_types=1);

try {
    $config = require __DIR__ . '/config.php';
} catch (Throwable $e) {
    error_log('Payment callback configuration failed: ' . $e->getMessage());
    http_response_code(500);
    exit('بارگذاری تنظیمات پرداخت ناموفق بود.');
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

// Zibal normally returns these fields in the query string. Accept POST as well,
// and normalize parameter names because gateways/proxies may vary their casing.
$callbackParams = array_change_key_case(array_merge($_GET, $_POST), CASE_LOWER);
$id = (int)($callbackParams['id'] ?? $callbackParams['payment_id'] ?? 0);
$orderId = (string)($callbackParams['orderid'] ?? $callbackParams['order_id'] ?? '');
$track = (string)($callbackParams['trackid'] ?? '');
$authority = (string)($callbackParams['authority'] ?? '');
$callbackStatus = strtoupper((string)($callbackParams['status'] ?? ''));

$gatewayReference = '';
$callbackGateway = '';

if ($track !== '' && ctype_digit($track)) {
    $gatewayReference = $track;
    $callbackGateway = 'zibal';
} elseif ($authority !== '' && preg_match('/^[A-Za-z0-9]+$/', $authority)) {
    $gatewayReference = $authority;
    $callbackGateway = 'zarinpal';
}

// Zibal sends our orderId back alongside trackId. It maps to the local payment ID.
if ($id <= 0 && $orderId !== '' && ctype_digit($orderId)) {
    $lookup = db()->prepare("SELECT id FROM payments WHERE id=? AND gateway='zibal' LIMIT 1");
    $lookup->execute([(int)$orderId]);
    $id = (int)$lookup->fetchColumn();
}

if ($id <= 0 && $gatewayReference !== '' && $callbackGateway !== '') {
    $lookup = db()->prepare('SELECT id FROM payments WHERE gateway=? AND reference=? ORDER BY id DESC LIMIT 1');
    $lookup->execute([$callbackGateway, $gatewayReference]);
    $id = (int)$lookup->fetchColumn();
}
if ($id <= 0) {
    http_response_code(400);
    exit('اطلاعات بازگشت درگاه کامل نیست؛ شناسه پرداخت پیدا نشد.');
}

$s = db()->prepare('SELECT * FROM payments WHERE id=?');
$s->execute([$id]);
$p = $s->fetch();
if (!$p) {
    http_response_code(404);
    exit('تراکنش پیدا نشد.');
}

if ($p['status'] === 'paid') {
    flash('این پرداخت قبلاً تأیید شده است و اعتبار آن دوباره اضافه نمی‌شود.');
    go('?p=dashboard');
}
if ($p['status'] !== 'initiated') {
    flash($p['status'] === 'failed'
        ? 'این تراکنش قبلاً ناموفق یا لغوشده ثبت شده است.'
        : 'وضعیت این تراکنش اجازه تأیید مجدد نمی‌دهد.');
    go('?p=dashboard');
}

$gateway = (string)$p['gateway'];
$storedReference = (string)($p['reference'] ?? '');
$verificationAttempted = false;
$ok = false;
$ref = '';

if ($gateway === 'zibal') {
    $track = $track;
    if ($storedReference !== '' && $track !== '' && ctype_digit($track)
        && hash_equals($storedReference, $track)) {
        $r = http_json('https://gateway.zibal.ir/v1/verify', [
            'merchant' => $config['payments']['zibal']['merchant'],
            'trackId' => (int)$track
        ]);
        $verificationAttempted = true;
        $expectedAmount = (int)$p['amount'] * 10;
        $verifiedAmount = (int)($r['amount'] ?? 0);
        $ok = (int)($r['result'] ?? 0) === 100 && $verifiedAmount === $expectedAmount;
        $ref = (string)($r['refNumber'] ?? '');
    }
}

if ($gateway === 'zarinpal') {
    $authority = $authority;
    $status = $callbackStatus;
    if ($storedReference !== '' && $authority !== ''
        && hash_equals($storedReference, $authority) && $status === 'OK') {
        $r = http_json('https://api.zarinpal.com/pg/v4/payment/verify.json', [
            'merchant_id' => $config['payments']['zarinpal']['merchant'],
            'amount' => (int)$p['amount'] * 10,
            'authority' => $authority
        ]);
        $verificationAttempted = true;
        $verifyCode = (int)($r['data']['code'] ?? 0);
        $ok = in_array($verifyCode, [100, 101], true);
        $ref = (string)($r['data']['ref_id'] ?? '');
    }
}

if ($ok) {
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare('SELECT status FROM payments WHERE id=? FOR UPDATE');
        $lock->execute([$id]);
        $currentStatus = $lock->fetchColumn();

        if ($currentStatus === 'initiated') {
            // Keep the gateway token in payments.reference so repeated callbacks
            // can still resolve this payment even if the gateway omits our local ID.
            $q = $pdo->prepare("UPDATE payments SET status='paid' WHERE id=? AND status='initiated'");
            $q->execute([$id]);
            if ($q->rowCount() === 1) {
                $pdo->prepare('UPDATE users SET balance=balance+? WHERE id=?')->execute([$p['amount'], $p['user_id']]);
                $pdo->prepare("INSERT INTO wallet_transactions(user_id,amount,type,reference,note) VALUES(?,?,'credit',?,'شارژ کیف پول')")
                    ->execute([$p['user_id'], $p['amount'], $id]);
            }
        }
        $pdo->commit();
        flash($currentStatus === 'paid'
            ? 'این پرداخت قبلاً تأیید شده است و اعتبار دوباره اضافه نشد.'
            : 'پرداخت با موفقیت تأیید شد.');
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
} elseif ($verificationAttempted) {
    db()->prepare("UPDATE payments SET status='failed' WHERE id=? AND status='initiated'")->execute([$id]);
    flash('پرداخت ناموفق بود یا توسط شما لغو شد. اگر وجه از حساب کسر شده، برای پیگیری با پشتیبانی تماس بگیرید.');
} else {
    $cancelled = ($gateway === 'zarinpal'
        && $callbackStatus === 'NOK'
        && $storedReference !== ''
        && hash_equals($storedReference, $authority));
    flash($cancelled
        ? 'پرداخت لغو شد یا توسط شما تکمیل نشد. در صورت کسر وجه، وضعیت را از پشتیبانی درگاه پیگیری کنید.'
        : 'اطلاعات بازگشت درگاه با تراکنش ثبت‌شده مطابقت ندارد.');
}

go('?p=dashboard');
