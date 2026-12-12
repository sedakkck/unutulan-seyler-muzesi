<?php
/**
 * guestbook-delete.php: Defterden mesaj silme. Sayfa göstermez, işi yapıp müzeye döner.
 *
 * Yalnızca mesajın yazarı ya da müzenin sahibi silebilir (deleteGuestbookEntry kontrol eder).
 */
require_once 'includes/functions_.php';

$kullanici = requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf()) {
    redirect('index.php');
}

$mesajId = is_string($_POST['id'] ?? null) ? $_POST['id'] : '';

// Yönlendirmek için mesajın hangi müzeye ait olduğunu silmeden ÖNCE buluyoruz
$donulecekMuze = null;
foreach (readJson('guestbook.json') as $m) {
    if ($m['id'] === $mesajId) {
        $donulecekMuze = $m['museum_id'];
        break;
    }
}

if (deleteGuestbookEntry($mesajId, $kullanici)) {
    setFlash('Mesaj silindi.');
} else {
    setFlash('Mesaj silinemedi.', 'error');
}

redirect($donulecekMuze !== null ? 'museum.php?id=' . urlencode($donulecekMuze) . '#defter' : 'dashboard.php');
