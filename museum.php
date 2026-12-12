<?php
/**
 * museum.php?id=...: Bir müzeyi ziyaret etme.
 *
 * Güvenlik: Adres çubuğundaki id'yi kullanıcı değiştirebilir. Bu yüzden
 * müze bulunsa bile canViewMuseum() ile "bu kişi görebilir mi?" diye bakarız.
 * Gizli müze ile olmayan müze için AYNI 404 sayfasını gösteririz.
 *
 * İki görünüm vardır:
 *   museum.php?id=...               Sergi (seçilen yerleşimle galeri)
 *   museum.php?id=...&view=timeline Zaman çizelgesi (yıllara göre)
 */
require_once 'includes/functions_.php';

$id = $_GET['id'] ?? '';
$muze = is_string($id) ? findMuseumById($id) : null;
$izleyen = currentUser();

if ($muze === null || !canViewMuseum($muze, $izleyen)) {
    abort404('Bu müze bulunamadı ya da herkese açık değil.');
}

$sahip = findUserById($muze['user_id']);
$sahipAdi = $sahip ? $sahip['username'] : 'Bilinmeyen';
$benimMuzem = $izleyen !== null && $izleyen['id'] === $muze['user_id'];
$herkeseAcik = !empty($muze['is_public']);
$eserler = getMuseumArtifacts($muze['id']);

// Görünüm: yalnızca 'timeline' kabul edilir, başka her şey sergiye düşer (beyaz liste)
$gorunum = (isset($_GET['view']) && $_GET['view'] === 'timeline') ? 'timeline' : 'gallery';
$yillar = $gorunum === 'timeline' ? groupArtifactsByYear($eserler) : [];

// Ziyaretçi defteri
$defterAcik = !empty($muze['guestbook_enabled']);
$mesajlar = $defterAcik ? getGuestbookEntries($muze['id']) : [];
$taslak = $_SESSION['guestbook_draft'] ?? '';   // hata sonrası yazılan metni geri doldurmak için
unset($_SESSION['guestbook_draft']);

$muzeUrl = 'museum.php?id=' . urlencode($muze['id']);

// Sayfanın tamamına müzenin tema ve yerleşim sınıfları eklenir (header.php <body>'ye yazar).
$bodyClass = 'museum-body ' . museumClasses($muze);

$pageTitle = $muze['name'] . ' | Unutulan Şeyler Müzesi';
include 'includes/header.php';
?>

<?php if ($benimMuzem && !$herkeseAcik): ?>
  <p class="owner-note">Bu müze gizli. Şu an yalnızca sen görebilirsin. <a href="edit-museum.php?id=<?= e(urlencode($muze['id'])) ?>" class="text-link">Herkese açmak için müzeyi düzenle.</a></p>
<?php endif; ?>

<?php if ($muze['cover_image'] !== ''): ?>
  <div class="museum-cover"><img src="<?= e($muze['cover_image']) ?>" alt=""></div>
<?php endif; ?>

<section class="visit">
  <div class="visit-main">
    <h1><?= e($muze['name']) ?></h1>
    <?php if ($muze['welcome_message'] !== ''): ?>
      <p class="visit-welcome"><?= e($muze['welcome_message']) ?></p>
    <?php endif; ?>
    <?php if ($muze['description'] !== ''): ?>
      <p class="visit-desc"><?= nl2br(e($muze['description'])) ?></p>
    <?php endif; ?>

    <div class="visit-actions">
      <a href="ticket.php?id=<?= e(urlencode($muze['id'])) ?>" class="btn btn--solid">Giriş kartı</a>
      <?php if ($herkeseAcik): ?>
        <button type="button" class="btn btn--line" data-copy-url="<?= e($muzeUrl) ?>">Bağlantıyı kopyala</button>
      <?php endif; ?>
      <?php if ($benimMuzem): ?>
        <a href="add-artifact_.php" class="btn btn--line">Eser ekle</a>
      <?php endif; ?>
    </div>
  </div>

  <aside class="museum-placard" aria-label="Müze bilgileri">
    <dl>
      <div><dt>Müze sahibi</dt><dd><?= $sahip ? '<a href="' . e(profileUrl($sahip)) . '" class="text-link">' . e($sahipAdi) . '</a>' : e($sahipAdi) ?></dd></div>
      <div><dt>Eser sayısı</dt><dd><?= count($eserler) ?></dd></div>
      <div><dt>Kuruluş</dt><dd><?= e(formatDate($muze['created_at'])) ?></dd></div>
      <?php if ($defterAcik): ?>
        <div><dt>Ziyaretçi defteri</dt><dd><a class="text-link" href="#defter"><?= count($mesajlar) ?> mesaj</a></dd></div>
      <?php endif; ?>
    </dl>
  </aside>
