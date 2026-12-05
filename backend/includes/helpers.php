<?php
/**
 * helpers.php — توابع کمکی عمومی API
 */

/** آیا درخواست روی HTTPS است؟ (پشت پروکسی/CDN/لودبالانسر هم درست تشخیص می‌دهد) */
function is_https(): bool
{
    $s = $_SERVER;
    return (!empty($s['HTTPS']) && strtolower((string)$s['HTTPS']) !== 'off')
        || (int)($s['SERVER_PORT'] ?? 0) === 443
        || strtolower((string)($s['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
        || strtolower((string)($s['HTTP_X_FORWARDED_SSL'] ?? '')) === 'on'
        || strpos((string)($s['HTTP_CF_VISITOR'] ?? ''), '"https"') !== false
        || strtolower((string)($s['REQUEST_SCHEME'] ?? '')) === 'https';
}

/** مسیر نصب پروژه نسبت به ریشه‌ی دامنه: '' برای ریشه‌ی دامنه، '/royesh' برای http://localhost/royesh */
function app_base(): string
{
    static $b = null;
    if ($b === null) {
        $sn = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
        $b  = preg_replace('#/backend/.*$#', '', $sn);
        $b  = ($b === $sn) ? '' : rtrim((string)$b, '/');
    }
    return $b;
}

/** آدرس سایت بدون اسلش انتهایی: مقدار config.php، و اگر خالی بود از همین درخواست (دامنه + مسیر نصب) */
function site_url(): string
{
    global $CFG;
    $u = trim((string)($CFG['site_url'] ?? ''));
    if ($u !== '') {
        return rtrim($u, '/');
    }
    return (is_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . app_base();
}

/** مقدار بولی یک تنظیم (۱/۰)؛ اگر تنظیم هنوز ذخیره نشده باشد مقدار پیش‌فرض برمی‌گردد */
function setting_flag(PDO $pdo, string $key, bool $default): bool
{
    $q = $pdo->prepare('SELECT v FROM settings WHERE k=?');
    $q->execute([$key]);
    $v = $q->fetchColumn();
    return $v === false ? $default : $v === '1';
}

/**
 * پروفایل برای ثبت‌نام اردو کامل است؟ همان فیلدهای ستاره‌دار صفحهٔ «تکمیل پروفایل»:
 * نام، نام خانوادگی، کد ملی (۱۰ رقم)، تاریخ تولد، جنسیت، محله و اطلاعات تحصیلی فعلی (مدرسه و پایه).
 * (کد ملی‌های قدیمی بدون رقم کنترل هم پذیرفته می‌شوند تا کاربر در حلقهٔ تکمیل پروفایل گیر نکند.)
 */
function member_profile_ready(PDO $pdo, int $mid): bool
{
    $q = $pdo->prepare('SELECT first_name,last_name,national_id,birth_date,gender,neighborhood FROM member_profiles WHERE member_id=?');
    $q->execute([$mid]);
    $p = $q->fetch();
    if (!$p) {
        return false;
    }
    foreach (['first_name', 'last_name', 'neighborhood'] as $k) {
        if (trim((string)$p[$k]) === '') {
            return false;
        }
    }
    if (preg_match('/^\d{10}$/', (string)$p['national_id']) !== 1
        || preg_match('#^\d{4}/\d{1,2}/\d{1,2}$#', (string)$p['birth_date']) !== 1
        || !in_array((string)$p['gender'], ['male', 'female'], true)) {
        return false;
    }
    $e = $pdo->prepare('SELECT school,grade FROM member_education WHERE member_id=? AND is_current=1 AND deleted_at IS NULL ORDER BY id DESC LIMIT 1');
    $e->execute([$mid]);
    $edu = $e->fetch();
    return $edu && trim((string)$edu['school']) !== '' && trim((string)$edu['grade']) !== '';
}

/**
 * تنظیم دائمی حالت دمو در config.php (کلید 'demo_mode'): true = همیشه روشن، false = همیشه خاموش،
 * نبودن کلید = null (کلید تنظیم demo_mode در پنل مدیریت تعیین می‌کند؛ رفتار قدیمی).
 */
function demo_forced(): ?bool
{
    global $CFG;
    return isset($CFG['demo_mode']) && is_bool($CFG['demo_mode']) ? $CFG['demo_mode'] : null;
}

/** شماره‌های نمونه‌ی دمو (09000000xxx): هیچ‌وقت پیامک واقعی نمی‌گیرند */
function demo_mobile(string $m): bool
{
    return preg_match('/^09000000\d{3}$/', $m) === 1;
}

/** حالت دمو (نمایشی): اول config.php ('demo_mode')، وگرنه تنظیم demo_mode در پنل ← تنظیمات سایت. خطای دیتابیس = خاموش */
function demo_mode(): bool
{
    static $on = null;
    if ($on === null) {
        $f = demo_forced();
        if ($f !== null) {
            return $on = $f;
        }
        try {
            $on = db()->query("SELECT v FROM settings WHERE k='demo_mode'")->fetchColumn() === '1';
        } catch (Throwable $e) {
            $on = false;
        }
    }
    return $on;
}

/** پاسخ JSON استاندارد و پایان اجرا: {success, message, data} */
/** کش کوتاه مرورگر/CDN برای خواندنی‌های عمومیِ مستقل از کاربر (کاهش بار سرور و دیتابیس). فقط GET. */
function public_cache(int $ttl = 30): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        $GLOBALS['__public_ttl'] = $ttl; // هدر فقط در out() و فقط برای پاسخ موفق ارسال می‌شود (خطا/استثنا هرگز کش نشود)
    }
}

function out(bool $ok, string $msg = '', $data = null, int $code = 200): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($code);
    if (!headers_sent()) {
        if ($code >= 400 || !$ok) {
            header('Cache-Control: no-store'); // خطا هرگز کش نشود
        } elseif (!empty($GLOBALS['__public_ttl'])) {
            header('Cache-Control: public, max-age=' . (int)$GLOBALS['__public_ttl'] . ', stale-while-revalidate=120');
        }
    }
    echo json_encode(['success' => $ok, 'message' => $msg, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

/** بدنه‌ی JSON درخواست به‌صورت آرایه (در صورت نامعتبر بودن، آرایه‌ی خالی) */
function json_input(): array
{
    $d = json_decode((string)file_get_contents('php://input'), true);
    return is_array($d) ? $d : [];
}

/** ثبت یک رویداد در Activity Log (user_id = کاربر پنل جاری؛ member_id = پروفایلِ مربوط در صورت وجود) */
function log_act(string $action, string $detail = '', ?int $memberId = null): void
{
    db()->prepare('INSERT INTO logs(user_id,member_id,action,detail,ip) VALUES(?,?,?,?,?)')
        ->execute([$_SESSION['user']['id'] ?? null, $memberId, $action, mb_substr($detail, 0, 2000), $_SERVER['REMOTE_ADDR'] ?? '']);
}

/** رویداد مربوط به خودِ کاربر عمومی (بدون هویت کاربر پنل؛ هرگز گذرواژه یا مقدار حساس در detail نگذارید) */
function log_member(int $memberId, string $action, string $detail = ''): void
{
    db()->prepare('INSERT INTO logs(user_id,member_id,action,detail,ip) VALUES(NULL,?,?,?,?)')
        ->execute([$memberId, $action, mb_substr($detail, 0, 2000), $_SERVER['REMOTE_ADDR'] ?? '']);
}

/** آدرس‌های خطرناک (javascript:, data:, vbscript:) */
function is_unsafe_url(string $u): bool
{
    return (bool)preg_match('/^\s*(javascript|data|vbscript):/i', $u);
}

/** نامک (slug) معتبر: فقط حروف انگلیسی، عدد، خط‌تیره و زیرخط (سازگار با قوانین Rewrite در .htaccess) */
function is_valid_slug(string $s): bool
{
    return (bool)preg_match('/^[A-Za-z0-9][A-Za-z0-9_\-]{0,118}$/', $s);
}


/** اکنون به وقت ایران (UTC+03:30، بدون ساعت تابستانی) به‌صورت 'Y-m-d H:i:s' — مستقل از منطقهٔ زمانی سرور/دیتابیس */
function iran_now(int $offsetSeconds = 0): string
{
    return (new DateTime('@' . (time() + $offsetSeconds)))->setTimezone(new DateTimeZone('+03:30'))->format('Y-m-d H:i:s');
}

/** تاریخ میلادی ('YYYY-MM-DD[ HH:MM:SS]') ← رشته‌ی شمسی «1405/09/02[ 14:30]» (برای Export/چاپ؛ ورودی نامعتبر بدون تغییر برمی‌گردد) */
function jdate_str(?string $s, bool $time = false): string
{
    $s = (string)$s;
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2}))?/', $s, $m) || (int)$m[1] === 0) {
        return $s;
    }
    [$gy, $gm, $gd] = [(int)$m[1], (int)$m[2], (int)$m[3]];
    $gdm = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    if ($gy > 1600) {
        $jy = 979;
        $gy -= 1600;
    } else {
        $jy = 0;
        $gy -= 621;
    }
    $gy2 = $gm > 2 ? $gy + 1 : $gy;
    $days = 365 * $gy + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) - 80 + $gd + $gdm[$gm - 1];
    $jy += 33 * intdiv($days, 12053);
    $days %= 12053;
    $jy += 4 * intdiv($days, 1461);
    $days %= 1461;
    if ($days > 365) {
        $jy += intdiv($days - 1, 365);
        $days = ($days - 1) % 365;
    }
    if ($days < 186) {
        $jm = 1 + intdiv($days, 31);
        $jd = 1 + $days % 31;
    } else {
        $jm = 7 + intdiv($days - 186, 30);
        $jd = 1 + ($days - 186) % 30;
    }
    return sprintf('%04d/%02d/%02d', $jy, $jm, $jd) . ($time && isset($m[4]) ? " {$m[4]}:{$m[5]}" : '');
}
