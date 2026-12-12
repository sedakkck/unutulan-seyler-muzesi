<?php
/**
 * dashboard.php?id=MÜZE: Bir müzenin yönetim sayfası (eserler, ayarlar, ziyaretçi defteri özeti).
 * Müze, YALNIZCA sahibi tarafından açılabilir. id verilmezse kullanıcı profiline gidilir
 * (bir kullanıcının birden fazla müzesi olabildiği için "hangi müze?" bilinmek zorunda).
 */
require_once 'includes/functions_.php';

$kullanici = requireLogin();               // giriş yoksa login_.php'ye yönlendirir
if (($_GET['id'] ?? '') === '') {
    redirect(profileUrl($kullanici));
}
$muze = findMuseumForUser($_GET['id'], $kullanici);
if ($muze === null) {
    abort404('Bu müze bulunamadı.');
}

$eserler    = getMuseumArtifacts($muze['id']);
$eserSayisi = count($eserler);
$acikMi     = !empty($muze['is_public']);
$temaAdi    = MUSEUM_THEMES[museumTheme($muze)]['label'];
$yerlesimAdi = MUSEUM_LAYOUTS[museumLayout($muze)]['label'];
$defterAcik = !empty($muze['guestbook_enabled']);
$defterSayisi = $defterAcik ? countGuestbookEntries($muze['id']) : 0;
$sonMesajlar = $defterAcik ? array_slice(getGuestbookEntries($muze['id']), 0, 3) : [];
$kurulus    = date('d.m.Y', strtotime($muze['created_at']));
$kapak      = museumShowcaseImage($muze);
$mid        = urlencode($muze['id']);

$bodyClass = 'dark-body';
$pageTitle = $muze['name'] . ' | Unutulan Şeyler Müzesi';
include 'includes/header.php';
?>

<section class="mg-hero theme-<?= e(museumTheme($muze)) ?>">
  <?php if ($kapak !== ''): ?><img class="mg-cover" src="<?= e($kapak) ?>" alt=""><?php endif; ?>
  <div class="mg-shade"></div>
  <div class="mg-hero-in">
    <a href="<?= e(profileUrl($kullanici)) ?>" class="mg-back mono">← Profilime dön</a>
    <p class="mg-status mono"><?= $acikMi ? 'Herkese açık' : 'Gizli · yalnızca sen görebilirsin' ?></p>
    <h1><?= e($muze['name']) ?></h1>
    <?php if ($muze['welcome_message'] !== ''): ?>
      <p class="mg-welcome"><?= e($muze['welcome_message']) ?></p>
    <?php else: ?>
      <p class="mg-welcome mg-welcome--empty">Henüz bir karşılama mesajı yazmadın.</p>
    <?php endif; ?>
  </div>
</section>

<section class="mg-bar">
  <dl class="mg-stats mono">
    <div><dt>Eser</dt><dd><?= (int)$eserSayisi ?></dd></div>
    <div><dt>Tema</dt><dd><?= e($temaAdi) ?></dd></div>
    <div><dt>Yerleşim</dt><dd><?= e($yerlesimAdi) ?></dd></div>
    <div><dt>Defter</dt><dd><?= $defterAcik ? (int)$defterSayisi . ' mesaj' : 'Kapalı' ?></dd></div>
    <div><dt>Kuruluş</dt><dd><?= e($kurulus) ?></dd></div>
  </dl>
  <div class="mg-actions">
    <a href="add-artifact_.php?museum=<?= e($mid) ?>" class="btn btn--cream">Eser ekle</a>
    <a href="museum.php?id=<?= e($mid) ?>" class="btn btn--ghost">Müzeyi ziyaret et</a>
    <a href="museum.php?id=<?= e($mid) ?>&amp;view=timeline" class="btn btn--ghost">Zaman çizelgesi</a>
    <a href="ticket.php?id=<?= e($mid) ?>" class="btn btn--ghost">Giriş kartı</a>
    <a href="edit-museum.php?id=<?= e($mid) ?>" class="btn btn--ghost">Müzeyi düzenle</a>
  </div>
</section>

<section class="mg-works">
  <p class="eyebrow mono">Eserler</p>

  <?php if ($eserSayisi === 0): ?>
    <div class="pf-empty">
      <h2>Bu müze henüz boş.</h2>
      <p>İlk fotoğrafını ya da nesneni ekleyerek sergiyi aç.</p>
      <a href="add-artifact_.php?museum=<?= e($mid) ?>" class="btn btn--cream">İlk eseri ekle</a>
    </div>
  <?php else: ?>
    <div class="mg-grid">
      <?php foreach ($eserler as $eser): ?>
        <article class="mg-work">
          <a class="mg-photo" href="artifact.php?id=<?= e(urlencode($eser['id'])) ?>">
            <img src="<?= e($eser['image']) ?>" alt="<?= e($eser['title']) ?>" loading="lazy">
          </a>
          <div class="mg-label">
            <p class="mono"><?= e(artifactNumberLabel($eser['number'])) ?><?php if (formatDate($eser['date'])): ?> · <?= e(formatDate($eser['date'])) ?><?php endif; ?></p>
            <h3><a href="artifact.php?id=<?= e(urlencode($eser['id'])) ?>"><?= e($eser['title']) ?></a></h3>
            <p class="mono mg-cat"><?= e(ARTIFACT_CATEGORIES[$eser['category']] ?? '') ?></p>
            <div class="mg-work-actions">
              <a href="edit-artifact_.php?id=<?= e(urlencode($eser['id'])) ?>">Düzenle</a>
              <!-- Silme: POST + CSRF. data-confirm, main_.js'te "emin misin?" sorar. -->
              <form action="delete-artifact_.php" method="post" data-confirm="Bu eser ve fotoğrafı kalıcı olarak silinecek. Emin misin?">
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= e($eser['id']) ?>">
                <button type="submit" class="link-button">Sil</button>
              </form>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php if ($defterAcik): ?>
<section class="mg-guest">
  <p class="eyebrow mono">Ziyaretçi defteri</p>
  <?php if (!$sonMesajlar): ?>
    <p class="mg-muted">Henüz mesaj yok.</p>
  <?php else: foreach ($sonMesajlar as $m): ?>
    <p class="mg-entry">“<?= e(excerpt($m['message'], 140)) ?>” <span class="mono"><?= e($m['name']) ?></span></p>
  <?php endforeach; ?>
    <a class="text-link" href="museum.php?id=<?= e($mid) ?>#defter">Tüm mesajlar</a>
  <?php endif; ?>
</section>
<?php endif; ?>

<section class="mg-danger">
  <form action="delete-museum.php" method="post" data-confirm="Bu müze, içindeki tüm eserler, fotoğraflar ve ziyaretçi mesajlarıyla birlikte kalıcı olarak silinecek. Emin misin?">
    <?= csrfField() ?>
    <input type="hidden" name="id" value="<?= e($muze['id']) ?>">
    <button type="submit" class="link-button">Bu müzeyi sil</button>
  </form>
</section>

<?php include 'includes/footer.php'; ?>
