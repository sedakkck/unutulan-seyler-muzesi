<?php
/**
 * functions_.php: Projenin ortak yardımcı fonksiyonları.
 *
 * Her sayfa en üstte bunu çağırır:  require_once 'includes/functions_.php';
 * Böylece JSON okuma/yazma, oturum, CSRF ve giriş kontrolü gibi işleri
 * her sayfada tekrar tekrar yazmayız.
 */

// ---------------------------------------------------------------
// 1. YOLLAR
// ---------------------------------------------------------------
// __DIR__ = bu dosyanın bulunduğu klasör (includes). Bir üstü proje klasörüdür.
define('BASE_PATH', dirname(__DIR__));
define('DATA_PATH', BASE_PATH . '/data');

// ---------------------------------------------------------------
// 2. OTURUM (SESSION)
// ---------------------------------------------------------------
// Oturum zaten başlamadıysa başlat. Çerezi daha güvenli hâle getiriyoruz:
//  - httponly: JavaScript çerezi okuyamasın (XSS durumunda çalınmasın)
//  - samesite: başka sitelerden gelen isteklerde çerez gönderilmesin
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ---------------------------------------------------------------
// 3. GENEL YARDIMCILAR
// ---------------------------------------------------------------

/** Ekrana yazdırılacak her metni güvenli hâle getirir (XSS koruması). */
function e($metin)
{
    return htmlspecialchars((string)$metin, ENT_QUOTES, 'UTF-8');
}

/** Başka bir sayfaya yönlendirir ve kodu durdurur. */
function redirect($adres)
{
    header('Location: ' . $adres);
    exit;
}

// ---------------------------------------------------------------
// 4. JSON OKUMA / YAZMA
// ---------------------------------------------------------------

/**
 * data/ klasöründeki bir JSON dosyasını okuyup PHP dizisi olarak döndürür.
 * Dosya yoksa veya bozuksa boş dizi döner.
 * LOCK_SH (paylaşımlı kilit): okurken başka biri yazıyorsa yarım veri okumayalım.
 */
function readJson($dosyaAdi)
{
    $yol = DATA_PATH . '/' . $dosyaAdi;
    if (!file_exists($yol)) {
        return [];   // dosya henüz yoksa gerçekten boş sayılır
    }

    $dosya = fopen($yol, 'r');
    if (!$dosya) {
        dataError($dosyaAdi);   // dosya var ama açılamıyor: boş listeymiş gibi davranma
    }
    flock($dosya, LOCK_SH);
    $icerik = stream_get_contents($dosya);
    flock($dosya, LOCK_UN);
    fclose($dosya);

    if (trim($icerik) === '') {
        return [];
    }
    $veri = json_decode($icerik, true);
    if (!is_array($veri)) {
        // JSON bozuk. [] döndürürsek bir sonraki kayıt işlemi bütün veriyi silerdi.
        dataError($dosyaAdi);
    }
    return $veri;
}

/**
 * Veri dosyası okunamıyor ya da bozuksa çalışmayı durdurur.
 * Böylece hiçbir sayfa "boş liste" varsayıp mevcut veriyi ezemez.
 * header.php kullanılmaz: o da okuma yapıp bu işlevi tekrar çağırırdı.
 */
function dataError($dosyaAdi)
{
    error_log('Veri dosyasi okunamadi veya bozuk: ' . $dosyaAdi);
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="tr"><head><meta charset="UTF-8"><title>Veri hatası</title></head>'
        . '<body style="font-family:sans-serif;max-width:40rem;margin:4rem auto;padding:0 1rem">'
        . '<h1>Veri dosyası okunamadı</h1>'
        . '<p>' . htmlspecialchars($dosyaAdi, ENT_QUOTES, 'UTF-8') . ' dosyası bozuk ya da okunamıyor. '
        . 'Mevcut verin korunması için işlem durduruldu. data/ klasöründeki dosyayı kontrol et.</p>'
        . '</body></html>';
    exit;
}

/**
 * PHP dizisini JSON olarak data/ klasöründeki dosyaya yazar.
 * LOCK_EX (özel kilit): yazarken başka kimse dosyaya dokunamaz.
 * 'c' modu dosyayı silmeden açar; kilidi aldıktan SONRA içeriği boşaltırız.
 * JSON önce üretilir: üretilemezse dosyaya hiç dokunmayız.
 * Başarılıysa true, değilse false döner.
 */
function writeJson($dosyaAdi, $veri)
{
    $yol = DATA_PATH . '/' . $dosyaAdi;

    $json = json_encode($veri, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }

    $dosya = fopen($yol, 'c');
    if (!$dosya) {
        return false;
    }
    flock($dosya, LOCK_EX);
    ftruncate($dosya, 0);
    $basarili = fwrite($dosya, $json) !== false;
    fflush($dosya);
    flock($dosya, LOCK_UN);
    fclose($dosya);

    return $basarili;
}

// ---------------------------------------------------------------
// 5. CSRF KORUMASI
// ---------------------------------------------------------------
// CSRF: Kötü niyetli bir site, giriş yapmış kullanıcının tarayıcısına
// bizim sitemize gizlice form gönderttirebilir. Çözüm: her forma sadece
// bizim sayfamızın bilebileceği rastgele bir "bilet" (token) koyarız.

/** Oturuma bağlı rastgele token üretir (yoksa oluşturur). */
function csrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Forma konacak gizli alanı üretir:  <?= csrfField() ?> */
function csrfField()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/** Gelen formdaki token, oturumdakiyle aynı mı? hash_equals güvenli karşılaştırır. */
function verifyCsrf()
{
    $gelen = $_POST['csrf_token'] ?? '';
    $beklenen = $_SESSION['csrf_token'] ?? '';
    return $beklenen !== '' && hash_equals($beklenen, $gelen);
}

