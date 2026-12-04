/** channels.js — کانال‌ها و شبکه‌های اجتماعی */
document.addEventListener('DOMContentLoaded', async () => {
  const rows = ((await api('/channels.php')).data || []).map(x => `<a class="card hov" href="${esc(safeUrl(x.url))}" target="_blank" rel="noopener"><div class="bd"><h3>${esc(x.title)}</h3><small dir="ltr">${esc(x.url)}</small></div></a>`);
  await listSwiper(byId('g'), rows);
  if (!rows.length) byId('g').innerHTML = '<p class="muted">کانالی ثبت نشده است.</p>';
});
