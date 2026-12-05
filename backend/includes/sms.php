<?php
/**
 * sms.php — سامانه‌ی پیامک (کاوه‌نگار): رویدادهای خودکار با کلید روشن/خاموش و متن قابل ویرایش، ارسال گروهی به پروفایل‌ها، گزارش ارسال.
 * کلید API فقط در جدول settings با نام secret_sms_apikey نگهداری می‌شود (هرگز به API عمومی نمی‌رود).
 *
 * هر رویداد دو تنظیم دارد: sms_on_{رویداد} (۱ = فعال) و sms_tpl_{رویداد} (متن؛ خالی = متن پیش‌فرض).
 * دو رویداد قدیمی با کلیدهای قبلی می‌مانند: otp (sms_otp_enabled / sms_otp_text) و heyat_reminder (sms_enabled / sms_heyat_text).
 * کلید اصلی sms_master: «۰» = هیچ پیامک خودکار یا دستی ارسال نمی‌شود (جز تست پنل و کد ورود).
 */
const SMS_KEYS = ['sms_master', 'sms_enabled', 'sms_otp_enabled', 'secret_sms_apikey', 'sms_sender', 'sms_heyat_text', 'sms_otp_text', 'sms_otp_ttl', 'sms_heyat_hour', 'sms_pay_remind_hours'];

const SMS_GROUPS = [
    'account'      => 'حساب کاربری و ورود',
    'registration' => 'ثبت‌نام اردو',
    'payment'      => 'پرداخت و رسید',
    'camp'         => 'اردو',
    'heyat'        => 'هیئت‌ها',
];

/** رویدادها: کلید => [دسته، عنوان، متن پیش‌فرض، متغیرهای قابل استفاده، خودکار با Cron؟] */
const SMS_EVENTS = [
    'otp'            => ['account', 'کد یکبار مصرف ورود', 'کد ورود شما به کانون نخبه‌پروری رویش: {code}', '{code}', false],
    'welcome'        => ['account', 'خوش‌آمدگویی پس از ساخت پروفایل', '{name} عزیز، پروفایل شما در کانون نخبه‌پروری رویش ساخته شد. خوش آمدید.', '{name} {first_name} {last_name}', false],
    'reg_created'    => ['registration', 'ثبت‌نام اردو ثبت شد', '{name} عزیز، ثبت‌نام شما در «{camp}» ثبت شد و پس از بررسی نتیجه اعلام می‌شود. کد پیگیری: {code}', '{name} {camp} {start} {end} {place} {code}', false],
    'reg_reviewed'   => ['registration', 'ثبت‌نام بررسی شد', '{name} عزیز، ثبت‌نام شما در «{camp}» بررسی شد؛ نتیجه‌ی نهایی به‌زودی اعلام می‌شود.', '{name} {camp} {start} {end} {place} {code}', false],
    'reg_approved'   => ['registration', 'رزرو/ثبت‌نام تأیید شد (اردوی شما تعیین شد)', '{name} عزیز، ثبت‌نام شما در «{camp}» تأیید شد و جای شما در اردو رزرو شد. زمان: {start} تا {end} — مکان: {place}', '{name} {camp} {start} {end} {place} {code}', false],
    'reg_rejected'   => ['registration', 'ثبت‌نام رد شد', '{name} عزیز، متأسفانه ثبت‌نام شما در «{camp}» تأیید نشد. برای اطلاعات بیشتر با کانون تماس بگیرید.', '{name} {camp} {code}', false],
    'reg_cancelled'  => ['registration', 'ثبت‌نام لغو شد', '{name} عزیز، ثبت‌نام شما در «{camp}» لغو شد.', '{name} {camp} {code}', false],
    'pay_received'   => ['payment', 'رسید پرداخت دریافت شد', '{name} عزیز، رسید پرداخت شما برای «{camp}» دریافت شد و در حال بررسی است.', '{name} {camp} {code}', false],
    'pay_approved'   => ['payment', 'رسید پرداخت تأیید شد', '{name} عزیز، پرداخت شما برای «{camp}» تأیید شد. سپاسگزاریم.', '{name} {camp} {code}', false],
    'pay_rejected'   => ['payment', 'رسید پرداخت رد شد', '{name} عزیز، رسید پرداخت «{camp}» تأیید نشد. {note} لطفاً رسید معتبر را دوباره بارگذاری کنید.', '{name} {camp} {note} {code}', false],
    'pay_reminder'   => ['payment', 'یادآوری پرداخت (ثبت‌نام بدون رسید)', '{name} عزیز، برای تکمیل ثبت‌نام «{camp}» رسید پرداخت را در پروفایل خود بارگذاری کنید.', '{name} {camp} {start} {code}', true],
    'camp_changed'   => ['camp', 'تغییر زمان یا مکان اردو', '{name} عزیز، اطلاعات اردوی «{camp}» تغییر کرد. زمان: {start} تا {end} — مکان: {place}', '{name} {camp} {start} {end} {place}', false],
    'camp_cancelled' => ['camp', 'لغو اردو', '{name} عزیز، متأسفانه اردوی «{camp}» لغو شد.', '{name} {camp}', false],
    'camp_reminder'  => ['camp', 'یادآوری یک روز قبل از اردو', '{name} عزیز، اردوی «{camp}» فردا آغاز می‌شود. مکان: {place}', '{name} {camp} {start} {end} {place}', true],
    'camp_thanks'    => ['camp', 'تشکر پس از پایان اردو', '{name} عزیز، از حضور شما در «{camp}» سپاسگزاریم. منتظر دیدار دوباره‌ی شما هستیم.', '{name} {camp}', true],
    'heyat_reminder' => ['heyat', 'یادآوری یک روز قبل از هیئت (پیش‌فرض)', 'یادآوری: هیئت «{title}» {occasion} فردا ساعت {time} برگزار می‌شود.', '{title} {occasion} {time} {date}', true],
    'heyat_timed'    => ['heyat', 'پیام زمان‌دار هیئت (در زمانی که برای هر هیئت تعیین می‌کنید)', 'هیئت «{title}» — {occasion}. ساعت {time}', '{title} {occasion} {time} {date}', true],
];

