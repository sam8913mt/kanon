/**
 * config.js — تنظیم اصلی Frontend (همیشه از PHP API و MySQL استفاده می‌شود)
 * BASE = مسیر نصب پروژه نسبت به ریشه‌ی دامنه؛ برای ریشه‌ی دامنه خالی است ('') و برای نصب در زیرپوشه
 * مثل http://localhost/royesh برابر '/royesh' می‌شود.
 * معمولاً .htaccess این فایل را از backend/api/config_js.php می‌دهد که BASE را از سرور می‌گیرد (window.__BASE__)؛
 * در غیر این صورت از آدرس همین اسکریپت حدس زده می‌شود.
 */
window.CFG = { DEMO_MODE: false, API: '/api', BASE: '', VERSION: '3.6.10' };
(function () {
  var b = typeof window.__BASE__ === 'string' ? window.__BASE__ : null;
  if (b === null) {
    b = '';
    try {
      var s = document.currentScript && document.currentScript.src;
      if (s) {
        b = new URL(s).pathname.replace(/\/js\/config\.js$/, '')
          .replace(/\/(camp|album|news|page)\/[^\/]+(\/register(\/success)?)?\/?$/, '');
      }
    } catch (e) { b = ''; }
  }
  b = String(b || '').replace(/\/+$/, '');
  CFG.BASE = b;
  CFG.API = b + '/api';
  /** آدرس ریشه‌ای (مثل /camps یا /api/x.php) را با مسیر نصب پروژه کامل می‌کند؛ آدرس کامل و نسبی را دست‌نخورده می‌گذارد */
  window.abs = function (p) {
    p = String(p == null ? '' : p);
    if (!/^\/(?!\/)/.test(p) || !b) return p;
    return p === b || p.indexOf(b + '/') === 0 ? p : b + p;
  };
})();
