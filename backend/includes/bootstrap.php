<?php
declare(strict_types=1);
/**
 * bootstrap.php — نقطه‌ی ورود مشترک همه‌ی APIها
 * ترتیب بارگذاری: تنظیمات ← خطا ← include ها ← نشست ← هدرها
 */
$CFG = require __DIR__ . '/../config/config.php';
const ROYESH_VERSION = '3.5.7'; // هم‌نسخه با VERSION، frontend/js/config.js و frontend/sw.js

ini_set('display_errors', '0'); // هشدار/Deprecated نباید به JSON پاسخ API نفوذ کند (فقط در error.log)
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../storage/error.log');

require __DIR__ . '/helpers.php';
require __DIR__ . '/database.php';
require __DIR__ . '/csrf.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/permissions.php';
require __DIR__ . '/validation.php';
require __DIR__ . '/upload.php';
require __DIR__ . '/payments.php';
require __DIR__ . '/sms.php';
require __DIR__ . '/member_auth.php';
require __DIR__ . '/profile.php';
require __DIR__ . '/profile_write.php';

start_secure_session($CFG);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

// ─── حالت دمو: عملیات‌های عمومی که داده می‌سازند یا هزینه دارند غیرفعال‌اند (پنل ادمین عادی کار می‌کند)
$__demoScript = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && in_array($__demoScript, ['register.php', 'payment.php', 'testimonials.php', 'member.php'], true) && demo_mode()) {
    $__allow = false;
    if ($__demoScript === 'member.php') { // خروج از حساب همیشه مجاز است
        $__j = json_decode((string)file_get_contents('php://input'), true);
        $__allow = is_array($__j) && ($__j['op'] ?? '') === 'logout';
    }
    if (!$__allow) {
        out(false, 'سایت در حالت نمایشی (Demo) است؛ ثبت‌نام، پرداخت، ساخت حساب و ثبت نظر فعلاً غیرفعال است.', null, 403);
    }
}
