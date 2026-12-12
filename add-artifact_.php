<?php
/**
 * add-artifact_.php: Müzeye yeni eser ekleme.
 *
 * Sıra önemli: önce metin alanlarını doğrularız, hata yoksa fotoğrafı yükleriz,
 * fotoğraf da tamamsa JSON'a yazarız. Böylece hatalı bir formda diskte
 * sahipsiz fotoğraf kalmaz.
 */
require_once 'includes/functions_.php';

$kullanici = requireLogin();
// Eser, kullanıcının KENDİ müzelerinden birine eklenir: add-artifact_.php?museum=KIMLIK
$muzeKimligi = $_GET['museum'] ?? '';
if ($muzeKimligi === '') {
    $kendiMuzeleri = getMuseumsByUser($kullanici['id']);
    if (count($kendiMuzeleri) === 1) {
        $muzeKimligi = $kendiMuzeleri[0]['id'];          // tek müzesi varsa sormaya gerek yok
    } else {
        setFlash('Eseri hangi müzeye ekleyeceğini seç.', 'info');
        redirect(profileUrl($kullanici));
    }
}
$muze = findMuseumForUser($muzeKimligi, $kullanici);
if ($muze === null) {
    abort404('Bu müze bulunamadı.');
}

$hatalar = [];
$degerler = ['title' => '', 'story' => '', 'why_valuable' => '', 'date' => '', 'category' => 'photo'];

if (postTooLarge()) {
    $hatalar['genel'] = 'Gönderilen dosya, PHP\'nin izin verdiği boyutu aşıyor (post_max_size = ' . ini_get('post_max_size') . '). Daha küçük bir fotoğraf seç ya da php.ini içinde bu değeri artır.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrf()) {
        $hatalar['genel'] = 'Oturum süresi doldu. Sayfayı yenileyip tekrar dene.';
    } else {
        [$degerler, $hatalar] = validateArtifactInput($_POST);

        if (empty($hatalar)) {
            $yukleme = uploadImage('image');
            if (!$yukleme['secildi']) {
                $hatalar['image'] = 'Bir fotoğraf seç.';
            } elseif ($yukleme['hata'] !== '') {
                $hatalar['image'] = $yukleme['hata'];
            } else {
                if (createArtifact($muze['id'], $degerler, $yukleme['yol'])) {
                    setFlash('Eser müzene eklendi.');
                    redirect('dashboard.php?id=' . urlencode($muze['id']));
                }
                // JSON'a yazılamadıysa yüklenen fotoğrafı da geri sil
                deleteUploadedFile($yukleme['yol']);
                $hatalar['genel'] = 'Eser kaydedilemedi. data/ klasörünün yazılabilir olduğundan emin ol.';
            }
        }
    }
}

$formAction = 'add-artifact_.php?museum=' . urlencode($muze['id']);
$submitLabel = 'Müzeye ekle';
$mevcutResim = null;

$pageTitle = 'Eser ekle | Unutulan Şeyler Müzesi';
include 'includes/header.php';
?>

<section class="editor">
  <div class="editor-head">
    <h1>Yeni eser ekle</h1>
    <a href="dashboard.php?id=<?= e(urlencode($muze['id'])) ?>" class="text-link">Müze paneline dön</a>
  </div>
  <p class="editor-note">Bu eser <?= e(artifactNumberLabel(nextArtifactNumber($muze['id']))) ?> olarak <?= e($muze['name']) ?> müzesine eklenecek.</p>

  <?php include 'includes/artifact-form_.php'; ?>
</section>

<?php include 'includes/footer.php'; ?>