/** [کلید فعال‌سازی، کلید متن] هر رویداد */
function sms_keys_for(string $e): array
{
    return match ($e) {
        'otp'            => ['sms_otp_enabled', 'sms_otp_text'],
        'heyat_reminder' => ['sms_enabled', 'sms_heyat_text'],
        default          => ["sms_on_$e", "sms_tpl_$e"],
    };
}

function sms_all_keys(): array
{
    $k = SMS_KEYS;
    foreach (array_keys(SMS_EVENTS) as $e) {
        foreach (sms_keys_for($e) as $x) {
            $k[] = $x;
        }
    }
    return array_values(array_unique($k));
}

function sms_settings(PDO $pdo): array
{
    $keys = sms_all_keys();
    $q = $pdo->prepare('SELECT k,v FROM settings WHERE k IN (' . implode(',', array_fill(0, count($keys), '?')) . ')');
    $q->execute($keys);
    return $q->fetchAll(PDO::FETCH_KEY_PAIR) + array_fill_keys($keys, '');
}

/** کلید API وارد شده است؟ */
function sms_ready(array $s): bool
{
    return trim((string)$s['secret_sms_apikey']) !== '' || demo_mode();
}

/** طول متن و تعداد بخش‌های احتمالی (فارسی/یونیکد: ۷۰ نویسه برای یک بخش، ۶۷ برای هر بخش در پیام چندبخشی) */
function sms_parts(string $t): array
{
    $n = mb_strlen($t);
    return ['chars' => $n, 'parts' => $n === 0 ? 0 : ($n <= 70 ? 1 : (int)ceil($n / 67))];
}

/** کلید اصلی روشن است؟ (ذخیره‌نشده = روشن) */
function sms_master_on(array $s): bool
{
    return (string)($s['sms_master'] ?? '') !== '0';
}

/** این رویداد الان ارسال می‌شود؟ (کلید اصلی + کلید API + تیک همان رویداد) */
function sms_event_on(array $s, string $e): bool
{
    return isset(SMS_EVENTS[$e]) && sms_master_on($s) && sms_ready($s) && (string)($s[sms_keys_for($e)[0]] ?? '') === '1';
}

/** متن ذخیره‌شده‌ی رویداد؛ خالی = پیش‌نویس (ارسال نمی‌شود و با متن پیش‌فرض جایگزین نمی‌شود) */
function sms_template(array $s, string $e): string
{
    $t = trim((string)($s[sms_keys_for($e)[1]] ?? ''));
    return $t;
}

function sms_render(string $tpl, array $vars): string
{
    $map = [];
    foreach ($vars as $k => $v) {
        $map['{' . $k . '}'] = (string)$v;
    }
    return trim(preg_replace('/[ \t]{2,}/u', ' ', strtr($tpl, $map)));
}

