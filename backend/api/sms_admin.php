<?php
/**
 * sms_admin.php — مدیریت سامانه‌ی پیامک (فقط Admin)
 * GET  ?catalog=1                          → فهرست رویدادها (عنوان، دسته، متن پیش‌فرض، متغیرها، کلیدها)
 * GET  ?stats=1                            → آمار ۳۰ روز اخیر و آماده‌بودن سامانه
 * GET  ?log=1[&cat=&status=&page=]         → گزارش ارسال
 * POST {op:"test", mobile}                 → پیامک آزمایشی
 * POST {op:"preview", audience}            → تعداد و نمونه‌ی گیرندگان
 * POST {op:"send", audience, text}         → ارسال دستی به پروفایل‌ها (متن می‌تواند {name} داشته باشد)
 */
require __DIR__ . '/../includes/bootstrap.php';
require_role('sms');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['catalog'])) {
        $ev = [];
        foreach (SMS_EVENTS as $k => [$g, $title, $text, $vars, $cron]) {
            [$on, $tpl] = sms_keys_for($k);
            $ev[] = ['key' => $k, 'group' => $g, 'title' => $title, 'text' => $text, 'vars' => $vars, 'cron' => $cron, 'on_key' => $on, 'tpl_key' => $tpl];
        }
        out(true, '', ['events' => $ev, 'groups' => SMS_GROUPS]);
    }
    if (isset($_GET['stats'])) {
        $s = sms_settings($pdo);
        $c = $pdo->query("SELECT status, COUNT(*) n FROM sms_log WHERE created_at>NOW()-INTERVAL 30 DAY GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
        $today = (int)$pdo->query('SELECT COUNT(*) FROM sms_log WHERE created_at>=CURDATE()')->fetchColumn();
        $members = (int)$pdo->query("SELECT COUNT(*) FROM members WHERE status='active' AND deleted_at IS NULL")->fetchColumn();
        out(true, '', ['sent' => (int)($c['sent'] ?? 0), 'failed' => (int)($c['failed'] ?? 0), 'today' => $today, 'members' => $members, 'ready' => sms_ready($s), 'master' => sms_master_on($s)]);
    }
    if (isset($_GET['drafts'])) { // رویدادهای بدون متن = پیش‌نویس؛ ویرایش با op=save_draft
        $s = sms_settings($pdo);
        $d = [];
        foreach (SMS_EVENTS as $k => [$g, $title, $text, $vars]) {
            if (sms_template($s, $k) === '') {
                $d[] = ['key' => $k, 'title' => $title, 'default' => $text, 'vars' => $vars, 'on' => (string)($s[sms_keys_for($k)[0]] ?? '') === '1'];
            }
        }
        out(true, '', ['drafts' => $d]);
    }
    if (isset($_GET['heyats'])) { // تنظیم هر هیئت × رویداد
        $hs = $pdo->query('SELECT id,title,sms_text,sms_skip FROM heyats ORDER BY id DESC LIMIT 200')->fetchAll();
        $s = sms_settings($pdo);
        foreach ($hs as &$h) {
            $h['events'] = [];
            foreach (SMS_HEYAT_EVENTS as $ev => $t) {
                [$on, $tpl] = sms_heyat_cfg($pdo, $s, $h, $ev);
                $h['events'][] = ['key' => $ev, 'title' => $t, 'enabled' => $on, 'text' => $tpl];
            }
            unset($h['sms_text']);
        }
        out(true, '', ['heyats' => $hs]);
    }
    if (isset($_GET['log'])) {
        $where = ['1=1'];
        $args  = [];
        if (!empty($_GET['cat']) && preg_match('/^[a-z_]{1,40}$/', (string)$_GET['cat'])) {
            $where[] = 'l.category=?';
            $args[]  = (string)$_GET['cat'];
        }
        if (in_array($_GET['status'] ?? '', ['sent', 'failed', 'demo', 'draft'], true)) {
            $where[] = 'l.status=?';
            $args[]  = (string)$_GET['status'];
        }
        $page = max(1, (int)($_GET['page'] ?? 1));
        $q = $pdo->prepare('SELECT l.id,l.mobile,l.category,l.body,l.status,l.error,l.created_at,CONCAT_WS(" ",p.first_name,p.last_name) name
            FROM sms_log l LEFT JOIN member_profiles p ON p.member_id=l.member_id WHERE ' . implode(' AND ', $where) . ' ORDER BY l.id DESC LIMIT 50 OFFSET ' . (($page - 1) * 50));
        $q->execute($args);
        $titles = array_map(fn($e) => $e[1], SMS_EVENTS) + ['broadcast' => 'ارسال دستی', 'heyat_manual' => 'ارسال فوری هیئت', 'test' => 'تست'];
        $rows = $q->fetchAll();
        foreach ($rows as &$r) {
            $r['category_title'] = $titles[$r['category']] ?? $r['category'];
        }
        out(true, '', ['rows' => $rows, 'categories' => $titles, 'page' => $page]);
    }
    out(false, 'درخواست نامعتبر', null, 422);
}

csrf_check();
$d  = json_input();
$op = (string)($d['op'] ?? '');
$s  = sms_settings($pdo);

if ($op === 'test') {
    $mobile = fa_digits(trim((string)($d['mobile'] ?? '')));
    if (!valid_mobile($mobile)) {
        out(false, 'شماره موبایل معتبر نیست (مثل 09123456789)', null, 422);
    }
    if (!sms_ready($s)) {
        out(false, 'ابتدا کلید API را وارد و ذخیره کنید', null, 422);
    }
    $text = 'پیامک آزمایشی کانون نخبه‌پروری رویش';
    $ok = sms_send($s, [$mobile], $text, $err);
    sms_log($pdo, null, $mobile, 'test', $text, $ok, $ok ? null : (string)$err);
    log_act('sms_test', $mobile);
    $ok ? out(true, 'پیامک آزمایشی ارسال شد') : out(false, 'ارسال ناموفق: ' . ($err ?: 'نامشخص'), null, 502);
}

if ($op === 'save_draft') {
    $e = (string)($d['event'] ?? '');
    $t = trim((string)($d['text'] ?? ''));
    if (!isset(SMS_EVENTS[$e]) || mb_strlen($t) > 500) {
        out(false, 'رویداد یا متن نامعتبر است', null, 422);
    }
    $pdo->prepare('INSERT INTO settings(k,v) VALUES(?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)')->execute([sms_keys_for($e)[1], $t]);
    log_act('sms_template', $e);
    out(true, $t === '' ? 'متن خالی ماند؛ همچنان پیش‌نویس است' : 'متن ذخیره شد');
}

if ($op === 'save_heyat') {
    $hid = (int)($d['heyat_id'] ?? 0);
    $ev  = (string)($d['event'] ?? '');
    $t   = trim((string)($d['text'] ?? ''));
    $ok  = $pdo->prepare('SELECT 1 FROM heyats WHERE id=?');
    $ok->execute([$hid]);
    if (!$ok->fetchColumn() || !isset(SMS_HEYAT_EVENTS[$ev]) || mb_strlen($t) > 500) {
        out(false, 'هیئت، رویداد یا متن نامعتبر است', null, 422);
    }
    sms_heyat_table($pdo);
    $pdo->prepare('INSERT INTO heyat_sms(heyat_id,event,enabled,text) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE enabled=VALUES(enabled), text=VALUES(text)')
        ->execute([$hid, $ev, empty($d['enabled']) ? 0 : 1, $t]);
    log_act('sms_heyat_cfg', "$hid:$ev");
    out(true, $t === '' ? 'ذخیره شد؛ متن خالی است و این مورد پیش‌نویس می‌ماند' : 'تنظیمات این هیئت ذخیره شد');
}

if ($op === 'preview' || $op === 'send') {
    $aud  = is_array($d['audience'] ?? null) ? $d['audience'] : [];
    $rows = sms_audience($pdo, $aud);
    if ($op === 'preview') {
        $bad = count(array_filter($rows, fn($r) => !valid_mobile((string)($r['mobile'] ?? ''))));
        out(true, '', ['count' => count($rows), 'invalid' => $bad, 'len' => sms_parts(trim((string)($d['text'] ?? ''))), 'demo' => demo_mode() && !trim((string)$s['secret_sms_apikey']), 'sample' => array_map(fn($r) => trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: $r['mobile'], array_slice($rows, 0, 5))]);
    }
    $text = trim((string)($d['text'] ?? ''));
    if ($text === '') {
        log_act('sms_draft', (string)($aud['type'] ?? 'all') . ':' . count($rows));
        out(true, 'متن خالی است؛ به‌عنوان پیش‌نویس ثبت شد و پیامکی ارسال نشد', ['draft' => true, 'sent' => 0]);
    }
    if (mb_strlen($text) < 3 || mb_strlen($text) > 500) {
        out(false, 'متن پیامک باید بین ۳ تا ۵۰۰ کاراکتر باشد', null, 422);
    }
    if (!sms_ready($s)) {
        out(false, 'ابتدا کلید API را وارد و ذخیره کنید', null, 422);
    }
    if (!sms_master_on($s)) {
        out(false, 'کلید اصلی پیامک خاموش است', null, 422);
    }
    if (!$rows) {
        out(false, 'گیرنده‌ای پیدا نشد', null, 422);
    }
    $r = $pdo->query("SELECT COUNT(*) FROM logs WHERE action='sms_broadcast' AND created_at>NOW()-INTERVAL 15 SECOND");
    if ((int)$r->fetchColumn() > 0) {
        out(false, 'ارسال قبلی همین چند لحظه پیش انجام شد؛ کمی صبر کنید', null, 429);
    }
    log_act('sms_broadcast', (string)($aud['type'] ?? 'all') . ':' . count($rows));
    [$ok, $fail] = sms_send_members($pdo, $rows, $text, 'broadcast');
    if ($ok === 0) {
        out(false, 'ارسال ناموفق بود؛ تنظیمات پیامک را بررسی کنید', null, 502);
    }
    out(true, $fail === 0 ? "پیامک برای $ok نفر ارسال شد" : "ارسال جزئی: $ok موفق، $fail ناموفق", ['sent' => $ok, 'failed' => $fail]);
}

out(false, 'عملیات نامعتبر', null, 422);
