<?php
/**
 * heyat_send.php — ارسال فوری پیامک هیئت به اعضای فعال (Admin / Editor / مدیر رسانه)
 * GET ?id=  → پیش‌نمایش: متن (اختصاصی هیئت یا پیش‌فرض)، تعداد گیرنده، آماده‌بودن سامانه‌ی پیامک، زمان‌بندی
 * POST JSON {id, text?} → ارسال. کلید API هرگز به کاربر نمایش داده نمی‌شود.
 */
require __DIR__ . '/../includes/bootstrap.php';
require_role('heyat_sms');
$pdo  = db();
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$in   = $post ? json_input() : $_GET;
$id   = (int)($in['id'] ?? 0);

$q = $pdo->prepare('SELECT id,title,occasion,event_date,TIME_FORMAT(event_time,"%H:%i") t,sms_sent_at,sms_text,sms_at,sms_skip FROM heyats WHERE id=?');
$q->execute([$id]);
$h = $q->fetch();
if (!$h) {
    out(false, 'هیئت پیدا نشد', null, 404);
}
$set  = sms_settings($pdo);
[$evOn, $tpl] = sms_heyat_cfg($pdo, $set, $h, 'heyat_manual');
$vars = ['title' => $h['title'], 'occasion' => (string)$h['occasion'], 'time' => (string)$h['t'], 'date' => jdate_str((string)$h['event_date'])];
$text = sms_render($tpl, $vars);
$rows = sms_audience($pdo, ['type' => 'all']);

if (!$post) {
    out(true, '', ['text' => $text, 'count' => count($rows), 'ready' => sms_ready($set) && sms_master_on($set), 'sent_at' => $h['sms_sent_at'], 'sms_at' => $h['sms_at'], 'skip' => (int)$h['sms_skip'], 'custom' => trim((string)$h['sms_text']) !== '']);
}

csrf_check();
$custom = trim((string)($in['text'] ?? ''));
if ($custom !== '') {
    $tpl = $custom;
    $text = sms_render($tpl, $vars);
}
if (!$evOn && $custom === '') {
    out(false, 'ارسال فوری برای این هیئت خاموش است', null, 422);
}
if (trim($tpl) === '') {
    sms_log_draft($pdo, 'heyat_manual', 'heyat', $id);
    out(true, 'متن خالی است؛ به‌عنوان پیش‌نویس ثبت شد و پیامکی ارسال نشد', ['draft' => true]);
}
if (mb_strlen($text) < 3 || mb_strlen($text) > 500) {
    out(false, 'متن پیامک باید بین ۳ تا ۵۰۰ کاراکتر باشد', null, 422);
}
if (!sms_ready($set)) {
    out(false, 'سامانه‌ی پیامک هنوز تنظیم نشده است؛ از مدیر بخواهید کلید API را وارد کند', null, 422);
}
if (!sms_master_on($set)) {
    out(false, 'کلید اصلی پیامک خاموش است', null, 422);
}
if (!$rows) {
    out(false, 'گیرنده‌ی فعالی وجود ندارد', null, 422);
}
$r = $pdo->prepare("SELECT COUNT(*) FROM logs WHERE action='heyat_sms_send' AND detail LIKE ? AND created_at>NOW()-INTERVAL 2 MINUTE");
$r->execute([$id . ':%']);
if ((int)$r->fetchColumn() > 0) {
    out(false, 'این پیامک همین چند لحظه پیش ارسال شده است؛ دو دقیقه صبر کنید', null, 429);
}
[$ok, $fail] = sms_send_members($pdo, $rows, $tpl, 'heyat_manual', $vars, 'heyat', $id);
log_act('heyat_sms_send', $id . ':' . $ok . '/' . count($rows));
if ($ok === 0) {
    out(false, 'ارسال ناموفق بود؛ تنظیمات پیامک را بررسی کنید', null, 502);
}
$pdo->prepare('UPDATE heyats SET sms_sent_at=NOW() WHERE id=?')->execute([$id]);
out(true, $fail === 0 ? "پیامک برای $ok عضو ارسال شد" : "ارسال جزئی: $ok موفق، $fail ناموفق");
