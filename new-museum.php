<?php
/**
 * new-museum.php: Mevcut hesaba YENİ bir müze ekler (bir kullanıcının birden fazla müzesi olabilir).
 * Müze önce GİZLİ oluşturulur; ardından tema ve yerleşim seçmek için düzenleme sayfasına gidilir.
 */
require_once 'includes/functions_.php';

$kullanici = requireLogin();
$hatalar = [];
$ad = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $hatalar['genel'] = 'Oturum süresi doldu. Sayfayı yenileyip tekrar dene.';
    } else {
        $ad = trim($_POST['name'] ?? '');
        $uzunluk = mb_strlen($ad);
        if ($uzunluk < 3 || $uzunluk > 60) {
            $hatalar['name'] = 'Müze adı 3-60 karakter olmalı.';
        }
        if (empty($hatalar)) {
            $yeni = createMuseumForUser($kullanici, $ad);
            setFlash('Müzen kuruldu. Şimdi temasını ve yerleşimini seç.');
            redirect('edit-museum.php?id=' . urlencode($yeni['id']));
        }
    }
}

$pageTitle = 'Yeni müze | Unutulan Şeyler Müzesi';
include 'includes/header.php';
?>

<section class="editor">
  <div class="editor-head">
    <h1>Yeni müze kur</h1>
    <a href="<?= e(profileUrl($kullanici)) ?>" class="text-link">Profile dön</a>
  </div>
  <p class="editor-note">Her konu için ayrı bir müze kurabilirsin: aile, seyahat, okul… Önce bir ad ver, sonra temasını seçersin.</p>

  <form class="form" method="post" action="new-museum.php" novalidate>
    <?= csrfField() ?>
    <?php if (isset($hatalar['genel'])): ?><p class="alert" role="alert"><?= e($hatalar['genel']) ?></p><?php endif; ?>
    <div class="field">
      <label for="name">Müzenin adı</label>
      <input type="text" id="name" name="name" value="<?= e($ad) ?>" maxlength="60" required autofocus>
      <?php if (isset($hatalar['name'])): ?><p class="field-error"><?= e($hatalar['name']) ?></p><?php endif; ?>
    </div>
    <button type="submit" class="btn btn--solid">Müzeyi kur</button>
  </form>
</section>

<?php include 'includes/footer.php'; ?>
