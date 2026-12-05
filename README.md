> ⚠ **نسخهٔ تست (GitHub):** ورود پیش‌فرض مدیر — کاربر `admin` و رمز `Royesh@Test2026` (در `backend/config/config.example.php` و فرم `install.php`). این فقط برای تست است؛ در نسخه‌های host و xampp رمز پیش‌فرض وجود ندارد.

# کانون نخبه‌پروری رویش (royesh)

وب‌سایت و پنل مدیریت کانون — PHP 8 + MySQL + JavaScript خالص (بدون وابستگی ساخت).

## راه‌اندازی
راه سریع: `install.php` را در مرورگر باز کنید (دیتابیس + ادمین + config)؛ بعد از نصب پاک می‌شود. روش دستی:
1. `backend/config/config.example.php` را به `config.php` کپی و دیتابیس و `site_url` را پر کنید (فایل config در گیت نادیده گرفته می‌شود). گذرواژه‌ی ادمین: `php tools/set-admin-password.php`
2. `database/royesh-all.sql` را در MySQL Import کنید.
3. پوشه‌ی پروژه را روی Apache (mod_rewrite) بگذارید (ریشه‌ی دامنه یا زیرپوشه‌ای مثل `/royesh`، هر دو پشتیبانی می‌شوند)؛ `uploads` و `backend/storage` قابل‌نوشتن باشند.
4. راهنمای کامل: `DEPLOY.md` (هاست) · تغییرات: `CHANGELOG.md`.

هرگز `config.php`، رمزها یا کلید API پیامک را commit نکنید.


## نکته‌ی GitHub Pages
در ریشه `index.html` (هدایت به `frontend/index.html`) و `.nojekyll` وجود دارد تا به‌جای README همین صفحه باز شود. توجه: GitHub Pages فقط فایل ایستا است و PHP/MySQL (API، ورود، ثبت‌نام) آنجا اجرا نمی‌شود؛ برای سایت کامل از Apache+PHP (هاست یا XAMPP) استفاده کنید.
