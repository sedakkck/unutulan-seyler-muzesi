<?php
/**
 * logout_.php: Çıkış işlemi. Ekranda bir sayfa göstermez, sadece işi yapıp yönlendirir.
 *
 * Çıkış bir "değişiklik yapan işlem" olduğu için POST + CSRF ile yapılıyor
 * (menüdeki "Çıkış yap" bir form düğmesi). Böylece başka bir site, kullanıcıyı
 * bir bağlantıyla gizlice çıkış yaptıramaz.
 */
require_once 'includes/functions_.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf()) {
    logoutUser();
}

redirect('index.php');
