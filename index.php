<?php
/**
 * Beranda: /id/ atau /en/
 * Alamat tanpa kode bahasa (/) diarahkan otomatis sesuai cookie atau bahasa browser.
 *
 * Urutan bagian: hero, tentang, skill, project unggulan, pengalaman & pendidikan,
 * lomba, sertifikat (di dalam folder), kontak. Bagian yang belum punya isi (semua Draf/kosong) disembunyikan.
 *
 * Hero: bingkai bertepi hitam, nama raksasa di belakang foto tanpa latar (unggah PNG/WebP
 * transparan lewat Admin → Profil → Foto hero). Huruf yang tertutup tubuh tampil samar lewat
 * lapisan .ghost yang memakai foto yang sama sebagai mask.
 * Atribut data-roles dan data-count dipakai animasi (assets/js/anim.js).
 */

require __DIR__ . '/includes/functions.php';
require ROOT_PATH . '/includes/upload.php';
require ROOT_PATH . '/includes/contact.php';

lang_from_url('');
$profile  = profile();
$sections = home_sections();

$fullName = trim((string) ($profile['full_name'] ?? '')) ?: 'Portofolio';
$roles    = role_list($profile);
$socials  = social_links($profile);
$cv       = cv_url($profile);
$email    = filter_var((string) ($profile['email'] ?? ''), FILTER_VALIDATE_EMAIL) ?: '';
$whatsapp = whatsapp_url($profile['whatsapp'] ?? ''); // kosong di Profil = tombol WhatsApp tidak tampil

// Form kontak: hasil kiriman terakhir (sekali tampil) dan token CSRF.
// Harus disiapkan sebelum HTML dikirim karena memakai sesi (cookie).
$contact    = contact_take_result();
$cErrors    = $contact['errors'] ?? [];
$cOld       = $contact['old'] ?? [];
$csrfField  = csrf_field();

// ---------- Ambil isi dari database (hanya yang berstatus Tampil) ----------
$stmt = db()->prepare(
    "SELECT (SELECT COUNT(*) FROM projects     WHERE status = 'published')                       AS projects,
            (SELECT COUNT(*) FROM achievements WHERE status = 'published' AND type = 'sertifikat') AS certificates,
            (SELECT COUNT(*) FROM achievements WHERE status = 'published' AND type = 'lomba')      AS competitions"
);
$stmt->execute();
$counts = array_map('intval', $stmt->fetch());

$skills = [];
if ($sections['skills']) {
    $stmt = db()->prepare("SELECT name, category FROM skills WHERE status = 'published' ORDER BY sort_order, name");
    $stmt->execute();
    $skills = $stmt->fetchAll();
}
// Kelompokkan per kategori, urut sesuai config/app.php (kategori lain di akhir)
$skillGroups = array_fill_keys(array_keys(config('skill_categories', [])), []);
foreach ($skills as $s) {
    $skillGroups[$s['category']][] = $s['name'];
}
$skillGroups = array_filter($skillGroups);
$skillNames  = array_merge(...array_values($skillGroups ?: [[]]));

$featured = $sections['projects'] ? published_projects(true, null, 6) : [];

$education = $journey = [];
if ($sections['experience']) {
    $stmt = db()->prepare("SELECT * FROM experiences WHERE status = 'published' ORDER BY start_date DESC, id DESC");
    $stmt->execute();
    foreach ($stmt->fetchAll() as $row) {
        if ($row['type'] === 'pendidikan') {
            $education[] = $row;
        } else {
            $journey[] = $row;
        }
    }
}

// Sertifikat dan lomba (jenis "penghargaan" tidak ditampilkan di website)
$certificates = $competitions = [];
if ($sections['certificates'] || $sections['competitions']) {
    $stmt = db()->prepare(
        "SELECT * FROM achievements WHERE status = 'published' AND type IN ('sertifikat', 'lomba')
          ORDER BY issued_date DESC, id DESC"
    );
    $stmt->execute();
    foreach ($stmt->fetchAll() as $row) {
        if ($row['type'] === 'sertifikat') {
            $certificates[] = $row;
        } else {
            $competitions[] = $row;
        }
    }
}

