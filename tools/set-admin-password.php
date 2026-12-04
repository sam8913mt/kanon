<?php
/**
 * تعیین گذرواژه‌ی ادمین (فقط از خط فرمان):
 *   Windows/XAMPP:  C:\xampp\php\php.exe tools\set-admin-password.php
 *   cPanel/Linux:   php tools/set-admin-password.php
 * هش گذرواژه ساخته و مستقیم در backend/config/config.php (کلید admin.password_hash) نوشته می‌شود.
 * گذرواژه را بدون نمایش روی صفحه می‌پرسد (و در فرمان وارد نمی‌شود، پس مشکل کوتیشن/کاراکتر فارسی ندارد).
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }

$cfgFile = __DIR__ . '/../backend/config/config.php';
if (!is_file($cfgFile)) {
    $ex = __DIR__ . '/../backend/config/config.example.php';
    if (is_file($ex) && copy($ex, $cfgFile)) { fwrite(STDOUT, "config.php از config.example.php ساخته شد.\n"); }
    else { fwrite(STDERR, "backend/config/config.php پیدا نشد.\n"); exit(1); }
}

function ask(string $q, bool $hide = false): string {
    fwrite(STDOUT, $q);
    if ($hide && DIRECTORY_SEPARATOR === '/' && function_exists('shell_exec') && @shell_exec('stty -echo 2>&1') !== null) {
        $v = rtrim((string)fgets(STDIN), "\r\n"); @shell_exec('stty echo'); fwrite(STDOUT, "\n"); return $v;
    }
    return rtrim((string)fgets(STDIN), "\r\n");
}

$p1 = ask('گذرواژه‌ی جدید ادمین (حداقل ۸ نویسه): ', true);
if (mb_strlen($p1) < 8) { fwrite(STDERR, "گذرواژه کوتاه است.\n"); exit(1); }
$p2 = ask('تکرار گذرواژه: ', true);
if ($p1 !== $p2) { fwrite(STDERR, "دو گذرواژه یکی نیستند.\n"); exit(1); }

$hash = password_hash($p1, PASSWORD_DEFAULT);
$src  = file_get_contents($cfgFile);
$new  = preg_replace_callback("/('password_hash'\\s*=>\\s*)'[^']*'/", fn($m) => $m[1] . "'" . $hash . "'", $src, 1, $n);
if (!$n) { fwrite(STDERR, "کلید password_hash در config.php پیدا نشد؛ هش را دستی بگذارید:\n$hash\n"); exit(1); }
if (file_put_contents($cfgFile, $new) === false) { fwrite(STDERR, "نوشتن در config.php ممکن نشد.\n"); exit(1); }
fwrite(STDOUT, "انجام شد. حالا با نام کاربری ادمین (پیش‌فرض: admin) و همین گذرواژه وارد /login شوید.\n");
