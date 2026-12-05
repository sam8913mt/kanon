/** users.js — تعیین بخش‌ها، اردوها و آلبوم‌های مجاز هر Editor/مدیر رسانه (کاربران خودشان با crud عمومی مدیریت می‌شوند) */
VIEWS.__access = async user => {
  const camps = (await list('camps')).data || [];
  const albums = (await list('albums')).data || [];
  const acc = (await call('camp_access.php?user_id=' + user.id)).data || {};
  const cur = new Set(acc.camp_ids || []), curA = new Set(acc.album_ids || []);
  const asg = new Set(acc.assignable || []), curR = new Set(acc.areas || []), def = acc.areas == null;
  const secs = NAV_GROUPS.map(([g, it]) => { const m = new Map(); it.filter(n => asg.has(n[2])).forEach(n => m.set(n[2], (m.get(n[2]) || []).concat(n[1]))); return m.size ? `<h4>${g}</h4>` + [...m].map(([a, t]) => `<label class="op"><input type="checkbox" data-area value="${a}" ${curR.has(a) ? 'checked' : ''}${def ? ' disabled' : ''}> ${esc(t.join(' / '))}</label>`).join('') : ''; }).join('');
  $('#c').innerHTML = `<form class="f wide" id="ac"><h3>بخش‌های پنل برای «${esc(user.username)}»</h3>
    <label class="op"><input type="checkbox" id="adef" ${def ? 'checked' : ''}> پیش‌فرض نقش (${user.role === 'media' ? 'مدیر رسانه' : 'ویرایشگر'})</label>
    <p class="hint">با برداشتن تیک پیش‌فرض، فقط بخش‌های انتخاب‌شده در منوی این کاربر دیده می‌شود و در سرور هم اعمال می‌شود. «کاربران پنل» و «Backup» همیشه فقط برای Admin است. دسترسی «هیئت‌ها» شامل ارسال و زمان‌بندی پیامک هیئت هم هست.</p>${secs}
    <h3>اردوهای مجاز برای «${esc(user.username)}»</h3>
    <p class="hint">این کاربر فقط اردوهای انتخاب‌شده (و اردوهایی که خودش می‌سازد) را می‌بیند و مدیریت می‌کند.</p>
    ${camps.map(c => `<label class="op"><input type="checkbox" value="${c.id}" ${cur.has(c.id) ? 'checked' : ''}> ${esc(c.title)}</label>`).join('') || '<p>اردویی نیست.</p>'}
    <h3>آلبوم‌های مجاز</h3><p class="hint">Editor فقط آلبوم‌های انتخاب‌شده (و آلبوم‌هایی که خودش می‌سازد) و رسانه‌های آن‌ها را مدیریت می‌کند. آلبوم‌های قدیمی تا انتخاب در اینجا فقط برای Admin قابل مدیریت‌اند.</p>
    ${albums.map(a => `<label class="op"><input type="checkbox" data-album value="${a.id}" ${curA.has(a.id) ? 'checked' : ''}> ${esc(a.title)}</label>`).join('') || '<p>آلبومی نیست.</p>'}
    <button class="btn">ذخیره</button> <a class="btn alt" href="#users">بازگشت</a></form>`;
  $('#adef').onchange = e => document.querySelectorAll('#ac input[data-area]').forEach(i => { i.disabled = e.target.checked; });
  $('#ac').onsubmit = async e => {
    e.preventDefault();
    const ids = [...document.querySelectorAll('#ac input:checked:not([data-album]):not([data-area]):not(#adef)')].map(i => +i.value);
    const aids = [...document.querySelectorAll('#ac input[data-album]:checked')].map(i => +i.value);
    report(await call('camp_access.php', { user_id: user.id, camp_ids: ids, album_ids: aids, areas: $('#adef').checked ? null : [...document.querySelectorAll('#ac input[data-area]:checked')].map(i => i.value) }));
  };
};
