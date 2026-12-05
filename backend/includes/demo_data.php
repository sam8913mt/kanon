<?php
declare(strict_types=1);
/**
 * demo_data.php — حالت دمو = فقط «داده‌ی نمونه» از همه‌ی بخش‌ها (هیچ قابلیتی قفل نمی‌شود).
 * روشن: اردوها با فرم و ثبت‌نام و رسید، پروفایل‌های کامل (کتاب، دوره، افتخار، فعالیت، مسئولیت، اعلان، Timeline)،
 *       آلبوم، خبر، نظر، هیئت (با پیام زمان‌دار)، کانال، تماس، صفحه و گزارش پیامک ساخته می‌شود.
 * خاموش: فقط همین داده‌ها (و ثبت‌نام‌های آزمایشی روی اردوهای نمونه) حذف می‌شود؛ داده‌ی واقعی دست‌نخورده می‌ماند.
 * حساب‌های نمونه: موبایل 09000000001 تا 09000000006، گذرواژه Demo@12345 (شماره‌ی ۶ پروفایل ناقص دارد).
 * شناسه‌ی ردیف‌های ساخته‌شده در تنظیم demo_data (JSON، نسخه‌ی v) نگهداری می‌شود.
 */
const DEMO_VERSION = 2;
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

function demo_data_enable(PDO $pdo): void
{
    sms_heyat_table($pdo); // DDL پیش از تراکنش
    // DDL پیش از تراکنش (ALTER تراکنش را خودکار commit می‌کند)
    try { $pdo->exec("ALTER TABLE sms_log MODIFY status ENUM('sent','failed','demo','draft') NOT NULL DEFAULT 'sent'"); } catch (Throwable $e) { error_log('demo sms_log enum: ' . $e->getMessage()); }
    $old = demo_data_ids($pdo);
    if ($old) {
        if ((int)($old['v'] ?? 1) >= DEMO_VERSION) {
            return; // قبلاً ساخته شده
        }
        demo_data_disable($pdo); // دیتاست قدیمی (نسخه‌ی ۱) پاک و کامل‌تر ساخته می‌شود
    }
    $ids = array_fill_keys(DEMO_TABLES, []);
    $ids['v'] = DEMO_VERSION;
    $d = fn(int $days): string => date('Y-m-d', strtotime(($days >= 0 ? '+' : '') . $days . ' days'));
    $ins = function (string $table, array $row) use ($pdo, &$ids): int {
        $cols = array_keys($row);
        $st = $pdo->prepare('INSERT IGNORE INTO ' . $table . '(`' . implode('`,`', $cols) . '`) VALUES(' . implode(',', array_fill(0, count($cols), '?')) . ')');
        $st->execute(array_values($row));
        $id = (int)$pdo->lastInsertId();
        if ($id > 0 && isset($ids[$table])) {
            $ids[$table][] = $id;
        }
        return $id;
    };
    $child = function (string $table, array $row) use ($pdo): void { // وابسته‌ها با حذف والد خودکار پاک می‌شوند
        $cols = array_keys($row);
        $pdo->prepare('INSERT INTO ' . $table . '(`' . implode('`,`', $cols) . '`) VALUES(' . implode(',', array_fill(0, count($cols), '?')) . ')')->execute(array_values($row));
    };
    try {
        $pdo->beginTransaction();

        /* ── اردوها + فرم ثبت‌نام */
        $camps = [
            ['demo-camp-open', 'اردوی نمونه: تابستانی رویش', 'اردوی سه‌روزه‌ی نمونه با ثبت‌نام باز.', 'open', 'upcoming', 30, 45, 120, '۲٬۵۰۰٬۰۰۰ تومان'],
            ['demo-camp-soon', 'اردوی نمونه: زمستانی', 'اردوی نمونه‌ی در دست برگزاری؛ ثبت‌نام به‌زودی.', 'soon', 'upcoming', 120, 124, 60, '۳٬۰۰۰٬۰۰۰ تومان'],
            ['demo-camp-done', 'اردوی نمونه: نوروزی (پایان‌یافته)', 'اردوی نمونه‌ی برگزارشده.', 'done', 'done', -90, -87, 80, '۲٬۰۰۰٬۰۰۰ تومان'],
        ];
        $campId = [];
        $fieldIds = [];
        foreach ($camps as [$slug, $title, $short, $reg, $st, $from, $to, $cap, $cost]) {
            $id = $ins('camps', [
                'slug' => $slug, 'title' => $title, 'short_desc' => $short,
                'full_desc' => "این یک اردوی نمونه برای نمایش و آزمایش سایت است.\nمتن کامل، برنامه و امکانات را از پنل مدیریت ویرایش کنید.",
                'start_date' => $d($from), 'end_date' => $d($to), 'location' => 'مشهد مقدس (نمونه)',
                'capacity' => $cap, 'cost' => $cost, 'conditions' => 'شرایط نمونه: دانش‌آموز پایه‌ی هفتم تا دوازدهم',
                'schedule' => "روز اول: پذیرش و افتتاحیه\nروز دوم: برنامه‌های آموزشی و تفریحی\nروز سوم: اختتامیه", 'facilities' => 'اسکان، تغذیه، بیمه (نمونه)',
                'manager' => 'مدیر نمونه', 'phone' => '09120000000', 'deadline' => $d($from - 5),
                'camp_status' => $st, 'registration_status' => $reg, 'photo_required' => 0, 'published' => 1,
            ]);
            if ($id <= 0) {
                continue;
            }
            $campId[$slug] = $id;
            $pdo->prepare('INSERT IGNORE INTO camp_forms(camp_id,title,intro,enabled) VALUES(?,?,?,1)')->execute([$id, 'فرم ثبت‌نام ' . $title, 'اطلاعات را کامل وارد کنید (فرم نمونه).']);
            foreach ([['full_name', 'نام و نام خانوادگی', 'text', 1], ['national_id', 'کد ملی', 'national_id', 1], ['phone', 'شماره‌ی تماس', 'phone', 1], ['notes', 'توضیحات', 'textarea', 0]] as $i => [$n, $l, $tp, $rq]) {
                $pdo->prepare('INSERT IGNORE INTO form_fields(camp_id,name,label,type,required,enabled,sort_order) VALUES(?,?,?,?,?,1,?)')->execute([$id, $n, $l, $tp, $rq, $i + 1]);
                $fieldIds[$id][$n] = [(int)$pdo->lastInsertId(), $l, $tp];
            }
        }

        /* ── پروفایل‌ها (اعضا) */
        $hash = password_hash('Demo@12345', PASSWORD_DEFAULT);
        $people = [
            ['09000000001', 'علی', 'رضایی', '100000001', 'male', 'مشهد', 'پایه‌ی دهم', 1],
            ['09000000002', 'محمد', 'کریمی', '100000002', 'male', 'مشهد', 'پایه‌ی یازدهم', 1],
            ['09000000003', 'زهرا', 'محمدی', '100000003', 'female', 'تهران', 'پایه‌ی نهم', 0],
            ['09000000004', 'فاطمه', 'احمدی', '100000004', 'female', 'مشهد', 'پایه‌ی دوازدهم', 0],
            ['09000000005', 'حسین', 'موسوی', '100000005', 'male', 'قم', 'پایه‌ی هشتم', 0],
            ['09000000006', 'مریم', 'صادقی', null, 'female', 'مشهد', 'پایه‌ی هفتم', 0], // پروفایل ناقص (بدون کد ملی)
        ];
        $mid = [];
        foreach ($people as $i => [$mob, $fn, $ln, $b9, $g, $city, $grade, $top]) {
            $ex = $pdo->prepare('SELECT id FROM members WHERE mobile=?');
            $ex->execute([$mob]);
            if ($ex->fetchColumn()) {
                continue; // شماره از قبل وجود دارد؛ دست نمی‌زنیم
            }
            $id = $ins('members', ['mobile' => $mob, 'password_hash' => $hash, 'password_changed_at' => date('Y-m-d H:i:s'), 'last_login_at' => date('Y-m-d H:i:s'), 'last_activity_at' => date('Y-m-d H:i:s')]);
            if ($id <= 0) {
                continue;
            }
            $mid[$i] = $id;
            $pdo->prepare('INSERT INTO member_profiles(member_id,first_name,last_name,father_name,national_id,birth_date,gender,city,neighborhood,bio,member_rank,interests,is_top,top_order) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$id, $fn, $ln, 'نمونه', $b9 ? demo_nid($b9) : null, '1388/05/' . str_pad((string)($i + 10), 2, '0', STR_PAD_LEFT), $g, $city, 'محله‌ی نمونه', 'پروفایل نمونه برای نمایش بخش‌های سایت.', $top ? 'عضو برتر' : null, 'مطالعه، ورزش، برنامه‌نویسی', $top, $top ? $i + 1 : 0]);
            $child('member_education', ['member_id' => $id, 'school' => 'دبیرستان نمونه', 'grade' => $grade, 'field_of_study' => 'ریاضی فیزیک', 'academic_year' => '1404-1405', 'is_current' => 1]);
            $child('member_timeline', ['member_id' => $id, 'event_type' => 'membership', 'title' => 'عضویت در کانون', 'occurred_at' => date('Y-m-d H:i:s', strtotime('-40 days'))]);
            $child('member_notifications', ['member_id' => $id, 'type' => 'welcome', 'title' => 'به کانون رویش خوش آمدید', 'body' => 'این یک اعلان نمونه است.', 'link' => '/profile']);
            if ($b9) { // پروفایل‌های کامل: بخش‌های دیگر
                $child('member_books', ['member_id' => $id, 'title' => 'کتاب نمونه ' . ($i + 1), 'author' => 'نویسنده‌ی نمونه', 'read_date' => $d(-20 - $i), 'note' => 'یادداشت نمونه']);
                $child('member_courses', ['member_id' => $id, 'title' => 'دوره‌ی نمونه‌ی مهارت‌های زندگی', 'organizer' => 'کانون رویش', 'course_date' => $d(-50), 'status' => 'completed', 'result' => 'قبول']);
                $child('member_achievements', ['member_id' => $id, 'title' => 'رتبه‌ی نمونه در مسابقه‌ی علمی', 'kind' => 'other', 'achieved_at' => $d(-70), 'description' => 'افتخار نمونه', 'status' => 'approved', 'submitted_by' => 'admin']);
                $child('member_activities', ['member_id' => $id, 'kind' => 'other', 'title' => 'فعالیت فرهنگی نمونه', 'activity_date' => $d(-15), 'description' => 'شرکت در برنامه‌ی نمونه', 'status' => 'done']);
                $child('member_responsibilities', ['member_id' => $id, 'body' => $i % 2 ? 'heyat' : 'kanoon', 'title' => $i % 2 ? 'خادم نمونه‌ی هیئت' : 'عضو کمیته‌ی نمونه', 'unit' => 'واحد نمونه', 'start_date' => $d(-100), 'status' => 'active']);
            }
        }

        /* ── ثبت‌نام‌ها، پاسخ‌ها و رسیدها */
        $regPlan = [ // [شماره‌ی عضو، اردو، وضعیت، حضور، رسید]
            [0, 'demo-camp-open', 'approved', 'unknown', 'approved'],
            [1, 'demo-camp-open', 'reviewed', 'unknown', 'pending'],
            [2, 'demo-camp-open', 'new', 'unknown', null],
            [3, 'demo-camp-open', 'rejected', 'unknown', null],
            [0, 'demo-camp-done', 'approved', 'attended', 'approved'],
            [1, 'demo-camp-done', 'approved', 'attended', 'approved'],
            [4, 'demo-camp-done', 'approved', 'absent', 'rejected'],
            [2, 'demo-camp-done', 'cancelled', 'unknown', null], // رزرو لغوشده (وضعیت cancelled)
        ];
        foreach ($regPlan as $n => [$mi, $slug, $status, $att, $rcpt]) {
            if (!isset($mid[$mi], $campId[$slug])) {
                continue;
            }
            $cid = $campId[$slug];
            $nid = $pdo->prepare('SELECT national_id FROM member_profiles WHERE member_id=?');
            $nid->execute([$mid[$mi]]);
            $code = strtoupper(substr(bin2hex(random_bytes(8)), 0, 12));
            $rid = $ins('registrations', ['camp_id' => $cid, 'member_id' => $mid[$mi], 'national_id' => $nid->fetchColumn() ?: null, 'status' => $status, 'attendance' => $att, 'tracking_code' => $code, 'ip' => '127.0.0.1',
                'reviewed_at' => $status === 'new' ? null : date('Y-m-d H:i:s'), 'review_note' => $status === 'rejected' ? 'ظرفیت پایه تکمیل شده است (نمونه)' : null, 'note_visible' => $status === 'rejected' ? 1 : 0]);
            if ($rid <= 0) {
                continue;
            }
            $pr = $pdo->prepare('SELECT first_name,last_name,national_id FROM member_profiles WHERE member_id=?');
            $pr->execute([$mid[$mi]]);
            $p = $pr->fetch();
            $mobile = $people[$mi][0];
            foreach (['full_name' => trim($p['first_name'] . ' ' . $p['last_name']), 'national_id' => (string)$p['national_id'], 'phone' => $mobile, 'notes' => $n % 2 ? 'پاسخ نمونه' : ''] as $fname => $ans) {
                if (isset($fieldIds[$cid][$fname])) {
                    [$fid, $fl, $ft] = $fieldIds[$cid][$fname];
                    $child('registration_answers', ['registration_id' => $rid, 'field_id' => $fid ?: null, 'field_label' => $fl, 'field_name' => $fname, 'field_type' => $ft, 'answer' => $ans]);
                }
            }
            if ($rcpt && ($file = demo_receipt_file())) {
                $child('payment_receipts', ['registration_id' => $rid, 'file' => $file, 'status' => $rcpt, 'admin_note' => $rcpt === 'rejected' ? 'رسید خوانا نیست (نمونه)' : null, 'approved_at' => $rcpt === 'approved' ? date('Y-m-d H:i:s') : null, 'ip' => '127.0.0.1']);
            }
            $child('member_timeline', ['member_id' => $mid[$mi], 'event_type' => 'registration', 'title' => 'ثبت‌نام در اردوی نمونه', 'ref_type' => 'registration', 'ref_id' => $rid, 'occurred_at' => date('Y-m-d H:i:s', strtotime('-' . (10 + $n) . ' days'))]);
        }

        /* ── محتوا */
        foreach ([['demo-album-1', 'آلبوم نمونه: اردوی تابستان', -60], ['demo-album-2', 'آلبوم نمونه: مراسم افتتاحیه', -30]] as [$slug, $title, $ago]) {
            $ins('albums', ['slug' => $slug, 'title' => $title, 'description' => 'آلبوم نمونه؛ تصاویر را از پنل اضافه کنید.', 'album_date' => $d($ago), 'published' => 1]);
        }
        foreach ([['demo-news-1', 'خبر نمونه: آغاز ثبت‌نام اردوها'], ['demo-news-2', 'خبر نمونه: گزارش برگزاری اردو'], ['demo-news-3', 'خبر نمونه: معرفی مربیان']] as [$slug, $title]) {
            $ins('news', ['slug' => $slug, 'title' => $title, 'summary' => 'خلاصه‌ی خبر نمونه برای نمایش در سایت.', 'content' => "متن کامل خبر نمونه.\nاین متن را از پنل مدیریت ویرایش یا حذف کنید.", 'author' => 'تحریریه‌ی نمونه', 'published' => 1]);
        }
        foreach ([['علی ر.', 'والد دانش‌آموز', 'اردو بسیار منظم و مفید بود. ممنون از تلاش دوستان.'], ['محمد ک.', 'شرکت‌کننده', 'برنامه‌ها جذاب بود و خیلی چیز یاد گرفتم.'], ['زهرا م.', 'والد دانش‌آموز', 'برخورد مربیان عالی بود؛ حتماً سال بعد هم شرکت می‌کنیم.']] as $i => [$n, $r, $b]) {
            $ins('testimonials', ['name' => $n, 'role' => $r, 'body' => $b, 'rating' => 5, 'approved' => 1, 'enabled' => 1, 'sort_order' => $i + 1]);
        }
        // هیئت‌ها: اولی با پیام زمان‌دار اختصاصی، دومی بدون پیام (متن پیش‌فرض بخش پیامک‌ها)
        $hy1 = $ins('heyats', ['title' => 'هیئت نمونه: شب جمعه', 'caption' => 'برنامه‌ی نمونه‌ی هفتگی', 'event_date' => $d(3), 'event_time' => '20:30:00', 'occasion' => 'شب جمعه', 'published' => 1,
            'sms_text' => 'یادآوری: امشب هیئت «{title}» ساعت {time} برپاست. منتظر شما هستیم.', 'sms_at' => date('Y-m-d 10:00:00', strtotime('+3 days'))]);
        $hy2 = $ins('heyats', ['title' => 'هیئت نمونه: ولادت', 'caption' => 'مراسم نمونه', 'event_date' => $d(20), 'event_time' => '20:30:00', 'occasion' => 'ولادت', 'published' => 1]);
        // تنظیم پیامک هر هیئت × رویداد (نمونه): هیئت ۱ یادآوری روشن با متن، پیام زمان‌دار خاموش؛ هیئت ۲ یادآوری بدون متن = پیش‌نویس
        $hs = $pdo->prepare('INSERT INTO heyat_sms(heyat_id,event,enabled,text) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE enabled=VALUES(enabled), text=VALUES(text)');
        foreach ([[$hy1, 'heyat_reminder', 1, 'یادآوری: هیئت «{title}» فردا ساعت {time} برگزار می‌شود.'], [$hy1, 'heyat_timed', 0, null], [$hy2, 'heyat_reminder', 1, ''], [$hy2, 'heyat_timed', 0, ''], [$hy2, 'heyat_manual', 1, null]] as $hr) {
            if ($hr[0]) { $hs->execute($hr); }
        }
        $ins('channels', ['title' => 'کانال نمونه', 'url' => 'https://example.com/channel', 'icon' => 'telegram', 'enabled' => 1, 'sort_order' => 90]);
        $ins('contacts', ['label' => 'تلفن نمونه', 'value' => '051-00000000', 'kind' => 'phone', 'enabled' => 1, 'sort_order' => 90]);
        $ins('pages', ['slug' => 'demo-page', 'title' => 'صفحه‌ی نمونه', 'content' => 'این یک صفحه‌ی نمونه است. از «صفحات و متن‌ها» در پنل ویرایش می‌شود.', 'published' => 1]);

        /* ── گزارش پیامک نمونه */
        foreach ([['reg_approved', 0, 'demo'], ['pay_approved', 0, 'demo'], ['reg_created', 1, 'demo'], ['pay_reminder', 2, 'failed'], ['camp_reminder', 1, 'draft'], ['heyat_reminder', 5, 'failed']] as [$cat, $mi, $stt]) {
            if (isset($mid[$mi])) {
                $ins('sms_log', ['member_id' => $mid[$mi], 'mobile' => $people[$mi][0], 'category' => $cat, 'body' => 'پیامک نمونه برای نمایش گزارش (' . $cat . ')', 'status' => $stt, 'error' => $stt === 'demo' ? 'شبیه‌سازی دمو — پیامک واقعی ارسال نشد' : ($stt === 'draft' ? 'پیش‌نویس: متن خالی است؛ ارسال نشد' : ($stt === 'failed' ? 'نمونه: شماره در دسترس نبود' : null))]);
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
