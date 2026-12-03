/**
 * sms.js — «پیامک‌ها» (فقط Admin): اتصال، کلید اصلی، رویدادهای خودکار با کلید روشن/خاموش و متن قابل ویرایش،
 * ارسال دستی به پروفایل‌ها (همه / ثبت‌نام‌شدگان اردو / پروفایل‌های ناقص / شماره‌های دلخواه) و گزارش ارسال.
 */
VIEWS.sms = async () => {
  const cat = (await call('sms_admin.php?catalog=1')).data;
  if (!cat) return;
  const st = (await call('sms_admin.php?stats=1')).data || {};
  const camps = (await list('camps')).data || [];
  const groups = [
    ['اتصال به سامانه‌ی پیامکی (کاوه‌نگار)', [
      ['secret_sms_apikey', 'کلید API کاوه‌نگار'],
      ['sms_sender', 'شماره‌ی خط ارسال‌کننده (خالی = خط پیش‌فرض حساب)'],
      ['sms_master', 'کلید اصلی پیامک — خاموش = هیچ پیامک خودکار یا دستی ارسال نمی‌شود (تست پنل و کد ورود مستثنا هستند)', 'bool', '1']]],
  ];
  const extra = {
    account: [['sms_otp_ttl', 'مدت اعتبار کد ورود (دقیقه، ۱ تا ۱۰)']],
    payment: [['sms_pay_remind_hours', 'یادآوری پرداخت: چند ساعت پس از ثبت‌نام بدون رسید ارسال شود (پیش‌فرض ۲۴)']],
    heyat: [['sms_heyat_hour', 'ساعت ارسال یادآوری یک روز قبل هیئت (۰ تا ۲۳؛ پیش‌فرض ۹)']],
  };
  Object.entries(cat.groups).forEach(([g, title]) => {
    const fs = [];
    cat.events.filter(e => e.group === g).forEach(e => {
      fs.push([e.on_key, `<b>${esc(e.title)}</b>${e.cron ? ' <small>(زمان‌دار؛ نیازمند Cron)</small>' : ''}`, 'bool', '0']);
      fs.push([e.tpl_key, `متن «${esc(e.title)}» — متغیرها: ${esc(e.vars)} (خالی = متن پیش‌فرض)`, 'area', e.text]);
    });
    groups.push([title, fs.concat(extra[g] || [])]);
  });
  await renderSettings(groups);
  const c = $('#c');
  c.insertAdjacentHTML('afterbegin', `<div class="cards"><div class="card"><b>${st.sent || 0}</b>پیامک موفق (۳۰ روز)</div><div class="card"><b>${st.failed || 0}</b>ناموفق</div><div class="card"><b>${st.today || 0}</b>امروز</div><div class="card"><b>${st.members || 0}</b>پروفایل فعال</div></div>${st.ready ? '' : '<p class="hint">⚠ کلید API هنوز وارد نشده؛ تا آن موقع هیچ پیامکی ارسال نمی‌شود.</p>'}${st.master === false ? '<p class="hint">⚠ کلید اصلی پیامک خاموش است.</p>' : ''}`);

  c.insertAdjacentHTML('beforeend', `<div class="f wide"><fieldset class="fs"><legend>تست اتصال</legend>
    <p class="muted">ابتدا تنظیمات را ذخیره کنید، سپس یک پیامک آزمایشی بفرستید.</p>
    <div class="row"><input id="sms_t" dir="ltr" inputmode="tel" placeholder="09123456789" maxlength="11"><button type="button" class="btn alt" id="sms_tb">ارسال پیامک آزمایشی</button></div>
    <p class="muted">پیامک‌های زمان‌دار (یادآوری اردو و هیئت، پیام زمان‌دار هیئت، یادآوری پرداخت) به یک Cron Job هر ۱۰ دقیقه نیاز دارند: <span dir="ltr">php backend/cron/sms_jobs.php</span> (راهنمای نصب).</p></fieldset></div>
  <div class="f wide"><fieldset class="fs"><legend>ارسال دستی پیامک به پروفایل‌ها</legend>
    <label for="sm_a">گیرندگان</label>
    <select id="sm_a"><option value="all">همه‌ی پروفایل‌های فعال</option><option value="camp">ثبت‌نام‌شدگان یک اردو</option><option value="incomplete">پروفایل‌های ناقص (بدون نام یا کد ملی)</option><option value="numbers">شماره‌های دلخواه</option></select>
    <div id="sm_camp" hidden><label for="sm_c">اردو</label><select id="sm_c">${camps.map(x => `<option value="${x.id}">${esc(x.title)}</option>`).join('')}</select>
      <div class="row">${[['approved', 'تأییدشده'], ['new', 'جدید'], ['reviewed', 'بررسی‌شده'], ['rejected', 'ردشده'], ['cancelled', 'لغوشده']].map(([v, l]) => `<label class="op"><input type="checkbox" class="sm_st" value="${v}" ${v === 'approved' ? 'checked' : ''}> ${l}</label>`).join('')}</div></div>
    <div id="sm_nums" hidden><label for="sm_n">شماره‌ها (هر خط یکی یا با ویرگول جدا)</label><textarea id="sm_n" dir="ltr" rows="3"></textarea></div>
    <label for="sm_t">متن پیامک (حداکثر ۵۰۰ نویسه) — {name} = نام و نام خانوادگی گیرنده</label>
    <textarea id="sm_t" maxlength="500" rows="4"></textarea>
    <div class="row"><button type="button" class="btn alt" id="sm_p">شمارش گیرندگان</button><button type="button" class="btn" id="sm_s">ارسال</button></div><p class="muted" id="sm_r"></p></fieldset></div>
  <div class="f wide"><fieldset class="fs"><legend>گزارش ارسال</legend><div id="sl"></div></fieldset></div>`);

  $('#sms_tb').onclick = async () => report(await call('sms_admin.php', { op: 'test', mobile: $('#sms_t').value }));
  const aud = () => ({ type: $('#sm_a').value, camp_id: +$('#sm_c').value || 0, statuses: [...document.querySelectorAll('.sm_st:checked')].map(x => x.value), numbers: $('#sm_n').value });
  $('#sm_a').onchange = () => { $('#sm_camp').hidden = $('#sm_a').value !== 'camp'; $('#sm_nums').hidden = $('#sm_a').value !== 'numbers'; };
  $('#sm_p').onclick = async () => {
    const r = await call('sms_admin.php', { op: 'preview', audience: aud() });
    if (r.success) $('#sm_r').textContent = r.data.count + ' گیرنده' + (r.data.sample.length ? ' — نمونه: ' + r.data.sample.join('، ') : ''); else toast(r.message, false);
  };
  $('#sm_s').onclick = async () => {
    const p = await call('sms_admin.php', { op: 'preview', audience: aud() });
    if (!p.success) return toast(p.message, false);
    if (!confirm('پیامک برای ' + p.data.count + ' نفر ارسال می‌شود. ادامه می‌دهید؟')) return;
    report(await call('sms_admin.php', { op: 'send', audience: aud(), text: $('#sm_t').value }));
    loadLog(1);
  };
  const loadLog = async (page = 1) => {
    const fc = $('#sl_c') ? $('#sl_c').value : '', fs = $('#sl_s') ? $('#sl_s').value : '';
    const r = (await call(`sms_admin.php?log=1&page=${page}&cat=${encodeURIComponent(fc)}&status=${fs}`)).data;
    if (!r) return;
    $('#sl').innerHTML = `<div class="row"><select id="sl_c"><option value="">همه‌ی دسته‌ها</option>${Object.entries(r.categories).map(([k, v]) => `<option value="${k}" ${k === fc ? 'selected' : ''}>${esc(v)}</option>`).join('')}</select>
      <select id="sl_s"><option value="">همه‌ی وضعیت‌ها</option><option value="sent" ${fs === 'sent' ? 'selected' : ''}>موفق</option><option value="failed" ${fs === 'failed' ? 'selected' : ''}>ناموفق</option></select><button type="button" class="btn alt sm" id="sl_r">نمایش</button></div>
      <div style="overflow:auto"><table><thead><tr><th>زمان</th><th>گیرنده</th><th>دسته</th><th>متن</th><th>وضعیت</th></tr></thead><tbody>${r.rows.map(x => `<tr><td>${esc(jd(x.created_at, true))}</td><td>${esc(x.name || '')}<br><small dir="ltr">${esc(x.mobile)}</small></td><td>${esc(x.category_title)}</td><td>${esc(x.body)}</td><td>${x.status === 'sent' ? '✔' : '✖ ' + esc(x.error || '')}</td></tr>`).join('') || '<tr><td colspan="5">هنوز پیامکی ثبت نشده است</td></tr>'}</tbody></table></div>
      <div class="row"><button type="button" class="btn alt sm" id="sl_prev" ${page <= 1 ? 'disabled' : ''}>قبلی</button><button type="button" class="btn alt sm" id="sl_next" ${r.rows.length < 50 ? 'disabled' : ''}>بعدی</button></div>`;
    $('#sl_r').onclick = () => loadLog(1);
    $('#sl_prev').onclick = () => loadLog(page - 1);
    $('#sl_next').onclick = () => loadLog(page + 1);
  };
  loadLog(1);
};


