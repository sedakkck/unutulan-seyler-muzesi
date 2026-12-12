<?php
// Her sayfanın üst kısmı. Sayfa, include etmeden önce $pageTitle tanımlayabilir.
// functions_.php burada da çağrılıyor: oturum başlasın ve menü giriş durumunu bilsin.
// require_once = zaten çağrıldıysa ikinci kez çağırma.
require_once __DIR__ . '/functions_.php';

$pageTitle = $pageTitle ?? 'Unutulan Şeyler Müzesi';
$menuKullanici = currentUser(); // giriş yoksa null
$menuGercek = realUser();       // yönetici başka müzeyi yönetirken bile gerçek oturum sahibi
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?></title>
  <script>document.documentElement.classList.add('js');</script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,300..700;1,9..144,300..600&family=Manrope:wght@400;500;600&family=Space+Mono&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<?php if ($menuKullanici && isset($menuKullanici['_admin_username'])): ?>
  <!-- Yönetici modu: kullanıcının yerine geçilmiş olduğu her sayfada görünür -->
  <div class="admin-bar">
    <span><strong>Yönetici modu:</strong> <?= e($menuKullanici['username']) ?> kullanıcısının müzesini düzenliyorsun.</span>
    <form action="admin.php" method="post">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="exit">
      <button type="submit">Yönetim listesine dön</button>
    </form>
  </div>
<?php endif; ?>
<header class="site-header">
  <button class="nav-toggle" id="navToggle" aria-label="Menüyü aç" aria-expanded="false">+</button>
  <a href="index.php" class="logo">Unutulan Şeyler Müzesi</a>
  <nav class="nav" id="nav">
    <a href="explore_.php">Keşfet</a>
    <?php if ($menuKullanici): ?>
      <!-- Giriş yapılmışsa -->
      <a href="<?= e(profileUrl($menuKullanici)) ?>">Profilim</a>
      <?php if (isAdminUser($menuGercek)): ?><a href="admin.php">Yönetim</a><?php endif; ?>
      <span class="nav-user mono"><?= e($menuKullanici['username']) ?></span>
      <form action="logout_.php" method="post" class="nav-logout">
        <?= csrfField() ?>
        <button type="submit">Çıkış yap</button>
      </form>
    <?php else: ?>
      <!-- Giriş yapılmamışsa -->
      <a href="login_.php">Giriş yap</a>
      <a href="register_.php" class="nav-cta">Müzeni kur</a>
    <?php endif; ?>
  </nav>
</header>
<main>
<?php if ($flash = getFlash()): ?>
  <!-- Bir seferlik bildirim. Tipi: ok (başarılı), error (hata), info (bilgi) -->
  <div class="flash-wrap">
    <div class="flash flash--<?= e($flash['tip']) ?>" role="<?= $flash['tip'] === 'error' ? 'alert' : 'status' ?>">
      <span><?= e($flash['mesaj']) ?></span>
      <button type="button" class="flash-close" aria-label="Bildirimi kapat">&times;</button>
    </div>
  </div>
<?php endif; ?>
