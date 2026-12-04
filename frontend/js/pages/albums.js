/** albums.js — فهرست آلبوم‌ها */
document.addEventListener('DOMContentLoaded', async () => {
  skel(byId('g'));
  await listSwiper(byId('g'), ((await api('/albums.php')).data || []).map(albumCard));
  if (!byId('g').querySelector('.swiper-slide')) byId('g').innerHTML = '<p class="muted">هنوز آلبومی منتشر نشده است.</p>';
});