function sms_has_personal(string $tpl): bool
{
    return preg_match('/\{(name|first_name|last_name)\}/', $tpl) === 1;
}

/** ورود با کد یکبار مصرف: هم تیک فعال و هم کلید API لازم است؛ در غیر این صورت ورود مثل قبل است */
function sms_otp_enabled(PDO $pdo): bool
{
    $s = sms_settings($pdo);
    return $s['sms_otp_enabled'] === '1' && trim((string)$s['secret_sms_apikey']) !== ''; // در دمو کد واقعی نمی‌رسد؛ پس ورود با کد فعال نمی‌شود
}

function sms_otp_hash(array $s, string $mobile, string $code): string
{
    return hash_hmac('sha256', $mobile . ':' . $code, (string)$s['secret_sms_apikey']);
}

/** ارسال با کاوه‌نگار. true = پذیرفته شد؛ در غیر این صورت $err پر می‌شود */
function sms_send(array $s, array $to, string $text, ?string &$err = null, int $timeout = 20): bool
{
    $to = array_values(array_filter($to, fn($m) => !demo_mobile((string)$m))); // شماره‌های نمونه‌ی دمو هرگز پیامک واقعی نمی‌گیرند
    if (!$to) {
        return true;
    }
    if (trim((string)$s['secret_sms_apikey']) === '' && demo_mode()) {
        return true; // حالت دمو: شبیه‌سازی؛ پیامک واقعی ارسال نمی‌شود
    }
    if (!sms_ready($s)) {
        $err = 'کلید API تنظیم نشده است';
        return false;
    }
    $url = 'https://api.kavenegar.com/v1/' . rawurlencode(trim((string)$s['secret_sms_apikey'])) . '/sms/send.json';
    $f = ['receptor' => implode(',', $to), 'message' => $text];
    if (trim((string)$s['sms_sender']) !== '') {
        $f['sender'] = trim((string)$s['sms_sender']);
    }
    $r = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($f), CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => $timeout]);
        $r = curl_exec($ch);
        if ($r === false) {
            $err = 'عدم اتصال به سرویس پیامک';
        }
        curl_close($ch);
    } else {
        $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => 'Content-Type: application/x-www-form-urlencoded', 'content' => http_build_query($f), 'timeout' => $timeout]]);
        $r = @file_get_contents($url, false, $ctx);
    }
    $j = is_string($r) ? json_decode($r, true) : null;
    if ((int)($j['return']['status'] ?? 0) === 200) {
        return true;
    }
    $err = $err ?: (string)($j['return']['message'] ?? 'پاسخ نامعتبر از سرویس پیامک');
    error_log('sms_send: ' . $err);
    return false;
}

/* ───────────── گزارش و گیرندگان ───────────── */

function sms_log(PDO $pdo, ?int $mid, string $mobile, string $cat, string $body, bool $ok, ?string $err = null, ?string $rt = null, ?int $rid = null, ?string $st = null): void
{
    // وضعیت‌ها: sent | failed | demo (شبیه‌سازی دمو، ارسال واقعی نشده) | draft (متن خالی، ارسال نشده)
    if ($st === null) {
        $st = $ok ? 'sent' : 'failed';
        static $sim = null;
        if ($sim === null) {
            $sim = demo_mode() && trim((string)(sms_settings($pdo)['secret_sms_apikey'] ?? '')) === '';
        }
        if ($ok && $sim) {
            $st = 'demo';
            $err = 'شبیه‌سازی دمو — پیامک واقعی ارسال نشد';
        }
    }
    $args = [$mid, $mobile, $cat, mb_substr($body, 0, 600), $st, $err === null ? null : mb_substr($err, 0, 200), $rt, $rid];
    $sql = 'INSERT INTO sms_log(member_id,mobile,category,body,status,error,ref_type,ref_id) VALUES(?,?,?,?,?,?,?,?)';
    try {
        $pdo->prepare($sql)->execute($args);
    } catch (Throwable $e) {
        try { // مهاجرت خودکار enum قدیمی (sent/failed) برای وضعیت‌های جدید
            $pdo->exec("ALTER TABLE sms_log MODIFY status ENUM('sent','failed','demo','draft') NOT NULL DEFAULT 'sent'");
            $pdo->prepare($sql)->execute($args);
        } catch (Throwable $e2) {
            error_log('sms_log: ' . $e2->getMessage());
        }
    }
}

