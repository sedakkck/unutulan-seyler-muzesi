<?php
/**
 * delete-artifact_.php: Eser silme. Sayfa göstermez, işi yapıp panele yönlendirir.
 *
 * Silme, veriyi değiştiren bir işlem: yalnızca POST + CSRF ile kabul ediyoruz.
 * Adres çubuğuna yazılan bir bağlantı (GET) eser silemez.
 */
require_once 'includes/functions_.php';

$kullanici = requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf()) {
    redirect(profileUrl($kullanici));
}

$onceki = findArtifactForUser($_POST['id'] ?? '', $kullanici);
$donus = $onceki !== null ? 'dashboard.php?id=' . urlencode($onceki['museum_id']) : profileUrl($kullanici);

// deleteArtifact sahiplik kontrolünü kendi içinde yapar; hem JSON kaydını hem dosyayı siler.
if (deleteArtifact($_POST['id'] ?? '', $kullanici)) {
    setFlash('Eser silindi.');
} else {
    setFlash('Eser silinemedi.', 'error');
}
redirect($donus);
