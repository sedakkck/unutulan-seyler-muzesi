<?php
/**
 * edit-artifact_.php?id=...: Mevcut bir eseri düzenleme.
 *
 * Eser kimliği adres çubuğundan gelir (?id=...), yani kullanıcı onu değiştirebilir.
 * Bu yüzden eseri findArtifactForUser() ile arıyoruz: eser kullanıcıya ait değilse
 * "yok" gibi davranır ve 404 gösteririz.
 */
require_once 'includes/functions_.php';

$kullanici = requireLogin();

$eser = findArtifactForUser($_GET['id'] ?? '', $kullanici);
if ($eser === null) {
    abort404('Bu eser bulunamadı.');
}

$hatalar = [];
$degerler = [
    'title'        => $eser['title'],
    'story'        => $eser['story'],
    'why_valuable' => $eser['why_valuable'],
    'date'         => $eser['date'],
    'category'     => $eser['category'],
];

if (postTooLarge()) {
    $hatalar['genel'] = 'Gönderilen dosya, PHP\'nin izin verdiği boyutu aşıyor (post_max_size = ' . ini_get('post_max_size') . '). Daha küçük bir fotoğraf seç ya da php.ini içinde bu değeri artır.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrf()) {
        $hatalar['genel'] = 'Oturum süresi doldu. Sayfayı yenileyip tekrar dene.';
    } else {
        [$degerler, $hatalar] = validateArtifactInput($_POST);

        if (empty($hatalar)) {
            $yukleme = uploadImage('image');   // fotoğraf seçilmediyse mevcut kalır
            if ($yukleme['hata'] !== '') {
                $hatalar['image'] = $yukleme['hata'];
            } else {
                if (updateArtifact($eser['id'], $kullanici, $degerler, $yukleme['yol'])) {
                    if ($yukleme['yol'] !== null) {
                        deleteUploadedFile($eser['image']); // eski fotoğrafı sil
                    }
                    setFlash('Eser güncellendi.');
                    redirect('dashboard.php?id=' . urlencode($eser['museum_id']));
                }
                deleteUploadedFile($yukleme['yol']);
                $hatalar['genel'] = 'Eser kaydedilemedi. data/ klasörünün yazılabilir olduğundan emin ol.';
            }
        }
    }
}

$formAction = 'edit-artifact_.php?id=' . urlencode($eser['id']);
$submitLabel = 'Değişiklikleri kaydet';
$mevcutResim = $eser['image'];

$pageTitle = 'Eseri düzenle | Unutulan Şeyler Müzesi';
include 'includes/header.php';
?>

<section class="editor">
  <div class="editor-head">
    <h1>Eseri düzenle</h1>
    <a href="dashboard.php?id=<?= e(urlencode($eser['museum_id'])) ?>" class="text-link">Müze paneline dön</a>
  </div>
  <p class="editor-note"><?= e(artifactNumberLabel($eser['number'])) ?></p>

  <?php include 'includes/artifact-form_.php'; ?>
</section>

<?php include 'includes/footer.php'; ?>
