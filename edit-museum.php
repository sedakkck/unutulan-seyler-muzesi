<?php
/**
 * edit-museum.php: Müze bilgilerini, temayı, yerleşimi ve görünürlüğü düzenleme.
 *
 * Hangi müzenin düzenleneceğini adres çubuğundan (?id=...) ALMIYORUZ.
 * Oturumdaki kullanıcının kendi müzesini buluyoruz. Böylece kimse adresi
 * değiştirerek başkasının müzesini düzenleyemez. updateMuseum() ayrıca
 * sahiplik kontrolü yapar (iki katmanlı koruma).
 */
require_once 'includes/functions_.php';

$kullanici = requireLogin();
$muze = findMuseumForUser($_GET['id'] ?? '', $kullanici); // hangi müze? Sahibi değilse bulunamaz
if ($muze === null) {
    abort404('Bu müze bulunamadı.');
}

$hatalar = [];
$degerler = [
    'name'            => $muze['name'],
    'description'     => $muze['description'],
    'welcome_message' => $muze['welcome_message'],
    'theme'           => museumTheme($muze),
    'layout'          => museumLayout($muze),
    'is_public'       => !empty($muze['is_public']),
    'guestbook_enabled' => !empty($muze['guestbook_enabled']),
];

if (postTooLarge()) {
    $hatalar['genel'] = 'Gönderilen dosya, PHP\'nin izin verdiği boyutu aşıyor (post_max_size = ' . ini_get('post_max_size') . '). Daha küçük bir fotoğraf seç ya da php.ini içinde bu değeri artır.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrf()) {
        $hatalar['genel'] = 'Oturum süresi doldu. Sayfayı yenileyip tekrar dene.';
    } else {
        $degerler['name']            = trim($_POST['name'] ?? '');
        $degerler['description']     = trim($_POST['description'] ?? '');
        $degerler['welcome_message'] = trim($_POST['welcome_message'] ?? '');
        $degerler['theme']           = $_POST['theme'] ?? '';
        $degerler['layout']          = $_POST['layout'] ?? '';
        // Onay kutusu işaretli değilse tarayıcı hiç göndermez; isset ile bakarız.
        $degerler['is_public']       = isset($_POST['is_public']);
        $degerler['guestbook_enabled'] = isset($_POST['guestbook_enabled']);

        // mb_strlen: "ş, ğ, ı" gibi harfleri 1 karakter sayar (strlen 2 sayardı).
        $adUzunluk = mb_strlen($degerler['name']);
        if ($adUzunluk < 3 || $adUzunluk > 60) {
            $hatalar['name'] = 'Müze adı 3-60 karakter olmalı.';
        }
        if (mb_strlen($degerler['description']) > 500) {
            $hatalar['description'] = 'Açıklama en fazla 500 karakter olabilir.';
        }
        if (mb_strlen($degerler['welcome_message']) > 200) {
            $hatalar['welcome_message'] = 'Karşılama mesajı en fazla 200 karakter olabilir.';
        }
        // Beyaz liste: gelen değer bizim listemizde yoksa reddet.
        if (!isset(MUSEUM_THEMES[$degerler['theme']])) {
            $hatalar['theme'] = 'Listeden bir tema seç.';
        }
        if (!isset(MUSEUM_LAYOUTS[$degerler['layout']])) {
            $hatalar['layout'] = 'Listeden bir yerleşim seç.';
        }

        // Kapak fotoğrafı: yalnızca diğer alanlarda hata yoksa yüklenir.
        $yeniKapak = null;
        if (empty($hatalar)) {
            $yukleme = uploadImage('cover');
            if ($yukleme['hata'] !== '') {
                $hatalar['cover'] = $yukleme['hata'];
            } else {
                $yeniKapak = $yukleme['yol']; // seçilmediyse null
            }
        }

        if (empty($hatalar)) {
            $guncelle = $degerler;
            if ($yeniKapak !== null) {
                $guncelle['cover_image'] = $yeniKapak;                 // yeni kapak
            } elseif (isset($_POST['remove_cover'])) {
                $guncelle['cover_image'] = '';                         // kapağı kaldır
            }

            if (updateMuseum($muze['id'], $kullanici['id'], $guncelle)) {
                // Eski kapak artık kullanılmıyorsa diskten sil
                if (array_key_exists('cover_image', $guncelle)) {
                    deleteUploadedFile($muze['cover_image']);
                }
                setFlash('Müze ayarların kaydedildi.');
                redirect('edit-museum.php?id=' . urlencode($muze['id']));
            }
            deleteUploadedFile($yeniKapak);
            $hatalar['genel'] = 'Kaydedilemedi. data/ klasörünün yazılabilir olduğundan emin ol.';
        }
    }
}

// Önizleme, formda o an seçili olanları gösterir (geçersizse varsayılan).
$onizlemeSiniflar = museumClasses(['theme' => $degerler['theme'], 'layout' => $degerler['layout']]);
$onizlemeResimleri = array_slice(array_column(getMuseumArtifacts($muze['id']), 'image'), 0, 6);

$pageTitle = 'Müzeyi düzenle | Unutulan Şeyler Müzesi';
include 'includes/header.php';
?>

