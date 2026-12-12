<?php
/**
 * ticket.php?id=...: Müzenin dijital giriş kartı.
 *
 * Müze adı ve sahibiyle özel, yazdırılabilir bir bilet. Müze sayfasıyla AYNI erişim
 * kuralına bağlıdır: gizli bir müzenin kartı da yalnızca sahibine görünür.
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
$eserler = getMuseumArtifacts($muze['id']);
$herkeseAcik = !empty($muze['is_public']);

// Kartın görseli: önce kapak fotoğrafı, yoksa ilk eser, o da yoksa temanın rengi
$kartResmi = $muze['cover_image'] !== '' ? $muze['cover_image'] : ($eserler[0]['image'] ?? '');

$ziyaretci = $izleyen ? $izleyen['username'] : 'Misafir';
$muzeUrl = 'museum.php?id=' . urlencode($muze['id']);

$bodyClass = 'museum-body ticket-body theme-' . museumTheme($muze);
$pageTitle = 'Giriş kartı: ' . $muze['name'] . ' | Unutulan Şeyler Müzesi';
include 'includes/header.php';
?>

<section class="ticket-page">
  <h1 class="ticket-heading">Giriş kartın hazır</h1>

  <article class="ticket" aria-label="<?= e($muze['name']) ?> giriş kartı">
    <div class="ticket-image"<?= $kartResmi !== '' ? ' style="background-image:url(\'' . e($kartResmi) . '\')"' : '' ?>></div>

    <div class="ticket-main">
      <p class="ticket-kind mono">Müze giriş kartı</p>
      <h2 class="ticket-title"><?= e($muze['name']) ?></h2>
      <?php if ($muze['welcome_message'] !== ''): ?>
        <p class="ticket-welcome"><?= e(excerpt($muze['welcome_message'], 110)) ?></p>
      <?php endif; ?>
      <dl class="ticket-details">
        <div><dt>Müze sahibi</dt><dd><?= e($sahipAdi) ?></dd></div>
        <div><dt>Ziyaretçi</dt><dd><?= e($ziyaretci) ?></dd></div>
        <div><dt>Giriş tarihi</dt><dd><?= e(date('d.m.Y')) ?></dd></div>
        <div><dt>Sergilenen eser</dt><dd><?= count($eserler) ?></dd></div>
      </dl>
    </div>

    <!-- Biletin koparılan kısmı -->
    <div class="ticket-stub">
      <?= renderBarcode($muze['id']) ?>
      <p class="mono">Kart no. <?= e(ticketCode($muze)) ?></p>
      <p class="mono ticket-url"><?= e($muzeUrl) ?></p>
    </div>
  </article>

  <div class="ticket-actions">
    <button type="button" class="btn btn--solid" data-print>Yazdır ya da PDF kaydet</button>
    <a href="<?= e($muzeUrl) ?>" class="btn btn--line">Müzeye gir</a>
    <?php if ($herkeseAcik): ?>
      <button type="button" class="btn btn--line" data-copy-url="<?= e($muzeUrl) ?>">Bağlantıyı kopyala</button>
    <?php endif; ?>
  </div>

  <?php if (!$herkeseAcik): ?>
    <p class="ticket-note">Bu müze gizli, bu yüzden kartı yalnızca sen görebilirsin. Başkalarıyla paylaşmak için müzeyi herkese aç.</p>
  <?php endif; ?>
</section>

<?php include 'includes/footer.php'; ?>
