/** settings.js — تنظیمات سایت (فرم ساختاریافته با گروه‌بندی؛ بدون نیاز به دانستن کلیدها) */
const SET_GROUPS = [
  ['عمومی', [['site_name', 'نام سایت'], ['site_title', 'عنوان سایت (SEO Title)'], ['site_description', 'توضیح سایت (Meta Description)', 'area']]],
  ['هویت بصری', [['logo', 'لوگو (خالی = لوگوی پیش‌فرض کانون)', 'img'], ['favicon', 'Favicon', 'img'], ['og_image', 'تصویر اشتراک‌گذاری (OG)', 'img'], ['color_navy', 'رنگ اصلی', 'color'], ['color_plum', 'رنگ دوم', 'color']]],
  ['صفحه‌ی اصلی', [['hero_title', 'عنوان Hero'], ['hero_text', 'متن Hero', 'area'],
    ['home_stats', 'آمار کانون — قالب «عنوان|عدد» با ; جدا شود. مثال: اردو|12;دانش‌آموز|480 (خالی = شمارش خودکار)'],
    ['activities', 'فعالیت‌های کانون — هر خط: «عنوان|توضیح» (خالی = بخش نمایش داده نمی‌شود)', 'area']]],
  ['حالت دمو', [['demo_mode', 'حالت دمو (نمایشی): فقط روی داده‌هاست و هیچ قابلیتی را قفل نمی‌کند. روشن = داده‌ی نمونه از همه‌ی بخش‌ها ساخته می‌شود (اردو با فرم و ثبت‌نام‌ها، رسید پرداخت، پروفایل‌های کامل با کتاب/دوره/افتخار/مسئولیت، آلبوم، خبر، نظر، هیئت با پیام زمان‌دار، کانال، تماس، صفحه و گزارش پیامک) و نوار «Demo» در سایت دیده می‌شود؛ خاموش = فقط همان داده‌های نمونه حذف می‌شود. حساب‌های نمونه: موبایل 09000000001 تا 09000000012، گذرواژه Demo@12345 (حساب‌های ۶ و ۱۲ پروفایل ناقص دارند تا الزام تکمیل پروفایل را امتحان کنید). اگر config.php کلید demo_mode را داشته باشد، این کلید قفل و دائمی است.', 'bool']]],
  ['ثبت‌نام اردو', [
    ['registration_requires_profile', 'ثبت‌نام اردو فقط با پروفایل کامل (نام، کد ملی، تاریخ تولد، جنسیت، محله، مدرسه و پایه) — هر کس باید ابتدا پروفایل بسازد و کامل کند (پیش‌فرض: روشن)', 'bool', '1'],
    ['registration_requires_login', 'ثبت‌نام اردو فقط برای کاربران واردشده (خاموش و «پروفایل کامل» هم خاموش = مهمان هم با کد پیگیری می‌تواند ثبت‌نام کند؛ پیش‌فرض: روشن)', 'bool', '1']]],
  ['فوتر و تماس', [['footer_text', 'متن فوتر', 'area'], ['copyright', 'متن کپی‌رایت'], ['contact_description', 'توضیح صفحه‌ی تماس', 'area']]],
];
async function renderSettings(groups) {
  const cur = Object.fromEntries(((await list('settings')).data || []).map(r => [r.k, r.v]));
  $('#c').innerHTML = `<form class="f wide" id="ff">${groups.map(([g, fs]) => `<fieldset class="fs"><legend>${g}</legend>${fs.map(([k, l, t, d]) => {
    const v = esc(cur[k] || ''), lab = `<label for="s_${k}">${l}</label>`;
    if (t === 'bool') return `<label class="op"><input type="checkbox" id="s_${k}" ${(cur[k] !== undefined ? cur[k] : d) === '1' || (k === 'demo_mode' && window.DEMO_LOCKED) ? 'checked' : ''}${k === 'demo_mode' && window.DEMO_LOCKED ? ' disabled' : ''}> ${l}</label>`;
    if (t === 'area') return lab + `<textarea id="s_${k}"${d ? ` placeholder="${esc(d)}"` : ''}>${v}</textarea>`;
    if (t === 'img') return lab + `<div class="row"><input id="s_${k}" value="${v}" dir="ltr"><button type="button" class="btn alt sm" data-pk="s_${k}">انتخاب از رسانه‌ها</button></div>`;
    if (t === 'color') return lab + `<div class="row"><input type="color" id="s_${k}" value="${/^#[0-9a-f]{6}$/i.test(cur[k] || '') ? v : '#000000'}" style="width:70px;padding:2px"><label class="op"><input type="checkbox" id="u_${k}" ${cur[k] ? 'checked' : ''}> اعمال این رنگ</label></div>`;
    return lab + `<input id="s_${k}" value="${v}">`;
  }).join('')}</fieldset>`).join('')}<button class="btn">ذخیره‌ی تنظیمات</button></form>`;
  $('#ff').querySelectorAll('[data-pk]').forEach(b => b.onclick = () => pickImage($('#' + b.dataset.pk)));
  $('#ff').onsubmit = async e => {
    e.preventDefault();
    let ok = true;
    for (const [, fs] of groups) for (const [k, , t, d] of fs) {
      const val = t === 'bool' ? ($('#s_' + k).checked ? '1' : '0') : t === 'color' ? ($('#u_' + k).checked ? $('#s_' + k).value : '') : $('#s_' + k).value;
      if (val !== (cur[k] !== undefined ? cur[k] : (t === 'bool' && d ? d : ''))) { const r = await save('settings', { k, v: val }); if (!r.success) { ok = false; toast(r.message, false); } else cur[k] = val; }
    }
    if (ok) toast('تنظیمات ذخیره شد');
  };
}
VIEWS.settings = () => renderSettings(SET_GROUPS);