// ---------------------------------------------------------------
// 6. KULLANICI VE GİRİŞ KONTROLÜ
// ---------------------------------------------------------------

/** E-postaya göre kullanıcıyı bulur (büyük/küçük harf fark etmez). Yoksa null. */
function findUserByEmail($email)
{
    foreach (readJson('users.json') as $kullanici) {
        if (strcasecmp($kullanici['email'], $email) === 0) {
            return $kullanici;
        }
    }
    return null;
}

/** Kullanıcı adına göre kullanıcıyı bulur. Yoksa null. */
function findUserByUsername($kullaniciAdi)
{
    foreach (readJson('users.json') as $kullanici) {
        if (strcasecmp($kullanici['username'], $kullaniciAdi) === 0) {
            return $kullanici;
        }
    }
    return null;
}

/** Kimliğe (id) göre kullanıcıyı bulur. Yoksa null. */
function findUserById($id)
{
    foreach (readJson('users.json') as $kullanici) {
        if ($kullanici['id'] === $id) {
            return $kullanici;
        }
    }
    return null;
}

/** Gerçekten giriş yapmış kişi (yönetici başka müzeyi yönetirken bile kendisi). Yoksa null. */
function realUser()
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return findUserById($_SESSION['user_id']);
}

/** Bu kullanıcı yönetici mi? Rol yalnızca data/users.json içinde elle verilir; hiçbir form değiştiremez. */
function isAdminUser($kullanici)
{
    return $kullanici !== null && ($kullanici['role'] ?? '') === 'admin';
}

/**
 * Oturumdaki kullanıcıyı döndürür. Giriş yoksa null.
 * YÖNETİCİ MODU: yönetici admin.php'den bir müzeyi "yönet" derse, sayfalar o müzenin
 * sahibiymiş gibi çalışır (düzenle, eser ekle/sil). Sahiplik kontrollerine dokunmamak için
 * bu yol seçildi. Yalnızca gerçek oturum sahibi yöneticiyse geçerlidir.
 */
function currentUser()
{
    $gercek = realUser();
    if ($gercek === null) {
        return null;
    }
    if (isAdminUser($gercek) && !empty($_SESSION['admin_target'])) {
        $hedef = findUserById($_SESSION['admin_target']);
        if ($hedef !== null) {
            $hedef['_admin_username'] = $gercek['username']; // üstteki uyarı çubuğu için
            return $hedef;
        }
        unset($_SESSION['admin_target']);
    }
    return $gercek;
}

/** Yönetici sayfalarının en üstüne yazılır: yönetici değilse 404 gösterir (sayfa varmış gibi görünmez). */
function requireAdmin()
{
    $gercek = realUser();
    if ($gercek === null) {
        redirect('login_.php');
    }
    if (!isAdminUser($gercek)) {
        abort404();
    }
    return $gercek;
}

/** Giriş yapılmış mı? */
function isLoggedIn()
{
    return currentUser() !== null;
}

/**
 * Korumalı sayfaların en üstüne yazılır.
 * Giriş yoksa giriş sayfasına gönderir ve sayfanın geri kalanını çalıştırmaz.
 * Kullanıcıyı döndürür, böylece:  $kullanici = requireLogin();
 */
function requireLogin()
{
    $kullanici = currentUser();
    if ($kullanici === null) {
        redirect('login_.php');
    }
    return $kullanici;
}

/** Giriş yapmış kullanıcıyı kayıt/giriş sayfalarından panele gönderir. */
function redirectIfLoggedIn()
{
    if (isLoggedIn()) {
        redirect(profileUrl(currentUser()));
    }
}

/** Kullanıcıyı oturuma bağlar. Oturum kimliğini yenilemek "session fixation" saldırısını önler. */
function loginUser($kullanici)
{
    session_regenerate_id(true);
    unset($_SESSION['admin_target']);
    $_SESSION['user_id'] = $kullanici['id'];
}

/** Oturumu tamamen kapatır: veriyi sil, çerezi sil, oturumu yok et. */
function logoutUser()
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// ---------------------------------------------------------------
// 7. BİR SEFERLİK MESAJLAR (FLASH)
// ---------------------------------------------------------------
// "Kaydedildi" gibi mesajı oturuma koyarız, bir sonraki sayfada gösterip sileriz.

/** $tip: 'ok' (başarılı), 'error' (hata) veya 'info' (bilgi). */
function setFlash($mesaj, $tip = 'ok')
{
    $_SESSION['flash'] = ['mesaj' => $mesaj, 'tip' => $tip];
}

/** ['mesaj' => ..., 'tip' => ...] döndürür ve oturumdan siler. Mesaj yoksa null. */
function getFlash()
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

// ---------------------------------------------------------------
// 8. MÜZE
// ---------------------------------------------------------------

// İzin verilen temalar ve yerleşimler. Anahtar = JSON'a yazılan ve CSS sınıfında
// kullanılan değer ('vintage' -> theme-vintage). Formdan gelen değeri bu listeye
// bakarak doğrularız: listede yoksa kabul etmeyiz (beyaz liste / whitelist).
const MUSEUM_THEMES = [
    'vintage' => ['label' => 'Vintage Museum', 'desc' => 'Krem zemin, bordo ve kahve tonları.'],
    'modern'  => ['label' => 'Modern Gallery', 'desc' => 'Açık, sade ve geniş boşluklu.'],
    'dark'    => ['label' => 'Dark Archive',   'desc' => 'Koyu zemin, ışığın altındaki fotoğraflar.'],
    'herbarium' => ['label' => 'Herbaryum Defteri', 'desc' => 'Soluk yeşil kâğıt, bitki ve doğa notları.'],
    'cinema'    => ['label' => 'Sinema Gecesi',     'desc' => 'Kadife kırmızı, altın ışık, film kareleri.'],
    'postcard'  => ['label' => 'Seyahat Postalı',   'desc' => 'Hava postası mavisi, damga ve pasaport havası.'],
];
const MUSEUM_LAYOUTS = [
    'polaroid' => ['label' => 'Polaroid Grid',   'desc' => 'Hafif eğik, beyaz çerçeveli kartlar.'],
    'classic'  => ['label' => 'Classic Gallery', 'desc' => 'Düzenli, çerçeveli duvar sergisi.'],
    'masonry'  => ['label' => 'Masonry Gallery', 'desc' => 'Farklı boyda fotoğraflar, akan sütunlar.'],
];
const DEFAULT_THEME  = 'vintage';
const DEFAULT_LAYOUT = 'polaroid';