/** ارسال فوری پیامک هیئت (Admin / Editor / مدیر رسانه) — کلید API در دسترس این کاربران نیست */
VIEWS.__heyat_sms = async h => {
  const r = (await call('heyat_send.php?id=' + h.id)).data;
  if (!r) return;
  $('#c').innerHTML = `<form class="f wide" id="hs"><h3>ارسال پیامک هیئت «${esc(h.title)}»</h3>
    <p class="hint">پیامک برای ${r.count} عضو فعال ارسال می‌شود.${r.ready ? '' : ' ⚠ سامانه‌ی پیامک هنوز توسط مدیر آماده نشده است.'}${r.sent_at ? ' آخرین ارسال: ' + esc(jd(r.sent_at, true)) : ''}${r.sms_at ? ' — ارسال زمان‌دار: ' + esc(jd(r.sms_at, true)) : ''}${r.skip ? ' — ⚠ پیامک خودکار این هیئت غیرفعال شده است' : ''}</p>
    <label for="hs_t">متن پیامک ${r.custom ? '(پیام اختصاصی این هیئت)' : '(متن پیش‌فرض)'}</label><textarea id="hs_t" rows="5" maxlength="500">${esc(r.text)}</textarea>
    <button class="btn">ارسال به همه‌ی اعضای فعال</button> <a class="btn alt" href="#heyats">بازگشت</a></form>`;
  $('#hs').onsubmit = async e => {
    e.preventDefault();
    if (!confirm('پیامک همین حالا برای ' + r.count + ' عضو ارسال می‌شود. ادامه می‌دهید؟')) return;
    report(await call('heyat_send.php', { id: h.id, text: $('#hs_t').value }));
  };
};
