<?php
/**
 * Bagian kanan navbar: pilihan bahasa, tombol tema, dan tombol "Menu" (layar sempit).
 * Dipakai navbar melayang (header.php) dan navbar di dalam bingkai hero (index.php).
 * Variabel yang dibutuhkan: $navItems, $pagePath, $menuId (id unik untuk panel menu).
 */

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}
?>
<div class="tools">
  <div class="lang" role="group" aria-label="<?= e(t('lang.switch')) ?>">
    <?php foreach (languages() as $code): ?>
    <a href="<?= e(lang_url($pagePath, $code)) ?>" hreflang="<?= e($code) ?>" lang="<?= e($code) ?>"<?= $code === lang() ? ' aria-current="true"' : '' ?>><?= e(strtoupper($code)) ?></a>
    <?php endforeach; ?>
  </div>
  <button class="ibtn theme-btn" type="button" aria-label="<?= e(t('theme.toggle')) ?>" aria-pressed="false">
    <?= icon('moon', 'i i-moon') ?><?= icon('sun', 'i i-sun') ?>
  </button>
  <button class="menu-pill" type="button" aria-expanded="false" aria-controls="<?= e($menuId) ?>"><?= e(t('nav.menu')) ?><?= icon('menu') ?></button>
  <div class="menu-panel" id="<?= e($menuId) ?>" hidden>
    <nav aria-label="<?= e(t('nav.menu')) ?>">
      <?php foreach ($navItems as [$id, $label, $href]): ?>
      <a href="<?= e($href) ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
</div>
