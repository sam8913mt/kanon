<?php
declare(strict_types=1);
/**
 * demo_data.php — حالت دمو = فقط «داده‌ی نمونه» از همه‌ی بخش‌ها (هیچ قابلیتی قفل نمی‌شود).
 * روشن: ۷ اردو با فرم و ثبت‌نام و رسید، ۱۲ حساب نمونه (۱۰ پروفایل کامل با کتاب/دوره/افتخار/فعالیت/مسئولیت/اعلان/Timeline،
 *       ۲ پروفایل ناقص برای آزمایش «تکمیل پروفایل»)، آلبوم، خبر، نظر، هیئت (با پیام زمان‌دار)، کانال، تماس، صفحه و گزارش پیامک.
 * خاموش: فقط همین داده‌ها (و ثبت‌نام‌های آزمایشی روی اردوها/اعضای نمونه) حذف می‌شود؛ داده‌ی واقعی دست‌نخورده می‌ماند.
 * حساب‌های نمونه: موبایل 09000000001 تا 09000000012، گذرواژه Demo@12345 (شماره‌های ۶ و ۱۲ پروفایل ناقص دارند).
 *
 * ایدمپوتنت و غیرمخرب: هر ردیف نمونه با «کلید طبیعی» (slug، موبایل، عنوان…) ساخته می‌شود؛ اگر از قبل هست (چه نمونه، چه واقعی)
 * دست نمی‌خورد و تکرار نمی‌شود؛ فقط ردیف‌هایی که همین کد ساخته در تنظیم demo_data (JSON، نسخه‌ی v) ثبت و بعداً حذف می‌شوند.
 * روشن‌بودن دائمی: config.php ← 'demo_mode' => true؛ demo_data_ensure() در bootstrap فقط وقتی داده‌ی نمونه ناقص/قدیمی است اجرا می‌شود
 * (قفل GET_LOCK برای جلوگیری از اجرای هم‌زمان؛ بعد از خطا ۵ دقیقه تلاش مجدد نمی‌شود).
 */
const DEMO_VERSION = 3;
const DEMO_TABLES = ['sms_log', 'registrations', 'members', 'camps', 'albums', 'news', 'testimonials', 'heyats', 'contacts', 'channels', 'pages'];

function demo_data_ids(PDO $pdo): array
{
    $v = $pdo->query("SELECT v FROM settings WHERE k='demo_data'")->fetchColumn();
    $a = is_string($v) ? json_decode($v, true) : null;
    return is_array($a) ? $a : [];
}

function demo_nid(string $b9): string
{
    $s = 0;
    for ($i = 0; $i < 9; $i++) {
        $s += (int)$b9[$i] * (10 - $i);
    }
    $r = $s % 11;
    return $b9 . ($r < 2 ? $r : 11 - $r);
}

/** تصویر کوچک نمونه‌ی رسید در storage/private؛ مسیر نسبی یا null */
function demo_receipt_file(): ?string
{
    try {
        $rel = date('Y-m') . '/' . bin2hex(random_bytes(16)) . '.png';
        $dir = private_dir() . '/' . dirname($rel);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            return null;
        }
        if (function_exists('imagecreatetruecolor')) {
            $im = imagecreatetruecolor(320, 180);
            imagefill($im, 0, 0, imagecolorallocate($im, 255, 250, 242));
            imagestring($im, 5, 90, 80, 'DEMO RECEIPT', imagecolorallocate($im, 142, 64, 87));
            imagepng($im, $dir . '/' . basename($rel));
            imagedestroy($im);
        } else {
            file_put_contents($dir . '/' . basename($rel), base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
        }
        return is_file($dir . '/' . basename($rel)) ? $rel : null;
    } catch (Throwable $e) {
        return null;
    }
}

/** در صورت نیاز (دمو دائمی در config و داده‌ی نمونه ناقص/قدیمی) داده‌ی نمونه را می‌سازد؛ هرگز استثنا به بیرون نمی‌دهد */
function demo_data_ensure(): void
{
    static $done = false;
    if ($done || demo_forced() !== true) {
        return;
    }
    $done = true;
    $fail = __DIR__ . '/../storage/demo_seed.fail';
    try {
        $pdo  = db();
        $rows = $pdo->query("SELECT k,v FROM settings WHERE k IN ('demo_data','demo_mode')")->fetchAll(PDO::FETCH_KEY_PAIR);
        $d    = json_decode((string)($rows['demo_data'] ?? ''), true);
        if (is_array($d) && (int)($d['v'] ?? 0) >= DEMO_VERSION && ($rows['demo_mode'] ?? '') === '1') {
            return;
        }
        if (is_file($fail) && time() - (int)@filemtime($fail) < 300) {
            return;
        }
        demo_data_enable($pdo);
        $pdo->prepare('REPLACE INTO settings(k,v) VALUES(?,?)')->execute(['demo_mode', '1']);
        @unlink($fail);
    } catch (Throwable $e) {
        error_log('demo_data_ensure: ' . $e->getMessage());
        @file_put_contents($fail, (string)time());
    }
}

