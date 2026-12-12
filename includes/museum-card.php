<?php
/**
 * museum-card.php: Bir müzenin kartı. Ana sayfa ve Keşfet sayfası ORTAK kullanır.
 *
 * Sayfanın hazırlaması gereken değişkenler:
 *   $muze          müze kaydı
 *   $sahipAdlari   kullanıcı kimliği => kullanıcı adı
 *   $eserSayilari  müze kimliği => eser sayısı
 */
$kartAciklama = excerpt($muze['description'], 130);
$kartEserSayisi = $eserSayilari[$muze['id']] ?? 0;
?>
<a class="explore-card" href="museum.php?id=<?= e(urlencode($muze['id'])) ?>">
  <!-- Kapak yoksa müzenin kendi temasının renkleriyle bir yer tutucu görünür -->
  <div class="explore-cover theme-<?= e(museumTheme($muze)) ?>">
    <?php if (($muze['cover_image'] ?? '') !== ''): ?>
      <img src="<?= e($muze['cover_image']) ?>" alt="" loading="lazy">
    <?php endif; ?>
  </div>
  <div class="explore-info">
    <h2><?= e($muze['name']) ?></h2>
    <?php if ($kartAciklama !== ''): ?><p><?= e($kartAciklama) ?></p><?php endif; ?>
    <p class="mono meta"><?= e($sahipAdlari[$muze['user_id']] ?? 'Bilinmeyen') ?>, <?= (int)$kartEserSayisi ?> eser</p>
  </div>
</a>
