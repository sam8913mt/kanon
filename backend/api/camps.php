<?php
// لیست اردوهای منتشرشده (+ فرم)
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/public_data.php';
public_cache(30);
out(true, '', public_camps(db()));
