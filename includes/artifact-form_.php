<?php
/**
 * artifact-form_.php: Eser ekleme ve düzenleme sayfalarının ORTAK formu.
 * Aynı formu iki yerde yazmak yerine bir kez yazıp include ediyoruz.
 *
 * Sayfanın hazırlaması gereken değişkenler:
 *   $formAction   formun gönderileceği adres
 *   $submitLabel  gönder düğmesinin yazısı
 *   $degerler     title, story, why_valuable, date, category
 *   $hatalar      alan adı => hata mesajı
 *   $mevcutResim  düzenlemede şu anki fotoğrafın yolu (eklemede null)
 */
?>
<form class="form form--artifact" method="post" action="<?= e($formAction) ?>" enctype="multipart/form-data" novalidate>
  <?= csrfField() ?>

  <?php if (!empty($hatalar)): ?>
    <!-- Hata özeti: form gönderilip hata çıktıysa nedenleri burada topluca görünür -->
    <div class="alert alert--summary" role="alert" id="formErrors" tabindex="-1">
      <strong>Eser kaydedilemedi.</strong>
      <ul>
        <?php foreach ($hatalar as $mesaj): ?>
          <li><?= e($mesaj) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <div class="field">
    <label for="image"><?= $mevcutResim ? 'Fotoğrafı değiştir' : 'Fotoğraf' ?></label>
    <?php if ($mevcutResim): ?>
      <img class="current-photo" src="<?= e($mevcutResim) ?>" alt="Şu anki fotoğraf">
    <?php endif; ?>
    <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
    <p class="field-hint">JPG, PNG veya WebP, en fazla <?= e(uploadLimitLabel()) ?>.<?= $mevcutResim ? ' Boş bırakırsan mevcut fotoğraf kalır.' : ' Formda bir hata çıkarsa fotoğrafı yeniden seçmen gerekebilir.' ?></p>
    <?php if (isset($hatalar['image'])): ?><p class="field-error"><?= e($hatalar['image']) ?></p><?php endif; ?>
  </div>

  <div class="field">
    <label for="title">Eser adı</label>
    <input type="text" id="title" name="title" value="<?= e($degerler['title']) ?>" maxlength="80" required>
    <?php if (isset($hatalar['title'])): ?><p class="field-error"><?= e($hatalar['title']) ?></p><?php endif; ?>
  </div>

  <div class="field">
    <label for="date">Tarih</label>
    <input type="date" id="date" name="date" value="<?= e($degerler['date']) ?>" max="<?= e(date('Y-m-d')) ?>">
    <p class="field-hint">Bu anın ya da nesnenin tarihi. Bilmiyorsan boş bırakabilirsin.</p>
    <?php if (isset($hatalar['date'])): ?><p class="field-error"><?= e($hatalar['date']) ?></p><?php endif; ?>
  </div>

  <div class="field">
    <label for="category">Kategori</label>
    <select id="category" name="category">
      <?php foreach (ARTIFACT_CATEGORIES as $anahtar => $ad): ?>
        <option value="<?= e($anahtar) ?>" <?= $degerler['category'] === $anahtar ? 'selected' : '' ?>><?= e($ad) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (isset($hatalar['category'])): ?><p class="field-error"><?= e($hatalar['category']) ?></p><?php endif; ?>
  </div>

  <div class="field">
    <label for="story">Hikâyesi</label>
    <textarea id="story" name="story" rows="6" maxlength="3000"><?= e($degerler['story']) ?></textarea>
    <p class="field-hint">Bu fotoğraf ya da nesne nerede, ne zaman, kiminle ilgili?</p>
    <?php if (isset($hatalar['story'])): ?><p class="field-error"><?= e($hatalar['story']) ?></p><?php endif; ?>
  </div>

  <div class="field">
    <label for="why_valuable">Bu eser benim için neden değerli?</label>
    <textarea id="why_valuable" name="why_valuable" rows="3" maxlength="500"><?= e($degerler['why_valuable']) ?></textarea>
    <?php if (isset($hatalar['why_valuable'])): ?><p class="field-error"><?= e($hatalar['why_valuable']) ?></p><?php endif; ?>
  </div>

  <button type="submit" class="btn btn--solid"><?= e($submitLabel) ?></button>
</form>
