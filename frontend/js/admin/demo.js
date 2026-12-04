/* demo.js — پنل مدیریت در حالت دمو: بدون PHP/دیتابیس/سرویس پیامک.
   فعال‌سازی: فقط CFG.DEMO_MODE=true در config.js؛ خاموش/روشن از کلید «Demo» در نوار بالای پنل (لینک یا پارامتر آدرس ندارد).
   داده در localStorage همین مرورگر می‌ماند (کلید royesh_admin_demo)؛ بازنشانی با دکمهٔ نوار هشدار.
   هیچ درخواستی به سرور نمی‌رود و هیچ پیامکی واقعاً ارسال نمی‌شود. مسیر واقعی (core.js → fetch) دست‌نخورده است. */
(function () {
  const KEY = 'royesh_admin_demo', OFF = 'royesh_admin_demo_off';
  let S = null, SS = null; try { S = localStorage; SS = sessionStorage; } catch (e) {}
  // فعال‌سازی فقط از تنظیم (CFG.DEMO_MODE) و کلید Demo در نوار پنل؛ لینک/پارامتر آدرس وجود ندارد.
  // خاموش‌کردن از پنل تا بستن همین تب پایدار است (sessionStorage) و بعدش تنظیم دوباره حاکم می‌شود.
  window.ADMIN_DEMO = !!(window.CFG && CFG.DEMO_MODE) && !(SS && SS.getItem(OFF) === '1');
  if (!window.ADMIN_DEMO) return;
  const NOTE = 'شبیه‌سازی دمو — پیامک واقعی ارسال نشد';
  const EV = [['reg_created', 'registration', 'ثبت‌نام اردو ثبت شد', '{name} عزیز، ثبت‌نام شما در «{camp}» ثبت شد.'], ['reg_approved', 'registration', 'رزرو تأیید شد', '{name} عزیز، رزرو شما در «{camp}» تأیید شد.'], ['reg_rejected', 'registration', 'رزرو رد شد', ''], ['reg_cancelled', 'registration', 'رزرو لغو شد', ''], ['pay_approved', 'payment', 'پرداخت تأیید شد', '{name} عزیز، پرداخت شما برای «{camp}» تأیید شد.'], ['pay_rejected', 'payment', 'پرداخت رد شد', ''], ['camp_changed', 'camp', 'تغییر اطلاعات اردو', '{name} عزیز، اطلاعات «{camp}» تغییر کرد.'], ['camp_reminder', 'camp', 'یادآوری اردو', ''], ['heyat_reminder', 'heyat', 'یادآوری هیئت', 'هیئت «{title}» فردا ساعت {time} برگزار می‌شود.'], ['heyat_timed', 'heyat', 'پیام زمان‌دار هیئت', '']];
  const seed = () => {
    const s = { settings: { sms_master: '1' }, tpl: {}, log: [], heyats: [{ id: 1, title: 'هیئت نمونهٔ ۱', sms_skip: 0 }, { id: 2, title: 'هیئت نمونهٔ ۲', sms_skip: 0 }], hcfg: { '1:heyat_reminder': [1, 'یادآوری: هیئت «{title}» فردا ساعت {time}.'], '1:heyat_timed': [0, ''], '2:heyat_reminder': [1, ''] }, n: 0 };
    const P = [['علی', 'رضایی', '09120000001', 'مدرسه الف'], ['محمد', 'کریمی', '09120000002', 'مدرسه ب'], ['حسین', 'احمدی', '09120000003', 'مدرسه الف'], ['رضا', 'موسوی', '09120000004', 'مدرسه ج'], ['امیر', 'نوری', '0912', 'مدرسه ب']];
    s.profiles = P.map((p, i) => ({ id: i + 1, first_name: p[0], last_name: p[1], national_id: '00' + (10000000 + i * 1111), mobile: p[2], email: '', school: p[3], grade: 'دهم', field_of_study: 'ریاضی', neighborhood: 'نمونه', status: 'active', status_label: 'فعال', role_title: '', created_at: '2026-01-0' + (i + 1) + ' 10:00:00' }));
    s.camps = [{ id: 1, slug: 'demo-camp-open', title: 'اردوی نمونه (ثبت‌نام باز)', camp_status: 'upcoming', registration_status: 'open', published: 1 }, { id: 2, slug: 'demo-camp-done', title: 'اردوی نمونه (پایان‌یافته)', camp_status: 'done', registration_status: 'done', published: 1 }];
    s.media = [[1, 'تصویر نمونه ۱', 'image', 1], [2, 'تصویر نمونه ۲', 'image', 1], [3, 'ویدیوی نمونه', 'video', 2], [4, 'تصویر نمونه ۳', 'image', 3]].map(m => ({ id: m[0], title: m[1], type: m[2], path: '', url: m[2] === 'video' ? 'https://example.com/demo.mp4' : '', size: 120000 * m[0], album_id: m[3], featured: m[0] === 1 ? 1 : 0, sort_order: m[0] }));
    s.testi = [['مادر دانش‌آموز', 'والدین', 1, 1], ['دانش‌آموز نمونه', 'شرکت‌کننده', 0, 1], ['مربی نمونه', 'مربی', 1, 0]].map((t, i) => ({ id: i + 1, name: t[0], role: t[1], body: 'متن نمونهٔ دیدگاه ' + (i + 1), rating: 5 - i, approved: t[2], enabled: t[3] }));
    s.card = { number: '6037000000000000', holder: 'کانون رویش (نمونه)' };
    s.regs = [[1, 1, 'approved', 'unknown'], [2, 1, 'reviewed', 'unknown'], [3, 1, 'new', 'unknown'], [4, 1, 'rejected', 'unknown'], [1, 2, 'approved', 'attended'], [2, 2, 'approved', 'attended'], [5, 2, 'cancelled', 'absent']].map((r, i) => ({ id: i + 1, camp_id: r[1], member_id: r[0], national_id: s.profiles[r[0] - 1].national_id, status: r[2], attendance: r[3], review_note: '', note_visible: 0, tracking_code: 'DEMO-' + (100 + i), has_photo: 0, answers: {}, created_at: '2026-02-0' + (i + 1) + ' 12:00:00' }));
    EV.forEach(e => { s.tpl[e[0]] = e[3]; s.settings['sms_on_' + e[0]] = e[3] ? '1' : '0'; });
    [['reg_approved', 'demo'], ['reg_created', 'demo'], ['camp_reminder', 'draft'], ['reg_cancelled', 'failed']].forEach(([c, t], i) => s.log.push(row(s, c, t, i)));
    s.psec = { 1: { responsibilities: [{ id: 1, body: 'kanoon', title: 'مسئول آموزش', status: 'active', start_date: '2026-01-01' }], courses: [{ id: 1, title: 'دورهٔ نمونه', status: 'done' }] }, 2: { responsibilities: [{ id: 1, body: 'heyat', title: 'دبیر هیئت', status: 'active', start_date: '2026-01-01' }] } };
    s.profiles[0].is_top = 1; s.profiles[0].top_order = 1; s.profiles[0].member_rank = 'مربی ارشد';
    s.pay = [[1, 'approved', 0], [2, 'pending', 0], [3, 'pending', 0], [7, 'rejected', 1]].map((p, i) => { const r = s.regs[p[0] - 1]; return { id: i + 1, reg_id: r.id, status: p[1], archived: p[2], note: p[1] === 'rejected' ? 'رسید خوانا نبود' : '', created_at: r.created_at, approved_at: p[1] === 'approved' ? r.created_at : null }; });
    return s;
  };
  const row = (s, cat, status, i) => ({ id: ++s.n, mobile: '0912000000' + i, name: 'فرد نمونه ' + (i + 1), category: cat, body: status === 'draft' ? '' : 'پیام نمونهٔ ' + cat, status, error: status === 'demo' ? NOTE : status === 'draft' ? 'پیش‌نویس: متن خالی است؛ ارسال نشد' : 'شبیه‌سازی خطا: شماره نامعتبر', created_at: new Date(Date.now() - i * 3600e3).toISOString().slice(0, 19).replace('T', ' ') });
  let D; try { D = JSON.parse(S.getItem(KEY)); } catch (e) {} if (!D || !D.camps || !D.pay || !D.psec || !('sms_on_pay_approved' in D.settings)) D = seed(); // نسخهٔ قدیمی دادهٔ دمو (بدون اردو/رزرو) → بازسازی
  const valid = m => /^09\d{9}$/.test(m.mobile), recips = () => D.profiles.filter(valid).length;
  const save = () => { try { S.setItem(KEY, JSON.stringify(D)); } catch (e) {} };
  const ok = (data, message = '') => ({ success: true, message, data });
  const bad = message => ({ success: false, message });
  const title = Object.fromEntries(EV.map(e => [e[0], e[2]])); Object.assign(title, { broadcast: 'ارسال دستی', heyat_manual: 'ارسال فوری هیئت', test: 'تست' });
  const parts = t => ({ chars: t.length, parts: !t.length ? 0 : t.length <= 70 ? 1 : Math.ceil(t.length / 67) });
  const addLog = (cat, status, body, i) => { const r = row(D, cat, status, i || 0); r.body = body; D.log.unshift(r); };
  const hy = () => D.heyats.map(h => Object.assign({}, h, { events: [['heyat_reminder', 'یادآوری یک روز قبل'], ['heyat_timed', 'پیام زمان‌دار'], ['heyat_manual', 'ارسال فوری']].map(([k, t]) => { const c = D.hcfg[h.id + ':' + k]; return { key: k, title: t, enabled: c ? !!c[0] : true, text: c ? c[1] : (D.tpl[k === 'heyat_manual' ? 'heyat_reminder' : k] || '') }; }) }));
  const camp0 = id => (D.camps.find(c => c.id === id) || {}).title || '';
  const EXTRA = { seo: { pk: 'id', f: [] }, camp_forms: { pk: 'id', f: [] }, form_fields: { pk: 'id', f: [] }, form_options: { pk: 'id', f: [] } };
  const sch = e => (typeof SCHEMA !== 'undefined' && SCHEMA[e]) || EXTRA[e] || null;
  const nextId = (rows, pk) => rows.reduce((m, r) => Math.max(m, +r[pk] || 0), 0) + 1;
  const sampleRow = (S, i) => { const r = { [S.pk || 'id']: i, published: 1, enabled: 1, sort_order: i, created_at: '2026-03-0' + i + ' 09:00:00' }; (S.f || []).forEach(f => { const o = f.o && typeof f.o === 'object' ? Object.keys(f.o) : []; r[f.n] = o.length ? o[(i - 1) % o.length] : f.t === 'number' ? 10 * i : f.t === 'date' ? '2026-04-0' + i : f.t === 'bool' ? 1 : f.t === 'img' ? '' : f.n === 'slug' ? 'demo-' + i : (f.l || f.n) + ' نمونه ' + i; }); return r; };
  const ent = e => { if (e === 'camps') return D.camps; if (e === 'heyats') return D.heyats; D.ent = D.ent || {}; if (e === 'camp_forms') return D.ent.camp_forms || (D.ent.camp_forms = [{ id: 1, camp_id: 1, title: 'فرم ثبت‌نام اردوی نمونه', intro: 'لطفاً اطلاعات را کامل کنید.', enabled: 1 }]); if (e === 'form_fields') return D.ent.form_fields || (D.ent.form_fields = [{ id: 1, camp_id: 1, name: 'allergy', label: 'حساسیت غذایی', type: 'text', required: 0, enabled: 1, sort_order: 1 }, { id: 2, camp_id: 1, name: 'size', label: 'سایز لباس', type: 'select', required: 1, enabled: 1, sort_order: 2 }]); if (e === 'form_options') return D.ent.form_options || (D.ent.form_options = [['S', 1], ['M', 2], ['L', 3]].map(([l, i]) => ({ id: i, field_id: 2, label: l, sort_order: i }))); if (e === 'seo') return D.ent.seo || (D.ent.seo = [{ id: 1, entity: 'global', entity_id: 0, seo_title: 'رویش — عنوان سراسری نمونه', meta_description: 'توضیح متای نمونه', canonical: '', og_title: '', og_description: '', og_image: '', schema_json: '' }, { id: 2, entity: 'camp', entity_id: 1, seo_title: 'ثبت‌نام اردوی نمونه', meta_description: '', canonical: '', og_title: '', og_description: '', og_image: '', schema_json: '' }]); return D.ent[e] || (D.ent[e] = [1, 2, 3].map(i => sampleRow(SCHEMA[e], i))); };
  function handle(path, b) {
    const [p, qs] = path.split('?'), g = new URLSearchParams(qs || '');
    if (p === 'me.php') return ok({ csrf: 'demo', user: { username: 'demo', role: 'admin' }, areas: ['dashboard', 'registrations', 'camps', 'forms', 'profiles', 'profiles_manage', 'albums', 'heyats', 'media', 'testimonials', 'news', 'pages', 'menu', 'footer', 'channels', 'contacts', 'settings', 'sms', 'seo', 'users', 'logs', 'backup'] });
    if (p === 'logout.php') return ok(null);
    const camp = id => D.camps.find(c => c.id === id) || {};
    const regSms = (r, st) => { // رزرو → رویداد پیامک (فقط شبیه‌سازی)
      const ev = typeof st === 'string' && st.startsWith('pay_') ? st : { approved: 'reg_approved', rejected: 'reg_rejected', cancelled: 'reg_cancelled' }[st];
      if (!ev || D.settings.sms_master === '0' || D.settings['sms_on_' + ev] !== '1') return '';
      const pr = D.profiles.find(x => x.id === r.member_id), tpl = D.tpl[ev] || '';
      if (!pr || !valid(pr)) { addLog(ev, 'failed', '', r.id); D.log[0].error = 'شماره نامعتبر'; return ' — پیامک: شماره نامعتبر'; }
      if (!tpl) { addLog(ev, 'draft', ''); return ' — پیامک این رویداد پیش‌نویس است و ارسال نشد'; }
      addLog(ev, 'demo', tpl.replace('{name}', pr.first_name + ' ' + pr.last_name).replace('{camp}', camp(r.camp_id).title)); return ' — پیامک شبیه‌سازی شد (ارسال واقعی نیست)';
    };
    if (p === 'registrations.php') {
      if (!b) {
        if (g.has('labels')) return ok([]);
        const cs = g.get('camp'), stt = g.get('status'), qq = (g.get('q') || '').trim();
        return ok(D.regs.filter(r => (!cs || camp(r.camp_id).slug === cs) && (!stt || r.status === stt) && (!qq || r.national_id.includes(qq) || r.tracking_code.includes(qq))).map(r => Object.assign({}, r, { camp: camp(r.camp_id).title })).reverse());
      }
      if (b.op === 'delete') { const ids = (b.ids || [b.id]).map(Number), n = D.regs.length; D.regs = D.regs.filter(r => !ids.includes(r.id)); D.pay = D.pay.filter(x => !ids.includes(x.reg_id)); if (D.regs.length === n) return bad('رزرو پیدا نشد'); save(); return ok(null, 'رزرو حذف شد'); }
      const ids = b.ids || [b.id], rs = D.regs.filter(r => ids.map(Number).includes(r.id));
      if (!rs.length) return bad('رزرو پیدا نشد');
      if (b.op === 'attendance') { if (!['unknown', 'attended', 'absent'].includes(b.attendance)) return bad('وضعیت حضور نامعتبر'); rs.forEach(r => r.attendance = b.attendance); save(); return ok(null, 'وضعیت حضور ثبت شد'); }
      if (b.op === 'note') { rs[0].review_note = String(b.note || '').slice(0, 2000); rs[0].note_visible = b.visible ? 1 : 0; save(); return ok(null, 'یادداشت ذخیره شد'); }
      if (b.op) return bad('این عملیات در دمو پشتیبانی نمی‌شود');
      if (!['new', 'reviewed', 'approved', 'rejected', 'cancelled'].includes(b.status)) return bad('وضعیت نامعتبر');
      let note = ''; rs.forEach(r => { if (r.status !== b.status) { r.status = b.status; note = regSms(r, b.status) || note; } });
      save(); return ok(null, 'وضعیت رزرو تغییر کرد' + note);
    }
    if (p === 'stats.php') {
      const today = new Date().toISOString().slice(0, 10), albums = ent('albums');
      return ok({ camps: D.camps.length, open_camps: D.camps.filter(c => c.registration_status === 'open').length, registrations: D.regs.length, new: D.regs.filter(r => r.status === 'new').length, today: D.regs.filter(r => r.created_at.startsWith(today)).length, albums: albums.length, media: D.media.length, members: D.profiles.length, users: ent('users').length,
        daily: [...Array(7)].map((_, i) => { const d = new Date(Date.now() - (6 - i) * 864e5).toISOString().slice(0, 10); return { d, n: D.regs.filter(r => r.created_at.startsWith(d)).length }; }),
        per_camp: D.camps.map(c => ({ title: c.title, n: D.regs.filter(r => r.camp_id === c.id && r.status !== 'cancelled').length, capacity: 30 })),
        recent: D.log.slice(0, 5).map(l => ({ created_at: l.created_at, action: 'sms_' + l.status, detail: l.category })),
        system: { php: 'دمو (بدون PHP)', mysql: 'دمو', version: (window.CFG && CFG.VERSION) || 'demo', https: true, gd: true, zip: true, debug: false, storage_ok: true, private_ok: true, uploads_ok: true, upload_max: '8M', post_max: '8M', disk_free_mb: 1024 } });
    }
    if (p === 'media.php') {
      if (!b) { const t = g.get('type'), qq = g.get('q'), al = g.get('album_id'); let m = D.media.filter(x => (!t || x.type === t) && (!qq || x.title.includes(qq)) && (!al || String(x.album_id) === al)); if (g.get('sort') === 'order') m = m.slice().sort((x, y) => x.sort_order - y.sort_order); return ok(m); }
      const m = D.media.find(x => x.id === +b.id);
      if (b.op === 'add_video_url') { if (!/^https?:\/\//.test(b.url || '')) return bad('نشانی ویدیو معتبر نیست'); D.media.push({ id: nextId(D.media, 'id'), title: b.title || 'ویدیو', type: 'video', path: '', url: b.url, size: 0, album_id: +b.album_id || 0, featured: 0, sort_order: D.media.length + 1 }); save(); return ok(null, 'ویدیو افزوده شد (نمایشی)'); }
      if (!m) return bad('رسانه پیدا نشد');
      if (b.op === 'delete') { D.media.splice(D.media.indexOf(m), 1); save(); return ok(null, 'حذف شد'); }
      if (b.op === 'rename') { m.title = String(b.title || '').slice(0, 200); save(); return ok(null, 'نام ذخیره شد'); }
      if (b.op === 'feature') { m.featured = +b.value ? 1 : 0; save(); return ok(null, 'ذخیره شد'); }
      if (b.op === 'set_cover') { D.media.filter(x => x.album_id === m.album_id).forEach(x => x.cover = x === m ? 1 : 0); save(); return ok(null, 'کاور آلبوم تعیین شد'); }
      return bad('عملیات رسانه نامعتبر است');
    }
    if (p === 'payments_admin.php') {
      if (!b && g.has('card')) return ok(D.card);
      if (!b) { const c = g.get('cat') || 'reserved', lab = { pending: 'در انتظار بررسی', approved: 'تأییدشده', rejected: 'ردشده' }; return ok(D.pay.filter(x => c === 'old' ? x.archived || x.status === 'rejected' : !x.archived && (c === 'approved' ? x.status === 'approved' : x.status === 'pending')).map(x => { const r = D.regs.find(y => y.id === x.reg_id) || {}, pr = D.profiles.find(y => y.id === r.member_id) || {}; return Object.assign({}, x, { name: ((pr.first_name || '') + ' ' + (pr.last_name || '')).trim(), national_id: r.national_id, camp: camp0(r.camp_id), code: r.tracking_code, status_label: lab[x.status] }); })); }
      if (b.op === 'card') { if (!/^\d{16}$/.test(String(b.number || '').replace(/\D/g, ''))) return bad('شمارهٔ کارت باید ۱۶ رقم باشد'); D.card = { number: String(b.number), holder: String(b.holder || '') }; save(); return ok(null, 'اطلاعات کارت ذخیره شد'); }
      const x = D.pay.find(y => y.id === +b.id); if (!x) return bad('رسید پیدا نشد');
      const rg = D.regs.find(y => y.id === x.reg_id); let sm = '';
      if (b.op === 'approve') { const ch = x.status !== 'approved'; x.status = 'approved'; x.archived = 0; x.note = ''; x.approved_at = new Date().toISOString().slice(0, 19).replace('T', ' '); if (ch && rg) sm = regSms(rg, 'pay_approved'); }
      else if (b.op === 'reject') { const ch = x.status !== 'rejected'; x.status = 'rejected'; x.note = String(b.note || '').slice(0, 500); x.approved_at = null; if (ch && rg) sm = regSms(rg, 'pay_rejected'); }
      else if (b.op === 'archive') x.archived = 1; else return bad('عملیات رسید نامعتبر است');
      save(); return ok(null, 'انجام شد' + sm);
    }
    if (p === 'testimonials_admin.php') {
      if (!b) return ok(D.testi);
      const t = D.testi.find(x => x.id === +b.id); if (!t) return bad('دیدگاه پیدا نشد');
      if (b.op === 'delete') D.testi.splice(D.testi.indexOf(t), 1); else if (b.op === 'approve') t.approved = 1; else if (b.op === 'hide') t.enabled = 0; else if (b.op === 'show') t.enabled = 1; else return bad('عملیات نامعتبر');
      save(); return ok(null, 'انجام شد');
    }
    if (p === 'camp_access.php') {
      if (!b) { const a = (D.access || {})[g.get('user_id')] || {}; return ok({ camp_ids: a.camp_ids || [], album_ids: a.album_ids || [] }); }
      const cs = (b.camp_ids || []).map(Number), als = (b.album_ids || []).map(Number);
      if (cs.some(i => !D.camps.some(c => c.id === i)) || als.some(i => !ent('albums').some(a => a.id === i))) return bad('شناسهٔ اردو یا آلبوم نامعتبر است');
      (D.access = D.access || {})[b.user_id] = { camp_ids: cs, album_ids: als }; save(); return ok(null, 'دسترسی ذخیره شد');
    }
    if (p === 'settings.php') { if (b) { Object.assign(D.settings, b.settings || b); save(); return ok(null, 'ذخیره شد (فقط در دمو؛ سرور واقعی تغییر نکرد)'); } return ok({ demo_mode: D.settings.demo_mode ?? '1' }); }
    if (p === 'profile/user.php') {
      const id = +g.get('id'), pr = D.profiles.find(x => x.id === id), sec = g.get('section') || 'profile';
      if (!pr) return bad('پروفایل پیدا نشد');
      const L = (D.psec = D.psec || {}), mine = (k) => ((L[id] = L[id] || {})[k] = L[id][k] || []);
      const lbl = { active: 'فعال', ended: 'پایان‌یافته', done: 'گذرانده', ongoing: 'در حال گذراندن', pending: 'در انتظار تأیید', approved: 'تأییدشده' }, dec = it => Object.assign({ body_label: '', organizer: '', result: '', course_date: '', doc_id: null, unit: '' }, it, { status_label: lbl[it.status] || it.status || '', body_label: { kanoon: 'کانون', heyat: 'هیئت' }[it.body] || '' }), mineD = k => mine(k).map(dec), lab = { active: 'فعال', suspended: 'معلق', archived: 'بایگانی‌شده' }, rl = { new: 'جدید', reviewed: 'بررسی‌شده', approved: 'تأییدشده', rejected: 'ردشده', cancelled: 'لغوشده' }, al = { unknown: 'نامشخص', attended: 'حاضر', absent: 'غایب' };
      if (sec === 'profile') {
        const F = [['first_name', 'نام'], ['last_name', 'نام خانوادگی'], ['father_name', 'نام پدر'], ['national_id', 'کد ملی'], ['birth_date', 'تاریخ تولد'], ['gender', 'جنسیت'], ['mobile', 'موبایل'], ['email', 'ایمیل'], ['emergency_phone', 'تلفن اضطراری'], ['address', 'نشانی'], ['neighborhood', 'محله'], ['city', 'شهر'], ['school', 'مدرسه'], ['grade', 'پایه'], ['field_of_study', 'رشته']];
        const fields = F.map(([k, l]) => ({ key: k, label: l, value: pr[k] || null, raw: pr[k] ?? null, level: 'private', level_label: 'خصوصی', masked: false, editable: true })).concat([{ key: 'internal_note', label: 'یادداشت داخلی', value: pr.internal_note || null, raw: pr.internal_note ?? null, level: 'admin', level_label: 'فقط مدیر', masked: false, editable: true }]);
        const regs = D.regs.filter(r => r.member_id === id);
        return ok({ header: { id, avatar_id: null, first_name: pr.first_name, last_name: pr.last_name, full_name: pr.first_name + ' ' + pr.last_name, username: pr.mobile, mobile: pr.mobile, email: pr.email || null, joined_at: pr.created_at, status: pr.status, status_label: lab[pr.status], role: pr.staff_link ? 'staff' : 'member', role_title: pr.role_title || '', last_login_at: null, last_activity_at: null, member_rank: pr.member_rank || null, is_top: pr.is_top ? 1 : 0, responsibilities: mineD('responsibilities').filter(x => x.status === 'active').map(x => ({ title: x.title, body: x.body, body_label: x.body_label })) },
          stats: { camps: new Set(regs.filter(r => r.status !== 'cancelled').map(r => r.camp_id)).size, attended: new Set(regs.filter(r => r.attendance === 'attended').map(r => r.camp_id)).size, registrations: regs.length, activities: mine('activities').length, responsibilities: mine('responsibilities').length, courses: mine('courses').length, books: mine('books').length, achievements: mine('achievements').filter(x => x.status === 'approved').length }, fields, bio: pr.bio || null, interests: pr.interests || null,
          education: { current: { school: pr.school, grade: pr.grade, field_of_study: pr.field_of_study }, history: [] },
          meta: { levels: { public: 'عمومی', private: 'خصوصی', staff: 'کارکنان', admin: 'فقط مدیر' }, gender: { male: 'مرد', female: 'زن' }, statuses: lab }, viewer: { type: 'admin', can_manage: true, can_rank: true }, staff_link: pr.staff_link || null, lists: { users: ent('users').map(u => ({ id: u.id, username: u.username })) } });
      }
      if (sec === 'registrations') {
        const rid = +g.get('reg') || 0, rows = D.regs.filter(r => r.member_id === id && (!rid || r.id === rid)).reverse();
        if (rid && !rows.length) return bad('رزرو پیدا نشد');
        const pay = r => { const x = D.pay.find(y => y.reg_id === r.id); return x ? { status: x.status, label: { pending: 'در انتظار بررسی', approved: 'تأییدشده', rejected: 'ردشده' }[x.status] } : null; };
        return ok({ items: rows.map(r => { const c = D.camps.find(x => x.id === r.camp_id) || {}; const it = { id: r.id, code: 'R' + String(r.id).padStart(6, '0'), camp: { id: c.id, title: c.title, slug: c.slug, cover: null, start: null, end: null, location: '' }, status: r.status, status_label: rl[r.status], review_label: r.status === 'new' ? 'در انتظار بررسی' : r.status === 'cancelled' ? 'لغوشده' : 'بررسی‌شده', attendance: r.attendance, attendance_label: al[r.attendance], final_label: rl[r.status], created_at: r.created_at, reviewed_at: null, note_visible: r.note_visible, review_note: r.review_note, payment: pay(r) }; if (rid) { it.answers = []; it.photo = null; } return it; }) });
      }
      if (sec === 'activities') return ok({ items: mineD('activities'), meta: { kinds: { camp: 'اردو', event: 'مراسم', other: 'سایر' }, statuses: { active: 'فعال', done: 'پایان‌یافته' } } });
      if (sec === 'responsibilities') { const a = mineD('responsibilities'); return ok({ current: a.filter(x => x.status === 'active'), history: a.filter(x => x.status !== 'active'), meta: { bodies: { kanoon: 'کانون', heyat: 'هیئت' }, statuses: { active: 'فعال', ended: 'پایان‌یافته' }, types: ent('responsibility_types') } }); }
      if (sec === 'courses') return ok({ items: mineD('courses'), meta: { statuses: { done: 'گذرانده', ongoing: 'در حال گذراندن' } } });
      if (sec === 'books') return ok({ items: mineD('books'), meta: {} });
      if (sec === 'achievements') return ok({ items: mineD('achievements'), meta: { kinds: { award: 'جایزه', other: 'سایر' }, statuses: { pending: 'در انتظار تأیید', approved: 'تأییدشده' } } });
      if (sec === 'documents') return ok({ items: mineD('documents'), meta: { categories: { id: 'مدارک هویتی', other: 'سایر' }, visibility: { private: 'خصوصی', staff: 'کارکنان' } } });
      if (sec === 'images') return ok({ items: mineD('images') });
      if (sec === 'notifications') return ok({ items: mineD('notifications'), unread: mineD('notifications').filter(x => !x.read).length });
      if (sec === 'timeline') return ok({ items: mineD('timeline') });
      if (sec === 'history') return ok({ items: mineD('history') });
      if (sec === 'security') return ok({ last_login_at: null, last_activity_at: null, password_changed_at: pr.password_changed_at || null, status: pr.status, sessions: pr.sessions === undefined ? [{ id: 1, device: 'مرورگر نمونه', ip: '10.0.*.*', created_at: pr.created_at, last_seen_at: pr.created_at, current: false }] : pr.sessions });
      return bad('بخش نامعتبر');
    }
    if (p === 'profile/top.php') {
      const fmt = x => { const rs = ((D.psec || {})[x.id] || {}).responsibilities || [], j = b => rs.filter(r => r.status === 'active' && r.body === b).map(r => r.title).join('، '); return { id: x.id, name: x.first_name + ' ' + x.last_name, avatar_id: null, rank: x.member_rank || '', heyat: j('heyat'), kanoon: j('kanoon'), is_top: x.is_top ? 1 : 0 }; };
      if (b) { if (b.op !== 'reorder' || !Array.isArray(b.ids)) return bad('درخواست نامعتبر'); b.ids.forEach((mid, i) => { const x = D.profiles.find(y => y.id === +mid && y.is_top); if (x) x.top_order = i + 1; }); save(); return ok(null, 'ترتیب ذخیره شد'); }
      const qq = (g.get('q') || '').trim();
      return ok({ top: D.profiles.filter(x => x.is_top && x.status !== 'archived').sort((x, y) => (x.top_order || 99) - (y.top_order || 99)).map(fmt), candidates: D.profiles.filter(x => !x.is_top && x.status === 'active' && (!qq || (x.first_name + ' ' + x.last_name).includes(qq))).slice(0, 30).map(fmt) });
    }
    if (p === 'profile/manage.php') {
      const sec = b && b.section, op = b && b.op, dt = (b && b.data) || {}, id = +(b && b.member_id), pr = D.profiles.find(x => x.id === id);
      if (!b) return bad('درخواست نامعتبر');
      if (sec === 'broadcast' && op === 'send') { const t = String(dt.text || dt.body || '').trim(); if (!t) { addLog('broadcast', 'draft', ''); save(); return ok(null, 'متن خالی است؛ پیش‌نویس ثبت شد و پیامکی ارسال نشد'); } addLog('broadcast', 'demo', t); save(); return ok(null, 'شبیه‌سازی شد؛ ' + NOTE); }
      if (sec === 'member' && op === 'create') {
        if (!String(dt.first_name || '').trim() || !String(dt.last_name || '').trim()) return bad('نام و نام خانوادگی الزامی است');
        if (!valid({ mobile: String(dt.mobile || '') })) return bad('شمارهٔ موبایل معتبر نیست');
        if (D.profiles.some(x => x.mobile === dt.mobile)) return bad('این شماره قبلاً ثبت شده است');
        const n = Object.assign({ status: 'active', status_label: 'فعال', role_title: '', national_id: '', email: '', school: '', grade: '', field_of_study: '', neighborhood: '' }, dt, { id: nextId(D.profiles, 'id'), created_at: new Date().toISOString().slice(0, 19).replace('T', ' ') });
        D.profiles.push(n); save(); return ok({ id: n.id }, 'پروفایل ساخته شد');
      }
      if (!pr) return bad('پروفایل پیدا نشد');
      if (sec === 'member') {
        const LB = { active: 'فعال', suspended: 'معلق', archived: 'بایگانی‌شده' }, setSt = st => { pr.status = st; pr.status_label = LB[st]; };
        if (op === 'update') { if ('mobile' in dt && (!valid({ mobile: String(dt.mobile) }) || D.profiles.some(x => x.id !== id && x.mobile === dt.mobile))) return bad('شمارهٔ موبایل نامعتبر یا تکراری است'); Object.assign(pr, dt, { id }); save(); return ok(null, 'ذخیره شد'); }
        if (op === 'set_status') { if (!LB[dt.status]) return bad('وضعیت نامعتبر'); setSt(dt.status); save(); return ok(null, 'وضعیت تغییر کرد'); }
        if (op === 'archive') { setSt('archived'); save(); return ok(null, 'بایگانی شد'); }
        if (op === 'restore') { setSt('active'); save(); return ok(null, 'بازیابی شد'); }
        if (op === 'delete') { const rid = D.regs.filter(r => r.member_id === id).map(r => r.id); D.regs = D.regs.filter(r => r.member_id !== id); D.pay = D.pay.filter(x => !rid.includes(x.reg_id)); D.profiles.splice(D.profiles.indexOf(pr), 1); delete (D.psec || {})[id]; save(); return ok(null, 'حذف شد'); }
        if (op === 'set_top') { pr.is_top = dt.is_top ?? dt.value ? 1 : 0; save(); return ok(null, 'ذخیره شد'); }
        if (op === 'set_rank') { pr.member_rank = String(dt.member_rank ?? dt.rank ?? '').slice(0, 60); save(); return ok(null, 'ذخیره شد'); }
        if (op === 'revoke_sessions') { pr.sessions = []; save(); return ok(null, 'نشست‌ها بسته شد'); }
        if (op === 'reset_password') { pr.password_changed_at = new Date().toISOString().slice(0, 19).replace('T', ' '); save(); return ok(null, 'نمایشی: رمز واقعی تغییر نکرد؛ فقط تاریخ ثبت شد'); }
        if (op === 'link_staff') { const u = ent('users').find(x => x.id === +dt.user_id); if (!u) return bad('کاربر پیدا نشد'); pr.staff_link = { user_id: u.id, username: u.username, role: u.role || 'editor', active: 1 }; pr.role_title = 'کارمند'; save(); return ok(null, 'متصل شد'); }
        if (op === 'set_panel_role') { if (!pr.staff_link) return bad('ابتدا پروفایل را به کاربر پنل وصل کنید'); pr.staff_link.role = String(dt.role || ''); save(); return ok(null, 'نقش ذخیره شد'); }
        if (op === 'avatar' || op === 'remove_avatar') return ok(null, 'نمایشی: تصویر واقعی ذخیره نشد');
        return bad('عملیات «' + op + '» برای پروفایل تعریف نشده است');
      }
      const LS = ['activities', 'responsibilities', 'courses', 'books', 'achievements', 'documents', 'images', 'timeline', 'notifications', 'history'];
      if (!LS.includes(sec)) return bad('بخش «' + sec + '» نامعتبر است');
      const L = ((D.psec = D.psec || {})[id] = D.psec[id] || {}), arr = (L[sec] = L[sec] || []), it = arr.find(x => x.id === +b.id);
      if (op === 'create' || op === 'upload') { const n = Object.assign({ status: sec === 'responsibilities' ? 'active' : 'active' }, dt, { id: nextId(arr, 'id'), created_at: new Date().toISOString().slice(0, 19).replace('T', ' ') }); arr.push(n); save(); return ok({ id: n.id }, op === 'upload' ? 'رکورد نمایشی ساخته شد؛ فایلی ذخیره نشد' : 'افزوده شد'); }
      if (!it) return bad('مورد پیدا نشد');
      if (op === 'save') Object.assign(it, dt, { id: it.id }); else if (op === 'delete') arr.splice(arr.indexOf(it), 1); else if (op === 'end') { it.status = 'ended'; it.end_date = dt.end_date || new Date().toISOString().slice(0, 10); } else if (op === 'review') it.status = dt.status || 'approved'; else return bad('عملیات «' + op + '» تعریف نشده است');
      save(); return ok(null, 'انجام شد');
    }
    if (p === 'profile/users.php') { const qq = (g.get('q') || '').trim(); const rows = D.profiles.filter(x => !qq || (x.first_name + ' ' + x.last_name + x.mobile + x.national_id).includes(qq)); return ok({ total: rows.length, rows, page: 1 }); }
    if (p === 'crud.php') {
      const e = b ? b.e : g.get('e');
      if (!b) {
      if (e === 'settings') return ok(Object.entries(D.settings).map(([k, v]) => ({ k, v })));
      if (!sch(e)) return bad('بخش «' + e + '» در پنل تعریف نشده است');
      return ok(ent(e).filter(r => [...g.entries()].every(([k, v]) => !k.startsWith('f_') || String(r[k.slice(2)] ?? '') === v)));
      }
      if (e === 'settings' && b.data && b.data.k === 'demo_mode') { D.settings.demo_mode = String(b.data.v ?? ''); save(); if (D.settings.demo_mode === '0') { try { SS.setItem(OFF, '1'); } catch (x) {} window.ADMIN_DEMO = false; } return ok(null, 'ذخیره شد'); }
      if (e === 'settings' && b.data && typeof b.data.k === 'string') { D.settings[b.data.k] = String(b.data.v ?? ''); if (b.data.k.startsWith('sms_tpl_')) D.tpl[b.data.k.slice(8)] = String(b.data.v ?? '').trim(); save(); return ok(null, 'ذخیره شد'); }
      if (!sch(e)) return bad('بخش «' + e + '» در پنل تعریف نشده است');
      const rows = ent(e), pk = sch(e).pk || 'id', find = id => rows.find(r => String(r[pk]) === String(id));
      if (b.op === 'delete') { const i = rows.findIndex(r => String(r[pk]) === String(b.id)); if (i < 0) return bad('مورد پیدا نشد'); const [x] = rows.splice(i, 1); if (e === 'camps') { D.regs = D.regs.filter(r => r.camp_id !== x.id); const fl = ent('form_fields').filter(f => f.camp_id === x.id).map(f => f.id); D.ent.form_fields = ent('form_fields').filter(f => f.camp_id !== x.id); D.ent.form_options = ent('form_options').filter(o => !fl.includes(o.field_id)); D.ent.camp_forms = ent('camp_forms').filter(f => f.camp_id !== x.id); }
        if (e === 'form_fields') D.ent.form_options = ent('form_options').filter(o => o.field_id !== x.id); if (e === 'heyats') Object.keys(D.hcfg).filter(k => k.startsWith(x.id + ':')).forEach(k => delete D.hcfg[k]); save(); return ok(null, 'حذف شد'); }
      if (b.op === 'reorder') { (b.ids || []).forEach((id, i) => { const r = find(id); if (r) r.sort_order = i + 1; }); rows.sort((p, q) => (p.sort_order ?? 9999) - (q.sort_order ?? 9999)); save(); return ok(null, 'ترتیب ذخیره شد'); }
      if (b.op === 'duplicate') { const r = find(b.id); if (!r) return bad('مورد پیدا نشد'); const c = Object.assign({}, r, { [pk]: nextId(rows, pk), published: 0, sort_order: rows.length + 1 }); if (c.slug) c.slug += '-copy'; if (c.title) c.title += ' (کپی)'; rows.push(c); save(); return ok(null, 'کپی شد'); }
      if (b.op) return bad('عملیات «' + b.op + '» برای این بخش در دمو تعریف نشده است');
      if (!b.data || typeof b.data !== 'object') return bad('دادهٔ ذخیره نامعتبر است');
      if (e === 'camp_forms' && !b.id) { const ex = rows.find(r => +r.camp_id === +b.data.camp_id); if (ex) { Object.assign(ex, b.data); save(); return ok(ex, 'ذخیره شد'); } }
      if (e === 'seo') { if (!['global', 'page', 'camp', 'album', 'news'].includes(b.data.entity)) return bad('نوع SEO نامعتبر است'); if (b.data.schema_json) { try { JSON.parse(b.data.schema_json); } catch (x) { return bad('Schema باید JSON معتبر باشد'); } } if (!b.id) { const ex = rows.find(r => r.entity === b.data.entity && +r.entity_id === +b.data.entity_id); if (ex) { Object.assign(ex, b.data); save(); return ok(ex, 'ذخیره شد'); } } }
      if (b.id) { const r = find(b.id); if (!r) return bad('مورد پیدا نشد'); Object.assign(r, b.data); save(); return ok(r, 'ذخیره شد'); }
      const n = Object.assign({ published: 1 }, b.data, { [pk]: nextId(rows, pk), sort_order: rows.length + 1, created_at: new Date().toISOString().slice(0, 19).replace('T', ' ') }); rows.push(n); save(); return ok(n, 'ایجاد شد');
    }
    if (p === 'heyat_send.php') {
      const h = D.heyats.find(x => x.id === +(b ? b.id : g.get('id')));
      if (!h) return bad('هیئت پیدا نشد');
      const c = hy().find(x => x.id === h.id).events[2];
      if (!b) return ok({ text: c.text, count: recips(), ready: true, demo: true });
      const t = String(b.text || c.text).trim();
      if (!t) { addLog('heyat_manual', 'draft', '', 0); save(); return ok(null, 'متن خالی است؛ پیش‌نویس ثبت شد و پیامکی ارسال نشد'); }
      addLog('heyat_manual', 'demo', t); save(); return ok(null, 'شبیه‌سازی شد؛ ' + NOTE);
    }
    if (p !== 'sms_admin.php') return bad('این بخش در حالت دمو پشتیبانی نمی‌شود');
    if (!b) {
      if (g.has('catalog')) return ok({ events: EV.map(e => ({ key: e[0], group: e[1], title: e[2], text: e[3], vars: '{name} {camp} {title} {time}', cron: false, on_key: 'sms_on_' + e[0], tpl_key: 'sms_tpl_' + e[0] })), groups: { registration: 'ثبت‌نام اردو', camp: 'اردو', heyat: 'هیئت‌ها' } });
      if (g.has('stats')) { const n = s => D.log.filter(r => r.status === s).length; return ok({ sent: 0, failed: n('failed'), today: D.log.length, members: D.profiles.length, ready: true, master: D.settings.sms_master !== '0', demo: true }); }
      if (g.has('drafts')) return ok({ drafts: EV.filter(e => !D.tpl[e[0]]).map(e => ({ key: e[0], title: e[2], default: e[3], vars: '{name} {camp}', on: D.settings['sms_on_' + e[0]] === '1' })) });
      if (g.has('heyats')) return ok({ heyats: hy() });
      if (g.has('log')) { let r = D.log.filter(x => (!g.get('cat') || x.category === g.get('cat')) && (!g.get('status') || x.status === g.get('status'))); const pg = +g.get('page') || 1; return ok({ rows: r.slice((pg - 1) * 50, pg * 50).map(x => Object.assign({ category_title: title[x.category] || x.category }, x)), categories: title, page: pg }); }
      return bad('درخواست نامعتبر');
    }
    const t = String(b.text || '').trim();
    switch (b.op) {
      case 'save_draft': if (!title[b.event]) return bad('رویداد نامعتبر'); D.tpl[b.event] = t; D.settings['sms_tpl_' + b.event] = t; save(); return ok(null, t ? 'متن ذخیره شد' : 'متن خالی ماند؛ همچنان پیش‌نویس است');
      case 'save_heyat': if (!D.heyats.some(h => h.id === b.heyat_id) || t.length > 500) return bad('ورودی نامعتبر'); D.hcfg[b.heyat_id + ':' + b.event] = [b.enabled ? 1 : 0, t]; save(); return ok(null, t ? 'تنظیمات این هیئت ذخیره شد' : 'ذخیره شد؛ متن خالی است و این مورد پیش‌نویس می‌ماند');
      case 'preview': return ok({ count: recips(), invalid: D.profiles.length - recips(), len: parts(t), demo: true, sample: ['فرد نمونه ۱', 'فرد نمونه ۲'] });
      case 'test': addLog('test', 'demo', 'پیامک آزمایشی'); save(); return ok(null, 'شبیه‌سازی شد؛ ' + NOTE);
      case 'send': if (!t) { addLog('broadcast', 'draft', ''); save(); return ok(null, 'متن خالی است؛ پیش‌نویس ثبت شد و پیامکی ارسال نشد', { draft: true }); } if (t.length < 3 || t.length > 500) return bad('متن پیامک باید بین ۳ تا ۵۰۰ کاراکتر باشد'); addLog('broadcast', 'demo', t); save(); return ok({ sent: 0 }, 'شبیه‌سازی شد برای ' + (recips()) + ' نفر؛ ' + NOTE);
    }
    return bad('عملیات نامعتبر');
  }
  window.demoUpload = (path, fd) => {
    if (path === 'profile/manage.php') return Promise.resolve(handle(path, { member_id: +fd.get('member_id'), section: fd.get('section'), op: fd.get('op'), id: +fd.get('id') || 0, data: JSON.parse(fd.get('data') || '{}') }));
    if (path !== 'media.php' && path !== 'upload.php') return Promise.resolve(bad('آپلود برای این بخش در دمو تعریف نشده است'));
    const f = [...fd.values()].find(v => v && typeof v === 'object' && 'name' in v);
    if (!f) return Promise.resolve(bad('فایلی انتخاب نشده است'));
    D.media.push({ id: nextId(D.media, 'id'), title: String(fd.get('title') || f.name), type: /^video/.test(f.type) ? 'video' : 'image', path: '', url: '', size: f.size || 0, album_id: +fd.get('album_id') || 0, featured: 0, sort_order: D.media.length + 1 }); save();
    return Promise.resolve(ok(null, 'رکورد نمایشی ساخته شد؛ فایلی روی سرور ذخیره نشد'));
  };
  document.addEventListener('click', e => { // پشتیبان/خروجی در دمو: فایل نمایشی محلی، بدون تماس با سرور
    const a = e.target.closest && e.target.closest('a[href]'); if (!a || !/(backup|registrations)\.php/.test(a.getAttribute('href')) ) return;
    e.preventDefault(); const bk = /backup/.test(a.href), blob = new Blob([bk ? JSON.stringify(D, null, 1) : 'id,camp,national_id,status\n' + D.regs.map(r => [r.id, camp0(r.camp_id), r.national_id, r.status].join(',')).join('\n')], { type: 'text/plain' });
    const u = document.createElement('a'); u.href = URL.createObjectURL(blob); u.download = bk ? 'demo-backup.json' : 'demo-registrations.csv'; u.click(); alert('نمایشی: این فایل از دادهٔ دمو ساخته شد؛ پشتیبان یا خروجی واقعی نیست.');
  }, true);
  window.demoCall = (path, body) => Promise.resolve(handle(path, body));
  document.addEventListener('DOMContentLoaded', () => {
    document.body.insertAdjacentHTML('afterbegin', '<div role="status" style="background:#fff3cd;color:#664d03;padding:8px 12px;font-size:14px;text-align:center">🧪 حالت دمو: داده فقط در همین مرورگر می‌ماند و پیامک واقعی ارسال نمی‌شود. <button type="button" id="demo-reset" class="btn alt" style="min-height:32px;padding:2px 10px">بازنشانی دادهٔ دمو</button> <small>(خاموش/روشن‌کردن از کلید Demo در نوار بالای پنل)</small></div>');
    const r = document.getElementById('demo-reset'); if (r) r.onclick = () => { if (!confirm('همهٔ داده‌های دمو به حالت اولیه برگردد؟')) return; try { S.removeItem(KEY); } catch (e) {} location.reload(); };
  });
})();