/** JSON'daki tema geçersizse (elle bozulduysa) varsayılana döner. */
function museumTheme($muze)
{
    $t = $muze['theme'] ?? '';
    return isset(MUSEUM_THEMES[$t]) ? $t : DEFAULT_THEME;
}

function museumLayout($muze)
{
    $l = $muze['layout'] ?? '';
    return isset(MUSEUM_LAYOUTS[$l]) ? $l : DEFAULT_LAYOUT;
}

/** Müzenin CSS sınıfları:  "theme-vintage layout-polaroid" */
function museumClasses($muze)
{
    return 'theme-' . museumTheme($muze) . ' layout-' . museumLayout($muze);
}

/** Kullanıcının müzesini bulur. Yoksa null. (İlk sürümde kullanıcı başına 1 müze.) */
function findMuseumByUserId($userId)
{
    foreach (readJson('museums.json') as $muze) {
        if ($muze['user_id'] === $userId) {
            return $muze;
        }
    }
    return null;
}

/** Kimliğe göre müze bulur. Yoksa null. (5. aşamada museum.php?id=... için kullanacağız.) */
function findMuseumById($id)
{
    foreach (readJson('museums.json') as $muze) {
        if ($muze['id'] === $id) {
            return $muze;
        }
    }
    return null;
}

/** Kullanıcıya boş, GİZLİ bir müze oluşturur ve museums.json'a ekler. */
function createMuseumForUser($kullanici, $ad = null)
{
    $muzeler = readJson('museums.json');
    $simdi = date('Y-m-d H:i:s');

    $yeni = [
        'id'              => 'm_' . bin2hex(random_bytes(6)),
        'user_id'         => $kullanici['id'],   // müzeyi kullanıcıya bağlayan alan
        'name'            => ($ad !== null && $ad !== '') ? $ad : $kullanici['username'] . ' Müzesi',
        'description'     => '',
        'welcome_message' => '',
        'cover_image'     => '',                 // 4. aşamada fotoğraf yüklemeyle dolacak
        'theme'           => DEFAULT_THEME,
        'layout'          => DEFAULT_LAYOUT,
        'is_public'       => false,              // varsayılan gizli: paylaşmaya sen karar verirsin
        'guestbook_enabled' => false,            // ziyaretçi defteri varsayılan kapalı
        'created_at'      => $simdi,
        'updated_at'      => $simdi,
    ];
    $muzeler[] = $yeni;
    writeJson('museums.json', $muzeler);

    return $yeni;
}

/** Bir kullanıcının TÜM müzeleri, kuruluş tarihine göre (eskiden yeniye). */
function getMuseumsByUser($userId)
{
    $liste = [];
    foreach (readJson('museums.json') as $muze) {
        if ($muze['user_id'] === $userId) {
            $liste[] = $muze;
        }
    }
    usort($liste, function ($a, $b) {
        return strcmp($a['created_at'] ?? '', $b['created_at'] ?? '');
    });
    return $liste;
}

/**
 * Müzeyi, YALNIZCA sahibi isterse getirir. Başkasının müzesi ya da olmayan müze için null.
 * (Birden fazla müze olduğu için "hangi müze?" sorusunun yetki kontrolü burada yapılır.)
 */
function findMuseumForUser($id, $kullanici)
{
    if (!is_string($id) || $id === '' || $kullanici === null) {
        return null;
    }
    $muze = findMuseumById($id);
    if ($muze === null || $muze['user_id'] !== $kullanici['id']) {
        return null;
    }
    return $muze;
}

/**
 * Müzeyi, eserlerini (fotoğraf dosyalarıyla), ziyaretçi defteri mesajlarını ve kapağını siler.
 * Yalnızca sahibi silebilir. Başarılıysa true.
 */
function deleteMuseum($id, $kullanici)
{
    $muze = findMuseumForUser($id, $kullanici);
    if ($muze === null) {
        return false;
    }
    $dosyalar = [$muze['cover_image'] ?? ''];
    $kalanEserler = [];
    foreach (readJson('artifacts.json') as $eser) {
        if ($eser['museum_id'] === $id) {
            $dosyalar[] = $eser['image'] ?? '';
        } else {
            $kalanEserler[] = $eser;
        }
    }
    $kalanMesajlar = [];
    foreach (readJson('guestbook.json') as $m) {
        if ($m['museum_id'] !== $id) {
            $kalanMesajlar[] = $m;
        }
    }
    $kalanMuzeler = [];
    foreach (readJson('museums.json') as $m) {
        if ($m['id'] !== $id) {
            $kalanMuzeler[] = $m;
        }
    }
    // Önce kayıtlar, sonra dosyalar: bir yazma başarısız olursa dosyalar yerinde kalır.
    if (!writeJson('artifacts.json', $kalanEserler) || !writeJson('guestbook.json', $kalanMesajlar) || !writeJson('museums.json', $kalanMuzeler)) {
        return false;
    }
    foreach ($dosyalar as $yol) {
        deleteUploadedFile($yol);
    }
    return true;
}

