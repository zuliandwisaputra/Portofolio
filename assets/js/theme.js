/*
 * Tombol ganti tema terang/gelap (halaman publik dan panel admin).
 * Tema awal sudah dipasang oleh skrip kecil di <head> (supaya tidak berkedip).
 * Di sini: klik tombol, simpan pilihan di browser, dan animasi pergantian tema.
 *
 * Animasi: tema baru menyebar berbentuk lingkaran dari tombol yang diklik sampai memenuhi layar.
 * Memakai View Transitions API bawaan browser (tanpa library): browser memotret tampilan lama,
 * tema diganti, lalu tampilan baru dibuka dengan clip-path lingkaran yang membesar.
 * Browser yang belum mendukung, atau "kurangi gerakan" aktif → tema langsung berganti seperti biasa.
 */
(function () {
  var root = document.documentElement;
  var buttons = document.querySelectorAll('.theme-btn');
  var DURATION = 550;                                    // ms, dalam batas 0,3–0,6 detik

  function current() {
    return root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
  }

  function sync() {
    var dark = current() === 'dark';
    buttons.forEach(function (btn) { btn.setAttribute('aria-pressed', dark ? 'true' : 'false'); });
  }

  function apply(theme) {
    root.setAttribute('data-theme', theme);
    try { localStorage.setItem('theme', theme); } catch (e) { /* mode privat: abaikan */ }
    sync();
  }

  function switchTheme(btn) {
    var next = current() === 'dark' ? 'light' : 'dark';
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!document.startViewTransition || reduce) {
      apply(next);
      return;
    }

    // Titik tengah tombol, dan jari-jari sampai sudut layar terjauh
    var r = btn.getBoundingClientRect();
    var x = r.left + r.width / 2, y = r.top + r.height / 2;
    var end = Math.hypot(Math.max(x, window.innerWidth - x), Math.max(y, window.innerHeight - y));

    // Selama berganti, transisi warna bawaan elemen dimatikan supaya tidak ikut memudar di dalam lingkaran
    root.classList.add('theme-switching');
    var t = document.startViewTransition(function () { apply(next); });
    t.ready.then(function () {
      root.animate(
        { clipPath: ['circle(0px at ' + x + 'px ' + y + 'px)', 'circle(' + end + 'px at ' + x + 'px ' + y + 'px)'] },
        { duration: DURATION, easing: 'cubic-bezier(.45, 0, .2, 1)', pseudoElement: '::view-transition-new(root)' }
      );
    }).catch(function () { /* animasi gagal: tema tetap sudah berganti */ });
    t.finished.then(done, done);
    function done() { root.classList.remove('theme-switching'); }
  }

  buttons.forEach(function (btn) {
    btn.addEventListener('click', function () { switchTheme(btn); });
  });

  sync();
})();
