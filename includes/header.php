<?php
/**
 * Bagian atas setiap halaman publik: <head>, tautan lewati, dan navbar.
 *
 * Variabel yang bisa diisi halaman sebelum memanggil file ini:
 *   $profile         array  data profil (wajib, dari profile())
 *   $pageTitle       string judul halaman; kosong = beranda
 *   $pageDescription string deskripsi untuk mesin pencari
 *   $pagePath        string alamat halaman tanpa kode bahasa, misalnya 'projects'
 *   $isHome          bool   true di beranda (tautan navbar jadi #bagian, navbar melayang)
 *   $noIndex         bool   true supaya halaman tidak masuk mesin pencari (404)
 *   $navActive       string kunci menu yang ditandai aktif (misalnya 'projects')
 *   $ogImage         array  gambar pratinjau media sosial: ['url' => ..., 'w' => ..., 'h' => ...]
 *   $preloadImage    array  gambar yang dimuat paling awal: ['src' => ..., 'srcset' => ..., 'sizes' => ...]
 */

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

$profile         = $profile ?? [];
$pageTitle       = $pageTitle ?? '';
$pagePath        = $pagePath ?? '';
$isHome          = $isHome ?? false;
$noIndex         = $noIndex ?? false;
$navActive       = $navActive ?? '';
$ogImage         = $ogImage ?? null;
// Animasi masuk hanya di beranda, dan bisa dimatikan dari menu Profil
$introEnabled    = $isHome && !empty($profile['intro_animation_enabled']);
$preloadImage    = $preloadImage ?? null;
$fullName        = trim((string) ($profile['full_name'] ?? '')) ?: 'Portofolio';
$pageDescription = $pageDescription ?? tr($profile, 'meta_desc');

$docTitle  = $pageTitle === '' ? $fullName . ' · ' . t('meta.site') : $pageTitle . ' · ' . $fullName;

// Menu navigasi (bagian yang kosong tidak ditampilkan)
$navItems = nav_items($isHome);
?>
<!doctype html>
<html lang="<?= e(lang()) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($docTitle) ?></title>
  <?php if ($pageDescription !== ''): ?>
  <meta name="description" content="<?= e($pageDescription) ?>">
  <?php endif; ?>
  <?php if ($noIndex): ?>
  <meta name="robots" content="noindex">
  <?php else: ?>
  <link rel="canonical" href="<?= e(lang_url($pagePath)) ?>">
  <?php foreach (languages() as $code): ?>
  <link rel="alternate" hreflang="<?= e($code) ?>" href="<?= e(lang_url($pagePath, $code)) ?>">
  <?php endforeach; ?>
  <link rel="alternate" hreflang="x-default" href="<?= e(base_url($pagePath === '' ? '' : 'id/' . $pagePath)) ?>">
  <?php endif; ?>

  <meta property="og:type" content="website">
  <meta property="og:title" content="<?= e($docTitle) ?>">
  <?php if ($pageDescription !== ''): ?>
  <meta property="og:description" content="<?= e($pageDescription) ?>">
  <?php endif; ?>
  <meta property="og:url" content="<?= e(lang_url($pagePath)) ?>">
  <meta property="og:locale" content="<?= e(t('meta.locale')) ?>">
  <meta property="og:site_name" content="<?= e($fullName . ' · ' . t('meta.site')) ?>">
  <?php if ($ogImage): ?>
  <meta property="og:image" content="<?= e($ogImage['url']) ?>">
  <meta property="og:image:width" content="<?= e($ogImage['w']) ?>">
  <meta property="og:image:height" content="<?= e($ogImage['h']) ?>">
  <meta name="twitter:card" content="summary_large_image">
  <?php endif; ?>

  <meta name="theme-color" content="#F3F4F6" media="(prefers-color-scheme: light)">
  <meta name="theme-color" content="#0B0C0F" media="(prefers-color-scheme: dark)">

  <link rel="preload" href="/assets/fonts/plus-jakarta-sans-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
  <?php if ($preloadImage): ?>
  <link rel="preload" as="image" href="<?= e($preloadImage['src']) ?>" imagesrcset="<?= e($preloadImage['srcset']) ?>" imagesizes="<?= e($preloadImage['sizes']) ?>" fetchpriority="high">
  <?php endif; ?>
  <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">

  <script>
    /* Pasang tema SEBELUM halaman tampil supaya warna tidak berkedip.
       Pilihan tersimpan di browser; kalau belum ada, ikut pengaturan perangkat. */
    (function () {
      var root = document.documentElement, theme = null;
      root.className += ' js';
      try { theme = localStorage.getItem('theme'); } catch (e) {}
      if (theme !== 'dark' && theme !== 'light') {
        theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
      }
      root.setAttribute('data-theme', theme);
<?php if ($introEnabled): ?>
      /* Animasi masuk beranda: sekali per kunjungan (sessionStorage), tidak diputar kalau
         pengunjung memilih "kurangi gerakan" atau langsung menuju bagian tertentu (#kontak, dll). */
      try {
        if (!location.hash && !window.matchMedia('(prefers-reduced-motion: reduce)').matches
            && !sessionStorage.getItem('intro-done')) {
          sessionStorage.setItem('intro-done', '1');
          root.className += ' intro';
          root.setAttribute('data-intro-t', String(Math.round(performance.now())));
        }
      } catch (e) {}
<?php endif; ?>
    })();
  </script>
</head>
<body>
<?php require ROOT_PATH . '/includes/icons.php'; ?>
<?php if ($introEnabled): ?>
<div class="intro-panel" aria-hidden="true"><span><?= e($fullName) ?></span></div>
<?php endif; ?>
<a class="skip-link" href="#main"><?= e(t('skip')) ?></a>

<?php /* Di beranda menu utama ada di dalam bingkai hero; navbar ini melayang dan baru muncul setelah hero lewat. */ ?>
<header class="nav<?= $isHome ? ' is-floating' : '' ?>" id="top">
  <div class="wrap nav-in">
    <?php if ($isHome): ?>
    <span aria-hidden="true"></span>
    <?php else: ?>
    <a class="arrow-link nav-home" href="<?= e(lang_url('')) ?>"><?= icon('home') ?><?= e(t('nav.home')) ?></a>
    <?php endif; ?>
    <nav class="links" aria-label="<?= e(t('nav.label')) ?>">
      <?php foreach ($navItems as [$id, $label, $href]): ?>
      <a href="<?= e($href) ?>"<?= $navActive === $id ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <?php $menuId = 'menu-top'; require ROOT_PATH . '/includes/nav_tools.php'; ?>
  </div>
</header>

<main id="main" tabindex="-1">
