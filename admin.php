<?php
/**
 * admin.php: Yönetici paneli. Yalnızca users.json içinde "role": "admin" olan kullanıcılar girebilir.
 *
 * Yönetici tüm müzeleri listeler ve birini "Yönet" diyerek açar. Bundan sonra Müzem, Müzeyi düzenle,
 * Eser ekle / düzenle / sil sayfaları o müzenin sahibiymiş gibi çalışır (üstte uyarı çubuğu görünür).
 * Durum değiştiren işlemler POST + CSRF ile yapılır.
 */
require_once 'includes/functions_.php';

$yonetici = requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf()) {
    $islem = $_POST['action'] ?? '';
    if ($islem === 'manage') {
        $hedef = findUserById($_POST['user_id'] ?? '');
        if ($hedef !== null) {
            $_SESSION['admin_target'] = $hedef['id'];
            // Müzesi yoksa (eski hesap) açılışta oluşur; sonra Müzem sayfasına gideriz
            setFlash($hedef['username'] . ' kullanıcısının müzesini yönetiyorsun.', 'info');
            redirect(profileUrl($hedef));
        }
    } elseif ($islem === 'exit') {
        unset($_SESSION['admin_target']);
        setFlash('Yönetici modundan çıktın.', 'info');
    }
    redirect('admin.php');
}

// Yönetici paneli gerçek kimlikle çalışsın: hedef seçiliyken de liste açılabilsin
$muzeler = readJson('museums.json');
usort($muzeler, function ($a, $b) { return strcmp($a['name'], $b['name']); });
$sahipler = [];
foreach (readJson('users.json') as $u) { $sahipler[$u['id']] = $u; }

$pageTitle = 'Yönetim | Unutulan Şeyler Müzesi';
include 'includes/header.php';
?>

<section class="panel">
  <h1>Yönetim</h1>
  <p class="panel-welcome">Tüm müzeler burada. Birini seçip içeriğini, temasını ve eserlerini sahibi gibi düzenleyebilirsin.</p>

  <div class="admin-list">
    <?php foreach ($muzeler as $m): ?>
      <?php $sahip = $sahipler[$m['user_id']] ?? null; if ($sahip === null) { continue; } ?>
      <article class="admin-row">
        <div>
          <h2><?= e($m['name']) ?></h2>
          <p class="mono">
            <?= e($sahip['username']) ?> ·
            <?= countArtifacts($m['id']) ?> eser ·
            <?= !empty($m['is_public']) ? 'herkese açık' : 'gizli' ?> ·
            <?= e(MUSEUM_THEMES[museumTheme($m)]['label']) ?>
          </p>
        </div>
        <div class="admin-actions">
          <a href="museum.php?id=<?= e(urlencode($m['id'])) ?>" class="btn btn--line">Göz at</a>
          <form action="admin.php" method="post">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="manage">
            <input type="hidden" name="user_id" value="<?= e($sahip['id']) ?>">
            <button type="submit" class="btn btn--solid">Yönet</button>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