// ---------- Hal kecil untuk tampilan ----------
$nameWords = preg_split('/\s+/u', $fullName) ?: [$fullName];
$nameLast  = array_pop($nameWords);
$nameFirst = implode(' ', $nameWords);
$projectsHref = $sections['projects'] ? '#projects' : ($sections['all_projects'] ? lang_url('projects') : '');

// Foto hero (sebaiknya PNG/WebP tanpa latar). Versi besar juga dipakai sebagai mask lapisan samar.
$photo = img_set('profile', $profile['photo'] ?? null);
$photoBig = $photo ? upload_url('profile', $profile['photo']) : '';
$photoSizes = '(max-width: 767px) 150vw, 760px';

/**
 * Huruf nama dibungkus satu per satu untuk animasi masuk (muncul bergantian).
 * Tiap kata dibungkus .w supaya tidak terpotong di tengah kata. $k = nomor huruf berjalan.
 */
function name_letters(string $text, int &$k): string
{
    $html = [];
    foreach (preg_split('/\s+/u', trim($text)) ?: [] as $word) {
        $letters = '';
        foreach (mb_str_split($word) as $ch) {
            $letters .= '<span class="ch" style="--k:' . min($k++, 24) . '">' . e($ch) . '</span>';
        }
        $html[] = '<span class="w">' . $letters . '</span>';
        $k++;
    }
    return implode(' ', $html);
}
$k = 0;
$nameHtml = ($nameFirst !== '' ? '<span class="ln">' . name_letters($nameFirst, $k) . '</span> ' : '')
          . '<span class="ln">' . name_letters($nameLast, $k) . '</span>';

/** Rentang waktu: "Jul 2023 — sekarang". */
function period(array $row): string
{
    $start = format_month($row['start_date']);
    $end   = $row['is_current'] ? t('experience.now') : format_month($row['end_date']);
    return ($end === '' || $end === $start) ? $start : $start . ' — ' . $end;
}

/** Satu baris pengalaman/pendidikan. */
function journey_row(array $row): string
{
    $title = tr($row, 'title');
    $loc   = trim((string) $row['location']);
    ob_start(); ?>
<li>
  <p class="period"><?= e(period($row)) ?></p>
  <div class="row-main">
    <h4><?= e($title) ?></h4>
    <p class="org"><?= e($row['organization']) ?><?php if ($loc !== ''): ?> <span>· <?= e($loc) ?></span><?php endif; ?></p>
    <?php if (($desc = paragraphs(tr($row, 'description'))) !== ''): ?>
    <div class="desc"><?= $desc ?></div>
    <?php endif; ?>
  </div>
  <div class="row-side">
    <?php if ($row['is_current']): ?>
    <span class="chip now"><i aria-hidden="true"></i><?= e(t('experience.current')) ?></span>
    <?php elseif ($row['type'] !== 'pendidikan'): ?>
    <span class="chip"><?= e(t('type.' . $row['type'])) ?></span>
    <?php endif; ?>
    <?php if ($img = responsive_img('experiences', $row['image'], t('experience.photo_alt', ['title' => $title]), '132px')): ?>
    <a class="row-thumb" href="<?= e(upload_url('experiences', $row['image'])) ?>" target="_blank" rel="noopener" aria-label="<?= e(t('experience.photo', ['title' => $title])) ?>"><?= $img ?></a>
    <?php endif; ?>
  </div>
</li>
<?php
    return (string) ob_get_clean();
}

/** Daftar ikon media sosial. */
function social_list(array $socials, string $class = 'social', string $label = ''): string
{
    if (!$socials) {
        return '';
    }
    $html = '<ul class="' . e($class) . '"' . ($label !== '' ? ' aria-label="' . e($label) . '"' : '') . '>';
    foreach ($socials as $s) {
        $html .= '<li><a class="ibtn" href="' . e($s['url']) . '" target="_blank" rel="noopener" aria-label="' . e($s['label']) . '">' . icon($s['key']) . '</a></li>';
    }
    return $html . '</ul>';
}