function sms_draft_logged(PDO $pdo, string $cat, string $rt, int $rid, ?int $mid): bool
{
    $q = $pdo->prepare("SELECT 1 FROM sms_log WHERE category=? AND ref_type=? AND ref_id=? AND member_id<=>? AND status='draft' LIMIT 1");
    $q->execute([$cat, $rt, $rid, $mid]);
    return (bool)$q->fetchColumn();
}

/** ثبت پیش‌نویس (بدون ارسال) — یک‌بار برای هر رویداد/مرجع/فرد؛ مسیر یکسان برای همه‌ی بخش‌ها */
function sms_log_draft(PDO $pdo, string $cat, ?string $rt, ?int $rid, ?int $mid = null, string $mobile = ''): void
{
    if ($rt && $rid !== null && sms_draft_logged($pdo, $cat, $rt, $rid, $mid)) {
        return;
    }
    sms_log($pdo, $mid, $mobile, $cat, '', false, 'پیش‌نویس: متن خالی است؛ ارسال نشد', $rt, $rid, 'draft');
}

/* ───────────── تنظیم هر هیئت × هر رویداد ───────────── */
const SMS_HEYAT_EVENTS = ['heyat_reminder' => 'یادآوری یک روز قبل', 'heyat_timed' => 'پیام زمان‌دار', 'heyat_manual' => 'ارسال فوری'];

