</main>

<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand">
        <a class="brand brand--light" href="<?= url('index.php') ?>">
          <span class="brand__mark">EH</span>
          <span class="brand__text">
            <span class="brand__name">Estate Hub</span>
            <span class="brand__tag">Luxury Real Estate</span>
          </span>
        </a>
        <p class="footer-brand__text">A quiet, considered approach to buying and selling exceptional homes across India. Private viewings, honest counsel, lasting value.</p>
        <div class="footer-social">
          <a href="#" aria-label="Instagram">IG</a>
          <a href="#" aria-label="LinkedIn">IN</a>
          <a href="#" aria-label="Pinterest">PT</a>
        </div>
      </div>

      <div class="footer-col">
        <h3>Explore</h3>
        <ul>
          <li><a href="<?= url('properties.php') ?>">All Properties</a></li>
          <li><a href="<?= url('properties.php?purpose=sale') ?>">Homes for Sale</a></li>
          <li><a href="<?= url('properties.php?category=penthouse') ?>">Penthouses</a></li>
          <li><a href="<?= url('properties.php?category=villa') ?>">Villas</a></li>
          <li><a href="<?= url('properties.php?purpose=rent') ?>">Homes for Rent</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h3>Company</h3>
        <ul>
          <li><a href="<?= url('about.php') ?>">Our Story</a></li>
          <li><a href="<?= url('about.php#agents') ?>">Our Advisors</a></li>
          <li><a href="<?= url('contact.php') ?>">Contact</a></li>
          <li><a href="<?= url('login.php') ?>">Client Sign In</a></li>
          <li><a href="<?= url('register.php') ?>">Create Account</a></li>
        </ul>
      </div>

      <div class="footer-col footer-col--contact">
        <h3>Visit Us</h3>
        <p>14 Altamount Road<br>Mumbai 400026, India</p>
        <p><a href="tel:+919820011223">+91 98200 11223</a><br>
        <a href="mailto:hello@estatehub.com">hello@estatehub.com</a></p>
        <p class="footer-hours">Mon – Sat · 10:00 – 19:00</p>
      </div>
    </div>

    <div class="footer-bottom">
      <p>&copy; <?= date('Y') ?> Estate Hub. All rights reserved.</p>
      <p class="footer-bottom__links">
        <a href="<?= url('privacy.php') ?>">Privacy</a>
        <a href="<?= url('terms.php') ?>">Terms</a>
        <a href="<?= url('admin/index.php') ?>">Admin</a>
      </p>
    </div>
  </div>
</footer>

<button class="to-top" type="button" aria-label="Back to top"><?= icon('arrow') ?></button>

<script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>
