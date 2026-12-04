/** camps.js — فهرست همه‌ی اردوها با فیلتر وضعیت */
document.addEventListener('DOMContentLoaded', async () => {
  skel(byId('c')); byId('c').className = 'skel-row';
  const camps = (await api('/camps')).data || [];
  const F = { all: 'همه', open: 'ثبت‌نام فعال', upcoming: 'آینده', done: 'برگزار شده', cancelled: 'لغو شده' };
  const draw = async k => {
    const r = camps.filter(c => k === 'all' || campGroup(c) === k);
    await listSwiper(byId('c'), r.map(campCard));
    if (!r.length) byId('c').innerHTML = '<p class="muted">اردویی در این دسته نیست.</p>';
    document.querySelectorAll('#flt button').forEach(b => b.setAttribute('aria-pressed', b.dataset.k === k));
  };
  byId('flt').innerHTML = Object.entries(F).map(([k, v]) => `<button type="button" class="chip" data-k="${k}">${v}</button>`).join('');
  byId('flt').onclick = e => { if (e.target.dataset.k) draw(e.target.dataset.k); };
  draw('all');
});
