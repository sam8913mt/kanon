<?php
// robots.txt پویا (آدرس سایت از config.php؛ اگر site_url خالی باشد از همین درخواست تشخیص داده می‌شود)
$CFG = require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/helpers.php';
header('Content-Type: text/plain; charset=utf-8');
$base = site_url();
$p    = app_base();
echo "User-agent: *\n"
   . "Disallow: $p/api/\nDisallow: $p/admin/\nDisallow: $p/backend/\nDisallow: $p/database/\nDisallow: $p/login\nDisallow: $p/signup\nDisallow: $p/profile\nDisallow: $p/dashboard\nDisallow: $p/complete-profile\nDisallow: $p/docs/\n"
   . "Disallow: $p/camp/*/register\n"
   . "Sitemap: $base/sitemap.xml\n";
