</main>
<footer class="site-footer">
  <div class="container">
    <div class="row gy-4">
      <div class="col-lg-4">
        <a class="brand d-inline-block mb-2" href="<?= url('index.php') ?>"><i class="bi bi-heart-fill"></i> <?= e(SITE_NAME) ?></a>
        <p class="text-white-50 mb-3">Small acts, shared widely. Support causes you care about and join free giveaways.</p>
        <div class="socials">
          <a href="https://facebook.com" target="_blank" rel="noopener" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
          <a href="https://x.com" target="_blank" rel="noopener" aria-label="X"><i class="bi bi-twitter-x"></i></a>
          <a href="https://instagram.com" target="_blank" rel="noopener" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
          <a href="https://youtube.com" target="_blank" rel="noopener" aria-label="YouTube"><i class="bi bi-youtube"></i></a>
        </div>
      </div>
      <div class="col-6 col-lg-2">
        <h6>Explore</h6>
        <ul class="list-unstyled">
          <li><a href="<?= url('campaigns.php') ?>">Campaigns</a></li>
          <li><a href="<?= url('giveaways.php') ?>">Giveaways</a></li>
          <li><a href="<?= url('about.php') ?>">About us</a></li>
          <li><a href="<?= url('contact.php') ?>">Contact</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-2">
        <h6>Account</h6>
        <ul class="list-unstyled">
          <li><a href="<?= url('login.php') ?>">Log in</a></li>
          <li><a href="<?= url('register.php') ?>">Register</a></li>
          <li><a href="<?= url('dashboard.php') ?>">Dashboard</a></li>
        </ul>
      </div>
      <div class="col-lg-4">
        <h6>Contact</h6>
        <ul class="list-unstyled text-white-50">
          <li><i class="bi bi-envelope me-2"></i>hello@givehope.test</li>
          <li><i class="bi bi-telephone me-2"></i>+20 100 000 0000</li>
          <li><i class="bi bi-geo-alt me-2"></i>Cairo, Egypt</li>
        </ul>
      </div>
    </div>
    <hr class="border-secondary mt-4">
    <p class="small text-white-50 mb-0 text-center">&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?> &middot; University project &middot; Donations on this site are <strong>demo only</strong>; no real payments are processed.</p>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= url('assets/js/main.js') ?>"></script>
</body>
</html>