function sms_heyat_table(PDO $pdo): void
{
    static $done = false; // جلوگیری از اجرای مکرر DDL (قبلاً به‌ازای هر هیئت × رویداد)
    if ($done) {
        return;
    }
    $done = true;
    $pdo->exec('CREATE TABLE IF NOT EXISTS heyat_sms (heyat_id INT NOT NULL, event VARCHAR(30) NOT NULL, enabled TINYINT(1) NOT NULL DEFAULT 1, text TEXT NULL, PRIMARY KEY (heyat_id, event)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}

/** [فعال؟، متن]. بدون ردیف = مثل قبل (متن هیئت sms_text، وگرنه متن عمومی رویداد). ردیف با text='' = پیش‌نویس. */
function sms_heyat_cfg(PDO $pdo, array $s, array $h, string $ev): array
{
    static $all = null; // همه‌ی ردیف‌ها یک‌بار در هر درخواست؛ کلید: «شناسه:رویداد»
    if ($all === null) {
        sms_heyat_table($pdo);
        $all = [];
        foreach ($pdo->query('SELECT heyat_id,event,enabled,text FROM heyat_sms') as $row) {
            $all[$row['heyat_id'] . ':' . $row['event']] = $row;
        }
    }
    $r = $all[(int)$h['id'] . ':' . $ev] ?? null;
    $legacy = trim((string)($h['sms_text'] ?? ''));
    $base = $legacy !== '' ? $legacy : sms_template($s, $ev === 'heyat_manual' ? 'heyat_reminder' : $ev);
    if (!$r) {
        return [true, $base];
    }
    return [(int)$r['enabled'] === 1, $r['text'] === null ? $base : trim((string)$r['text'])];
}

/** قبلاً برای همین مرجع/رویداد پیامک موفق ارسال شده؟ (جلوگیری از تکرار در Cron) */
function sms_sent_before(PDO $pdo, string $cat, string $rt, int $rid, ?int $mid = null): bool
{
    $q = $pdo->prepare("SELECT 1 FROM sms_log WHERE category=? AND ref_type=? AND ref_id=? AND status IN ('sent','demo')" . ($mid ? ' AND member_id=?' : '') . ' LIMIT 1');
    $q->execute($mid ? [$cat, $rt, $rid, $mid] : [$cat, $rt, $rid]);
    return (bool)$q->fetchColumn();
}

/** برای کارهای زمان‌دار: اگر قبلاً موفق ارسال شده یا ۳ بار ناموفق بوده، دیگر تلاش نشود (جلوگیری از تکرار بی‌پایان) */
function sms_should_send(PDO $pdo, string $cat, string $rt, int $rid, ?int $mid = null): bool
{
    $q = $pdo->prepare("SELECT SUM(status IN ('sent','demo')), SUM(status='failed') FROM sms_log WHERE category=? AND ref_type=? AND ref_id=?" . ($mid ? ' AND member_id=?' : ''));
    $q->execute($mid ? [$cat, $rt, $rid, $mid] : [$cat, $rt, $rid]);
    [$sent, $failed] = array_map('intval', $q->fetch(PDO::FETCH_NUM));
    return $sent === 0 && $failed < 3;
}

function sms_member_row(PDO $pdo, int $mid): ?array
{
    $q = $pdo->prepare('SELECT m.id,m.mobile,m.status,p.first_name,p.last_name FROM members m LEFT JOIN member_profiles p ON p.member_id=m.id WHERE m.id=? AND m.deleted_at IS NULL');
    $q->execute([$mid]);
    return $q->fetch() ?: null;
}

function sms_vars_member(array $r): array
{
    $f = trim((string)($r['first_name'] ?? ''));
    $l = trim((string)($r['last_name'] ?? ''));
    return ['name' => trim("$f $l") ?: 'کاربر گرامی', 'first_name' => $f, 'last_name' => $l, 'mobile' => (string)($r['mobile'] ?? '')];
}

/** متغیرهای یک اردو: camp، start، end، place (تاریخ‌ها شمسی) */
function sms_camp_vars(array $c): array
{
    return [
        'camp'  => (string)($c['title'] ?? ''),
        'start' => !empty($c['start_date']) ? jdate_str((string)$c['start_date']) : '',
        'end'   => !empty($c['end_date']) ? jdate_str((string)$c['end_date']) : '',
        'place' => (string)($c['location'] ?? ''),
    ];
}

/** پیامک یک رویداد خودکار برای یک عضو؛ هرگز استثنا نمی‌دهد و کار اصلی را مختل نمی‌کند */
function sms_notify(PDO $pdo, string $event, int $mid, array $vars = [], ?string $rt = null, ?int $rid = null): bool
{
    static $fails = 0; // اگر سرویس پیامک از کار افتاده، درخواست‌های گروهی (مثل تأیید چندتایی) معطل نشوند
    try {
        $s = sms_settings($pdo);
        if ($fails >= 2 || !sms_event_on($s, $event)) {
            return false;
        }
        $m = sms_member_row($pdo, $mid);
        if (!$m || $m['status'] !== 'active' || !preg_match('/^09\d{9}$/', (string)$m['mobile'])) {
            return false;
        }
        $tpl = sms_template($s, $event);
        if ($tpl === '') { // بدون متن: پیش‌نویس ثبت می‌شود، ارسال نمی‌شود (یک‌بار برای هر مرجع/فرد)
            sms_log_draft($pdo, $event, $rt, $rid, $mid, (string)$m['mobile']);
            return false;
        }
        $text = sms_render($tpl, $vars + sms_vars_member($m));
        $ok = sms_send($s, [$m['mobile']], $text, $err, 8);
        sms_log($pdo, $mid, (string)$m['mobile'], $event, $text, $ok, $ok ? null : (string)$err, $rt, $rid);
        if (!$ok) {
            $fails++;
        }
        return $ok;
    } catch (Throwable $e) {
        error_log('sms_notify: ' . $e->getMessage());
        return false;
    }
}

/** ارسال یک قالب به چند گیرنده؛ [موفق، ناموفق]. اگر متن {name} داشته باشد برای هر نفر جدا ارسال می‌شود */
function sms_send_members(PDO $pdo, array $rows, string $tpl, string $cat, array $vars = [], ?string $rt = null, ?int $rid = null): array
{
    if (trim($tpl) === '') { // متن خالی = پیش‌نویس؛ هیچ پیامکی ارسال نمی‌شود
        return [0, 0];
    }
    $s = sms_settings($pdo);
    $ok = 0;
    $fail = 0;
    @set_time_limit(300);
    if (sms_has_personal($tpl)) {
        foreach ($rows as $r) {
            $err = null;
            $text = sms_render($tpl, $vars + sms_vars_member($r));
            $good = sms_send($s, [$r['mobile']], $text, $err, 10);
            sms_log($pdo, isset($r['id']) ? (int)$r['id'] : null, (string)$r['mobile'], $cat, $text, $good, $good ? null : (string)$err, $rt, $rid);
            $good ? $ok++ : $fail++;
        }
        return [$ok, $fail];
    }
    $text = sms_render($tpl, $vars);
    foreach (array_chunk($rows, 100) as $chunk) {
        $err = null;
        $good = sms_send($s, array_column($chunk, 'mobile'), $text, $err, 20);
        foreach ($chunk as $r) {
            sms_log($pdo, isset($r['id']) ? (int)$r['id'] : null, (string)$r['mobile'], $cat, $text, $good, $good ? null : (string)$err, $rt, $rid);
        }
        $good ? $ok += count($chunk) : $fail += count($chunk);
    }
    return [$ok, $fail];
}

/** گیرندگان انتخاب‌شدهٔ یک هیئت (ستون sms_to به‌صورت JSON)؛ خالی/نامعتبر = همهٔ اعضای فعال */
function sms_heyat_audience(PDO $pdo, array $h): array
{
    $a = json_decode((string)($h['sms_to'] ?? ''), true);
    return sms_audience($pdo, is_array($a) ? $a : ['type' => 'all']);
}

/** اعتبارسنجی و نرمال‌سازی گیرندگان هیئت؛ خروجی: [JSON|null, پیام خطا|null] */
function sms_heyat_to_normalize(PDO $pdo, string $raw): array
{
    $raw = trim($raw);
    if ($raw === '') {
        return [null, null];
    }
    $a = json_decode($raw, true);
    $type = is_array($a) ? (string)($a['type'] ?? '') : '';
    if (!in_array($type, ['all', 'camp', 'incomplete', 'numbers'], true)) {
        return [null, 'گیرندگان پیامک نامعتبر است'];
    }
    if ($type === 'all') {
        return [null, null];
    }
    if ($type === 'incomplete') {
        return [json_encode(['type' => 'incomplete']), null];
    }
    if ($type === 'camp') {
        $cid = (int)($a['camp_id'] ?? 0);
        $q = $pdo->prepare('SELECT 1 FROM camps WHERE id=?');
        $q->execute([$cid]);
        if (!$q->fetchColumn()) {
            return [null, 'اردوی انتخاب‌شده برای گیرندگان پیامک وجود ندارد'];
        }
        $st = array_values(array_intersect((array)($a['statuses'] ?? ['approved']), ['new', 'reviewed', 'approved', 'rejected', 'cancelled'])) ?: ['approved'];
        return [json_encode(['type' => 'camp', 'camp_id' => $cid, 'statuses' => $st]), null];
    }
    $nums = sms_audience($pdo, ['type' => 'numbers', 'numbers' => (string)($a['numbers'] ?? '')]);
    if (!$nums) {
        return [null, 'حداقل یک شمارهٔ موبایل معتبر (مثل 09123456789) وارد کنید'];
    }
    return [json_encode(['type' => 'numbers', 'numbers' => implode("\n", array_column($nums, 'mobile'))]), null];
}

/**
 * گیرندگان یک ارسال: a.type = all | camp | incomplete | numbers
 * camp: a.camp_id و a.statuses (new/reviewed/approved/rejected/cancelled)؛ numbers: a.numbers (متن). خروجی: ردیف‌های [id، mobile، first_name، last_name]
 */
function sms_audience(PDO $pdo, array $a): array
{
    $type = (string)($a['type'] ?? 'all');
    if ($type === 'numbers') {
        $out = [];
        foreach (preg_split('/[\s,;،]+/u', strtr((string)($a['numbers'] ?? ''), ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9'])) as $n) {
            if (preg_match('/^09\d{9}$/', $n)) {
                $out[$n] = ['id' => null, 'mobile' => $n, 'first_name' => '', 'last_name' => ''];
            }
        }
        return array_slice(array_values($out), 0, 2000);
    }
    $sql = "SELECT m.id,m.mobile,p.first_name,p.last_name FROM members m LEFT JOIN member_profiles p ON p.member_id=m.id
            WHERE m.status='active' AND m.deleted_at IS NULL AND m.mobile REGEXP '^09[0-9]{9}$'";
    $args = [];
    if ($type === 'camp') {
        $st = array_values(array_intersect((array)($a['statuses'] ?? ['approved']), ['new', 'reviewed', 'approved', 'rejected', 'cancelled'])) ?: ['approved'];
        $sql .= ' AND m.id IN (SELECT member_id FROM registrations WHERE camp_id=? AND member_id IS NOT NULL AND status IN (' . implode(',', array_fill(0, count($st), '?')) . '))';
        $args = array_merge([(int)($a['camp_id'] ?? 0)], $st);
    } elseif ($type === 'incomplete') {
        $sql .= " AND (p.member_id IS NULL OR p.first_name='' OR p.last_name='' OR p.national_id IS NULL OR p.national_id='')";
    }
    $q = $pdo->prepare($sql . ' ORDER BY m.id LIMIT 5000');
    $q->execute($args);
    return $q->fetchAll();
}
