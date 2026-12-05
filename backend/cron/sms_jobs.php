<?php
/**
 * sms_jobs.php — کارهای زمان‌دار پیامک (فقط از خط فرمان/Cron). هر ۵ تا ۱۵ دقیقه اجرا کنید:
 *   0,10,20,30,40,50 * * * *  php /home/USER/public_html/backend/cron/sms_jobs.php
 * - پیام زمان‌دار هیئت‌ها (هر هیئت در زمان sms_at) و یادآوری یک روز قبل (بدون sms_at، از ساعت sms_heyat_hour)
 * - یادآوری یک روز قبل از اردو، تشکر پس از اردو، یادآوری پرداخت (ثبت‌نام بدون رسید)
 * هر پیامک فقط یک‌بار ارسال می‌شود (گزارش sms_log)، و فقط وقتی رویداد در «پیامک‌ها» روشن باشد.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
date_default_timezone_set('Asia/Tehran');
$CFG = require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/database.php';
require __DIR__ . '/../includes/sms.php';

// جلوگیری از اجرای هم‌زمان دو Cron (ارسال تکراری)
$__lock = @fopen(sys_get_temp_dir() . '/royesh_sms_jobs.lock', 'c');
if ($__lock && !flock($__lock, LOCK_EX | LOCK_NB)) { exit("Already running\n"); }

$pdo = db();
$set = sms_settings($pdo);
if (!sms_master_on($set) || !sms_ready($set)) { exit("SMS disabled\n"); }
$all = fn() => sms_audience($pdo, ['type' => 'all']);
$nowIr = iran_now(); // زمان‌بندی هیئت‌ها به وقت ایران (UTC+03:30)، مستقل از منطقهٔ زمانی دیتابیس

/* ── هیئت‌ها */
$hsel = 'SELECT id,title,occasion,event_date,TIME_FORMAT(event_time,"%H:%i") AS t,sms_text,sms_at,sms_to FROM heyats WHERE published=1 AND sms_skip=0 AND sms_sent_at IS NULL';
$jobs = [];
if (sms_event_on($set, 'heyat_timed')) {
    $q = $pdo->prepare($hsel . ' AND sms_at IS NOT NULL AND sms_at<=? AND sms_at>?');
    $q->execute([$nowIr, iran_now(-3 * 86400)]);
    foreach ($q->fetchAll() as $h) { $jobs[] = ['heyat_timed', $h]; }
}
if (sms_event_on($set, 'heyat_reminder') && (int)substr($nowIr, 11, 2) >= max(0, min(23, (int)($set['sms_heyat_hour'] !== '' ? $set['sms_heyat_hour'] : 9)))) {
    $q = $pdo->prepare($hsel . ' AND sms_at IS NULL AND event_date=?');
    $q->execute([substr(iran_now(86400), 0, 10)]);
    foreach ($q->fetchAll() as $h) { $jobs[] = ['heyat_reminder', $h]; }
}
foreach ($jobs as [$ev, $h]) {
    // اگر همین هیئت در یک ساعت اخیر تلاش شده (و کسی دریافت نکرده)، بعداً دوباره تلاش می‌شود
    $recent = $pdo->prepare("SELECT 1 FROM sms_log WHERE ref_type='heyat' AND ref_id=? AND category=? AND created_at>NOW()-INTERVAL 1 HOUR LIMIT 1");
    $recent->execute([$h['id'], $ev]);
    if ($recent->fetchColumn()) { continue; }
    $rows = sms_heyat_audience($pdo, $h); // فقط گیرندگان انتخاب‌شدهٔ هیئت (پیش‌فرض: همهٔ اعضای فعال)
    if (!$rows) { echo "heyat {$h['id']}: no recipients\n"; continue; }
    [$evOn, $tpl] = sms_heyat_cfg($pdo, $set, $h, $ev);
    if (!$evOn) { continue; }
    if (trim($tpl) === '') { sms_log_draft($pdo, $ev, 'heyat', (int)$h['id']); echo "heyat {$h['id']} ($ev): draft\n"; continue; }
    [$ok, $fail] = sms_send_members($pdo, $rows, $tpl, $ev, ['title' => $h['title'], 'occasion' => (string)$h['occasion'], 'time' => (string)$h['t'], 'date' => jdate_str((string)$h['event_date'])], 'heyat', (int)$h['id']);
    if ($ok > 0) { $pdo->prepare('UPDATE heyats SET sms_sent_at=NOW() WHERE id=?')->execute([$h['id']]); }
    echo "heyat {$h['id']} ($ev): sent=$ok failed=$fail\n";
}

/* ── اردوها و پرداخت */
$regs = function (string $campWhere, string $regWhere = "r.status='approved'") use ($pdo) {
    return $pdo->query("SELECT r.id rid,r.member_id,r.tracking_code,c.id cid,c.title,c.start_date,c.end_date,c.location
        FROM registrations r JOIN camps c ON c.id=r.camp_id WHERE r.member_id IS NOT NULL AND $regWhere AND c.published=1 AND ($campWhere)")->fetchAll();
};
$run = function (string $ev, array $rows) use ($pdo, $set) {
    $n = 0;
    foreach ($rows as $r) {
        if (!sms_should_send($pdo, $ev, 'registration', (int)$r['rid'])) { continue; }
        $v = sms_camp_vars($r) + ['code' => (string)$r['tracking_code']];
        if (sms_notify($pdo, $ev, (int)$r['member_id'], $v, 'registration', (int)$r['rid'])) { $n++; }
    }
    echo "$ev: sent=$n\n";
};
if (sms_event_on($set, 'camp_reminder')) { $run('camp_reminder', $regs('c.start_date=CURDATE()+INTERVAL 1 DAY')); }
if (sms_event_on($set, 'camp_thanks'))   { $run('camp_thanks', $regs('c.end_date=CURDATE()-INTERVAL 1 DAY', "r.status='approved' AND r.attendance<>'absent'")); }
if (sms_event_on($set, 'pay_reminder')) {
    $hrs = max(1, min(720, (int)($set['sms_pay_remind_hours'] !== '' ? $set['sms_pay_remind_hours'] : 24)));
    $run('pay_reminder', $regs("(c.start_date IS NULL OR c.start_date>=CURDATE()) AND c.cost IS NOT NULL AND TRIM(c.cost)<>'' AND c.cost NOT LIKE 'رایگان%' AND c.cost NOT IN ('0','free','Free') AND r.created_at<NOW()-INTERVAL $hrs HOUR AND NOT EXISTS (SELECT 1 FROM payment_receipts pr WHERE pr.registration_id=r.id)", "r.status IN('new','reviewed','approved')"));
}
