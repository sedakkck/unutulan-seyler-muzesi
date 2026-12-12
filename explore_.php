<?php
/**
 * explore_.php: Herkese açık müzeleri keşfetme.
 *
 * Adres çubuğundan gelen değerleri ($_GET) GÜVENMEDEN kullanırız:
 *   ?q=arama       müze adında/açıklamasında arar (Türkçe harf farkını yok sayar)
 *   ?category=...  kategoriye göre süzer (beyaz liste ile doğrulanır)
 *   ?sort=...      sıralama (beyaz liste ile doğrulanır)
 *   ?random=1      rastgele bir herkese açık müzeye gider
 *
 * Kart / liste görünümü sunucuda değil, tarayıcıda (JS + localStorage) seçilir.
 */
require_once 'includes/functions_.php';

// 1) Yalnızca herkese açık müzeler. Gizli olanlar bu noktadan sonra hiç görünmez.
$acikMuzeler = getPublicMuseums();

// 2) Rastgele müze
if (isset($_GET['random'])) {
    if (count($acikMuzeler) > 0) {
        $secilen = $acikMuzeler[random_int(0, count($acikMuzeler) - 1)];
        redirect('museum.php?id=' . urlencode($secilen['id']));
    }
    setFlash('Henüz herkese açık müze yok.', 'info');
    redirect('explore_.php');
}

// 3) Arama, filtre ve sıralama değerlerini güvenli al
$q = isset($_GET['q']) && is_string($_GET['q']) ? mb_substr(trim($_GET['q']), 0, 100) : '';

$kategori = isset($_GET['category']) && is_string($_GET['category']) ? $_GET['category'] : '';
if (!isset(ARTIFACT_CATEGORIES[$kategori])) {
    $kategori = '';   // listede yoksa filtre yok say
}

$siralamalar = ['new' => 'En yeni', 'most' => 'En çok eser', 'az' => 'Ada göre (A-Z)'];
$sirala = isset($_GET['sort']) && is_string($_GET['sort']) ? $_GET['sort'] : 'new';
if (!isset($siralamalar[$sirala])) {
    $sirala = 'new';
}

// 4) Eserleri bir kez okuyup müzeye göre grupla (sayı ve kategori bilgisi için)
$eserSayilari = [];
$muzeKategorileri = [];
foreach (readJson('artifacts.json') as $eser) {
    $mid = $eser['museum_id'];
    $eserSayilari[$mid] = ($eserSayilari[$mid] ?? 0) + 1;
    $muzeKategorileri[$mid][$eser['category']] = true;
}
$sahipAdlari = getOwnerNames();

// 5) Arama + kategori filtresi
$sonuclar = [];
foreach ($acikMuzeler as $muze) {
    if ($q !== '' && strpos(searchNormalize($muze['name'] . ' ' . $muze['description']), searchNormalize($q)) === false) {
        continue;
    }
    if ($kategori !== '' && empty($muzeKategorileri[$muze['id']][$kategori])) {
        continue;
    }
    $sonuclar[] = $muze;
}

// 6) Sıralama
usort($sonuclar, function ($a, $b) use ($sirala, $eserSayilari) {
    if ($sirala === 'most') {
        $fark = ($eserSayilari[$b['id']] ?? 0) <=> ($eserSayilari[$a['id']] ?? 0);
        if ($fark !== 0) {
            return $fark;
        }
    } elseif ($sirala === 'az') {
        return strcmp(searchNormalize($a['name']), searchNormalize($b['name']));
    }
    return strcmp($b['created_at'], $a['created_at']);   // varsayılan: en yeni üstte
});

$filtreVar = ($q !== '' || $kategori !== '');

$pageTitle = 'Keşfet | Unutulan Şeyler Müzesi';
include 'includes/header.php';
?>

<section class="explore">
  <h1>Keşfet</h1>
  <p class="explore-lead">Başkalarının sakladığı şeylere bak. Her müzenin kendi hikâyesi, kendi sergisi var.</p>

  <form class="filters" method="get" action="explore_.php">
    <div class="field">
      <label for="q">Müze adı veya açıklama</label>
      <input type="search" id="q" name="q" value="<?= e($q) ?>" maxlength="100">
    </div>
    <div class="field">
      <label for="category">Kategori</label>
      <select id="category" name="category">
        <option value="">Tümü</option>
        <?php foreach (ARTIFACT_CATEGORIES as $anahtar => $ad): ?>
          <option value="<?= e($anahtar) ?>" <?= $kategori === $anahtar ? 'selected' : '' ?>><?= e($ad) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="sort">Sıralama</label>
      <select id="sort" name="sort">
        <?php foreach ($siralamalar as $anahtar => $ad): ?>
          <option value="<?= e($anahtar) ?>" <?= $sirala === $anahtar ? 'selected' : '' ?>><?= e($ad) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-actions">
      <button type="submit" class="btn btn--solid">Ara</button>
      <a href="explore_.php?random=1" class="text-link">Rastgele bir müze</a>
    </div>
  </form>

  <?php if (count($sonuclar) === 0): ?>
    <div class="empty">
      <?php if ($filtreVar): ?>
        <p>Uygun kayıt bulunamadı. Aramayı ya da filtreyi değiştirip tekrar dene.</p>
        <a href="explore_.php" class="btn btn--line">Filtreleri temizle</a>
      <?php else: ?>
        <p>Henüz herkese açık müze yok. İlk açan sen ol.</p>
        <a href="register_.php" class="btn btn--solid">Müzeni kur</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="result-bar">
      <p class="result-note mono">
        <?= $filtreVar ? count($sonuclar) . ' müze bulundu' : count($sonuclar) . ' açık müze' ?>
      </p>
      <!-- Görünüm tercihi: main_.js seçimi localStorage'a kaydeder (hassas olmayan bir ayar) -->
      <div class="view-toggle" role="group" aria-label="Görünüm">
        <button type="button" data-view="grid" aria-pressed="true">Kartlar</button>
        <button type="button" data-view="list" aria-pressed="false">Liste</button>
      </div>
    </div>
    <div class="explore-grid" id="exploreGrid">
      <?php foreach ($sonuclar as $muze): ?>
        <?php include 'includes/museum-card.php'; ?>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php include 'includes/footer.php'; ?>