/** Profil sayfasının adresi:  profile.php?u=kullaniciadi */
function profileUrl($kullanici)
{
    return 'profile.php?u=' . urlencode($kullanici['username']);
}

/** Profil alanlarını (bio, avatar) günceller. Yalnızca bu iki alan yazılabilir. */
function updateUserProfile($userId, $degisiklikler)
{
    $kullanicilar = readJson('users.json');
    foreach ($kullanicilar as $i => $k) {
        if ($k['id'] === $userId) {
            foreach (['bio', 'avatar'] as $alan) {
                if (array_key_exists($alan, $degisiklikler)) {
                    $kullanicilar[$i][$alan] = $degisiklikler[$alan];
                }
            }
            return writeJson('users.json', $kullanicilar);
        }
    }
    return false;
}

/** Bir müzenin vitrin görseli: kapağı varsa kapak, yoksa ilk eserinin fotoğrafı, yoksa ''. */
function museumShowcaseImage($muze)
{
    if (($muze['cover_image'] ?? '') !== '') {
        return $muze['cover_image'];
    }
    foreach (getMuseumArtifacts($muze['id']) as $eser) {
        if (!empty($eser['image'])) {
            return $eser['image'];
        }
    }
    return '';
}

/** Müze varsa getirir, yoksa oluşturur. Eski hesaplar da müzesiz kalmasın diye. */
function getOrCreateMuseum($kullanici)
{
    return findMuseumByUserId($kullanici['id']) ?? createMuseumForUser($kullanici);
}

/**
 * Müzeyi günceller. YETKİ KONTROLÜ BURADA: müze, yalnızca kendi sahibi
 * ($userId) tarafından değiştirilebilir. Sadece izin verilen alanlar yazılır.
 * Başarılıysa true döner.
 */
function updateMuseum($museumId, $userId, $degisiklikler)
{
    $izinliAlanlar = ['name', 'description', 'welcome_message', 'theme', 'layout', 'is_public', 'cover_image', 'guestbook_enabled'];
    $muzeler = readJson('museums.json');

    foreach ($muzeler as $i => $muze) {
        if ($muze['id'] === $museumId && $muze['user_id'] === $userId) {
            foreach ($izinliAlanlar as $alan) {
                if (array_key_exists($alan, $degisiklikler)) {
                    $muzeler[$i][$alan] = $degisiklikler[$alan];
                }
            }
            $muzeler[$i]['updated_at'] = date('Y-m-d H:i:s');
            return writeJson('museums.json', $muzeler);
        }
    }
    return false; // müze yok ya da sahibi bu kullanıcı değil
}

/** Müzedeki eser sayısı. (artifacts.json 4. aşamada dolacak, şimdilik 0 döner.) */
function countArtifacts($museumId)
{
    $sayi = 0;
    foreach (readJson('artifacts.json') as $eser) {
        if ($eser['museum_id'] === $museumId) {
            $sayi++;
        }
    }
    return $sayi;
}

/**
 * Tema ve yerleşimin nasıl görüneceğini gösteren küçük sergi önizlemesi.
 * $resimler: eser fotoğraflarının yolları. Varsa kutularda gerçek fotoğraflar görünür.
 */
function museumPreview($ad, $siniflar, $id = '', $resimler = [])
{
    $idAttr = $id !== '' ? ' id="' . e($id) . '"' : '';
    echo '<div class="museum-preview ' . e($siniflar) . '"' . $idAttr . '>';
    echo '<p class="preview-name">' . e($ad) . '</p><div class="preview-grid">';
    for ($i = 0; $i < 6; $i++) {
        $stil = isset($resimler[$i]) ? ' style="background-image:url(\'' . e($resimler[$i]) . '\')"' : '';
        echo '<div class="tile"' . $stil . '></div>';
    }
    echo '</div></div>';
}

// ---------------------------------------------------------------
// 9. FOTOĞRAF YÜKLEME
// ---------------------------------------------------------------
const MAX_UPLOAD_BYTES = 5 * 1024 * 1024; // 5 MB

// İzin verilen GERÇEK dosya türleri ve onlara verilecek uzantılar.
// Dosyanın uzantısını kullanıcıdan değil, bu listeden alıyoruz.
const ALLOWED_IMAGE_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

/** php.ini boyut yazısını ("2M", "40M", "512K") bayta çevirir. */
function iniBytes($deger)
{
    $deger = trim((string)$deger);
    if ($deger === '') {
        return 0;
    }
    $son = strtolower(substr($deger, -1));
    $sayi = (float)$deger;
    switch ($son) {
        case 'g': $sayi *= 1024;  // bilerek break yok: g -> m -> k sırasıyla çarpar
        case 'm': $sayi *= 1024;
        case 'k': $sayi *= 1024;
    }
    return (int)$sayi;
}

/** Bu sunucuda fiilen yüklenebilecek en büyük dosya boyutu (bayt). */
function uploadLimitBytes()
{
    $sinirlar = [MAX_UPLOAD_BYTES];
    foreach (['upload_max_filesize', 'post_max_size'] as $ayar) {
        $b = iniBytes(ini_get($ayar));
        if ($b > 0) {
            $sinirlar[] = $b;
        }
    }
    return min($sinirlar);
}

/** Forma yazılacak okunaklı sınır: "5 MB", "2 MB", "512 KB". */
function uploadLimitLabel()
{
    $b = uploadLimitBytes();
    if ($b >= 1048576) {
        return rtrim(rtrim(number_format($b / 1048576, 1, ',', ''), '0'), ',') . ' MB';
    }
    return round($b / 1024) . ' KB';
}

