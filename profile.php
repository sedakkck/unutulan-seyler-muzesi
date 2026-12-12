<?php
/**
 * profile.php?u=kullaniciadi: Kullanıcı profili (substack gibi: üstte kişi, altında müzeleri).
 *
 * Herkes profili görebilir ama ziyaretçi yalnızca HERKESE AÇIK müzeleri görür.
 * Profil sahibi kendi sayfasında gizli müzelerini ve yönetim düğmelerini de görür.
 * "u" verilmezse giriş yapmış kullanıcının kendi profili açılır.
 */
require_once 'includes/functions_.php';

$izleyen = currentUser();
$adi = trim($_GET['u'] ?? '');
if ($adi === '') {
    if ($izleyen === null) {
        redirect('login_.php');
    }
    redirect(profileUrl($izleyen));
}
$profil = findUserByUsername($adi);
if ($profil === null) {
    abort404('Bu profil bulunamadı.');
}

$benim = $izleyen !== null && $izleyen['id'] === $profil['id'];
$tumMuzeler = getMuseumsByUser($profil['id']);
$muzeler = [];
foreach ($tumMuzeler as $m) {
    if ($benim || !empty($m['is_public'])) {
        $muzeler[] = $m;
    }
}
$eserSayilari = getArtifactCounts();
$toplamEser = 0;
foreach ($muzeler as $m) {
    $toplamEser += $eserSayilari[$m['id']] ?? 0;
}
$baslangic = date('Y', strtotime($profil['created_at'] ?? 'now'));
$bio = trim($profil['bio'] ?? '');
$avatar = $profil['avatar'] ?? '';

$bodyClass = 'dark-body';
$pageTitle = $profil['username'] . ' | Unutulan Şeyler Müzesi';
include 'includes/header.php';
?>

<section class="pf-hero">
  <img class="pf-deco pf-deco--1" src="assets/objects/flower.png" alt="" aria-hidden="true">
  <img class="pf-deco pf-deco--2" src="assets/objects/stars.png" alt="" aria-hidden="true">
  <img class="pf-deco pf-deco--3" src="assets/objects/binder-clip.png" alt="" aria-hidden="true">

  <div class="pf-avatar">
    <?php if ($avatar !== ''): ?>
      <img src="<?= e($avatar) ?>" alt="<?= e($profil['username']) ?> profil fotoğrafı">
    <?php else: ?>
      <span aria-hidden="true"><?= e(mb_strtoupper(mb_substr($profil['username'], 0, 1))) ?></span>
    <?php endif; ?>
  </div>

  <div class="pf-id">
    <p class="pf-eyebrow mono"><?= $benim ? 'Profilim' : 'Profil' ?></p>
    <h1><?= e($profil['username']) ?></h1>
    <?php if ($bio !== ''): ?>
      <p class="pf-bio"><?= nl2br(e($bio)) ?></p>
    <?php elseif ($benim): ?>
      <p class="pf-bio pf-bio--empty">Kendini birkaç cümleyle tanıt. Ziyaretçiler müzelerine girmeden önce bunu okur.</p>
    <?php endif; ?>
    <p class="pf-stats mono">
      <span><?= count($muzeler) ?> müze</span>
      <span><?= (int)$toplamEser ?> eser</span>
      <span><?= e($baslangic) ?>'den beri</span>
    </p>
    <?php if ($benim): ?>
      <div class="pf-actions">
        <a href="new-museum.php" class="btn btn--cream">Yeni müze kur</a>
        <a href="edit-profile.php" class="btn btn--ghost">Profili düzenle</a>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="pf-museums">
  <p class="eyebrow mono">Müzeler</p>

  <?php if (!$muzeler): ?>
    <div class="pf-empty">
      <?php if ($benim): ?>
        <h2>Henüz bir müzen yok.</h2>
        <p>İlk müzeni kur, eserlerini ekle ve istediğin zaman herkese aç.</p>
        <a href="new-museum.php" class="btn btn--cream">İlk müzeni kur</a>
      <?php else: ?>
        <h2>Henüz herkese açık müze yok.</h2>
        <p><?= e($profil['username']) ?> müzelerini henüz paylaşmadı.</p>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="pf-grid">
      <?php foreach ($muzeler as $m): ?>
        <?php $resim = museumShowcaseImage($m); $adet = $eserSayilari[$m['id']] ?? 0; $acik = !empty($m['is_public']); ?>
        <article class="pf-card">
          <a class="pf-cover theme-<?= e(museumTheme($m)) ?>" href="museum.php?id=<?= e(urlencode($m['id'])) ?>">
            <?php if ($resim !== ''): ?><img src="<?= e($resim) ?>" alt="" loading="lazy"><?php endif; ?>
            <?php if ($benim): ?><span class="pf-badge mono"><?= $acik ? 'Herkese açık' : 'Gizli' ?></span><?php endif; ?>
          </a>
          <div class="pf-info">
            <h3><a href="museum.php?id=<?= e(urlencode($m['id'])) ?>"><?= e($m['name']) ?></a></h3>
            <?php $ac = excerpt($m['description'] ?? '', 140); if ($ac !== ''): ?><p><?= e($ac) ?></p><?php endif; ?>
            <p class="mono pf-meta"><?= (int)$adet ?> eser · <?= e(MUSEUM_THEMES[museumTheme($m)]['label']) ?></p>
            <?php if ($benim): ?>
              <div class="pf-card-actions">
                <a href="dashboard.php?id=<?= e(urlencode($m['id'])) ?>">Yönet</a>
                <a href="add-artifact_.php?museum=<?= e(urlencode($m['id'])) ?>">Eser ekle</a>
                <a href="edit-museum.php?id=<?= e(urlencode($m['id'])) ?>">Düzenle</a>
              </div>
            <?php else: ?>
              <a class="pf-enter" href="museum.php?id=<?= e(urlencode($m['id'])) ?>">Müzeye gir</a>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php include 'includes/footer.php'; ?>
