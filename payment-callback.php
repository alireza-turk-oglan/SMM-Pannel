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

$id = (int)($_GET['id'] ?? 0);
// Some gateway returns may omit the query string; use the pending session ID as a fallback.
if ($id <= 0) {
    $id = (int)($_SESSION['pending_payment_id'] ?? 0);
}
if ($id > 0) {
    unset($_SESSION['pending_payment_id']);
}
if ($id <= 0) {
    http_response_code(400);
    exit('شناسه تراکنش نامعتبر است.');
}

$s = db()->prepare('SELECT * FROM payments WHERE id=?');
$s->execute([$id]);
$p = $s->fetch();
if (!$p) {
    http_response_code(404);
    exit('تراکنش پیدا نشد.');
}

if ($p['status'] === 'paid') {
    flash('این پرداخت قبلاً تأیید شده و اعتبار آن به کیف پول اضافه شده است.');
    go('?p=dashboard');
}
if ($p['status'] !== 'initiated') {
    flash('این تراکنش در وضعیت قابل تأیید نیست.');
    go('?p=dashboard');
}

$gateway = (string)$p['gateway'];
$storedReference = (string)($p['reference'] ?? '');
$verificationAttempted = false;
$ok = false;
$ref = '';

if ($gateway === 'zibal') {
    $track = (string)($_GET['trackId'] ?? '');
    if ($storedReference !== '' && $track !== '' && ctype_digit($track) && hash_equals($storedReference, $track)) {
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
    $authority = (string)($_GET['Authority'] ?? '');
    $status = strtoupper((string)($_GET['Status'] ?? ''));
    if ($storedReference !== '' && $authority !== '' && hash_equals($storedReference, $authority) && $status === 'OK') {
        $r = http_json('https://api.zarinpal.com/pg/v4/payment/verify.json', [
            'merchant_id' => $config['payments']['zarinpal']['merchant'],
            'amount' => (int)$p['amount'] * 10,
            'authority' => $authority
        ]);
        $verificationAttempted = true;
        $ok = (int)($r['data']['code'] ?? 0) === 100;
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
            $q = $pdo->prepare("UPDATE payments SET status='paid',reference=? WHERE id=? AND status='initiated'");
            $q->execute([$ref, $id]);
            if ($q->rowCount() === 1) {
                $pdo->prepare('UPDATE users SET balance=balance+? WHERE id=?')->execute([$p['amount'], $p['user_id']]);
                $pdo->prepare("INSERT INTO wallet_transactions(user_id,amount,type,reference,note) VALUES(?,?,'credit',?,'شارژ کیف پول')")
                    ->execute([$p['user_id'], $p['amount'], $id]);
            }
        }
        $pdo->commit();
        flash($currentStatus === 'paid'
            ? 'این پرداخت قبلاً تأیید شده است؛ اعتبار دوباره اضافه نشد.'
            : 'پرداخت با موفقیت تأیید شد.');
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
} elseif ($verificationAttempted) {
    db()->prepare("UPDATE payments SET status='failed' WHERE id=? AND status='initiated'")->execute([$id]);
    flash('پرداخت تأیید نشد. در صورت کسر وجه، وضعیت را از پشتیبانی درگاه پیگیری کنید.');
} else {
    // An unmatched or forged callback must never invalidate a pending payment.
    flash('اطلاعات بازگشت درگاه با تراکنش ثبت‌شده مطابقت ندارد.');
}

go('?p=dashboard');
