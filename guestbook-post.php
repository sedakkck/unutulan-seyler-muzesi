<?php
/**
 * guestbook-post.php: Ziyaretçi defterine mesaj yazma. Sayfa göstermez, işi yapıp müzeye döner.
 *
 * Kontroller sırasıyla: giriş var mı, POST + CSRF geçerli mi, müze var mı ve bu kişi
 * görebilir mi, defter açık mı, mesaj kurallara uyuyor mu.
 */
require_once 'includes/functions_.php';

$kullanici = requireLogin();   // misafirler mesaj bırakamaz; giriş sayfasına gider

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf()) {
    redirect('index.php');
}

$muzeId = $_POST['museum_id'] ?? '';
$muze = is_string($muzeId) ? findMuseumById($muzeId) : null;

// Gizli müzeye ya da defteri kapalı müzeye mesaj bırakılamaz (olmayan müze gibi davran)
if ($muze === null || !canViewMuseum($muze, $kullanici) || empty($muze['guestbook_enabled'])) {
    abort404('Bu müzenin defteri bulunamadı.');
}

$mesaj = is_string($_POST['message'] ?? null) ? $_POST['message'] : '';
$sonuc = addGuestbookEntry($muze, $kullanici, $mesaj);

if ($sonuc['ok']) {
    setFlash('Mesajın deftere eklendi.');
} else {
    setFlash($sonuc['hata'], 'error');
    $_SESSION['guestbook_draft'] = mb_substr(trim($mesaj), 0, GUESTBOOK_MAX_LENGTH); // yazdığın kaybolmasın
}
redirect('museum.php?id=' . urlencode($muze['id']) . '#defter');