</section>

<section class="gallery-wrap">
  <?php if (count($eserler) === 0): ?>
    <div class="empty">
      <p>Bu müzede henüz sergilenen bir eser yok.</p>
      <?php if ($benimMuzem): ?><a href="add-artifact_.php" class="btn btn--solid">İlk eseri ekle</a><?php endif; ?>
    </div>
  <?php else: ?>

    <!-- Görünüm seçici: Sergi / Zaman çizelgesi -->
    <nav class="view-switch" aria-label="Görünüm">
      <a href="<?= e($muzeUrl) ?>" <?= $gorunum === 'gallery' ? 'aria-current="page"' : '' ?>>Sergi</a>
      <a href="<?= e($muzeUrl) ?>&amp;view=timeline" <?= $gorunum === 'timeline' ? 'aria-current="page"' : '' ?>>Zaman çizelgesi</a>
    </nav>

    <?php if ($gorunum === 'gallery'): ?>
      <div class="gallery">
        <?php foreach ($eserler as $eser): ?>
          <button type="button" class="artwork" data-dialog="a-<?= e($eser['id']) ?>">
            <span class="artwork-img"><img src="<?= e($eser['image']) ?>" alt="<?= e($eser['title']) ?>" loading="lazy"></span>
            <span class="artwork-label">
              <span class="artwork-no"><?= e(artifactNumberLabel($eser['number'])) ?></span>
              <span class="artwork-title"><?= e($eser['title']) ?></span>
              <?php if ($eser['date']): ?><span class="artwork-date"><?= e(formatDate($eser['date'])) ?></span><?php endif; ?>
            </span>
          </button>
        <?php endforeach; ?>
      </div>

    <?php else: ?>
      <!-- ZAMAN ÇİZELGESİ: eserler eskiden yeniye, yıla göre gruplanmış -->
      <ol class="timeline">
        <?php foreach ($yillar as $yil => $liste): ?>
          <li class="tl-year">
            <h2 class="tl-label"><?= e($yil) ?></h2>
            <ul class="tl-items">
              <?php foreach ($liste as $eser): ?>
                <li>
                  <button type="button" class="tl-item" data-dialog="a-<?= e($eser['id']) ?>">
                    <img src="<?= e($eser['image']) ?>" alt="<?= e($eser['title']) ?>" loading="lazy">
                    <span class="tl-text">
                      <span class="tl-meta"><?= e(artifactNumberLabel($eser['number'])) ?><?= $eser['date'] ? ', ' . e(formatDate($eser['date'])) : '' ?></span>
                      <span class="tl-title"><?= e($eser['title']) ?></span>
                      <?php if ($eser['story'] !== ''): ?><span class="tl-snippet"><?= e(excerpt($eser['story'], 150)) ?></span><?php endif; ?>
                    </span>
                  </button>
                </li>
              <?php endforeach; ?>
            </ul>
          </li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>

    <!-- Her eserin hikâyesi, tıklanınca açılan pencere (<dialog>). Her iki görünüm de bunu kullanır. -->
    <?php foreach ($eserler as $eser): ?>
      <dialog class="artwork-dialog" id="a-<?= e($eser['id']) ?>" aria-label="<?= e($eser['title']) ?>">
        <form method="dialog" class="dialog-close-form"><button type="submit" class="dialog-close" aria-label="Kapat">&times;</button></form>
        <div class="dialog-body">
          <img src="<?= e($eser['image']) ?>" alt="<?= e($eser['title']) ?>">
          <div class="dialog-text">
            <p class="mono"><?= e(artifactNumberLabel($eser['number'])) ?></p>
            <h2><?= e($eser['title']) ?></h2>
            <p class="mono">
              <?= e(ARTIFACT_CATEGORIES[$eser['category']] ?? '') ?><?php if ($eser['date']): ?>, <?= e(formatDate($eser['date'])) ?><?php endif; ?>
            </p>
            <?php if ($eser['story'] !== ''): ?>
              <p class="dialog-story"><?= nl2br(e($eser['story'])) ?></p>
            <?php endif; ?>
            <?php if ($eser['why_valuable'] !== ''): ?>
              <h3>Bu eser benim için neden değerli?</h3>
              <p><?= nl2br(e($eser['why_valuable'])) ?></p>
            <?php endif; ?>
            <p class="dialog-more"><a class="text-link" href="artifact.php?id=<?= e(urlencode($eser['id'])) ?>">Ayrıntı sayfasını aç</a></p>
          </div>
        </div>
      </dialog>
    <?php endforeach; ?>
  <?php endif; ?>
