/** news.js — فهرست اخبار */
document.addEventListener('DOMContentLoaded', async () => {
  skel(byId('g'));
  await listSwiper(byId('g'), ((await api('/news.php')).data || []).map(newsCard));
  if (!byId('g').querySelector('.swiper-slide')) byId('g').innerHTML = '<p class="muted">خبری منتشر نشده است.</p>';
});
