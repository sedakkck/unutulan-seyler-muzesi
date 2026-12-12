<?php
/**
 * register_.php: Yeni hesap oluşturma.
 *
 * Önemli kural: Yönlendirme (redirect) yapan kod, HTML çıktısından ÖNCE
 * çalışmalıdır. Bu yüzden form işleme kodu header.php'den önce geliyor.
 */
require_once 'includes/functions_.php';

redirectIfLoggedIn(); // zaten girişliyse burada işi yok

$hatalar = [];   // alan adı => hata mesajı
$degerler = ['username' => '', 'email' => '']; // hata olursa formu doldurmak için

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1) CSRF bileti geçerli mi?
    if (!verifyCsrf()) {
        $hatalar['genel'] = 'Oturum süresi doldu. Sayfayı yenileyip tekrar dene.';
    } else {
        // 2) Verileri al. trim() baştaki/sondaki boşlukları temizler.
        $kullaniciAdi = trim($_POST['username'] ?? '');
        $email        = trim($_POST['email'] ?? '');
        $sifre        = $_POST['password'] ?? '';        // şifreye trim uygulamıyoruz
        $sifreTekrar  = $_POST['password_confirm'] ?? '';

        $degerler['username'] = $kullaniciAdi;
        $degerler['email']    = $email;

        // 3) Doğrulama
        if (!preg_match('/^[\p{L}\p{N}_]{3,20}$/u', $kullaniciAdi)) {
            $hatalar['username'] = 'Kullanıcı adı 3-20 karakter olmalı; yalnızca harf, rakam ve alt çizgi içerebilir.';
        } elseif (findUserByUsername($kullaniciAdi)) {
            $hatalar['username'] = 'Bu kullanıcı adı alınmış. Başka bir ad dene.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $hatalar['email'] = 'Geçerli bir e-posta adresi yaz.';
        } elseif (findUserByEmail($email)) {
            $hatalar['email'] = 'Bu e-posta ile zaten bir hesap var. Giriş yapmayı dene.';
        }

        if (strlen($sifre) < 8) {
            $hatalar['password'] = 'Şifre en az 8 karakter olmalı.';
        } elseif ($sifre !== $sifreTekrar) {
            $hatalar['password_confirm'] = 'Şifreler birbiriyle aynı değil.';
        }

        // 4) Hata yoksa kaydet
        if (empty($hatalar)) {
            $kullanicilar = readJson('users.json');

            $yeni = [
                'id'            => 'u_' . bin2hex(random_bytes(6)),
                'username'      => $kullaniciAdi,
                'email'         => strtolower($email),
                // password_hash şifreyi geri döndürülemez hâle getirir.
                'password_hash' => password_hash($sifre, PASSWORD_DEFAULT),
                'created_at'    => date('Y-m-d H:i:s'),
            ];
            $kullanicilar[] = $yeni;

            if (writeJson('users.json', $kullanicilar)) {
                // Her yeni kullanıcıya otomatik boş bir müze oluşturulur.
                createMuseumForUser($yeni);
                loginUser($yeni);
                redirect(profileUrl($yeni));
            }
            $hatalar['genel'] = 'Hesap kaydedilemedi. data/ klasörünün yazılabilir olduğundan emin ol.';
        }
    }
}

$pageTitle = 'Müzeni kur | Unutulan Şeyler Müzesi';
include 'includes/header.php';
?>

<section class="auth">
  <div class="auth-intro">
    <h1>Müzeni kur</h1>
    <p>Bir kullanıcı adı seç ve ilk eserini eklemeye başla. Kullanıcı adın, müzenin sahibi olarak başkalarına görünür.</p>
  </div>

  <form class="form" method="post" action="register_.php" novalidate>
    <?= csrfField() ?>

    <?php if (isset($hatalar['genel'])): ?>
      <p class="alert" role="alert"><?= e($hatalar['genel']) ?></p>
    <?php endif; ?>

    <div class="field">
      <label for="username">Kullanıcı adı</label>
      <input type="text" id="username" name="username" value="<?= e($degerler['username']) ?>"
             autocomplete="username" required>
      <?php if (isset($hatalar['username'])): ?><p class="field-error"><?= e($hatalar['username']) ?></p><?php endif; ?>
    </div>

    <div class="field">
      <label for="email">E-posta</label>
      <input type="email" id="email" name="email" value="<?= e($degerler['email']) ?>"
             autocomplete="email" required>
      <?php if (isset($hatalar['email'])): ?><p class="field-error"><?= e($hatalar['email']) ?></p><?php endif; ?>
    </div>

    <div class="field">
      <label for="password">Şifre</label>
      <input type="password" id="password" name="password" autocomplete="new-password" required>
      <?php if (isset($hatalar['password'])): ?><p class="field-error"><?= e($hatalar['password']) ?></p><?php endif; ?>
    </div>

    <div class="field">
      <label for="password_confirm">Şifre tekrar</label>
      <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required>
      <?php if (isset($hatalar['password_confirm'])): ?><p class="field-error"><?= e($hatalar['password_confirm']) ?></p><?php endif; ?>
    </div>

    <button type="submit" class="btn btn--solid">Hesap oluştur</button>
    <p class="form-note">Zaten hesabın var mı? <a href="login_.php">Giriş yap</a></p>
  </form>
</section>

<?php include 'includes/footer.php'; ?>
