<?php
/**
 * install.php — نصب‌کننده‌ی تحت وب (اتصال دیتابیس + رمز ادمین)
 * ۱) اتصال به MySQL را تست می‌کند (در صورت نیاز دیتابیس را می‌سازد و database/royesh-all.sql را Import می‌کند)
 * ۲) backend/config/config.php را با اطلاعات دیتابیس، نام کاربری و هش گذرواژه‌ی ادمین می‌نویسد
 * ۳) بعد از نصب خودش را قفل می‌کند و سعی می‌کند فایل install.php را حذف کند.
 * مهم: اگر حذف نشد، خودتان آن را پاک کنید. روی سرور واقعی فوراً بعد از نصب.
 */
declare(strict_types=1);
session_name('ROYESH_INSTALL');
session_start();
header('Content-Type: text/html; charset=utf-8');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');

$root    = __DIR__;
$cfgFile = $root . '/backend/config/config.php';
$exFile  = $root . '/backend/config/config.example.php';
$lock    = $root . '/backend/storage/installed.lock';
$sqlFile = $root . '/database/royesh-all.sql';
$base    = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function page(string $body): void
{
    echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<meta name="robots" content="noindex,nofollow"><title>نصب | کانون نخبه‌پروری رویش</title><style>'
       . 'body{margin:0;background:#FFFAF2;color:#243B64;font-family:Tahoma,Vazirmatn,sans-serif;line-height:1.9}'
       . 'main{max-width:560px;margin:24px auto;padding:0 16px}.box{background:#fff;border:1px solid #e6dccb;border-radius:14px;padding:20px;margin-bottom:16px}'
       . 'h1{font-size:1.3em;margin:.2em 0 .6em}h2{font-size:1.05em;margin:1em 0 .4em}label{display:block;margin:.6em 0 .2em;font-weight:700;font-size:.92em}'
       . 'input[type=text],input[type=password]{width:100%;box-sizing:border-box;padding:10px;border:1px solid #c9bfae;border-radius:8px;font:inherit;direction:ltr;text-align:left}'
       . '.row{display:flex;gap:10px}.row>div{flex:1}.chk{font-weight:400}.chk input{margin-left:6px}'
       . 'button,a.b{display:inline-block;margin-top:16px;padding:12px 28px;border:0;border-radius:999px;background:#8E4057;color:#fff;font:inherit;font-weight:700;cursor:pointer;text-decoration:none}'
       . '.err{background:#fde8e8;color:#8a1c1c;padding:10px 14px;border-radius:8px;margin:8px 0}.ok{background:#e6f6ea;color:#1b5e2f;padding:10px 14px;border-radius:8px;margin:8px 0}'
       . 'small{color:#5b6786}</style></head><body><main>' . $body . '</main></body></html>';
    exit;
}

/** تقسیم فایل SQL به دستورها (با رعایت رشته‌ها و کامنت‌ها) */
function sql_statements(string $sql): array
{
    $out = []; $cur = ''; $len = strlen($sql); $q = '';
    for ($i = 0; $i < $len; $i++) {
        $c = $sql[$i];
        if ($q !== '') {
            $cur .= $c;
            if ($c === '\\' && $q !== '`' && $i + 1 < $len) { $cur .= $sql[++$i]; continue; }
            if ($c === $q) {
                if ($i + 1 < $len && $sql[$i + 1] === $q) { $cur .= $sql[++$i]; continue; }
                $q = '';
            }
            continue;
        }
        if ($c === '-' && ($sql[$i + 1] ?? '') === '-' && in_array($sql[$i + 2] ?? ' ', [' ', "\t", "\r", "\n"], true)) {
            while ($i < $len && $sql[$i] !== "\n") $i++;
            continue;
        }
        if ($c === "'" || $c === '"' || $c === '`') { $q = $c; $cur .= $c; continue; }
        if ($c === ';') { if (trim($cur) !== '') $out[] = trim($cur); $cur = ''; continue; }
        $cur .= $c;
    }
    if (trim($cur) !== '') $out[] = trim($cur);
    return $out;
}

