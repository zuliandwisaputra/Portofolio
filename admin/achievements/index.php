<?php
/**
 * Daftar sertifikat (?type=sertifikat) atau lomba (?type=lomba), 10 per halaman, terbaru di atas.
 * Data lama berjenis "penghargaan" ikut tampil di daftar Lomba dengan tanda khusus.
 */

require dirname(__DIR__, 2) . '/includes/functions.php';
require ROOT_PATH . '/includes/csrf.php';
require ROOT_PATH . '/includes/form.php';
require ROOT_PATH . '/includes/upload.php';
require __DIR__ . '/form.php';

$admin = require_admin();
$type  = achievement_type_from_query();
$isCompetition = $type === 'lomba';
$types = $isCompetition ? ['lomba', ACHIEVEMENT_LEGACY_TYPE] : ['sertifikat'];
$in    = implode(', ', array_fill(0, count($types), '?'));

$stmt = db()->prepare("SELECT COUNT(*) FROM achievements WHERE type IN ($in)");
$stmt->execute($types);
$p = paginate((int) $stmt->fetchColumn());

$stmt = db()->prepare(
    "SELECT id, type, title_ind, issuer, issued_date, result_ind, image, status, updated_at
       FROM achievements
      WHERE type IN ($in)
      ORDER BY issued_date DESC, id DESC
      LIMIT ? OFFSET ?"
);
$n = 1;
foreach ($types as $t) {
    $stmt->bindValue($n++, $t);
}
$stmt->bindValue($n++, $p['per'], PDO::PARAM_INT);
$stmt->bindValue($n, $p['offset'], PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

$typeLabel     = ACHIEVEMENT_TYPES[$type];
$createUrl = '/admin/achievements/create.php?type=' . $type;

$pageTitle  = $typeLabel;
$activeMenu = ACHIEVEMENT_MENU[$type];
require ROOT_PATH . '/includes/admin_header.php';
?>
<div class="toolbar">
  <p class="muted"><?= e($p['total']) ?> <?= e(mb_strtolower($typeLabel)) ?> · diurutkan otomatis dari yang terbaru.</p>
  <a class="btn btn-primary btn-sm" href="<?= e($createUrl) ?>"><?= icon('plus') ?>Tambah <?= e(mb_strtolower($typeLabel)) ?></a>
</div>

<?php if (!$rows): ?>
<div class="empty card box">
  <p><strong>Belum ada <?= e(mb_strtolower($typeLabel)) ?>.</strong>
    <?= $isCompetition ? 'Tambahkan lomba yang pernah kamu ikuti di sini.' : 'Tambahkan sertifikat atau kursus yang sudah kamu selesaikan di sini.' ?></p>
  <a class="btn btn-primary btn-sm" href="<?= e($createUrl) ?>"><?= icon('plus') ?>Tambah <?= e(mb_strtolower($typeLabel)) ?></a>
</div>
<?php else: ?>
<div class="table-wrap box">
  <table class="data">
    <caption class="sr-only">Daftar <?= e(mb_strtolower($typeLabel)) ?>, halaman <?= e($p['page']) ?> dari <?= e($p['pages']) ?></caption>
    <thead>
      <tr><th scope="col">Gambar</th><th scope="col">Judul</th><th scope="col">Tanggal</th><th scope="col">Status</th><th scope="col">Terakhir diubah</th><th scope="col"><span class="sr-only">Aksi</span></th></tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r):
          [$w, $h] = image_size(UPLOAD_FOLDER_ACHIEVEMENTS, $r['image'], true); ?>
      <tr>
        <td>
          <?php if ($r['image'] && $w): ?>
          <img class="thumb" src="<?= e(upload_url(UPLOAD_FOLDER_ACHIEVEMENTS, $r['image'], true)) ?>" width="<?= e($w) ?>" height="<?= e($h) ?>" alt="" loading="lazy">
          <?php else: ?>
          <span class="thumb thumb-empty" title="Tanpa gambar"><?= icon('photo') ?></span>
          <?php endif; ?>
        </td>
        <td class="col-title"><strong><?= e($r['title_ind']) ?></strong>
          <span class="sub"><?= e($r['issuer']) ?><?= $r['result_ind'] ? ' · ' . e($r['result_ind']) : '' ?></span>
          <?php if ($r['type'] === ACHIEVEMENT_LEGACY_TYPE): ?>
          <span class="legacy-note"><?= icon('alert') ?>Jenis lama "Penghargaan", tidak tampil di website. Ubah jenisnya jadi Lomba atau Sertifikat, atau hapus.</span>
          <?php endif; ?>
        </td>
        <td class="nowrap"><?= e(format_month($r['issued_date'])) ?></td>
        <td><?= status_badge($r['status']) ?></td>
        <td class="nowrap"><?= e(format_date($r['updated_at'], true)) ?></td>
        <td class="row-actions">
          <a class="act" href="/admin/achievements/edit.php?id=<?= e($r['id']) ?>"><?= icon('pencil') ?>Ubah<span class="sr-only"> <?= e($r['title_ind']) ?></span></a>
          <a class="act act-danger" href="/admin/achievements/delete.php?id=<?= e($r['id']) ?>"><?= icon('trash') ?>Hapus<span class="sr-only"> <?= e($r['title_ind']) ?></span></a>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?= pagination_links($p, achievement_list_url($type)) ?>
<?php endif; ?>
<?php require ROOT_PATH . '/includes/admin_footer.php'; ?>
