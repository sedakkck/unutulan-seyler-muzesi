<?php
/**
 * index.php: Ana sayfa.
 *
 * Bu sayfa artık gerçek verilerle çalışır: herkese açık müzeler JSON'dan okunur.
 * Henüz hiç açık müze yoksa örnek salonlar gösterilir.
 */
require_once 'includes/functions_.php';

// En yeni 3 herkese açık müze
$acikMuzeler = getPublicMuseums();
usort($acikMuzeler, function ($a, $b) {
    return strcmp($b['created_at'], $a['created_at']);
});
$vitrinMuzeleri = array_slice($acikMuzeler, 0, 3);

$sahipAdlari  = getOwnerNames();
$eserSayilari = getArtifactCounts();
$istatistik   = getSiteStats();

// Karşılama alanındaki polaroidler: gerçek eser fotoğrafları varsa onlar, yoksa renkli yer tutucular
$heroResimleri = getPublicArtifactImages(3);
function heroPhotoStyle($resimler, $sira)
{
    return isset($resimler[$sira]) ? ' style="background-image:url(\'' . e($resimler[$sira]) . '\')"' : '';
}

// Henüz açık müze yoksa gösterilecek örnekler
$ornekMuzeler = [
    ['ad' => 'Babaannemin Dikiş Kutusu', 'yil' => '1968', 'ton' => 'a', 'aciklama' => 'Düğmeler, makaralar ve bir mektup.'],
    ['ad' => 'Kayıp Biletler', 'yil' => '1994', 'ton' => 'b', 'aciklama' => 'Gidilen her konserden geriye kalanlar.'],
    ['ad' => 'İzmir, 1987 Yazı', 'yil' => '1987', 'ton' => 'c', 'aciklama' => 'Annemin ilk fotoğraf makinesiyle çektikleri.'],
];

// Kolaj nesneleri (assets/objects/ içindeki PNG'ler): [dosya, soldan %, üstten %, genişlik (vw), dönüş (derece), gecikme (sn), mobilde gizle?]
// Düzen, başlığın etrafına sıkıca dizilmiş bir kolaj gibi: nesneler birbirinin üstüne biner, başlık hepsinin üstünde durur.
$kolajNesneleri = [
    ['sticky',       33,  5, 13,  -5, .05],
    ['binder-clip',  37,  2,  4,   6, .10],
    ['envelope',     53,  3, 16,   8, .15],
    ['flower',       80, 17, 14,   6, .20, true],
    ['camera',        9, 28, 20,  -4, .25],
    ['blink',        66, 40, 19,   5, .30, true],
    ['crossword',    81, 58, 13,   6, .35, true],
    ['cat-heart',     3, 11,  9, -10, .40, true],
    ['receipt',       2, 52, 10,  -7, .45, true],
    ['train-ticket',  8, 68, 16,  -6, .50],
    ['bus-ticket',   22, 73, 11,   5, .55, true],
    ['stars',        13,  3,  8,   0, .60, true],
    ['megaphone',    72, 70, 10, -10, .65, true],
];
// Hero'da artık polaroid yok; PHP kodu bozulmasın diye boş liste bırakıldı.
$kolajPolaroidler = [];

$bodyClass = 'home-body';
$pageTitle = 'Unutulan Şeyler Müzesi';
include 'includes/header.php';
?>

<!-- KARŞILAMA ALANI: koyu zemin üzerine saçılmış "kolaj" nesneleri.
     Nesneler assets/objects/ içindeki PNG nesneleri. Konum, boyut ve açı CSS değişkeni olarak gelir. -->
<section class="collage" id="collage" aria-label="Karşılama">
  <?php foreach ($kolajNesneleri as $n): ?>
    <img class="obj<?= !empty($n[6]) ? ' obj--lite' : '' ?>" src="assets/objects/<?= e($n[0]) ?>.png" alt="" draggable="false"
         style="--x:<?= (float)$n[1] ?>%;--y:<?= (float)$n[2] ?>%;--w:<?= (float)$n[3] ?>vw;--r:<?= (float)$n[4] ?>deg;--d:<?= (float)$n[5] ?>s">
  <?php endforeach; ?>

  <?php foreach ($kolajPolaroidler as $i => $pl): ?>
    <figure class="obj obj--polaroid<?= $i === 2 ? ' obj--lite' : '' ?>" style="--x:<?= (float)$pl[0] ?>%;--y:<?= (float)$pl[1] ?>%;--w:<?= (float)$pl[2] ?>vw;--r:<?= (float)$pl[3] ?>deg;--d:<?= (float)$pl[4] ?>s">
      <div class="photo photo--<?= ['a','b','c'][$i] ?>"<?= heroPhotoStyle($heroResimleri, $i) ?>></div>
      <figcaption class="mono">Eser no. 00<?= $i + 1 ?></figcaption>
    </figure>
  <?php endforeach; ?>

  <h1 class="collage-title">
    <span>Unutulan</span>
    <span class="indent">şeyler müzesi</span>
  </h1>

  <div class="collage-bottom">
    <p class="lead">Bir fotoğrafın, bir nesnenin ya da bir anının hikâyesini kendi dijital müzende sergile.</p>
    <div class="actions">
      <?php if ($menuKullanici): ?>
        <a href="<?= e(profileUrl($menuKullanici)) ?>" class="btn btn--cream">Profilime git</a>
      <?php else: ?>
        <a href="register_.php" class="btn btn--cream">Müzeni kur</a>
      <?php endif; ?>
      <a href="explore_.php" class="btn btn--ghost">Müzeleri keşfet</a>
    </div>
    <p class="collage-hint mono">Nesneleri sürükleyip yerini değiştirebilirsin</p>
  </div>
