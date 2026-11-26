/*
 * Skrip utama (halaman publik dan panel admin).
 * - Tombol "Menu" (halaman publik) dan menu lipat di HP (admin)
 * - Tombol tampilkan/sembunyikan password
 * - Fokus ke ringkasan error / hasil form kontak setelah formulir dikirim
 * - Tombol "Tampilkan lebih banyak" (sertifikat)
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

/* Tombol "Tampilkan lebih banyak": tanpa JavaScript semua kartu sudah tampil,
   jadi tombol ini disembunyikan (atribut hidden) dan baru dimunculkan di sini. */
(function () {
  document.querySelectorAll('[data-more]').forEach(function (btn) {
    var list = document.getElementById(btn.dataset.more);
    if (!list) return;
    btn.hidden = false;
    btn.addEventListener('click', function () {
      list.querySelectorAll('.is-extra').forEach(function (item) { item.classList.add('show'); });
      btn.setAttribute('aria-expanded', 'true');
      btn.hidden = true;
      // Pindahkan fokus ke kartu pertama yang baru muncul supaya pengguna keyboard tidak tersesat
      var first = list.querySelector('[data-first-extra]');
      if (first) first.focus();
    });
  });
})();
