</main>
<footer class="site-footer">
  <div class="footer-grid">
    <div>
      <p class="footer-quote">Herkesin anlatmaya değer bir hikâyesi,<br>saklamaya değer bir şeyi vardır.</p>
      <p class="mono">Unutulan Şeyler Müzesi, <?= date('Y') ?></p>
    </div>
    <nav class="footer-nav" aria-label="Alt menü">
      <a href="index.php">Ana sayfa</a>
      <a href="explore_.php">Keşfet</a>
      <?php if (!empty($menuKullanici)): ?>
        <a href="<?= e(profileUrl($menuKullanici)) ?>">Profilim</a>
      <?php else: ?>
        <a href="register_.php">Müzeni kur</a>
        <a href="login_.php">Giriş yap</a>
      <?php endif; ?>
    </nav>
  </div>
</footer>
<script src="assets/js/main_.js"></script>
</body>
</html>
