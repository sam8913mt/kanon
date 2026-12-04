<?php
// js/config.js را همراه مسیر نصب پروژه (BASE) می‌دهد تا همه‌ی آدرس‌ها در ریشه‌ی دامنه و در زیرپوشه (مثل /royesh) درست ساخته شوند.
$base = preg_replace('#/backend/api/[^/]*$#', '', str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '')));
header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: no-cache');
header('X-Content-Type-Options: nosniff');
echo 'window.__BASE__=' . json_encode(rtrim((string)$base, '/')) . ";\n";
readfile(__DIR__ . '/../../frontend/js/config.js');