</section>

<!-- ZİYARETÇİ DEFTERİ: müze sahibi açtıysa görünür -->
<?php if ($defterAcik): ?>
  <section class="guestbook" id="defter">
    <div class="guestbook-intro">
      <h2>Ziyaretçi defteri</h2>
      <p>Müzeyi gezdiysen birkaç satır bırak.</p>

      <?php if ($izleyen): ?>
        <form class="guestbook-form" method="post" action="guestbook-post.php">
          <?= csrfField() ?>
          <input type="hidden" name="museum_id" value="<?= e($muze['id']) ?>">
          <label for="gb-message">Mesajın</label>
          <textarea id="gb-message" name="message" rows="4" maxlength="<?= (int)GUESTBOOK_MAX_LENGTH ?>" required><?= e($taslak) ?></textarea>
          <p class="field-hint">En fazla <?= (int)GUESTBOOK_MAX_LENGTH ?> karakter. Adın, <?= e($izleyen['username']) ?>, mesajın altında görünür.</p>
          <button type="submit" class="btn btn--solid">Deftere yaz</button>
        </form>
      <?php else: ?>
        <p class="guestbook-login">Mesaj bırakmak için <a href="login_.php" class="text-link">giriş yap</a> ya da <a href="register_.php" class="text-link">hesap oluştur</a>.</p>
      <?php endif; ?>
    </div>

    <div class="guestbook-entries">
      <?php if (count($mesajlar) === 0): ?>
        <p class="guestbook-empty">Defter henüz boş. İlk satırı sen yaz.</p>
      <?php else: ?>
        <?php foreach ($mesajlar as $mesaj):
          $silebilir = $izleyen !== null && ($benimMuzem || $mesaj['user_id'] === $izleyen['id']);
        ?>
          <article class="entry">
            <p class="entry-text"><?= nl2br(e($mesaj['message'])) ?></p>
            <div class="entry-meta mono">
              <?= e($mesaj['name']) ?>, <?= e(formatDate($mesaj['created_at'])) ?>
              <?php if ($silebilir): ?>
                <!-- Silme: yalnızca mesajın yazarı ya da müze sahibi. POST + CSRF. -->
                <form class="entry-delete" method="post" action="guestbook-delete.php" data-confirm="Bu mesaj silinsin mi?">
                  <?= csrfField() ?>
                  <input type="hidden" name="id" value="<?= e($mesaj['id']) ?>">
                  <button type="submit" class="link-button">Sil</button>
                </form>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </section>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
