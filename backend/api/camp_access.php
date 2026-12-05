<?php
/**
 * camp_access.php — تعیین اردوها و آلبوم‌های مجاز هر Editor (فقط Admin)
 * GET  ?user_id=3                              → {camp_ids:[…], album_ids:[…]}
 * POST {user_id, camp_ids:[…], album_ids?:[…], areas?:[…]|null} → ذخیره (album_ids فقط اگر ارسال شود جایگزین می‌شود)
 */
require __DIR__ . '/../includes/bootstrap.php';
require_role('users');
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $s = $pdo->prepare('SELECT camp_id FROM camp_editors WHERE user_id=?');
    $s->execute([(int)($_GET['user_id'] ?? 0)]);
    $a = $pdo->prepare('SELECT album_id FROM album_editors WHERE user_id=?');
    $a->execute([(int)($_GET['user_id'] ?? 0)]);
    $ar = $pdo->prepare('SELECT areas FROM users WHERE id=?');
    $ar->execute([(int)($_GET['user_id'] ?? 0)]);
    $areas = json_decode((string)$ar->fetchColumn(), true);
    out(true, '', ['areas' => is_array($areas) ? normalize_areas($areas) : null, 'assignable' => array_values(array_diff(ASSIGNABLE_AREAS, ['heyat_sms'])), 'camp_ids' => array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN)), 'album_ids' => array_map('intval', $a->fetchAll(PDO::FETCH_COLUMN))]);
}
csrf_check();
$d = json_input();
$uid = (int)($d['user_id'] ?? 0);
ensure_users_areas($pdo);
$role = $pdo->prepare('SELECT role FROM users WHERE id=?');
$role->execute([$uid]);
if (!in_array($role->fetchColumn(), ['editor', 'media'], true)) {
    out(false, 'فقط برای کاربر با نقش Editor یا مدیر رسانه قابل تنظیم است', null, 422);
}
$areas = array_key_exists('areas', $d) && is_array($d['areas']) ? normalize_areas($d['areas']) : null; // heyat_sms همراه heyats // null = پیش‌فرض نقش
$pdo->prepare('UPDATE users SET areas=? WHERE id=?')->execute([$areas === null ? null : json_encode($areas), $uid]);
$ids = array_values(array_unique(array_map('intval', (array)($d['camp_ids'] ?? []))));
$pdo->beginTransaction();
$pdo->prepare('DELETE FROM camp_editors WHERE user_id=?')->execute([$uid]);
$ins = $pdo->prepare('INSERT IGNORE INTO camp_editors(camp_id,user_id) SELECT id,? FROM camps WHERE id=?');
foreach ($ids as $cid) {
    $ins->execute([$uid, $cid]);
}
if (isset($d['album_ids']) && is_array($d['album_ids'])) {
    $aids = array_values(array_unique(array_map('intval', $d['album_ids'])));
    $pdo->prepare('DELETE FROM album_editors WHERE user_id=?')->execute([$uid]);
    $ai = $pdo->prepare('INSERT IGNORE INTO album_editors(album_id,user_id) SELECT id,? FROM albums WHERE id=?');
    foreach ($aids as $aid) {
        $ai->execute([$uid, $aid]);
    }
}
$pdo->commit();
log_act('camp_access', "$uid:" . implode(',', $ids) . ' areas=' . ($areas === null ? 'default' : implode(',', $areas)));
out(true, 'ذخیره شد');