// ---------------------------------------------------------------- آیا قبلاً نصب شده؟
$cfgNow = is_file($cfgFile) ? (array)(include $cfgFile) : [];
$hashNow = (string)($cfgNow['admin']['password_hash'] ?? '');
if (is_file($lock) || $hashNow !== '') {
    http_response_code(403);
    page('<div class="box"><h1>نصب انجام شده است</h1><p>برای امنیت، این صفحه دیگر کار نمی‌کند. فایل <b dir="ltr">install.php</b> را از سرور حذف کنید.</p>'
       . '<p><small>برای نصب دوباره: مقدار <b dir="ltr">password_hash</b> را در config.php خالی و فایل <b dir="ltr">backend/storage/installed.lock</b> را پاک کنید.</small></p>'
       . '<a class="b" href="' . h($base) . '/">ورود به سایت</a></div>');
}

if (empty($_SESSION['inst_csrf'])) $_SESSION['inst_csrf'] = bin2hex(random_bytes(16));

$d = [
    'host' => (string)($cfgNow['db']['host'] ?? 'localhost'),
    'name' => (string)($cfgNow['db']['name'] ?? 'royesh'),
    'user' => (string)($cfgNow['db']['user'] ?? 'root'),
    'site' => (string)($cfgNow['site_url'] ?? ''),
    'admin' => (string)($cfgNow['admin']['username'] ?? 'admin'),
];
$errors = [];
$msgs = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!hash_equals((string)$_SESSION['inst_csrf'], (string)($_POST['csrf'] ?? ''))) {
        $errors[] = 'نشست منقضی شده است؛ صفحه را دوباره باز کنید.';
    } else {
        $d['host']  = trim((string)($_POST['host'] ?? ''));
        $d['name']  = trim((string)($_POST['name'] ?? ''));
        $d['user']  = trim((string)($_POST['user'] ?? ''));
        $dbpass     = (string)($_POST['pass'] ?? '');
        $d['site']  = rtrim(trim((string)($_POST['site'] ?? '')), '/');
        $d['admin'] = trim((string)($_POST['admin'] ?? ''));
        $p1 = (string)($_POST['p1'] ?? ''); $p2 = (string)($_POST['p2'] ?? '');
        $create = !empty($_POST['create']); $import = !empty($_POST['import']);

        if (!preg_match('/^[A-Za-z0-9_.\-:]{1,100}$/', $d['host'])) $errors[] = 'نشانی سرور دیتابیس نامعتبر است (معمولاً localhost).';
        if (!preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $d['name'])) $errors[] = 'نام دیتابیس فقط حروف انگلیسی، عدد، _ و - باشد.';
        if ($d['user'] === '') $errors[] = 'نام کاربری دیتابیس را وارد کنید.';
        if (!preg_match('/^[A-Za-z0-9_.\-]{3,60}$/', $d['admin'])) $errors[] = 'نام کاربری ادمین: ۳ تا ۶۰ نویسه‌ی انگلیسی/عدد/_ . -';
        if (mb_strlen($p1) < 8) $errors[] = 'گذرواژه‌ی ادمین حداقل ۸ نویسه باشد.';
        if ($p1 !== $p2) $errors[] = 'دو گذرواژه یکی نیستند.';
        if ($d['site'] !== '' && !preg_match('#^https?://[^\s\'"]+$#i', $d['site'])) $errors[] = 'آدرس سایت باید با http:// یا https:// شروع شود (یا خالی بماند).';

        if (!$errors) {
            $opt = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
            try {
                if ($create) {
                    $srv = new PDO("mysql:host={$d['host']};charset=utf8mb4", $d['user'], $dbpass, $opt);
                    $srv->exec('CREATE DATABASE IF NOT EXISTS `' . $d['name'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                    $msgs[] = 'دیتابیس «' . $d['name'] . '» آماده است.';
                }
                $pdo = new PDO("mysql:host={$d['host']};dbname={$d['name']};charset=utf8mb4", $d['user'], $dbpass, $opt);
                $msgs[] = 'اتصال به دیتابیس برقرار شد.';

                // وارد کردن هوشمند: فقط جدول‌هایی که وجود ندارند ساخته می‌شوند؛ جدول‌های موجود و داده‌هایشان دست‌نخورده می‌مانند.
                if ($import) {
                    if (!is_file($sqlFile)) throw new RuntimeException('فایل database/royesh-all.sql پیدا نشد (پوشهٔ database را کنار نصب‌کننده بگذارید). یا از phpMyAdmin Import کنید.');
                    $existing = [];
                    foreach ($pdo->query('SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchAll(PDO::FETCH_COLUMN) as $tn) {
                        $existing[strtolower((string)$tn)] = true;
                    }
                    $tableOf = static function (string $st): ?string {
                        return preg_match('/^(?:CREATE\s+TABLE(?:\s+IF\s+NOT\s+EXISTS)?|INSERT(?:\s+IGNORE)?\s+INTO|REPLACE\s+INTO|ALTER\s+TABLE|UPDATE|DELETE\s+FROM|CREATE\s+(?:UNIQUE\s+)?INDEX\s+\S+\s+ON)\s+`?(\w+)`?/i', $st, $m) ? strtolower($m[1]) : null;
                    };
                    $created = []; $kept = []; $n = 0;
                    foreach (sql_statements((string)file_get_contents($sqlFile)) as $st) {
                        if (preg_match('/^(CREATE\s+DATABASE|USE|DROP)\b/i', $st)) continue; // هرگز دیتابیس/جدول موجود را حذف یا عوض نمی‌کنیم
                        $tn = $tableOf($st);
                        if ($tn !== null && preg_match('/^CREATE\s+TABLE/i', $st)) {
                            if (isset($existing[$tn])) { $kept[] = $tn; continue; } // جدول موجود: ساخته نشود
                            $pdo->exec($st); $n++; $created[$tn] = true; $existing[$tn] = true;
                        } elseif ($tn !== null) {
                            if (!isset($created[$tn])) continue; // داده/تغییر فقط برای جدول‌های تازه‌ساخته‌شده؛ داده‌ی موجود تکرار یا بازنویسی نشود
                            $pdo->exec($st); $n++;
                        } else {
                            $pdo->exec($st); $n++; // SET NAMES / SET FOREIGN_KEY_CHECKS و مانند آن
                        }
                    }
                    $msgs[] = count($created) . ' جدول جدید ساخته شد' . ($created ? ' (' . implode('، ', array_keys($created)) . ')' : '') . '.';
                    if ($kept) $msgs[] = count($kept) . ' جدول از قبل وجود داشت و دست‌نخورده ماند (' . implode('، ', $kept) . ').';
                    $msgs[] = "اجرای SQL تمام شد ($n دستور).";
                } else {
                    $msgs[] = 'Import انجام نشد؛ جدول‌ها را خودتان با phpMyAdmin وارد کنید.';
                }

                // ----- نوشتن config.php
                if (!is_file($cfgFile)) {
                    if (!is_file($exFile) || !copy($exFile, $cfgFile)) throw new RuntimeException('config.php ساخته نشد؛ دسترسی نوشتن پوشه‌ی backend/config را بررسی کنید.');
                }
                $src = (string)file_get_contents($cfgFile);
                $ve  = fn($v) => var_export((string)$v, true);
                $dbLine = "'db' => ['host' => " . $ve($d['host']) . ", 'name' => " . $ve($d['name']) . ", 'user' => " . $ve($d['user']) . ", 'pass' => " . $ve($dbpass) . ']';
                $hash = password_hash($p1, PASSWORD_DEFAULT);
                $steps = [
                    ["/'db'\\s*=>\\s*\\[[^\\]]*\\]/", $dbLine],
                    ["/'site_url'\\s*=>\\s*'[^']*'/", "'site_url' => " . $ve($d['site'])],
                    ["/'username'\\s*=>\\s*'[^']*'/", "'username'      => " . $ve($d['admin'])],
                    ["/'password_hash'\\s*=>\\s*'[^']*'/", "'password_hash' => " . $ve($hash)],
                ];
                foreach ($steps as [$re, $rep]) {
                    $cnt = 0;
                    $src = preg_replace_callback($re, fn($m) => $rep, $src, 1, $cnt);
                    if ($src === null || $cnt !== 1) throw new RuntimeException('ساختار config.php قابل ویرایش خودکار نبود؛ آن را از نسخه‌ی اصلی دوباره بگذارید.');
                }
                if (file_put_contents($cfgFile, $src, LOCK_EX) === false) throw new RuntimeException('نوشتن در config.php ممکن نشد (دسترسی فایل).');
                $msgs[] = 'تنظیمات و گذرواژه‌ی ادمین ذخیره شد.';

                @mkdir(dirname($lock), 0755, true);
                @file_put_contents($lock, date('c') . "\n");
                $removed = @unlink(__FILE__);
                unset($_SESSION['inst_csrf']);

                $html = '<div class="box"><h1>نصب کامل شد ✔</h1>';
                foreach ($msgs as $m) $html .= '<div class="ok">' . h($m) . '</div>';
                $html .= $removed
                    ? '<div class="ok">فایل install.php حذف شد.</div>'
                    : '<div class="err"><b>install.php را همین حالا دستی حذف کنید.</b> (حذف خودکار ممکن نشد؛ تا آن موقع صفحه قفل است.)</div>';
                $html .= '<p>نام کاربری ادمین: <b dir="ltr">' . h($d['admin']) . '</b></p><a class="b" href="' . h($base) . '/login">ورود به پنل</a></div>';
                page($html);
            } catch (Throwable $e) {
                $errors[] = ($e instanceof PDOException ? 'خطای دیتابیس: ' : 'خطا: ') . $e->getMessage();
                if ($msgs) $errors[] = 'تغییرات انجام‌شده تا اینجا: ' . implode(' | ', $msgs);
            }
        }
    }
}

$csrf = h($_SESSION['inst_csrf']);
$w = [];
if (!extension_loaded('pdo_mysql')) $w[] = 'افزونه‌ی pdo_mysql فعال نیست.';
if (PHP_VERSION_ID < 80000) $w[] = 'PHP 8 یا بالاتر لازم است (نسخه‌ی فعلی ' . PHP_VERSION . ').';
if (!extension_loaded('gd')) $w[] = 'افزونه‌ی gd (برای عکس‌ها) فعال نیست.';
if (!is_writable(dirname($cfgFile)) && !is_writable($cfgFile)) $w[] = 'پوشه‌ی backend/config قابل نوشتن نیست.';

$body = '<div class="box"><h1>نصب کانون نخبه‌پروری رویش</h1><small>نسخه‌ی ' . h(trim((string)@file_get_contents($root . '/VERSION'))) . '</small>';
foreach ($w as $x) $body .= '<div class="err">' . h($x) . '</div>';
foreach ($errors as $x) $body .= '<div class="err">' . h($x) . '</div>';
$body .= '<form method="post" autocomplete="off"><input type="hidden" name="csrf" value="' . $csrf . '">'
  . '<h2>اتصال دیتابیس</h2>'
  . '<div class="row"><div><label>سرور</label><input type="text" name="host" value="' . h($d['host']) . '" required></div>'
  . '<div><label>نام دیتابیس</label><input type="text" name="name" value="' . h($d['name']) . '" required></div></div>'
  . '<div class="row"><div><label>نام کاربری</label><input type="text" name="user" value="' . h($d['user']) . '" required></div>'
  . '<div><label>رمز دیتابیس <small>(XAMPP: خالی)</small></label><input type="password" name="pass" autocomplete="new-password"></div></div>'
  . '<label class="chk"><input type="checkbox" name="create" value="1" checked>اگر دیتابیس وجود ندارد بساز (نیازمند دسترسی کاربر؛ در cPanel خاموش کنید)</label>'
  . '<label class="chk"><input type="checkbox" name="import" value="1" checked>جدول‌ها و داده‌های پیش‌فرض را Import کن (فقط اگر دیتابیس خالی باشد)</label>'
  . '<h2>ادمین</h2>'
  . '<label>نام کاربری ادمین</label><input type="text" name="admin" value="' . h($d['admin']) . '" required>'
  . '<p><small>⚠ نسخهٔ تست GitHub: کاربر پیش‌فرض <b dir="ltr">admin</b> و رمز <b dir="ltr">Royesh@Test2026</b> از پیش پر شده است (قابل تغییر). برای استقرار واقعی حتماً عوض کنید.</small></p>'
  . '<div class="row"><div><label>گذرواژه (حداقل ۸ نویسه)</label><input type="password" name="p1" value="Royesh@Test2026" required autocomplete="new-password"></div>'
  . '<div><label>تکرار گذرواژه</label><input type="password" name="p2" value="Royesh@Test2026" required autocomplete="new-password"></div></div>'
  . '<h2>آدرس سایت <small>(اختیاری)</small></h2>'
  . '<input type="text" name="site" value="' . h($d['site']) . '" placeholder="خالی = تشخیص خودکار"><small>مثال: https://example.ir</small><br>'
  . '<button type="submit">نصب</button></form></div>';
page($body);
