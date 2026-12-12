<?php
/**
 * login_.php: Giriş yapma.
 */
require_once 'includes/functions_.php';

redirectIfLoggedIn();

$hata = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrf()) {
        $hata = 'Oturum süresi doldu. Sayfayı yenileyip tekrar dene.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $sifre = $_POST['password'] ?? '';

        $kullanici = findUserByEmail($email);

        // password_verify: yazılan şifre, kayıtlı hash ile uyuşuyor mu?
        // Hata mesajı bilerek tek ve genel: "e-posta yok" ya da "şifre yanlış"
        // ayrımını söylersek, saldırgan hangi e-postaların kayıtlı olduğunu öğrenir.
        if ($kullanici && password_verify($sifre, $kullanici['password_hash'])) {
            loginUser($kullanici);
            redirect(profileUrl($kullanici));
        }
        $hata = 'E-posta veya şifre hatalı.';
    }
}

$pageTitle = 'Giriş yap | Unutulan Şeyler Müzesi';
include 'includes/header.php';
?>

<section class="auth">
  <div class="auth-intro">
    <h1>Müzene dön</h1>
    <p>Eserlerin olduğu gibi duruyor. Giriş yap ve kaldığın yerden devam et.</p>
  </div>

  <form class="form" method="post" action="login_.php" novalidate>
    <?= csrfField() ?>

    <?php if ($hata !== ''): ?>
      <p class="alert" role="alert"><?= e($hata) ?></p>
    <?php endif; ?>

    <div class="field">
      <label for="email">E-posta</label>
      <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
    </div>

    <div class="field">
      <label for="password">Şifre</label>
      <input type="password" id="password" name="password" autocomplete="current-password" required>
    </div>

    <button type="submit" class="btn btn--solid">Giriş yap</button>
    <p class="form-note">Hesabın yok mu? <a href="register_.php">Müzeni kur</a></p>
  </form>
</section>

<?php include 'includes/footer.php'; ?>
