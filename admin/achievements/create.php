<?php
/**
 * Tambah sertifikat (?type=sertifikat) atau lomba (?type=lomba).
 */

require dirname(__DIR__, 2) . '/includes/functions.php';
require ROOT_PATH . '/includes/csrf.php';
require ROOT_PATH . '/includes/form.php';
require ROOT_PATH . '/includes/upload.php';
require __DIR__ . '/form.php';

$admin  = require_admin();
$type   = achievement_type_from_query();
$data   = achievement_defaults($type);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $data   = achievement_input();
    $image  = file_was_sent($_FILES['image'] ?? null) ? $_FILES['image'] : null;
    $errors = achievement_validate($data, $image);

    if (!$errors) {
        try {
            achievement_save($data, null, $image);
            flash('success', '"' . $data['title_ind'] . '" berhasil ditambahkan.');
            redirect(achievement_list_url($data['type']));
        } catch (Throwable $e) {
            $errors['_save'] = save_error('Data gagal disimpan karena kesalahan server. Coba lagi.', $e);
        }
    }
}

// Menu & judul mengikuti jenis yang dipilih (bisa berubah kalau jenis diganti di formulir)
$pageType   = isset(ACHIEVEMENT_TYPES[$data['type']]) ? $data['type'] : $type;
$pageTitle  = 'Tambah ' . mb_strtolower(ACHIEVEMENT_TYPES[$pageType]);
$activeMenu = ACHIEVEMENT_MENU[$pageType];
require ROOT_PATH . '/includes/admin_header.php';
?>
<p class="crumbs"><a href="<?= e(achievement_list_url($pageType)) ?>"><?= e(ACHIEVEMENT_TYPES[$pageType]) ?></a> <span aria-hidden="true">/</span> Tambah</p>
<?= error_summary($errors, 'Data belum tersimpan.') ?>
<?php achievement_form($data, $errors, '/admin/achievements/create.php?type=' . $pageType, 'Simpan', null); ?>
<?php require ROOT_PATH . '/includes/admin_footer.php'; ?>