<section class="editor">
  <div class="editor-head">
    <h1>Müzeyi düzenle</h1>
    <a href="dashboard.php?id=<?= e(urlencode($muze['id'])) ?>" class="text-link">Müze paneline dön</a>
  </div>

  <div class="editor-grid">
    <form class="form form--wide" method="post" action="edit-museum.php?id=<?= e(urlencode($muze['id'])) ?>" id="museumForm" enctype="multipart/form-data" novalidate>
      <?= csrfField() ?>

      <?php if (isset($hatalar['genel'])): ?>
        <p class="alert" role="alert"><?= e($hatalar['genel']) ?></p>
      <?php endif; ?>

      <fieldset class="group">
        <legend>Müze bilgileri</legend>

        <div class="field">
          <label for="museumName">Müze adı</label>
          <input type="text" id="museumName" name="name" value="<?= e($degerler['name']) ?>" maxlength="60" required>
          <?php if (isset($hatalar['name'])): ?><p class="field-error"><?= e($hatalar['name']) ?></p><?php endif; ?>
        </div>

        <div class="field">
          <label for="welcome_message">Karşılama mesajı</label>
          <input type="text" id="welcome_message" name="welcome_message" value="<?= e($degerler['welcome_message']) ?>" maxlength="200">
          <p class="field-hint">Ziyaretçiler müzene girerken ilk bunu okur.</p>
          <?php if (isset($hatalar['welcome_message'])): ?><p class="field-error"><?= e($hatalar['welcome_message']) ?></p><?php endif; ?>
        </div>

        <div class="field">
          <label for="description">Müze açıklaması</label>
          <textarea id="description" name="description" rows="4" maxlength="500"><?= e($degerler['description']) ?></textarea>
          <p class="field-hint">Bu müzede neler var, neden kurdun?</p>
          <?php if (isset($hatalar['description'])): ?><p class="field-error"><?= e($hatalar['description']) ?></p><?php endif; ?>
        </div>
      </fieldset>

      <fieldset class="group">
        <legend>Kapak fotoğrafı</legend>
        <?php if ($muze['cover_image'] !== ''): ?>
          <img class="current-photo" src="<?= e($muze['cover_image']) ?>" alt="Şu anki kapak fotoğrafı">
          <label class="check">
            <input type="checkbox" name="remove_cover" value="1">
            <span>Kapak fotoğrafını kaldır</span>
          </label>
        <?php endif; ?>
        <div class="field">
          <label for="cover"><?= $muze['cover_image'] !== '' ? 'Yeni kapak fotoğrafı seç' : 'Kapak fotoğrafı seç' ?></label>
          <input type="file" id="cover" name="cover" accept="image/jpeg,image/png,image/webp">
          <p class="field-hint">Müzenin girişinde geniş bir görsel olarak görünür. JPG, PNG veya WebP, en fazla <?= e(uploadLimitLabel()) ?>.</p>
          <?php if (isset($hatalar['cover'])): ?><p class="field-error"><?= e($hatalar['cover']) ?></p><?php endif; ?>
        </div>
      </fieldset>

      <fieldset class="group">
        <legend>Tema</legend>
        <div class="choices">
          <?php foreach (MUSEUM_THEMES as $anahtar => $tema): ?>
            <label class="choice">
              <input type="radio" name="theme" value="<?= e($anahtar) ?>" <?= $degerler['theme'] === $anahtar ? 'checked' : '' ?>>
              <span class="choice-body">
                <strong><?= e($tema['label']) ?></strong>
                <small><?= e($tema['desc']) ?></small>
              </span>
            </label>
          <?php endforeach; ?>
        </div>
        <?php if (isset($hatalar['theme'])): ?><p class="field-error"><?= e($hatalar['theme']) ?></p><?php endif; ?>
      </fieldset>

      <fieldset class="group">
        <legend>Galeri yerleşimi</legend>
        <div class="choices">
          <?php foreach (MUSEUM_LAYOUTS as $anahtar => $yerlesim): ?>
            <label class="choice">
              <input type="radio" name="layout" value="<?= e($anahtar) ?>" <?= $degerler['layout'] === $anahtar ? 'checked' : '' ?>>
              <span class="choice-body">
                <strong><?= e($yerlesim['label']) ?></strong>
                <small><?= e($yerlesim['desc']) ?></small>
              </span>
            </label>
          <?php endforeach; ?>
        </div>
        <?php if (isset($hatalar['layout'])): ?><p class="field-error"><?= e($hatalar['layout']) ?></p><?php endif; ?>
      </fieldset>

      <fieldset class="group">
        <legend>Görünürlük</legend>
        <label class="check">
          <input type="checkbox" name="is_public" value="1" <?= $degerler['is_public'] ? 'checked' : '' ?>>
          <span>Müzemi herkese açık yap</span>
        </label>
        <p class="field-hint">Kapalıyken müzeni yalnızca sen görebilirsin. Açıkken başkaları da keşfedip ziyaret edebilir.</p>
        <label class="check">
          <input type="checkbox" name="guestbook_enabled" value="1" <?= $degerler['guestbook_enabled'] ? 'checked' : '' ?>>
          <span>Ziyaretçi defterini aç</span>
        </label>
        <p class="field-hint">Açıkken giriş yapmış ziyaretçiler müzenin altına kısa mesaj bırakabilir. Mesajları sen silebilirsin.</p>
      </fieldset>

      <button type="submit" class="btn btn--solid">Değişiklikleri kaydet</button>
    </form>

    <aside class="editor-preview" aria-label="Önizleme">
      <?php museumPreview($degerler['name'] !== '' ? $degerler['name'] : 'Müzenin adı', $onizlemeSiniflar, 'preview', $onizlemeResimleri); ?>
      <p class="field-hint">Seçimlerin burada anında görünür. Önizlemede müzendeki ilk 6 eser kullanılır.</p>
    </aside>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
