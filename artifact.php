<?php
/**
 * artifact.php?id=...: Tek bir eserin ayrıntı sayfası.
 *
 * Erişim zinciri: eser -> müzesi -> canViewMuseum(). Gizli müzenin eseri
 * başkasına, olmayan eserle aynı 404 ile gösterilir.
 */
require_once 'includes/functions_.php';

$id = $_GET['id'] ?? '';
$eser = is_string($id) ? findArtifactById($id) : null;
$muze = $eser ? findMuseumById($eser['museum_id']) : null;
$izleyen = currentUser();

if ($eser === null || $muze === null || !canViewMuseum($muze, $izleyen)) {
    abort404('Bu eser bulunamadı ya da herkese açık değil.');
}

$sahip = findUserById($muze['user_id']);
$benimMuzem = $izleyen !== null && $izleyen['id'] === $muze['user_id'];

// Önceki / sonraki eser (müzedeki sıraya göre)
$hepsi = getMuseumArtifacts($muze['id']);
$sira = 0;
foreach ($hepsi as $i => $x) { if ($x['id'] === $eser['id']) { $sira = $i; break; } }
$onceki  = $hepsi[$sira - 1] ?? null;
$sonraki = $hepsi[$sira + 1] ?? null;

$bodyClass = 'museum-body ' . museumClasses($muze);
$pageTitle = $eser['title'] . ' | ' . $muze['name'];
include 'includes/header.php';
?>

<article class="detail">
  <p class="detail-back"><a class="text-link" href="museum.php?id=<?= e(urlencode($muze['id'])) ?>">&larr; <?= e($muze['name']) ?></a></p>

  <div class="detail-grid">
    <figure class="detail-photo">
      <a href="<?= e($eser['image']) ?>" target="_blank" rel="noopener" title="Fotoğrafı tam boyutta aç">
        <img src="<?= e($eser['image']) ?>" alt="<?= e($eser['title']) ?>">
      </a>
    </figure>

    <div class="detail-text">
      <p class="mono"><?= e(artifactNumberLabel($eser['number'])) ?></p>
      <h1><?= e($eser['title']) ?></h1>

      <dl class="detail-meta">
        <div><dt>Kategori</dt><dd><?= e(ARTIFACT_CATEGORIES[$eser['category']] ?? 'Diğer') ?></dd></div>
        <div><dt>Tarih</dt><dd><?= $eser['date'] ? e(formatDate($eser['date'])) : 'Tarihi bilinmiyor' ?></dd></div>
        <div><dt>Müze</dt><dd><?= e($muze['name']) ?></dd></div>
        <div><dt>Sahibi</dt><dd><?= e($sahip['username'] ?? 'Bilinmeyen') ?></dd></div>
      </dl>

      <?php if ($eser['story'] !== ''): ?>
        <h2>Hikâyesi</h2>
        <p class="detail-story"><?= nl2br(e($eser['story'])) ?></p>
      <?php endif; ?>
      <?php if ($eser['why_valuable'] !== ''): ?>
        <h2>Bu eser benim için neden değerli?</h2>
        <p class="detail-story"><?= nl2br(e($eser['why_valuable'])) ?></p>
      <?php endif; ?>

      <?php if ($benimMuzem): ?>
        <div class="detail-owner">
          <a href="edit-artifact_.php?id=<?= e(urlencode($eser['id'])) ?>" class="btn btn--line">Düzenle</a>
          <form action="delete-artifact_.php" method="post" data-confirm="Bu eser ve fotoğrafı kalıcı olarak silinecek. Emin misin?">
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= e($eser['id']) ?>">
            <button type="submit" class="link-button">Sil</button>
          </form>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <nav class="detail-nav" aria-label="Eserler arasında gezin">
    <?php if ($onceki): ?>
      <a href="artifact.php?id=<?= e(urlencode($onceki['id'])) ?>">&larr; <?= e($onceki['title']) ?></a>
    <?php else: ?><span></span><?php endif; ?>
    <?php if ($sonraki): ?>
      <a href="artifact.php?id=<?= e(urlencode($sonraki['id'])) ?>"><?= e($sonraki['title']) ?> &rarr;</a>
    <?php endif; ?>
  </nav>
</article>

<?php include 'includes/footer.php'; ?>
