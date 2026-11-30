/*
 * Skrip utama (halaman publik dan panel admin).
 * - Tombol "Menu" (halaman publik) dan menu lipat di HP (admin)
 * - Tombol tampilkan/sembunyikan password
 * - Fokus ke ringkasan error / hasil form kontak setelah formulir dikirim
 * - Folder sertifikat di beranda (buka, tutup, seret)
 */

/* Tombol tampilkan/sembunyikan password */
(function () {
  document.querySelectorAll('.pw-toggle').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.dataset.target);
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.setAttribute('aria-pressed', show ? 'true' : 'false');
      btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    });
  });

  // Ringkasan error (admin) atau hasil kirim form kontak: fokus ke sana supaya langsung terbaca.
  // Kalau alamat punya #bagian, browser baru melompat ke bagian itu setelah halaman selesai dimuat
  // (dan saat itu fokus dilepas), jadi fokus dipasang setelahnya.
  var summary = document.querySelector('.error-summary, [data-autofocus]');
  if (summary) {
    if (location.hash && document.readyState !== 'complete') {
      window.addEventListener('load', function () { setTimeout(function () { summary.focus(); }, 0); });
    } else {
      summary.focus();
    }
  }
})();

/* Tombol "Menu" di halaman publik (layar sempit): membuka panel daftar bagian.
   Ada dua tombol di beranda (di bingkai hero dan di navbar melayang), masing-masing dengan panelnya. */
(function () {
  var pills = Array.prototype.slice.call(document.querySelectorAll('.menu-pill'));
  if (!pills.length) return;

  function panelOf(btn) { return document.getElementById(btn.getAttribute('aria-controls')); }
  function setOpen(btn, open) {
    var panel = panelOf(btn);
    if (!panel) return;
    panel.hidden = !open;
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  function closeAll(except) {
    pills.forEach(function (b) { if (b !== except) setOpen(b, false); });
  }

  pills.forEach(function (btn) {
    var panel = panelOf(btn);
    if (!panel) return;
    btn.addEventListener('click', function () {
      var open = btn.getAttribute('aria-expanded') !== 'true';
      closeAll(btn);
      setOpen(btn, open);
      if (open) {
        var first = panel.querySelector('a');
        if (first) first.focus();
      }
    });
    // Tutup panel setelah memilih tautan
    panel.addEventListener('click', function (e) {
      if (e.target.closest('a')) setOpen(btn, false);
    });
  });

  // Esc menutup panel dan mengembalikan fokus ke tombolnya; klik di luar juga menutup
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    pills.forEach(function (btn) {
      if (btn.getAttribute('aria-expanded') === 'true') { setOpen(btn, false); btn.focus(); }
    });
  });
  document.addEventListener('click', function (e) {
    pills.forEach(function (btn) {
      var panel = panelOf(btn);
      if (btn.getAttribute('aria-expanded') === 'true' && !btn.contains(e.target) && panel && !panel.contains(e.target)) {
        setOpen(btn, false);
      }
    });
  });
})();

/* Menu lipat di panel admin (HP) */
(function () {
  var btn = document.querySelector('.menu-btn');
  var menu = document.getElementById('nav-links');
  if (!btn || !menu) return;

  function setOpen(open) {
    menu.classList.toggle('open', open);
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    btn.setAttribute('aria-label', open ? btn.dataset.labelClose : btn.dataset.labelOpen);
  }

  btn.addEventListener('click', function () {
    setOpen(btn.getAttribute('aria-expanded') !== 'true');
  });

  // Tutup menu setelah memilih tautan, menekan Esc, atau klik di luar menu
  menu.addEventListener('click', function (e) {
    if (e.target.closest('a')) setOpen(false);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && btn.getAttribute('aria-expanded') === 'true') {
      setOpen(false);
      btn.focus();
    }
  });
  document.addEventListener('click', function (e) {
    if (btn.getAttribute('aria-expanded') === 'true' && !menu.contains(e.target) && !btn.contains(e.target)) {
      setOpen(false);
    }
  });
})();