</section>

<!-- NASIL ÇALIŞIR: gerçek bir sıra olduğu için numaralı. Her adımın üstünde scrapbook çizimi var. -->
<section class="how reveal">
  <h2>Bir müze üç adımda kurulur</h2>
  <ol class="steps">
    <li><img class="step-icon" src="assets/icons/step-name.png" alt=""><span class="mono">I.</span><h3>Müzeni adlandır</h3><p>Ona bir isim ve kısa bir giriş yazısı ver.</p></li>
    <li><img class="step-icon" src="assets/icons/step-photo.png" alt=""><span class="mono">II.</span><h3>Eserlerini ekle</h3><p>Fotoğrafını yükle, tarihini ve hikâyesini yaz.</p></li>
    <li><img class="step-icon" src="assets/icons/step-layout.png" alt=""><span class="mono">III.</span><h3>Şablonunu seç</h3><p>Bir tema ve yerleşim seç; istersen herkese aç.</p></li>
  </ol>
</section>

<!-- ESER TÜRLERİ: hangi türden şeyler sergilenir (mantar panonun yerine) -->
<?php
$eserTurleri = [
    ['camera',   'Fotoğraf', 'Bir fotoğrafın arkasında hep bir gün vardır. Tarihini, yerini ve kimin çektiğini yaz.'],
    ['train-ticket', 'Bilet',    'Konser, vapur ya da sinema. Küçücük bir kâğıt, koca bir akşamı geri getirir.'],
    ['envelope', 'Mektup',   'Bir el yazısı, bir satır, bir not. Okunsun diye sergile.'],
    ['binder-clip', 'Eşya',     'Bir anahtar, bir radyo, bir düğme. Eşyanın hikâyesi kendisinden değerlidir.'],
    ['flower',   'Anı',      'Nesnesi olmayan anılar da müzeye girer: bir koku, bir yaz, bir cümle.'],
];
?>
<section class="kinds reveal">
  <div class="kinds-head">
    <p class="eyebrow mono">Eser türleri</p>
    <h2>Küçük şeyler,<br>büyük <em>hikâyeler</em></h2>
    <p>Her eserin yanında bir de “neden değerli” notu durur. Sergilenen şey nesne değil, onunla bağlı hikâyedir.</p>
  </div>
  <ol class="kinds-list">
    <?php foreach ($eserTurleri as $i => $tur): ?>
      <li class="kind">
        <span class="mono kind-no">Eser türü 0<?= $i + 1 ?></span>
        <h3><?= e($tur[1]) ?></h3>
        <p><?= e($tur[2]) ?></p>
        <img src="assets/objects/<?= e($tur[0]) ?>.png" alt="" loading="lazy">
      </li>
    <?php endforeach; ?>
  </ol>
</section>

<!-- BİR MÜZEDE NELER VAR -->
<section class="features reveal">
  <h2>Bir müzede neler var</h2>
  <dl class="feature-list">
    <div>
      <dt>Sergi</dt>
      <dd>Eserlerin seçtiğin yerleşimle duvara asılır. Birine tıklayınca hikâyesi ve neden değerli olduğu açılır.</dd>
    </div>
    <div>
      <dt>Zaman çizelgesi</dt>
      <dd>Aynı eserleri tarih sırasıyla, yıl yıl gez. Bir ailenin ya da bir yazın hikâyesi sıraya girer.</dd>
    </div>
    <div>
      <dt>Giriş kartı</dt>
      <dd>Her müzenin kendi bileti var. Yazdır, PDF olarak kaydet ya da bağlantısını arkadaşına gönder.</dd>
    </div>
    <div>
      <dt>Ziyaretçi defteri</dt>
      <dd>İstersen ziyaretçilerin birkaç satır bırakabilsin. Defteri açmak ya da kapatmak senin elinde.</dd>
    </div>
  </dl>
</section>

<!-- AÇIK SALONLAR: gerçek veri, yoksa örnek -->
<section class="museums reveal">
  <div class="section-head">
    <h2><?= count($vitrinMuzeleri) > 0 ? 'Şu an açık olan salonlar' : 'Örnek salonlar' ?></h2>
    <a href="explore_.php" class="text-link">Tümünü gör</a>
  </div>

  <?php if (count($vitrinMuzeleri) > 0): ?>
    <p class="stats-line">
      Şu an <?= (int)$istatistik['museums'] ?> açık müzede <?= (int)$istatistik['artifacts'] ?> eser sergileniyor.
    </p>
    <div class="explore-grid">
      <?php foreach ($vitrinMuzeleri as $muze): ?>
        <?php include 'includes/museum-card.php'; ?>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <p class="stats-line">Henüz herkese açık müze yok. Aşağıdakiler birer örnek; ilk gerçek salonu sen aç.</p>
    <div class="museum-grid">
      <?php foreach ($ornekMuzeler as $ornek): ?>
        <a href="register_.php" class="museum-card">
          <div class="polaroid">
            <div class="photo photo--<?= e($ornek['ton']) ?>"></div>
            <p class="polaroid-note"><?= e($ornek['yil']) ?></p>
          </div>
          <h3><?= e($ornek['ad']) ?></h3>
          <p><?= e($ornek['aciklama']) ?></p>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<!-- KAPANIŞ ÇAĞRISI -->
<section class="cta reveal">
  <h2>Çekmecede duran o şeyin<br>bir vitrini olsun.</h2>
  <?php if ($menuKullanici): ?>
    <a href="add-artifact_.php" class="btn btn--light">Yeni eser ekle</a>
  <?php else: ?>
    <a href="register_.php" class="btn btn--light">Müzeni kur</a>
  <?php endif; ?>
</section>

<?php include 'includes/footer.php'; ?>