// ---------- Untuk <head> ----------
$pagePath = '';
$isHome   = true;
$ogImage  = og_image('profile', $profile['photo'] ?? null);
if ($photo) {
    $preloadImage = ['src' => $photo['src'], 'srcset' => $photo['srcset'], 'sizes' => $photoSizes];
}

require ROOT_PATH . '/includes/header.php';
$statItems = array_filter(['projects' => 0, 'certificates' => 0, 'competitions' => 0], fn ($v, $key) => $counts[$key] > 0, ARRAY_FILTER_USE_BOTH);
$roleMarkup = $roles ? '<span class="typed">' . e($roles[0]) . '</span><span class="caret"></span>' : '';
?>

<!-- ===================== HERO ===================== -->
<div class="wrap">
  <section class="hero" id="hero" aria-labelledby="hero-name"<?= $roles ? ' data-roles="' . e(json_encode($roles, JSON_UNESCAPED_UNICODE)) . '"' : '' ?>>
    <div class="stage<?= $photo ? '' : ' no-photo' ?>"<?= $photo ? ' style="--cut:url(\'' . e($photoBig) . '\')"' : '' ?>>
      <div class="stage-card" aria-hidden="true"></div>
      <h1 class="giant" id="hero-name"><span class="sr-only"><?= e($fullName) ?></span><span aria-hidden="true"><?= $nameHtml ?></span></h1>
      <?php if ($roles): ?>
      <div class="stage-role"><span class="role"><span class="sr-only"><?= e(t('hero.roles')) ?>: <?= e(implode(', ', $roles)) ?></span><span aria-hidden="true"><?= $roleMarkup ?></span></span></div>
      <?php endif; ?>

      <?php if ($photo): ?>
      <div class="cut-clip"><img class="cutout" src="<?= e($photo['src']) ?>" srcset="<?= e($photo['srcset']) ?>" sizes="<?= e($photoSizes) ?>" width="<?= $photo['w'] ?>" height="<?= $photo['h'] ?>" alt="<?= e(t('hero.photo_alt', ['name' => $fullName])) ?>" fetchpriority="high" decoding="async"></div>
      <!-- Salinan nama & peran yang hanya terlihat di bentuk tubuh (huruf samar) -->
      <div class="ghost" aria-hidden="true">
        <p class="giant"><?= $nameHtml ?></p>
        <?php if ($roles): ?><div class="stage-role"><span class="role"><?= $roleMarkup ?></span></div><?php endif; ?>
      </div>
      <?php endif; ?>

      <div class="stage-ui">
        <div class="stage-top">
          <?= social_list($socials, 'social stage-social', t('hero.social')) ?: '<span></span>' ?>
          <nav class="links" aria-label="<?= e(t('nav.label')) ?>">
            <?php foreach ($navItems as [$id, $label, $href]): ?>
            <a href="<?= e($href) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
          </nav>
          <?php $menuId = 'menu-hero'; require ROOT_PATH . '/includes/nav_tools.php'; ?>
        </div>
      </div>
    </div>

    <div class="hero-bar">
      <?php if ($roles): ?>
      <div class="bar-role" aria-hidden="true"><span class="role"><?= $roleMarkup ?></span></div>
      <?php endif; ?>
      <?php if (($tagline = tr($profile, 'tagline')) !== ''): ?>
      <p class="tagline"><?= e($tagline) ?></p>
      <?php endif; ?>
      <div class="cta">
        <?php if ($projectsHref !== ''): ?>
        <a class="btn btn-primary" href="<?= e($projectsHref) ?>"><?= e(t('hero.see_projects')) ?><?= icon('arrow', 'i go') ?></a>
        <?php endif; ?>
        <?php if ($cv !== ''): ?>
        <a class="btn btn-outline" href="<?= e($cv) ?>" download="<?= e('CV-' . trim(preg_replace('/[^A-Za-z0-9]+/', '-', $fullName), '-') . '-' . strtoupper(lang()) . '.pdf') ?>" type="application/pdf"><?= e(t('hero.download_cv')) ?><?= icon('dl', 'i dn') ?></a>
        <?php endif; ?>
        <?= social_list($socials, 'social bar-social', t('hero.social')) ?>
      </div>
      <?php if ($statItems): ?>
      <dl class="stats" aria-label="<?= e(t('hero.stats')) ?>">
        <?php foreach (array_keys($statItems) as $key): ?>
        <div><dt><?= e(t('stat.' . $key)) ?></dt><dd data-count="<?= $counts[$key] ?>"><?= $counts[$key] ?></dd></div>
        <?php endforeach; ?>
      </dl>
      <?php endif; ?>
    </div>
  </section>