/** PHP'nin yükleme hata kodlarını anlaşılır Türkçe mesaja çevirir. */
function uploadErrorMessage($kod)
{
    switch ($kod) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return 'Fotoğraf, PHP\'nin izin verdiği boyutu aşıyor (upload_max_filesize = ' . ini_get('upload_max_filesize') . '). Daha küçük bir fotoğraf seç ya da php.ini içinde bu değeri artır.';
        case UPLOAD_ERR_PARTIAL:
            return 'Fotoğraf yarım yüklendi. İnternet bağlantını kontrol edip tekrar dene.';
        case UPLOAD_ERR_NO_TMP_DIR:
            return 'Sunucuda geçici yükleme klasörü bulunamadı (php.ini içindeki upload_tmp_dir).';
        case UPLOAD_ERR_CANT_WRITE:
            return 'Fotoğraf diske yazılamadı. Klasör izinlerini kontrol et.';
        case UPLOAD_ERR_EXTENSION:
            return 'Yükleme bir PHP eklentisi tarafından durduruldu.';
        default:
            return 'Fotoğraf yüklenemedi (hata kodu ' . (int)$kod . ').';
    }
}

/**
 * Formdaki bir dosya alanını güvenle yükler.
 *
 * Dönüş: ['secildi' => bool, 'yol' => 'uploads/xxx.jpg' | null, 'hata' => '' | mesaj]
 *  - secildi false ise kullanıcı dosya seçmemiştir (hata değildir).
 *  - yol doluysa dosya uploads/ klasörüne kaydedilmiştir.
 */
