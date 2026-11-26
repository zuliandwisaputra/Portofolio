<?php
/**
 * Bagian bawah setiap halaman publik: footer (menu, media sosial, nama besar) dan skrip.
 * Butuh variabel $profile dan $navItems (sudah diisi lewat header.php).
 */

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

$profile  = $profile ?? [];
$fullName = trim((string) ($profile['full_name'] ?? '')) ?: 'Portofolio';
$socials  = social_links($profile);
$navItems = $navItems ?? [];
?>
</main>

<footer class="foot">
  <div class="wrap foot-top">
    <?php if ($navItems): ?>
    <nav aria-label="<?= e(t('footer.nav')) ?>">
      <ul>
        <?php foreach ($navItems as [$id, $label, $href]): ?>
        <li><a href="<?= e($href) ?>"><?= e($label) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <?php endif; ?>
    <?php if ($socials): ?>
    <ul class="social" aria-label="<?= e(t('footer.social')) ?>">
      <?php foreach ($socials as $s): ?>
      <li><a class="ibtn" href="<?= e($s['url']) ?>" target="_blank" rel="noopener" aria-label="<?= e($s['label']) ?>"><?= icon($s['key']) ?></a></li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </div>
  <div class="wrap foot-name" aria-hidden="true"><p><?= e($fullName) ?></p></div>
  <div class="wrap">
    <div class="foot-bottom">
      <span>© <?= date('Y') ?> <?= e($fullName) ?></span>
      <a href="#top"><?= icon('arrow-up') ?><?= e(t('footer.back_top')) ?></a>
    </div>
  </div>
</footer>

<script src="<?= e(asset('js/theme.js')) ?>" defer></script>
<script src="<?= e(asset('js/anim.js')) ?>" defer></script>
<script src="<?= e(asset('js/main.js')) ?>" defer></script>
</body>
</html>
