<?php
/**
 * Satu kartu project (dipakai di beranda dan halaman daftar project).
 *
 * Variabel yang harus ada sebelum file ini dipanggil:
 *   $p  array  satu project dari published_projects()
 *   $i  int    urutan kartu (0, 1, 2, ...); di beranda kartu ke-1, ke-4, ... dibuat melebar
 */

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

// Sampul tidak diberi teks alt karena judul project sudah ada di kartu (menghindari dibaca dua kali).
$coverImg = responsive_img('projects', $p['cover_image'] ?? null, '',
    '(max-width: 767px) calc(100vw - 32px), (max-width: 1160px) 90vw, 1080px');
$facts = array_merge([category_label('project_categories', (string) $p['category']), (string) (int) $p['year']], $p['skills'] ?? []);
?>
<li>
  <article class="work">
    <div class="frame">
      <?php if ($coverImg !== ''): ?>
      <?= $coverImg ?>
      <?php else: ?>
      <div class="wire" aria-hidden="true"><b><i></i><i></i><i></i></b><u><i></i><i></i><i></i></u></div>
      <?php endif; ?>
    </div>
    <div class="work-meta">
      <div>
        <h3><a href="<?= e(lang_url('project/' . $p['slug'])) ?>"><?= e(tr($p, 'title')) ?></a></h3>
        <p class="sum"><?= e(tr($p, 'summary')) ?></p>
        <p class="facts-line"><?= e(implode(' · ', array_slice($facts, 0, 2))) ?><?= count($facts) > 2 ? ' · ' . e(implode(', ', array_slice($facts, 2))) : '' ?></p>
      </div>
      <span class="go-circle" aria-hidden="true"><?= icon('arrow-ne') ?></span>
    </div>
  </article>
</li>