/* Folder sertifikat (beranda).
   Tertutup: kartu bertumpuk di dalam folder. Klik folder (atau Enter/Spasi pada tombolnya) untuk membuka:
   kartu terbang dari tumpukan ke grid. Menutup: seret kartu ke bawah (mouse), tekan Esc, atau tombol "Tutup folder".
   Gerakan pakai teknik FLIP: catat posisi awal, ganti tata letak, lalu animasikan dari posisi awal ke posisi baru.
   Tanpa JavaScript folder tidak dipakai dan semua sertifikat tampil sebagai grid. */
(function () {
  var root = document.querySelector('[data-folder]');
  if (!root) return;
  var stage = root.querySelector('.folder-stage');
  var list = root.querySelector('.certs');
  var front = root.querySelector('.folder-front');
  var bar = root.querySelector('.folder-bar');
  var closeBtn = root.querySelector('.folder-close');
  var items = Array.prototype.slice.call(list.children);
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var MAX = 5;                                          // kartu yang terlihat di tumpukan
  var EASE = 'cubic-bezier(.2, .9, .3, 1.08)';          // sedikit memantul saat mendarat
  var timer = null, justDragged = false;

  // Urutan dari tengah: kartu terbaru di tengah, lalu kanan, kiri, kanan, kiri
  function slot(i) { return i >= MAX ? 0 : (i === 0 ? 0 : (i % 2 ? (i + 1) / 2 : -i / 2)); }
  function frameOf(li) { return li.querySelector('.frame'); }
  function centers() {
    return items.map(function (li) {
      var f = frameOf(li), r = f.getBoundingClientRect();
      return { x: r.left + r.width / 2, y: r.top + r.height / 2, w: f.offsetWidth };
    });
  }
  function isOpen() { return root.classList.contains('is-open'); }

  items.forEach(function (li, i) {
    var o = slot(i), a = Math.abs(o);
    li.style.setProperty('--o', o);
    li.style.setProperty('--a', a);
    li.style.setProperty('--z', i < MAX ? 10 - a * 2 - (o < 0 ? 1 : 0) : 0);
    li.style.setProperty('--i', Math.min(i, 10));
    if (i >= MAX) li.classList.add('is-extra-card');
  });

  // Jalankan gerakan dari keadaan awal (inline) ke keadaan akhir (CSS), lalu bersihkan
  function play(prepare) {
    clearTimeout(timer);
    items.forEach(function (li) { li.style.transition = 'none'; });
    prepare();
    if (reduce) { cleanup(); return; }
    void list.offsetWidth;                              // paksa browser menghitung posisi awal dulu
    items.forEach(function (li, i) {
      li.style.transition = 'transform .6s ' + EASE + ' ' + Math.min(i, 10) * 35 + 'ms, opacity .35s ease ' + Math.min(i, 10) * 35 + 'ms';
      li.style.transform = '';
      li.style.opacity = '';
    });
    timer = setTimeout(cleanup, 1100);
  }
  function cleanup() {
    items.forEach(function (li) { li.style.transition = ''; li.style.transform = ''; li.style.opacity = ''; li.style.transformOrigin = ''; });
  }

  function open() {
    if (isOpen()) return;
    var first = centers(), peek = root.classList.contains('is-peek');
    play(function () {
      root.classList.remove('is-peek');
      root.classList.add('is-open');
      items.forEach(function (li, i) {
        var f = frameOf(li), fr = f.getBoundingClientRect(), lr = li.getBoundingClientRect();
        var o = slot(i), a = Math.abs(o);
        var dx = first[i].x - (fr.left + fr.width / 2), dy = first[i].y - (fr.top + fr.height / 2);
        var k = first[i].w * (1 - a * 0.04) / f.offsetWidth;
        li.style.transformOrigin = (fr.left - lr.left + fr.width / 2) + 'px ' + (fr.top - lr.top + fr.height / 2) + 'px';
        li.style.transform = 'translate(' + dx + 'px, ' + dy + 'px) rotate(' + o * (peek ? 7 : 3) + 'deg) scale(' + k + ')';
        if (i >= MAX) li.style.opacity = '0';
      });
    });
    list.inert = false;
    front.setAttribute('aria-expanded', 'true');
    bar.hidden = false;
    var firstCert = list.querySelector('[data-first-cert]');
    if (firstCert) firstCert.focus({ preventScroll: true });
  }

  function close() {
    if (!isOpen()) return;
    var first = centers();
    var focusInside = root.contains(document.activeElement);
    play(function () {
      items.forEach(function (li) { li.style.transform = ''; li.classList.remove('is-dragging'); });
      root.classList.remove('is-open', 'will-close');
      items.forEach(function (li, i) {
        var f = frameOf(li), fr = f.getBoundingClientRect();
        var o = slot(i), a = Math.abs(o);
        var dx = first[i].x - (fr.left + fr.width / 2), dy = first[i].y - (fr.top + fr.height / 2);
        var k = first[i].w / f.offsetWidth;
        li.style.transform = 'translate(' + (o * 10 + dx) + 'px, ' + (a * 4 + dy) + 'px) rotate(0deg) scale(' + k + ')';
        if (i >= MAX) li.style.opacity = '1';
      });
    });
    list.inert = true;
    front.setAttribute('aria-expanded', 'false');
    bar.hidden = true;
    if (focusInside) front.focus({ preventScroll: true });
    // Kalau folder sudah lewat ke atas layar (grid panjang), gulir kembali ke folder
    var r = stage.getBoundingClientRect();
    if (r.top < 0 || r.bottom > window.innerHeight) stage.scrollIntoView({ block: 'center', behavior: reduce ? 'auto' : 'smooth' });
  }

  // Aktifkan folder. Kartu langsung ditaruh di tumpukan tanpa gerakan (transisi dimatikan sebentar).
  items.forEach(function (li) { li.style.transition = 'none'; });
  root.classList.add('is-ready');
  front.hidden = false;
  list.inert = true;
  void list.offsetWidth;
  items.forEach(function (li) { li.style.transition = ''; });

  front.addEventListener('click', function (e) { e.stopPropagation(); open(); });
  stage.addEventListener('click', function () { if (!isOpen()) open(); });
  stage.addEventListener('pointerenter', function (e) { if (e.pointerType !== 'touch' && !isOpen()) root.classList.add('is-peek'); });
  stage.addEventListener('pointerleave', function () { root.classList.remove('is-peek'); });
  front.addEventListener('focus', function () { if (!isOpen()) root.classList.add('is-peek'); });
  front.addEventListener('blur', function () { root.classList.remove('is-peek'); });
  closeBtn.addEventListener('click', close);
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && isOpen() && !document.querySelector('.menu-pill[aria-expanded="true"]')) close();
  });

  // Seret kartu ke bawah untuk menutup (mouse/pen; di layar sentuh dipakai tombol supaya halaman tetap bisa digulir)
  var drag = null;
  list.addEventListener('pointerdown', function (e) {
    if (!isOpen() || e.pointerType === 'touch' || e.button !== 0) return;
    var li = e.target.closest('.certs > li');
    if (li) drag = { li: li, x: e.clientX, y: e.clientY, id: e.pointerId, moved: false };
  });
  window.addEventListener('pointermove', function (e) {
    if (!drag || e.pointerId !== drag.id) return;
    var dx = e.clientX - drag.x, dy = e.clientY - drag.y;
    if (!drag.moved) {
      if (Math.abs(dx) + Math.abs(dy) < 6) return;
      drag.moved = true;
      clearTimeout(timer); cleanup();
      drag.li.classList.add('is-dragging');
      drag.li.style.transition = 'none';
    }
    drag.li.style.transform = 'translate(' + dx + 'px, ' + dy + 'px) rotate(' + Math.max(-8, Math.min(8, dx / 18)) + 'deg) scale(1.03)';
    root.classList.toggle('will-close', dy > 110);
  });
  function endDrag(e) {
    if (!drag || e.pointerId !== drag.id) return;
    var d = drag, dy = e.clientY - d.y;
    drag = null;
    if (!d.moved) return;
    justDragged = true;
    setTimeout(function () { justDragged = false; }, 0);
    if (dy > 110 && e.type === 'pointerup') { close(); return; }
    root.classList.remove('will-close');
    d.li.classList.remove('is-dragging');
    d.li.style.transition = reduce ? 'none' : 'transform .45s ' + EASE;
    d.li.style.transform = '';
  }
  window.addEventListener('pointerup', endDrag);
  window.addEventListener('pointercancel', endDrag);
  // Setelah diseret, jangan ikut membuka tautan gambar
  list.addEventListener('click', function (e) { if (justDragged) { e.preventDefault(); e.stopPropagation(); } }, true);
  list.addEventListener('dragstart', function (e) { if (isOpen()) e.preventDefault(); });
})();