</div>

<?php if ($skillNames): ?>
<!-- Baris teknologi -->
<div class="stack-line">
  <div class="wrap">
    <p><?= e(t('hero.stack')) ?></p>
    <ul><?php foreach ($skillNames as $name): ?><li><?= e($name) ?></li><?php endforeach; ?></ul>
  </div>
</div>
<?php endif; ?>

<div class="wrap">

  <!-- ===================== TENTANG ===================== -->
  <?php
  $aboutParts = array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/', trim(tr($profile, 'about'))) ?: [])));
  $statement  = array_shift($aboutParts) ?? '';
  ?>
  <section class="sec" id="about" aria-labelledby="about-title">
    <div class="sec-top">
      <div><span class="kicker"><?= e(t('about.kicker')) ?></span><h2 class="title-xl" id="about-title"><?= e(t('about.title')) ?></h2></div>
      <?php if ($roles): ?><div class="sec-meta"><span><?= e(implode(' · ', array_slice($roles, 0, 2))) ?></span></div><?php endif; ?>
    </div>
    <?php if ($statement !== ''): ?>
    <p class="statement"><?= nl2br(e($statement), false) ?></p>
    <?php endif; ?>
    <div class="about-cols">
      <div class="about-text">
        <?php foreach ($aboutParts as $part): ?>
        <p><?= nl2br(e($part), false) ?></p>
        <?php endforeach; ?>
      </div>
      <dl class="facts">
        <div><dt><?= e(t('fact.name')) ?></dt><dd><?= e($fullName) ?></dd></div>
        <?php if ($roles): ?><div><dt><?= e(t('fact.role')) ?></dt><dd><?= e(implode(' · ', $roles)) ?></dd></div><?php endif; ?>
        <?php if ($email !== ''): ?><div><dt><?= e(t('fact.email')) ?></dt><dd class="mono"><?= e($email) ?></dd></div><?php endif; ?>
      </dl>
    </div>
  </section>

  <?php if ($skillGroups): ?>
  <!-- ===================== SKILL ===================== -->
  <section class="sec" id="skills" aria-labelledby="skills-title">
    <div class="sec-top">
      <div><span class="kicker"><?= e(t('skills.kicker')) ?></span><h2 class="title-xl" id="skills-title"><?= e(t('skills.title')) ?></h2></div>
      <div class="sec-meta"><span class="count"><?= e(t('skills.meta', ['n' => count($skillNames), 'c' => count($skillGroups)])) ?></span></div>
    </div>
    <ol class="index">
      <?php foreach ($skillGroups as $category => $names): ?>
      <li>
        <h3><?= e(category_label('skill_categories', (string) $category)) ?></h3>
        <ul class="pills">
          <?php foreach ($names as $name): ?>
          <li><?php if ($ti = tech_icon($name)): ?><?= icon($ti) ?><?php endif; ?><?= e($name) ?></li>
          <?php endforeach; ?>
        </ul>
        <span class="count"><?= sprintf('%02d', count($names)) ?></span>
      </li>
      <?php endforeach; ?>
    </ol>
  </section>
  <?php endif; ?>

  <?php if ($featured): ?>
  <!-- ===================== PROJECT UNGGULAN ===================== -->
  <section class="sec" id="projects" aria-labelledby="projects-title">
    <div class="sec-top">
      <div><span class="kicker"><?= e(t('projects.kicker')) ?></span><h2 class="title-xl" id="projects-title"><?= e(t('projects.title')) ?></h2></div>
      <div class="sec-meta"><span class="count"><?= e(t('projects.count', ['n' => count($featured)])) ?></span><a class="arrow-link" href="<?= e(lang_url('projects')) ?>"><?= e(t('projects.all')) ?><?= icon('arrow-ne') ?></a></div>
    </div>
    <ul class="works featured">
      <?php foreach ($featured as $i => $p): ?>
      <?php require ROOT_PATH . '/includes/project_card.php'; ?>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>

  <?php if ($education || $journey): ?>
  <!-- ===================== PENGALAMAN & PENDIDIKAN ===================== -->
  <section class="sec" id="experience" aria-labelledby="experience-title">
    <div class="sec-top">
      <div><span class="kicker"><?= e(t('experience.kicker')) ?></span><h2 class="title-xl" id="experience-title"><?= e(t('experience.title')) ?></h2></div>
      <div class="sec-meta"><span class="count"><?= e(t('experience.newest')) ?></span></div>
    </div>
    <div class="journey">
      <?php foreach ([['edu', $education], ['work', $journey]] as [$key, $items]): ?>
      <?php if ($items): ?>
      <div>
        <div class="group-head"><h3><?= e(t('experience.' . $key)) ?></h3> <span class="count"><?= sprintf('%02d', count($items)) ?></span></div>
        <ol class="rows">
          <?php foreach ($items as $row): ?>
          <?= journey_row($row) ?>
          <?php endforeach; ?>
        </ol>
      </div>
      <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($competitions): ?>
  <!-- ===================== LOMBA ===================== -->
  <section class="sec" id="competitions" aria-labelledby="competitions-title">
    <div class="sec-top">
      <div><span class="kicker"><?= e(t('competitions.kicker')) ?></span><h2 class="title-xl" id="competitions-title"><?= e(t('competitions.title')) ?></h2></div>
      <div class="sec-meta"><span class="count"><?= e(t('competitions.count', ['n' => count($competitions)])) ?></span></div>
    </div>
    <ol class="awards">
      <?php foreach ($competitions as $a):
          $title  = tr($a, 'title');
          $result = tr($a, 'result');
          $proof  = safe_url($a['credential_url'] ?? '');
          $thumb  = responsive_img('achievements', $a['image'], t('competitions.photo_alt', ['title' => $title]), '(max-width: 767px) calc(100vw - 32px), 168px');
      ?>
      <li>
        <div class="result"><b><?= e($result !== '' ? $result : t('competitions.joined')) ?></b><span><?= icon('trophy') ?><?= e(t('competitions.type')) ?></span></div>
        <div class="award-main"><h3><?= e($title) ?></h3><p><?= e($a['issuer']) ?></p></div>
        <div class="award-side">
          <div class="award-meta">
            <span class="period"><?= e(format_month($a['issued_date'])) ?></span>
            <?php if ($proof !== ''): ?>
            <a class="arrow-link" href="<?= e($proof) ?>" target="_blank" rel="noopener"><?= e(t('competitions.proof')) ?><span class="sr-only">: <?= e($title) ?></span><?= icon('arrow-ne') ?></a>
            <?php endif; ?>
          </div>
          <?php if ($thumb !== ''): ?>
          <a class="row-thumb award-thumb" href="<?= e(upload_url('achievements', $a['image'])) ?>" target="_blank" rel="noopener" aria-label="<?= e(t('competitions.photo_open', ['title' => $title])) ?>"><?= $thumb ?></a>
          <?php endif; ?>
        </div>
      </li>
      <?php endforeach; ?>
    </ol>
  </section>
  <?php endif; ?>

  <?php if ($certificates): ?>
  <!-- ===================== SERTIFIKAT (folder) =====================
       Dengan JavaScript: sertifikat tersimpan di dalam folder; klik folder untuk membuka,
       seret kartu ke bawah / tekan Esc / tombol "Tutup folder" untuk menutup (assets/js/main.js).
       Tanpa JavaScript: folder tidak ditampilkan dan semua sertifikat langsung tampil sebagai grid. -->
  <section class="sec" id="certificates" aria-labelledby="certificates-title">
    <div class="sec-top">
      <div><span class="kicker"><?= e(t('certificates.kicker')) ?></span><h2 class="title-xl" id="certificates-title"><?= e(t('certificates.title')) ?></h2></div>
      <div class="sec-meta"><span class="count"><?= e(t('certificates.count', ['n' => count($certificates)])) ?></span></div>
    </div>
    <div class="cert-folder" data-folder>
      <div class="folder-stage">
        <div class="folder-back" aria-hidden="true"></div>
        <ul class="certs" id="cert-list">
          <?php foreach ($certificates as $i => $a):
              $title  = tr($a, 'title');
              $img    = responsive_img('achievements', $a['image'], t('certificates.image_alt', ['title' => $title]),
                  '(max-width: 767px) calc(100vw - 32px), (max-width: 1023px) 45vw, 340px');
              $proof  = safe_url($a['credential_url'] ?? '');
              $result = tr($a, 'result');
          ?>
          <li>
            <article class="cert"<?= $i === 0 ? ' tabindex="-1" data-first-cert' : '' ?>>
              <?php if ($img !== ''): ?>
              <a class="frame" href="<?= e(upload_url('achievements', $a['image'])) ?>" target="_blank" rel="noopener"><?= $img ?></a>
              <?php else: ?>
              <!-- Belum ada gambar sertifikat: kartu teks dari data (bukan gambar karangan) -->
              <div class="frame" aria-hidden="true">
                <div class="paper">
                  <span class="paper-k"><?= e(t('certificates.paper')) ?></span>
                  <strong class="paper-t"><?= e($title) ?></strong>
                  <span class="paper-i"><?= e($a['issuer']) ?></span>
                  <span class="paper-f"><i></i><em></em></span>
                </div>
              </div>
              <?php endif; ?>
              <div class="cert-b">
                <p class="issuer"><?= e($a['issuer']) ?></p>
                <h3><?= e($title) ?></h3>
                <?php if ($result !== ''): ?><p class="res"><?= e($result) ?></p><?php endif; ?>
                <div class="cert-foot">
                  <span class="count"><?= e(format_month($a['issued_date'])) ?></span>
                  <?php if ($proof !== ''): ?>
                  <a class="arrow-link" href="<?= e($proof) ?>" target="_blank" rel="noopener"><?= e(t('certificates.proof')) ?><span class="sr-only">: <?= e($title) ?></span><?= icon('arrow-ne') ?></a>
                  <?php endif; ?>
                </div>
              </div>
            </article>
          </li>
          <?php endforeach; ?>
        </ul>
        <button class="folder-front" type="button" aria-expanded="false" aria-controls="cert-list" hidden>
          <span class="folder-plate"><?= icon('folder') ?><span><?= e(t('certificates.folder')) ?></span><b><?= e(t('certificates.files', ['n' => count($certificates)])) ?></b></span>
          <span class="folder-cta"><?= e(t('certificates.open_hint')) ?><?= icon('arrow-up') ?></span>
        </button>
      </div>
      <div class="folder-bar" hidden>
        <p class="folder-hint"><span class="hint-mouse"><?= e(t('certificates.drag_hint')) ?></span><span class="hint-touch"><?= e(t('certificates.close_hint')) ?></span></p>
        <button class="btn btn-outline folder-close" type="button" aria-controls="cert-list"><?= icon('folder') ?><?= e(t('certificates.close')) ?></button>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- ===================== KONTAK ===================== -->
  <section class="sec" id="contact" aria-labelledby="contact-title">
    <div class="contact">
      <div><span class="kicker"><?= e(t('contact.kicker')) ?></span><h2 class="title-xl" id="contact-title"><?= e(t('contact.title')) ?></h2></div>
      <div class="contact-grid">
        <div class="contact-l">
          <p><?= e(t('contact.body')) ?></p>
          <?php if ($email !== ''): ?>
          <a class="big-mail" href="mailto:<?= e($email) ?>"><?= icon('mail') ?><span><span class="sr-only"><?= e(t('contact.email')) ?>: </span><?= e($email) ?></span></a>
          <?php endif; ?>
          <?php if ($whatsapp !== ''): ?>
          <a class="big-mail" href="<?= e($whatsapp) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?><span><?= e(t('contact.whatsapp')) ?></span></a>
          <?php endif; ?>
          <?= social_list($socials) ?>
        </div>

        <?php
        // Atribut untuk isian yang salah: ditandai dan dihubungkan ke pesan kesalahannya
        $cAttr = function (string $key, string $hintId = '') use ($cErrors): string {
            $ids = trim($hintId . (isset($cErrors[$key]) ? ' c-' . $key . '-err' : ''));
            return (isset($cErrors[$key]) ? ' aria-invalid="true"' : '') . ($ids !== '' ? ' aria-describedby="' . $ids . '"' : '');
        };
        $cError = fn (string $key): string => isset($cErrors[$key])
            ? '<p class="c-err" id="c-' . $key . '-err">' . icon('alert') . e($cErrors[$key]) . '</p>' : '';
        ?>
        <form class="c-form" method="post" action="/contact_send.php" novalidate aria-labelledby="c-form-title">
          <h3 class="sr-only" id="c-form-title"><?= e(t('contact.form_title')) ?></h3>
          <?= $csrfField ?>
          <input type="hidden" name="lang" value="<?= e(lang()) ?>">

          <?php if ($contact): ?>
          <div class="c-alert <?= $contact['type'] === 'success' ? 'ok' : 'bad' ?>" role="<?= $contact['type'] === 'success' ? 'status' : 'alert' ?>" tabindex="-1" data-autofocus>
            <?= icon($contact['type'] === 'success' ? 'circle-check' : 'alert') ?>
            <p><?= e($contact['message']) ?></p>
          </div>
          <?php endif; ?>

          <div class="c-field">
            <label for="c-name"><?= e(t('contact.name')) ?></label>
            <input class="c-input" id="c-name" name="name" type="text" autocomplete="name" required maxlength="<?= CONTACT_NAME_MAX ?>"
                   placeholder="<?= e(t('contact.name_ph')) ?>" value="<?= e($cOld['name'] ?? '') ?>"<?= $cAttr('name') ?>>
            <?= $cError('name') ?>
          </div>
          <div class="c-field">
            <label for="c-email"><?= e(t('contact.email_label')) ?></label>
            <input class="c-input" id="c-email" name="email" type="email" autocomplete="email" inputmode="email" required maxlength="<?= CONTACT_EMAIL_MAX ?>"
                   placeholder="<?= e(t('contact.email_ph')) ?>" value="<?= e($cOld['email'] ?? '') ?>"<?= $cAttr('email') ?>>
            <?= $cError('email') ?>
          </div>
          <div class="c-field">
            <label for="c-message"><?= e(t('contact.message')) ?></label>
            <textarea class="c-input" id="c-message" name="message" rows="5" required maxlength="<?= CONTACT_MESSAGE_MAX ?>"
                      placeholder="<?= e(t('contact.message_ph')) ?>"<?= $cAttr('message', 'c-message-hint') ?>><?= e($cOld['message'] ?? '') ?></textarea>
            <p class="c-hint" id="c-message-hint"><?= e(t('contact.message_hint', ['min' => CONTACT_MESSAGE_MIN, 'max' => CONTACT_MESSAGE_MAX])) ?></p>
            <?= $cError('message') ?>
          </div>

          <!-- Isian jebakan untuk bot: disembunyikan dari pengunjung dan pembaca layar -->
          <div class="c-trap" aria-hidden="true">
            <label for="c-<?= CONTACT_HONEYPOT ?>"><?= e(t('contact.trap')) ?></label>
            <input id="c-<?= CONTACT_HONEYPOT ?>" name="<?= CONTACT_HONEYPOT ?>" type="text" tabindex="-1" autocomplete="off" value="">
          </div>

          <button class="btn btn-dark" type="submit"><?= e(t('contact.send')) ?><?= icon('send', 'i go') ?></button>
        </form>
      </div>
    </div>
  </section>

</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