function uploadImage($alanAdi)
{
    $sonuc = ['secildi' => false, 'yol' => null, 'hata' => ''];

    if (!isset($_FILES[$alanAdi]) || !is_array($_FILES[$alanAdi])) {
        return $sonuc;
    }
    $dosya = $_FILES[$alanAdi];

    if (is_array($dosya['error'])) {            // birden fazla dosya gönderilmişse
        $sonuc['secildi'] = true;
        $sonuc['hata'] = 'Tek bir dosya seç.';
        return $sonuc;
    }
    if ($dosya['error'] === UPLOAD_ERR_NO_FILE) { // dosya seçilmemiş
        return $sonuc;
    }
    $sonuc['secildi'] = true;

    // 1) PHP yüklemeyi başarıyla aldı mı?
    if ($dosya['error'] !== UPLOAD_ERR_OK) {
        $sonuc['hata'] = uploadErrorMessage($dosya['error']);
        return $sonuc;
    }

    // 2) Boyut sınırı (seçilen dosyanın boyutunu da yazıyoruz ki sorun anlaşılsın)
    if ($dosya['size'] > MAX_UPLOAD_BYTES) {
        $mb = number_format($dosya['size'] / 1048576, 1, ',', '.');
        $sonuc['hata'] = 'Seçtiğin fotoğraf ' . $mb . ' MB. En fazla 5 MB olabilir.';
        return $sonuc;
    }

    // 3) Dosya gerçekten bu istekte tarayıcıdan mı geldi?
    if (!is_uploaded_file($dosya['tmp_name'])) {
        $sonuc['hata'] = 'Geçersiz dosya.';
        return $sonuc;
    }

    // 4) GERÇEK tür kontrolü: finfo dosyanın içeriğine bakar, adına/uzantısına değil.
    //    Uzantısı .jpg yapılmış bir .txt dosyası burada "text/plain" çıkar ve reddedilir.
    if (!class_exists('finfo')) {
        $sonuc['hata'] = 'Sunucuda fileinfo eklentisi kapalı. php.ini içinde extension=fileinfo satırını aç.';
        return $sonuc;
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($dosya['tmp_name']);
    if (!isset(ALLOWED_IMAGE_TYPES[$mime])) {
        $sonuc['hata'] = 'Yalnızca JPG, PNG veya WebP fotoğraf yükleyebilirsin.';
        return $sonuc;
    }

    // 5) İkinci kontrol: gerçekten çözülebilen bir resim mi?
    if (@getimagesize($dosya['tmp_name']) === false) {
        $sonuc['hata'] = 'Bu dosya geçerli bir fotoğraf değil.';
        return $sonuc;
    }

    // 6) Rastgele ve tahmin edilemez ad. Uzantı kullanıcıdan değil, listemizden gelir.
    $yeniAd = bin2hex(random_bytes(16)) . '.' . ALLOWED_IMAGE_TYPES[$mime];
    $hedef = BASE_PATH . '/uploads/' . $yeniAd;

    if (!move_uploaded_file($dosya['tmp_name'], $hedef)) {
        $sonuc['hata'] = 'Fotoğraf kaydedilemedi. uploads/ klasörünün yazılabilir olduğundan emin ol.';
        return $sonuc;
    }

    $sonuc['yol'] = 'uploads/' . $yeniAd; // JSON'a yalnızca bu yol yazılır
    return $sonuc;
}

/**
 * uploads/ klasöründeki bir dosyayı siler. Yol uploads/ dışına çıkıyorsa silmez.
 * (realpath ".." gibi hileleri çözer; dosya uploads/'un içinde mi diye bakarız.)
 */
function deleteUploadedFile($yol)
{
    if (!is_string($yol) || $yol === '') {
        return;
    }
    $uploads = realpath(BASE_PATH . '/uploads');
    $dosya = realpath(BASE_PATH . '/' . $yol);
    if ($uploads && $dosya && strpos($dosya, $uploads . DIRECTORY_SEPARATOR) === 0 && is_file($dosya)) {
        unlink($dosya);
    }
}

/** Dosya, sunucunun post_max_size sınırını aştıysa PHP formu tamamen boş bırakır. */
function postTooLarge()
{
    return $_SERVER['REQUEST_METHOD'] === 'POST'
        && empty($_POST) && empty($_FILES)
        && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
}

// ---------------------------------------------------------------
// 10. ESERLER
// ---------------------------------------------------------------
const ARTIFACT_CATEGORIES = [
    'photo'     => 'Fotoğraf',
    'object'    => 'Nesne',
    'letter'    => 'Mektup ve belge',
    'travel'    => 'Yolculuk',
    'people'    => 'İnsanlar',
    'childhood' => 'Çocukluk',
    'small'     => 'Küçük şeyler',
];

/** 3 -> "ESER NO. 003" */
function artifactNumberLabel($numara)
{
    return 'ESER NO. ' . str_pad((string)(int)$numara, 3, '0', STR_PAD_LEFT);
}

/** "1998-05-12" -> "12.05.1998". Boşsa boş döner. */
function formatDate($iso)
{
    if (!$iso) {
        return '';
    }
    $zaman = strtotime($iso);
    return $zaman ? date('d.m.Y', $zaman) : '';
}

/** Bir müzenin eserleri, eser numarasına göre sıralı. */
function getMuseumArtifacts($museumId)
{
    $liste = [];
    foreach (readJson('artifacts.json') as $eser) {
        if ($eser['museum_id'] === $museumId) {
            $liste[] = $eser;
        }
    }
    usort($liste, function ($a, $b) {
        return $a['number'] <=> $b['number'];
    });
    return $liste;
}

function findArtifactById($id)
{
    foreach (readJson('artifacts.json') as $eser) {
        if ($eser['id'] === $id) {
            return $eser;
        }
    }
    return null;
}

/**
 * Eseri yalnızca SAHİBİ olan kullanıcıya verir, aksi hâlde null döner.
 * Eser -> müze -> kullanıcı zincirini kontrol eder. Düzenleme ve silmede hep bunu kullanırız.
 */
function findArtifactForUser($id, $kullanici)
{
    if (!is_string($id) || $id === '') {
        return null;
    }
    $eser = findArtifactById($id);
    if ($eser === null) {
        return null;
    }
    $muze = findMuseumById($eser['museum_id']);
    if ($muze === null || $muze['user_id'] !== $kullanici['id']) {
        return null;
    }
    return $eser;
}

/** Müzedeki bir sonraki eser numarası (en büyük numara + 1). */
function nextArtifactNumber($museumId)
{
    $enBuyuk = 0;
    foreach (getMuseumArtifacts($museumId) as $eser) {
        $enBuyuk = max($enBuyuk, (int)$eser['number']);
    }
    return $enBuyuk + 1;
}

/**
 * Eser formundan gelen metinleri doğrular. Hem ekleme hem düzenleme kullanır.
 * Dönüş: [temizlenmiş değerler, hatalar]
 */
function validateArtifactInput($post)
{
    $d = [
        'title'        => trim((string)($post['title'] ?? '')),
        'story'        => trim((string)($post['story'] ?? '')),
        'why_valuable' => trim((string)($post['why_valuable'] ?? '')),
        'date'         => trim((string)($post['date'] ?? '')),
        'category'     => (string)($post['category'] ?? ''),
    ];
    $h = [];

    $baslikUzunluk = mb_strlen($d['title']);
    if ($baslikUzunluk < 2 || $baslikUzunluk > 80) {
        $h['title'] = 'Eser adı 2-80 karakter olmalı.';
    }
    if (mb_strlen($d['story']) > 3000) {
        $h['story'] = 'Hikâye en fazla 3000 karakter olabilir.';
    }
    if (mb_strlen($d['why_valuable']) > 500) {
        $h['why_valuable'] = 'Bu alan en fazla 500 karakter olabilir.';
    }
    if ($d['date'] !== '') {
        $tarih = DateTime::createFromFormat('Y-m-d', $d['date']);
        if (!$tarih || $tarih->format('Y-m-d') !== $d['date']) {
            $h['date'] = 'Geçerli bir tarih seç.';
        } elseif ($tarih > new DateTime('today')) {
            $h['date'] = 'Tarih gelecekte olamaz.';
        }
    }
    if (!isset(ARTIFACT_CATEGORIES[$d['category']])) {
        $h['category'] = 'Listeden bir kategori seç.';
    }
    return [$d, $h];
}

/** Yeni eseri artifacts.json'a ekler. Eklenen kaydı döndürür (başarısızsa false). */
function createArtifact($museumId, $alanlar, $resimYolu)
{
    $eserler = readJson('artifacts.json');
    $simdi = date('Y-m-d H:i:s');

    $yeni = [
        'id'           => 'a_' . bin2hex(random_bytes(6)),
        'museum_id'    => $museumId,                       // eseri müzeye bağlayan alan
        'number'       => nextArtifactNumber($museumId),   // ESER NO.
        'title'        => $alanlar['title'],
        'story'        => $alanlar['story'],
        'why_valuable' => $alanlar['why_valuable'],
        'date'         => $alanlar['date'],
        'category'     => $alanlar['category'],
        'image'        => $resimYolu,
        'created_at'   => $simdi,
        'updated_at'   => $simdi,
    ];
    $eserler[] = $yeni;

    return writeJson('artifacts.json', $eserler) ? $yeni : false;
}

/**
 * Eseri günceller. $yeniResim null ise fotoğraf aynı kalır.
 * Sahiplik kontrolü burada da yapılır (findArtifactForUser).
 */
function updateArtifact($id, $kullanici, $alanlar, $yeniResim = null)
{
    if (findArtifactForUser($id, $kullanici) === null) {
        return false;
    }
    $eserler = readJson('artifacts.json');
    foreach ($eserler as $i => $eser) {
        if ($eser['id'] === $id) {
            foreach (['title', 'story', 'why_valuable', 'date', 'category'] as $alan) {
                $eserler[$i][$alan] = $alanlar[$alan];
            }
            if ($yeniResim !== null) {
                $eserler[$i]['image'] = $yeniResim;
            }
            $eserler[$i]['updated_at'] = date('Y-m-d H:i:s');
            return writeJson('artifacts.json', $eserler);
        }
    }
    return false;
}

/** Eseri JSON'dan VE fotoğraf dosyasını diskten siler. Yalnızca sahibi silebilir. */
function deleteArtifact($id, $kullanici)
{
    $eser = findArtifactForUser($id, $kullanici);
    if ($eser === null) {
        return false;
    }
    $kalanlar = [];
    foreach (readJson('artifacts.json') as $e) {
        if ($e['id'] !== $id) {
            $kalanlar[] = $e;
        }
    }
    if (!writeJson('artifacts.json', $kalanlar)) {
        return false;
    }
    deleteUploadedFile($eser['image']); // kayıt silindikten sonra dosyayı da sil
    return true;
}

// ---------------------------------------------------------------
// 11. MÜZE ERİŞİMİ VE 404
// ---------------------------------------------------------------

/** Müzeyi bu kişi görebilir mi? Herkese açıksa herkes, gizliyse yalnızca sahibi. */
function canViewMuseum($muze, $kullanici)
{
    if (!empty($muze['is_public'])) {
        return true;
    }
    return $kullanici !== null && $kullanici['id'] === $muze['user_id'];
}

/**
 * 404 sayfası gösterir ve durur.
 * Gizli müzelerde ve olmayan müzelerde AYNI mesajı veriyoruz; böylece
 * dışarıdan biri "bu müze var ama gizli" bilgisini öğrenemez.
 */
function abort404($mesaj = 'Aradığın sayfa bulunamadı.')
{
    http_response_code(404);
    $pageTitle = 'Bulunamadı | Unutulan Şeyler Müzesi';
    include BASE_PATH . '/includes/header.php';
    echo '<section class="auth"><div class="auth-intro"><h1>Bulunamadı</h1><p>' . e($mesaj)
        . '</p><p><a class="text-link" href="explore_.php">Müzeleri keşfet</a></p></div></section>';
    include BASE_PATH . '/includes/footer.php';
    exit;
}

// ---------------------------------------------------------------
// 12. TÜRKÇE ARAMA
// ---------------------------------------------------------------

/**
 * Aramada büyük/küçük harf ve Türkçe harf farkını yok sayar:
 * "DİKİŞ", "dikiş", "dikis" ve "DIKIS" birbirini bulur.
 * (PHP'nin mb_strtolower'ı Türkçe İ ve I harflerini yanlış küçültür; o yüzden elle eşliyoruz.)
 */
function searchNormalize($metin)
{
    $harita = [
        'İ' => 'i', 'I' => 'i', 'ı' => 'i',
        'Ş' => 's', 'ş' => 's',
        'Ğ' => 'g', 'ğ' => 'g',
        'Ü' => 'u', 'ü' => 'u',
        'Ö' => 'o', 'ö' => 'o',
        'Ç' => 'c', 'ç' => 'c',
    ];
    return mb_strtolower(strtr($metin, $harita), 'UTF-8');
}

// ---------------------------------------------------------------
// 13. HERKESE AÇIK MÜZELER VE GENEL İSTATİSTİKLER
// ---------------------------------------------------------------

/** Yalnızca herkese açık müzeler. Gizli olanlar ASLA bu listeye girmez. */
function getPublicMuseums()
{
    $liste = [];
    foreach (readJson('museums.json') as $muze) {
        if (!empty($muze['is_public'])) {
            $liste[] = $muze;
        }
    }
    return $liste;
}

/** Kullanıcı kimliği => kullanıcı adı. */
function getOwnerNames()
{
    $adlar = [];
    foreach (readJson('users.json') as $k) {
        $adlar[$k['id']] = $k['username'];
    }
    return $adlar;
}

/** Müze kimliği => eser sayısı. */
function getArtifactCounts()
{
    $sayilar = [];
    foreach (readJson('artifacts.json') as $eser) {
        $mid = $eser['museum_id'];
        $sayilar[$mid] = ($sayilar[$mid] ?? 0) + 1;
    }
    return $sayilar;
}

/** Herkese açık müzelerdeki en yeni eser fotoğrafları (ana sayfadaki vitrin için). */
function getPublicArtifactImages($adet)
{
    $acikIdler = [];
    foreach (getPublicMuseums() as $m) {
        $acikIdler[$m['id']] = true;
    }
    $eserler = [];
    foreach (readJson('artifacts.json') as $eser) {
        if (isset($acikIdler[$eser['museum_id']])) {
            $eserler[] = $eser;
        }
    }
    usort($eserler, function ($a, $b) {
        return strcmp($b['created_at'], $a['created_at']);
    });
    return array_slice(array_column($eserler, 'image'), 0, $adet);
}

/** Ana sayfa cümlesi için: herkese açık müze ve eser sayısı. */
function getSiteStats()
{
    $acik = getPublicMuseums();
    $idler = [];
    foreach ($acik as $m) {
        $idler[$m['id']] = true;
    }
    $eserSayisi = 0;
    foreach (readJson('artifacts.json') as $eser) {
        if (isset($idler[$eser['museum_id']])) {
            $eserSayisi++;
        }
    }
    return ['museums' => count($acik), 'artifacts' => $eserSayisi];
}

// ---------------------------------------------------------------
// 14. ZAMAN ÇİZELGESİ
// ---------------------------------------------------------------

/**
 * Eserleri tarihe göre eskiden yeniye sıralar ve yıla göre gruplar.
 * Tarihi olmayanlar en sonda "Tarihi bilinmeyen" grubunda toplanır.
 * Dönüş: ['1987' => [eser, ...], '1998' => [...], 'Tarihi bilinmeyen' => [...]]
 */
function groupArtifactsByYear($eserler)
{
    usort($eserler, function ($a, $b) {
        $da = $a['date'] !== '' ? $a['date'] : '9999-99-99';   // tarihsizler sona
        $db = $b['date'] !== '' ? $b['date'] : '9999-99-99';
        return [$da, $a['number']] <=> [$db, $b['number']];
    });

    $gruplar = [];
    foreach ($eserler as $eser) {
        $yil = $eser['date'] !== '' ? substr($eser['date'], 0, 4) : 'Tarihi bilinmeyen';
        $gruplar[$yil][] = $eser;
    }
    return $gruplar;
}

/** Uzun metni kelime ortasında bölmeden kısaltır. */
function excerpt($metin, $uzunluk = 140)
{
    $metin = trim(preg_replace('/\s+/u', ' ', (string)$metin));
    if (mb_strlen($metin) <= $uzunluk) {
        return $metin;
    }
    return rtrim(mb_substr($metin, 0, $uzunluk)) . '…';
}

// ---------------------------------------------------------------
// 15. MÜZE GİRİŞ KARTI
// ---------------------------------------------------------------

/** Müze kimliğinden türetilen kısa, sabit kart numarası: "A1B2C3". */
function ticketCode($muze)
{
    return strtoupper(substr(md5($muze['id']), 0, 6));
}

/**
 * Müze kimliğinden bir barkod çizer. Aynı müze her zaman aynı barkodu verir.
 * Çubuk kalınlıkları md5 özetinin harflerinden gelir; CSS tek sıra çubuk, tek sıra boşluk boyar.
 */
function renderBarcode($tohum)
{
    $ozet = md5($tohum) . md5(strrev($tohum));
    $html = '<div class="barcode" aria-hidden="true">';
    foreach (str_split($ozet) as $harf) {
        $html .= '<i style="flex:' . ((hexdec($harf) % 4) + 1) . '"></i>';
    }
    return $html . '</div>';
}

// ---------------------------------------------------------------
// 16. ZİYARETÇİ DEFTERİ
// ---------------------------------------------------------------
const GUESTBOOK_MAX_LENGTH = 300;      // bir mesajın en fazla uzunluğu
const GUESTBOOK_COOLDOWN = 60;         // aynı kişi iki mesaj arasında en az kaç saniye beklesin
const GUESTBOOK_MAX_PER_USER = 5;      // bir kişi bir defterde en fazla kaç mesaj bırakabilir

/** Bir müzenin defter mesajları, en yeni en üstte. */
function getGuestbookEntries($museumId)
{
    $liste = [];
    foreach (readJson('guestbook.json') as $mesaj) {
        if ($mesaj['museum_id'] === $museumId) {
            $liste[] = $mesaj;
        }
    }
    usort($liste, function ($a, $b) {
        return strcmp($b['created_at'], $a['created_at']);
    });
    return $liste;
}

function countGuestbookEntries($museumId)
{
    return count(getGuestbookEntries($museumId));
}

/**
 * Deftere mesaj ekler. Spam'i azaltmak için: giriş şart (çağıran sayfa kontrol eder),
 * uzunluk sınırı, iki mesaj arası bekleme ve kişi başı mesaj sınırı var.
 * Dönüş: ['ok' => bool, 'hata' => mesaj]
 */
function addGuestbookEntry($muze, $kullanici, $mesaj)
{
    $mesaj = trim((string)$mesaj);
    $uzunluk = mb_strlen($mesaj);
    if ($uzunluk < 2) {
        return ['ok' => false, 'hata' => 'Mesaj en az 2 karakter olmalı.'];
    }
    if ($uzunluk > GUESTBOOK_MAX_LENGTH) {
        return ['ok' => false, 'hata' => 'Mesaj en fazla ' . GUESTBOOK_MAX_LENGTH . ' karakter olabilir.'];
    }

    $liste = readJson('guestbook.json');
    $benimMesajlarim = 0;
    $sonZaman = 0;
    foreach ($liste as $m) {
        if ($m['museum_id'] === $muze['id'] && $m['user_id'] === $kullanici['id']) {
            $benimMesajlarim++;
            $sonZaman = max($sonZaman, strtotime($m['created_at']));
        }
    }
    if ($benimMesajlarim >= GUESTBOOK_MAX_PER_USER) {
        return ['ok' => false, 'hata' => 'Bu defterde en fazla ' . GUESTBOOK_MAX_PER_USER . ' mesaj bırakabilirsin.'];
    }
    if (time() - $sonZaman < GUESTBOOK_COOLDOWN) {
        return ['ok' => false, 'hata' => 'Yeni bir mesaj için birkaç saniye bekle.'];
    }

    $liste[] = [
        'id'         => 'g_' . bin2hex(random_bytes(6)),
        'museum_id'  => $muze['id'],
        'user_id'    => $kullanici['id'],
        'name'       => $kullanici['username'],
        'message'    => $mesaj,
        'created_at' => date('Y-m-d H:i:s'),
    ];
    if (!writeJson('guestbook.json', $liste)) {
        return ['ok' => false, 'hata' => 'Mesaj kaydedilemedi. data/ klasörünün yazılabilir olduğundan emin ol.'];
    }
    return ['ok' => true, 'hata' => ''];
}

/**
 * Mesajı siler. Yalnızca mesajın yazarı VEYA müzenin sahibi silebilir.
 * Başarılıysa true döner.
 */
function deleteGuestbookEntry($mesajId, $kullanici)
{
    $liste = readJson('guestbook.json');
    $kalanlar = [];
    $silindi = false;

    foreach ($liste as $m) {
        if ($m['id'] === $mesajId) {
            $muze = findMuseumById($m['museum_id']);
            $yazarMi = $m['user_id'] === $kullanici['id'];
            $sahipMi = $muze !== null && $muze['user_id'] === $kullanici['id'];
            if ($yazarMi || $sahipMi) {
                $silindi = true;
                continue; // listeye geri koyma = sil
            }
        }
        $kalanlar[] = $m;
    }
    return $silindi && writeJson('guestbook.json', $kalanlar);
}
