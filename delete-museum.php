<?php
/**
 * delete-museum.php: Müzeyi eserleri, fotoğrafları ve ziyaretçi defteriyle birlikte siler.
 * Yalnızca POST + CSRF; sahiplik deleteMuseum() içinde kontrol edilir.
 */
require_once 'includes/functions_.php';

$kullanici = requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf()) {
    redirect(profileUrl($kullanici));
}
if (deleteMuseum($_POST['id'] ?? '', $kullanici)) {
    setFlash('Müze ve içindeki tüm eserler silindi.');
} else {
    setFlash('Müze silinemedi.', 'error');
}
redirect(profileUrl($kullanici));
