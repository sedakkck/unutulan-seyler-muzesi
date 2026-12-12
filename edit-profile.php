<?php
/**
 * edit-profile.php: Profil fotoğrafı ve kısa tanıtım yazısı (bio).
 */
require_once 'includes/functions_.php';

$kullanici = requireLogin();
$hatalar = [];
$bio = $kullanici['bio'] ?? '';

if (postTooLarge()) {
    $hatalar['genel'] = 'Gönderilen dosya, PHP\'nin izin verdiği boyutu aşıyor (post_max_size = ' . ini_get('post_max_size') . '). Daha küçük bir fotoğraf seç.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $hatalar['genel'] = 'Oturum süresi doldu. Sayfayı yenileyip tekrar dene.';
    } else {
        $bio = trim($_POST['bio'] ?? '');
        if (mb_strlen($bio) > 300) {
            $hatalar['bio'] = 'Tanıtım yazısı en fazla 300 karakter olabilir.';
        }
        $yeniAvatar = null;
        if (empty($hatalar)) {
            $yukleme = uploadImage('avatar');
            if ($yukleme['hata'] !== '') {
                $hatalar['avatar'] = $yukleme['hata'];
            } else {
                $yeniAvatar = $yukleme['yol']; // seçilmediyse null
            }
        }
        if (empty($hatalar)) {
            $guncelle = ['bio' => $bio];
            if ($yeniAvatar !== null) {
                $guncelle['avatar'] = $yeniAvatar;
            } elseif (isset($_POST['remove_avatar'])) {
                $guncelle['avatar'] = '';
            }
            if (updateUserProfile($kullanici['id'], $guncelle)) {
                if (array_key_exists('avatar', $guncelle)) {
                    deleteUploadedFile($kullanici['avatar'] ?? '');   // eski fotoğraf artık gereksiz
                }
                setFlash('Profilin kaydedildi.');
                redirect(profileUrl($kullanici));
            }
            deleteUploadedFile($yeniAvatar);
            $hatalar['genel'] = 'Kaydedilemedi. data/ klasörünün yazılabilir olduğundan emin ol.';
        }
    }
}

$pageTitle = 'Profili düzenle | Unutulan Şeyler Müzesi';
include 'includes/header.php';
?>

<section class="editor">
  <div class="editor-head">
    <h1>Profili düzenle</h1>
    <a href="<?= e(profileUrl($kullanici)) ?>" class="text-link">Profile dön</a>
  </div>

  <form class="form" method="post" action="edit-profile.php" enctype="multipart/form-data" novalidate>
    <?= csrfField() ?>
    <?php if (isset($hatalar['genel'])): ?><p class="alert" role="alert"><?= e($hatalar['genel']) ?></p><?php endif; ?>

    <fieldset class="group">
      <legend>Profil fotoğrafı</legend>
      <?php if (!empty($kullanici['avatar'])): ?>
        <img class="current-photo" src="<?= e($kullanici['avatar']) ?>" alt="Şu anki profil fotoğrafı" style="max-width:160px">
        <label class="check"><input type="checkbox" name="remove_avatar" value="1"><span>Profil fotoğrafını kaldır</span></label>
      <?php endif; ?>
      <div class="field">
        <label for="avatar">Fotoğraf seç</label>
        <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp">
        <p class="field-hint">JPG, PNG veya WebP, en fazla <?= e(uploadLimitLabel()) ?>. Yuvarlak kırpılarak gösterilir.</p>
        <?php if (isset($hatalar['avatar'])): ?><p class="field-error"><?= e($hatalar['avatar']) ?></p><?php endif; ?>
      </div>
    </fieldset>

    <fieldset class="group">
      <legend>Hakkımda</legend>
      <div class="field">
        <label for="bio">Kısa tanıtım</label>
        <textarea id="bio" name="bio" rows="4" maxlength="300"><?= e($bio) ?></textarea>
        <p class="field-hint">En fazla 300 karakter. Profilinde adının altında görünür.</p>
        <?php if (isset($hatalar['bio'])): ?><p class="field-error"><?= e($hatalar['bio']) ?></p><?php endif; ?>
      </div>
    </fieldset>

    <button type="submit" class="btn btn--solid">Kaydet</button>
  </form>
</section>

<?php include 'includes/footer.php'; ?>