/** ساخت داده‌ی نمونه (ایدمپوتنت)؛ با قفل پایگاه‌داده تا دو درخواست هم‌زمان دوبار نسازند */
function demo_data_enable(PDO $pdo): void
{
    $lock = true;
    try {
        $lock = (int)$pdo->query("SELECT GET_LOCK('royesh_demo_seed', 0)")->fetchColumn() === 1;
    } catch (Throwable $e) {
        $lock = true;
    }
    if (!$lock) {
        return; // درخواست دیگری در حال ساخت است
    }
    try {
        demo_data_build($pdo);
    } finally {
        try {
            $pdo->query("SELECT RELEASE_LOCK('royesh_demo_seed')")->fetchColumn();
        } catch (Throwable $e) {
        }
    }
}

function demo_data_build(PDO $pdo): void
{
    sms_heyat_table($pdo); // DDL پیش از تراکنش
    // DDL پیش از تراکنش (ALTER تراکنش را خودکار commit می‌کند)
    try { $pdo->exec("ALTER TABLE sms_log MODIFY status ENUM('sent','failed','demo','draft') NOT NULL DEFAULT 'sent'"); } catch (Throwable $e) { error_log('demo sms_log enum: ' . $e->getMessage()); }
    $old = demo_data_ids($pdo);
    if ($old && (int)($old['v'] ?? 0) >= DEMO_VERSION) {
        return; // قبلاً کامل ساخته شده
    }
    // نسخه‌ی قدیمی‌تر: پاک نمی‌شود؛ شناسه‌های قبلی حفظ و فقط موارد جاافتاده اضافه می‌شود
    $ids = [];
    foreach (DEMO_TABLES as $t) {
        $ids[$t] = array_values(array_unique(array_map('intval', (array)($old[$t] ?? []))));
    }
    $ids['settings'] = is_array($old['settings'] ?? null) ? $old['settings'] : [];
    $ids['v'] = DEMO_VERSION;

    $d = fn(int $days): string => date('Y-m-d', strtotime(($days >= 0 ? '+' : '') . $days . ' days'));
    $now = date('Y-m-d H:i:s');
    $track = function (string $table, int $id) use (&$ids): void {
        if ($id > 0 && !in_array($id, $ids[$table], true)) {
            $ids[$table][] = $id;
        }
    };
    $isDemo = function (string $table, int $id) use (&$ids): bool {
        return $id > 0 && in_array($id, $ids[$table] ?? [], true);
    };
    $find = function (string $table, array $where) use ($pdo): int {
        $q = $pdo->prepare('SELECT id FROM ' . $table . ' WHERE ' . implode(' AND ', array_map(fn($k) => "`$k`=?", array_keys($where))) . ' LIMIT 1');
        $q->execute(array_values($where));
        return (int)$q->fetchColumn();
    };
    /** ردیف را فقط اگر با کلید طبیعی وجود ندارد می‌سازد و ثبت می‌کند؛ خروجی: [شناسه، تازه‌ساخته‌شد؟] */
    $once = function (string $table, array $key, array $row) use ($pdo, $find, $track): array {
        $id = $find($table, $key);
        if ($id > 0) {
            return [$id, false];
        }
        $row  = $key + $row;
        $cols = array_keys($row);
        $pdo->prepare('INSERT INTO ' . $table . '(`' . implode('`,`', $cols) . '`) VALUES(' . implode(',', array_fill(0, count($cols), '?')) . ')')->execute(array_values($row));
        $id = (int)$pdo->lastInsertId();
        $track($table, $id);
        return [$id, true];
    };
    $child = function (string $table, array $row) use ($pdo): void { // وابسته‌ها با حذف والد خودکار پاک می‌شوند؛ فقط برای والد تازه‌ساخته
        $cols = array_keys($row);
        $pdo->prepare('INSERT INTO ' . $table . '(`' . implode('`,`', $cols) . '`) VALUES(' . implode(',', array_fill(0, count($cols), '?')) . ')')->execute(array_values($row));
    };
    try {
        $pdo->beginTransaction();

        /* ── اردوها + فرم ثبت‌نام */
        $camps = [ // [slug, عنوان، خلاصه، وضعیت ثبت‌نام، وضعیت اردو، شروع، پایان (روز نسبت به امروز)، ظرفیت، هزینه، مکان]
            ['demo-camp-open', 'اردوی نمونه: تابستانی رویش', 'اردوی سه‌روزه‌ی نمونه با ثبت‌نام باز.', 'open', 'upcoming', 30, 45, 120, '۲٬۵۰۰٬۰۰۰ تومان', 'مشهد مقدس (نمونه)'],
            ['demo-camp-soon', 'اردوی نمونه: زمستانی', 'اردوی نمونه‌ی در دست برگزاری؛ ثبت‌نام به‌زودی.', 'soon', 'upcoming', 120, 124, 60, '۳٬۰۰۰٬۰۰۰ تومان', 'ییلاق نمونه، شاندیز'],
            ['demo-camp-done', 'اردوی نمونه: نوروزی (پایان‌یافته)', 'اردوی نمونه‌ی برگزارشده.', 'done', 'done', -90, -87, 80, '۲٬۰۰۰٬۰۰۰ تومان', 'مشهد مقدس (نمونه)'],
            ['demo-camp-running', 'اردوی نمونه: علمی-پژوهشی (در حال برگزاری)', 'اردوی نمونه‌ی در حال برگزاری با کارگاه‌های علمی.', 'done', 'running', -1, 2, 60, '۱٬۸۰۰٬۰۰۰ تومان', 'پردیس نمونه، مشهد'],
            ['demo-camp-full', 'اردوی نمونه: راهیان نور (ظرفیت تکمیل)', 'اردوی نمونه‌ای که ظرفیتش تکمیل شده است.', 'full', 'upcoming', 60, 64, 4, '۳٬۵۰۰٬۰۰۰ تومان', 'جنوب کشور (نمونه)'],
            ['demo-camp-day', 'اردوی نمونه: یک‌روزه‌ی فرهنگی', 'گردش فرهنگی یک‌روزه با ثبت‌نام باز.', 'open', 'upcoming', 14, 14, 40, 'رایگان', 'مشهد، موزه و کتابخانه‌ی نمونه'],
            ['demo-camp-cancelled', 'اردوی نمونه: لغوشده', 'اردوی نمونه‌ی لغوشده برای نمایش وضعیت لغو.', 'cancelled', 'cancelled', 40, 42, 50, '۲٬۰۰۰٬۰۰۰ تومان', 'مشهد مقدس (نمونه)'],
        ];
        $campId = [];
        $fieldIds = [];
        foreach ($camps as [$slug, $title, $short, $reg, $st, $from, $to, $cap, $cost, $loc]) {
            [$id, $new] = $once('camps', ['slug' => $slug], [
                'title' => $title, 'short_desc' => $short,
                'full_desc' => "این یک اردوی نمونه برای نمایش و آزمایش سایت است.\nمتن کامل، برنامه و امکانات را از پنل مدیریت ویرایش کنید.",
                'start_date' => $d($from), 'end_date' => $d($to), 'location' => $loc,
                'capacity' => $cap, 'cost' => $cost, 'conditions' => 'شرایط نمونه: دانش‌آموز پایه‌ی هفتم تا دوازدهم؛ ثبت‌نام فقط با پروفایل کامل',
                'schedule' => "روز اول: پذیرش و افتتاحیه\nروز دوم: برنامه‌های آموزشی و تفریحی\nروز سوم: اختتامیه", 'facilities' => 'اسکان، تغذیه، بیمه (نمونه)',
                'manager' => 'مدیر نمونه', 'phone' => '09000000000', 'deadline' => $d($from - 5),
                'camp_status' => $st, 'registration_status' => $reg, 'photo_required' => 0, 'published' => 1,
            ]);
            if ($id <= 0) {
                continue;
            }
            if ($new) {
                $pdo->prepare('INSERT IGNORE INTO camp_forms(camp_id,title,intro,enabled) VALUES(?,?,?,1)')->execute([$id, 'فرم ثبت‌نام ' . $title, 'اطلاعات را کامل وارد کنید (فرم نمونه).']);
                foreach ([['full_name', 'نام و نام خانوادگی', 'text', 1], ['national_id', 'کد ملی', 'national_id', 1], ['phone', 'شماره‌ی تماس', 'phone', 1], ['notes', 'توضیحات', 'textarea', 0]] as $i => [$n, $l, $tp, $rq]) {
                    $pdo->prepare('INSERT INTO form_fields(camp_id,name,label,type,required,enabled,sort_order) VALUES(?,?,?,?,?,1,?)')->execute([$id, $n, $l, $tp, $rq, $i + 1]);
                }
            }
            if ($isDemo('camps', $id)) {
                $campId[$slug] = $id;
                $fq = $pdo->prepare('SELECT id,name,label,type FROM form_fields WHERE camp_id=?');
                $fq->execute([$id]);
                foreach ($fq->fetchAll() as $fr) {
                    $fieldIds[$id][$fr['name']] = [(int)$fr['id'], (string)$fr['label'], (string)$fr['type']];
                }
            }
        }

        /* ── پروفایل‌ها (اعضا): [موبایل، نام، نام‌خانوادگی، ۹ رقم اول کد ملی (null = ناقص)، جنسیت، شهر، پایه، عضو برتر، محله] */
        $people = [
            ['09000000001', 'علی', 'رضایی', '100000001', 'male', 'مشهد', 'پایه‌ی دهم', 1, 'محله‌ی نمونه‌ی الف'],
            ['09000000002', 'محمد', 'کریمی', '100000002', 'male', 'مشهد', 'پایه‌ی یازدهم', 1, 'محله‌ی نمونه‌ی ب'],
            ['09000000003', 'زهرا', 'محمدی', '100000003', 'female', 'تهران', 'پایه‌ی نهم', 0, 'محله‌ی نمونه‌ی ج'],
            ['09000000004', 'فاطمه', 'احمدی', '100000004', 'female', 'مشهد', 'پایه‌ی دوازدهم', 0, 'محله‌ی نمونه‌ی الف'],
            ['09000000005', 'حسین', 'موسوی', '100000005', 'male', 'قم', 'پایه‌ی هشتم', 0, 'محله‌ی نمونه‌ی د'],
            ['09000000006', 'مریم', 'صادقی', null, 'female', 'مشهد', 'پایه‌ی هفتم', 0, 'محله‌ی نمونه‌ی ب'], // پروفایل ناقص (بدون کد ملی)
            ['09000000007', 'امیرعلی', 'نوروزی', '100000007', 'male', 'مشهد', 'پایه‌ی نهم', 1, 'محله‌ی نمونه‌ی ج'],
            ['09000000008', 'سارا', 'حسینی', '100000008', 'female', 'مشهد', 'پایه‌ی دهم', 1, 'محله‌ی نمونه‌ی الف'],
            ['09000000009', 'یاسین', 'جعفری', '100000009', 'male', 'نیشابور', 'پایه‌ی یازدهم', 0, 'محله‌ی نمونه‌ی ه'],
            ['09000000010', 'ریحانه', 'کاظمی', '100000010', 'female', 'مشهد', 'پایه‌ی هشتم', 0, 'محله‌ی نمونه‌ی ب'],
            ['09000000011', 'مهدی', 'اکبری', '100000011', 'male', 'سبزوار', 'پایه‌ی دوازدهم', 0, 'محله‌ی نمونه‌ی د'],
            ['09000000012', 'نرگس', 'طاهری', null, 'female', 'مشهد', 'پایه‌ی نهم', 0, 'محله‌ی نمونه‌ی ج'], // پروفایل ناقص (بدون کد ملی)
        ];
        $hash = null;
        $mid = [];
        foreach ($people as $i => [$mob, $fn, $ln, $b9, $g, $city, $grade, $top, $hood]) {
            if (!$find('members', ['mobile' => $mob])) {
                $hash ??= password_hash('Demo@12345', PASSWORD_DEFAULT);
            }
            [$id, $new] = $once('members', ['mobile' => $mob], ['password_hash' => (string)$hash, 'password_changed_at' => $now, 'last_login_at' => $now, 'last_activity_at' => $now]);
            if ($id <= 0) {
                continue;
            }
            if (!$new) {
                if ($isDemo('members', $id)) {
                    $mid[$i] = $id; // نمونه‌ی ساخته‌شده در اجرای قبلی
                }
                continue; // شماره‌ی واقعی (غیرنمونه) دست‌نخورده می‌ماند
            }
            $mid[$i] = $id;
            $pdo->prepare('INSERT INTO member_profiles(member_id,first_name,last_name,father_name,national_id,birth_date,gender,email,emergency_phone,address,neighborhood,city,bio,member_rank,interests,is_top,top_order) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$id, $fn, $ln, 'نمونه', $b9 ? demo_nid($b9) : null, '13' . (86 + $i % 5) . '/' . str_pad((string)($i % 12 + 1), 2, '0', STR_PAD_LEFT) . '/' . str_pad((string)($i + 10), 2, '0', STR_PAD_LEFT), $g,
                    'demo' . ($i + 1) . '@example.com', '09000000000', 'نشانی آزمایشی؛ خیابان نمونه، پلاک ' . ($i + 1), $hood, $city, 'پروفایل نمونه برای نمایش بخش‌های سایت.',
                    $top ? 'عضو برتر' : null, ['مطالعه، ورزش، برنامه‌نویسی', 'رباتیک، نجوم، کوه‌نوردی', 'شعر، خوشنویسی، فوتبال', 'ریاضی، شطرنج، دوچرخه‌سواری'][$i % 4], $top, $top ? $i + 1 : 0]);
            $child('member_education', ['member_id' => $id, 'school' => 'دبیرستان نمونه', 'grade' => $grade, 'field_of_study' => $i % 2 ? 'علوم تجربی' : 'ریاضی فیزیک', 'academic_year' => '1404-1405', 'is_current' => 1]);
            $child('member_timeline', ['member_id' => $id, 'event_type' => 'membership', 'title' => 'عضویت در کانون', 'occurred_at' => date('Y-m-d H:i:s', strtotime('-' . (40 + $i * 3) . ' days'))]);
            $child('member_notifications', ['member_id' => $id, 'type' => 'welcome', 'title' => 'به کانون رویش خوش آمدید', 'body' => 'این یک اعلان نمونه است.', 'link' => '/profile']);
            if ($b9) { // پروفایل‌های کامل: بخش‌های دیگر
                $child('member_books', ['member_id' => $id, 'title' => 'کتاب نمونه ' . ($i + 1), 'author' => 'نویسنده‌ی نمونه', 'read_date' => $d(-20 - $i), 'note' => 'یادداشت نمونه']);
                $child('member_books', ['member_id' => $id, 'title' => 'کتاب نمونه ' . ($i + 21), 'author' => 'نویسنده‌ی نمونه‌ی دوم', 'read_date' => $d(-60 - $i), 'note' => 'یادداشت نمونه']);
                $child('member_courses', ['member_id' => $id, 'title' => 'دوره‌ی نمونه‌ی مهارت‌های زندگی', 'organizer' => 'کانون رویش', 'course_date' => $d(-50), 'status' => 'completed', 'result' => 'قبول']);
                $child('member_achievements', ['member_id' => $id, 'title' => 'رتبه‌ی نمونه در مسابقه‌ی علمی', 'kind' => 'other', 'achieved_at' => $d(-70), 'description' => 'افتخار نمونه', 'status' => 'approved', 'submitted_by' => 'admin']);
                $child('member_activities', ['member_id' => $id, 'kind' => 'other', 'title' => 'فعالیت فرهنگی نمونه', 'activity_date' => $d(-15), 'description' => 'شرکت در برنامه‌ی نمونه', 'status' => 'done']);
                $child('member_responsibilities', ['member_id' => $id, 'body' => $i % 2 ? 'heyat' : 'kanoon', 'title' => $i % 2 ? 'خادم نمونه‌ی هیئت' : 'عضو کمیته‌ی نمونه', 'unit' => 'واحد نمونه', 'start_date' => $d(-100), 'status' => 'active']);
            }
        }

        /* ── ثبت‌نام‌ها، پاسخ‌ها و رسیدها (فقط برای اردوها و اعضای نمونه؛ هر عضو در هر اردو حداکثر یک‌بار) */
        $regPlan = [ // [شماره‌ی عضو، اردو، وضعیت، حضور، رسید]
            [0, 'demo-camp-open', 'approved', 'unknown', 'approved'],
            [1, 'demo-camp-open', 'reviewed', 'unknown', 'pending'],
            [2, 'demo-camp-open', 'new', 'unknown', null],
            [3, 'demo-camp-open', 'rejected', 'unknown', null],
            [6, 'demo-camp-open', 'new', 'unknown', null],
            [7, 'demo-camp-open', 'approved', 'unknown', 'approved'],
            [8, 'demo-camp-open', 'new', 'unknown', null],
            [0, 'demo-camp-done', 'approved', 'attended', 'approved'],
            [1, 'demo-camp-done', 'approved', 'attended', 'approved'],
            [4, 'demo-camp-done', 'approved', 'absent', 'rejected'],
            [2, 'demo-camp-done', 'cancelled', 'unknown', null], // رزرو لغوشده (وضعیت cancelled)
            [7, 'demo-camp-done', 'approved', 'attended', 'approved'],
            [9, 'demo-camp-done', 'approved', 'attended', 'approved'],
            [8, 'demo-camp-running', 'approved', 'attended', 'approved'],
            [9, 'demo-camp-running', 'approved', 'unknown', 'approved'],
            [10, 'demo-camp-running', 'reviewed', 'unknown', 'pending'],
            [0, 'demo-camp-full', 'approved', 'unknown', 'approved'],
            [1, 'demo-camp-full', 'approved', 'unknown', 'approved'],
            [7, 'demo-camp-full', 'approved', 'unknown', 'approved'],
            [8, 'demo-camp-full', 'reviewed', 'unknown', 'pending'],
            [3, 'demo-camp-full', 'rejected', 'unknown', null],
            [3, 'demo-camp-day', 'new', 'unknown', null],
            [4, 'demo-camp-day', 'approved', 'unknown', null],
        ];
        foreach ($regPlan as $n => [$mi, $slug, $status, $att, $rcpt]) {
            if (!isset($mid[$mi], $campId[$slug], $people[$mi][3])) {
                continue;
            }
            $cid = $campId[$slug];
            $code = strtoupper(substr(bin2hex(random_bytes(8)), 0, 12));
            $nidv = demo_nid($people[$mi][3]);
            [$rid, $new] = $once('registrations', ['camp_id' => $cid, 'member_id' => $mid[$mi]], ['national_id' => $nidv, 'status' => $status, 'attendance' => $att, 'tracking_code' => $code, 'ip' => '127.0.0.1',
                'reviewed_at' => $status === 'new' ? null : $now, 'review_note' => $status === 'rejected' ? 'ظرفیت پایه تکمیل شده است (نمونه)' : null, 'note_visible' => $status === 'rejected' ? 1 : 0]);
            if (!$new || $rid <= 0) {
                continue;
            }
            foreach (['full_name' => trim($people[$mi][1] . ' ' . $people[$mi][2]), 'national_id' => $nidv, 'phone' => $people[$mi][0], 'notes' => $n % 2 ? 'پاسخ نمونه' : ''] as $fname => $ans) {
                if (isset($fieldIds[$cid][$fname])) {
                    [$fid, $fl, $ft] = $fieldIds[$cid][$fname];
                    $child('registration_answers', ['registration_id' => $rid, 'field_id' => $fid ?: null, 'field_label' => $fl, 'field_name' => $fname, 'field_type' => $ft, 'answer' => $ans]);
                }
            }
            if ($rcpt && ($file = demo_receipt_file())) {
                $child('payment_receipts', ['registration_id' => $rid, 'file' => $file, 'status' => $rcpt, 'admin_note' => $rcpt === 'rejected' ? 'رسید خوانا نیست (نمونه)' : null, 'approved_at' => $rcpt === 'approved' ? $now : null, 'ip' => '127.0.0.1']);
            }
            $child('member_timeline', ['member_id' => $mid[$mi], 'event_type' => 'registration', 'title' => 'ثبت‌نام در اردوی نمونه', 'ref_type' => 'registration', 'ref_id' => $rid, 'occurred_at' => date('Y-m-d H:i:s', strtotime('-' . (10 + $n) . ' days'))]);
        }

        /* ── محتوا */
        foreach ([['demo-album-1', 'آلبوم نمونه: اردوی تابستان', -60], ['demo-album-2', 'آلبوم نمونه: مراسم افتتاحیه', -30], ['demo-album-3', 'آلبوم نمونه: اردوی نوروزی', -90], ['demo-album-4', 'آلبوم نمونه: دورهمی مربیان', -15]] as [$slug, $title, $ago]) {
            $once('albums', ['slug' => $slug], ['title' => $title, 'description' => 'آلبوم نمونه؛ تصاویر را از پنل اضافه کنید.', 'album_date' => $d($ago), 'published' => 1]);
        }
        $newsBody = "متن کامل خبر نمونه.\nاین متن را از پنل مدیریت ویرایش یا حذف کنید.";
        foreach ([
            ['demo-news-1', 'خبر نمونه: آغاز ثبت‌نام اردوها', 'خلاصه‌ی خبر نمونه برای نمایش در سایت.', $newsBody],
            ['demo-news-2', 'خبر نمونه: گزارش برگزاری اردو', 'خلاصه‌ی خبر نمونه برای نمایش در سایت.', $newsBody],
            ['demo-news-3', 'خبر نمونه: معرفی مربیان', 'خلاصه‌ی خبر نمونه برای نمایش در سایت.', $newsBody],
            ['demo-news-4', 'خبر نمونه: ثبت‌نام اردو فقط با پروفایل کامل', 'برای ثبت‌نام در اردوها ابتدا وارد حساب شوید و پروفایل را کامل کنید.', "ثبت‌نام در اردوها فقط برای کاربران واردشده با پروفایل کامل ممکن است.\nاگر هنوز حساب ندارید، ابتدا ثبت‌نام کنید؛ سپس نام، کد ملی، تاریخ تولد، اطلاعات تحصیلی و محله را کامل کنید و به ثبت‌نام اردو برگردید.\n(متن نمونه)"],
            ['demo-news-5', 'خبر نمونه: برگزاری کارگاه مهارت‌های مطالعه', 'کارگاه نمونه‌ی مهارت‌های مطالعه برای دانش‌آموزان.', "کارگاه نمونه‌ی مهارت‌های مطالعه با حضور مدرس نمونه برگزار می‌شود.\nسرفصل‌ها: مدیریت زمان، یادداشت‌برداری و مرور فعال.\n(متن نمونه)"],
            ['demo-news-6', 'خبر نمونه: تقدیر از دانش‌آموزان برگزیده', 'مراسم نمونه‌ی تقدیر از برگزیدگان علمی و فرهنگی.', "در این مراسم نمونه از دانش‌آموزان برگزیده‌ی علمی و فرهنگی تقدیر شد.\n(متن نمونه)"],
            ['demo-news-7', 'خبر نمونه: اعلام برنامه‌ی اردوی زمستانی', 'برنامه‌ی نمونه‌ی اردوی زمستانی اعلام شد.', "برنامه‌ی اردوی زمستانی شامل کارگاه‌های علمی، ورزش و برنامه‌های فرهنگی است.\nزمان ثبت‌نام از همین سایت اعلام می‌شود.\n(متن نمونه)"],
        ] as [$slug, $title, $sum, $body]) {
            $once('news', ['slug' => $slug], ['title' => $title, 'summary' => $sum, 'content' => $body, 'author' => 'تحریریه‌ی نمونه', 'published' => 1]);
        }
        foreach ([
            ['علی ر.', 'والد دانش‌آموز', 'اردو بسیار منظم و مفید بود. ممنون از تلاش دوستان.'],
            ['محمد ک.', 'شرکت‌کننده', 'برنامه‌ها جذاب بود و خیلی چیز یاد گرفتم.'],
            ['زهرا م.', 'والد دانش‌آموز', 'برخورد مربیان عالی بود؛ حتماً سال بعد هم شرکت می‌کنیم.'],
            ['سارا ح.', 'شرکت‌کننده', 'کارگاه‌های علمی اردو خیلی کاربردی بود و دوستان جدیدی پیدا کردم.'],
            ['یاسین ج.', 'شرکت‌کننده', 'ثبت‌نام آسان بود و پیگیری وضعیت از داخل پروفایل خیلی راحت بود.'],
            ['خانواده‌ی نمونه', 'والد دانش‌آموز', 'نظم، ایمنی و محتوای برنامه‌ها عالی بود؛ ممنون از همه‌ی عزیزان.'],
        ] as $i => [$n, $r, $b]) {
            $once('testimonials', ['name' => $n, 'body' => $b], ['role' => $r, 'rating' => $i % 3 === 1 ? 4 : 5, 'approved' => 1, 'enabled' => 1, 'sort_order' => $i + 1]);
        }
        // هیئت‌ها: اولی با پیام زمان‌دار اختصاصی، دومی بدون پیام (متن پیش‌فرض بخش پیامک‌ها)
        [$hy1, $n1] = $once('heyats', ['title' => 'هیئت نمونه: شب جمعه'], ['caption' => 'برنامه‌ی نمونه‌ی هفتگی', 'event_date' => $d(3), 'event_time' => '20:30:00', 'occasion' => 'شب جمعه', 'published' => 1,
            'sms_text' => 'یادآوری: امشب هیئت «{title}» ساعت {time} برپاست. منتظر شما هستیم.', 'sms_at' => date('Y-m-d 10:00:00', strtotime('+3 days'))]);
        [$hy2, $n2] = $once('heyats', ['title' => 'هیئت نمونه: ولادت'], ['caption' => 'مراسم نمونه', 'event_date' => $d(20), 'event_time' => '20:30:00', 'occasion' => 'ولادت', 'published' => 1]);
        $once('heyats', ['title' => 'هیئت نمونه: شب‌های قدر'], ['caption' => 'مراسم نمونه‌ی احیا و دعا', 'event_date' => $d(45), 'event_time' => '22:00:00', 'occasion' => 'شب قدر', 'published' => 1]);
        $once('heyats', ['title' => 'هیئت نمونه: دهه‌ی فجر (برگزارشده)'], ['caption' => 'مراسم نمونه‌ی برگزارشده', 'event_date' => $d(-25), 'event_time' => '19:00:00', 'occasion' => 'مناسبتی', 'published' => 1]);
        // تنظیم پیامک هر هیئت × رویداد (نمونه) فقط برای هیئت‌های تازه‌ساخته: هیئت ۱ یادآوری روشن با متن، پیام زمان‌دار خاموش؛ هیئت ۲ یادآوری بدون متن = پیش‌نویس
        $hs = $pdo->prepare('INSERT INTO heyat_sms(heyat_id,event,enabled,text) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE enabled=VALUES(enabled), text=VALUES(text)');
        foreach ([[$hy1, $n1, 'heyat_reminder', 1, 'یادآوری: هیئت «{title}» فردا ساعت {time} برگزار می‌شود.'], [$hy1, $n1, 'heyat_timed', 0, null], [$hy2, $n2, 'heyat_reminder', 1, ''], [$hy2, $n2, 'heyat_timed', 0, ''], [$hy2, $n2, 'heyat_manual', 1, null]] as $hr) {
            if ($hr[0] && $hr[1]) {
                $hs->execute([$hr[0], $hr[2], $hr[3], $hr[4]]);
            }
        }
        $once('channels', ['title' => 'کانال نمونه', 'url' => 'https://example.com/channel'], ['icon' => 'telegram', 'enabled' => 1, 'sort_order' => 90]);
        $once('channels', ['title' => 'کانال ایتای نمونه', 'url' => 'https://example.com/eitaa'], ['icon' => 'eitaa', 'enabled' => 1, 'sort_order' => 91]);
        $once('channels', ['title' => 'صفحه‌ی اینستاگرام نمونه', 'url' => 'https://example.com/instagram'], ['icon' => 'instagram', 'enabled' => 1, 'sort_order' => 92]);
        $once('contacts', ['label' => 'تلفن نمونه', 'value' => '051-00000000'], ['kind' => 'phone', 'enabled' => 1, 'sort_order' => 90]);
        $once('contacts', ['label' => 'تلفن همراه نمونه', 'value' => '09000000000'], ['kind' => 'mobile', 'enabled' => 1, 'sort_order' => 91]);
        $once('contacts', ['label' => 'ایمیل نمونه', 'value' => 'info@example.com'], ['kind' => 'email', 'enabled' => 1, 'sort_order' => 92]);
        $once('contacts', ['label' => 'نشانی نمونه', 'value' => 'مشهد، خیابان نمونه، پلاک ۰ (نشانی آزمایشی)'], ['kind' => 'address', 'enabled' => 1, 'sort_order' => 93]);
        $once('pages', ['slug' => 'demo-page'], ['title' => 'صفحه‌ی نمونه', 'content' => 'این یک صفحه‌ی نمونه است. از «صفحات و متن‌ها» در پنل ویرایش می‌شود.', 'published' => 1]);
        $once('pages', ['slug' => 'demo-rules'], ['title' => 'قوانین اردوها (نمونه)', 'content' => "قوانین نمونه‌ی ثبت‌نام و شرکت در اردوها:\n۱. ثبت‌نام فقط با حساب کاربری و پروفایل کامل انجام می‌شود.\n۲. پرداخت هزینه و بارگذاری رسید پس از ثبت‌نام انجام می‌شود.\n۳. حضور به‌موقع و رعایت برنامه‌ی اردو الزامی است.\n(متن نمونه)", 'published' => 1]);
        $once('pages', ['slug' => 'demo-faq'], ['title' => 'پرسش‌های متداول (نمونه)', 'content' => "چگونه در اردو ثبت‌نام کنم؟\nابتدا حساب بسازید، پروفایل را کامل کنید و سپس از صفحه‌ی اردو ثبت‌نام کنید.\n\nوضعیت ثبت‌نام را از کجا ببینم؟\nاز بخش «ثبت‌نام‌های من» در پروفایل.\n(متن نمونه)", 'published' => 1]);

        // «فعالیت‌های کانون» صفحه‌ی اصلی: فقط اگر هنوز خالی است پر می‌شود (متن واقعی هرگز بازنویسی نمی‌شود)
        $cur = $pdo->prepare("SELECT v FROM settings WHERE k='activities'");
        $cur->execute();
        $curv = $cur->fetchColumn();
        if (($curv === false || trim((string)$curv) === '') && !isset($ids['settings']['activities'])) {
            $act = "اردوهای علمی و آموزشی|اردوهای نمونه‌ی چندروزه برای دانش‌آموزان مستعد\nکارگاه‌های مهارتی|کارگاه‌های نمونه‌ی مطالعه، پژوهش و مهارت‌های زندگی\nبرنامه‌های فرهنگی و هیئت|مراسم و برنامه‌های نمونه‌ی فرهنگی و معنوی\nمسیر رشد و پروفایل|ثبت سوابق، افتخارات و فعالیت‌ها در پروفایل شخصی (نمونه)";
            $pdo->prepare('REPLACE INTO settings(k,v) VALUES(?,?)')->execute(['activities', $act]);
            $ids['settings']['activities'] = md5($act);
        }

        /* ── گزارش پیامک نمونه */
        foreach ([['reg_approved', 0, 'demo'], ['pay_approved', 0, 'demo'], ['reg_created', 1, 'demo'], ['pay_reminder', 2, 'failed'], ['camp_reminder', 1, 'draft'], ['heyat_reminder', 5, 'failed'], ['reg_approved', 7, 'demo'], ['reg_created', 8, 'demo'], ['pay_reminder', 10, 'failed']] as [$cat, $mi, $stt]) {
            if (isset($mid[$mi])) {
                $once('sms_log', ['member_id' => $mid[$mi], 'category' => $cat, 'body' => 'پیامک نمونه برای نمایش گزارش (' . $cat . ')'], ['mobile' => $people[$mi][0], 'status' => $stt, 'error' => $stt === 'demo' ? 'شبیه‌سازی دمو — پیامک واقعی ارسال نشد' : ($stt === 'draft' ? 'پیش‌نویس: متن خالی است؛ ارسال نشد' : ($stt === 'failed' ? 'نمونه: شماره در دسترس نبود' : null))]);
            }
        }

        $pdo->prepare('REPLACE INTO settings(k,v) VALUES(?,?)')->execute(['demo_data', json_encode($ids)]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function demo_data_disable(PDO $pdo): void
{
    $ids = demo_data_ids($pdo);
    $clean = fn(string $t): array => array_values(array_filter(array_map('intval', (array)($ids[$t] ?? [])), fn($x) => $x > 0));
    try {
        $pdo->beginTransaction();
        $camps = $clean('camps');
        $members = $clean('members');
        $regs = $clean('registrations');
        // ثبت‌نام‌های اردوها/اعضای نمونه (شامل ثبت‌نام‌های آزمایشی تست‌کننده‌ها)
        $conds = [];
        $args = [];
        foreach ([['camp_id', $camps], ['member_id', $members], ['id', $regs]] as [$col, $list]) {
            if ($list) {
                $conds[] = "$col IN (" . implode(',', array_fill(0, count($list), '?')) . ')';
                $args = array_merge($args, $list);
            }
        }
        if ($conds) {
            $q = $pdo->prepare('SELECT id FROM registrations WHERE ' . implode(' OR ', $conds));
            $q->execute($args);
            $rids = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
            if ($rids) {
                $in = implode(',', array_fill(0, count($rids), '?'));
                $f = $pdo->prepare("SELECT file FROM payment_receipts WHERE registration_id IN ($in)");
                $f->execute($rids);
                foreach ($f->fetchAll(PDO::FETCH_COLUMN) as $file) {
                    delete_reg_file((string)$file);
                }
                $pdo->prepare("DELETE FROM registrations WHERE id IN ($in)")->execute($rids);
            }
        }
        foreach (['sms_log', 'members', 'camps', 'albums', 'news', 'testimonials', 'heyats', 'contacts', 'channels', 'pages'] as $t) {
            $list = $clean($t);
            if ($list) {
                $pdo->prepare("DELETE FROM $t WHERE id IN (" . implode(',', array_fill(0, count($list), '?')) . ')')->execute($list);
            }
        }
        foreach ((array)($ids['settings'] ?? []) as $sk => $sh) { // تنظیم‌هایی که دمو پر کرده؛ فقط اگر هنوز دست‌نخورده‌اند
            $cv = $pdo->prepare('SELECT v FROM settings WHERE k=?');
            $cv->execute([(string)$sk]);
            $val = $cv->fetchColumn();
            if ($val !== false && md5((string)$val) === (string)$sh) {
                $pdo->prepare('DELETE FROM settings WHERE k=?')->execute([(string)$sk]);
            }
        }
        $pdo->exec('DELETE FROM heyat_sms WHERE heyat_id NOT IN (SELECT id FROM heyats)'); // تنظیمات نمونهٔ هیئت‌های دمو
        $pdo->prepare("DELETE FROM settings WHERE k='demo_data'")->execute();
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
