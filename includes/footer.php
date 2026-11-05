</main>

<footer class="site-footer">
  <div class="container footer-grid">
    <div class="footer-about">
      <a class="brand" href="index.php">
        <span class="brand-mark"><?= icon('home', 18) ?></span>
        <span class="brand-name"><?= e(APP_NAME) ?></span>
      </a>
      <p>Verified homes, apartments, plots and commercial spaces. Every public listing is reviewed by our team before it goes live.</p>
    </div>
    <div>
      <h4>Explore</h4>
      <ul>
        <li><a href="properties.php?listing=Sale">Properties for sale</a></li>
        <li><a href="properties.php?listing=Rent">Properties for rent</a></li>
        <li><a href="properties.php?type=Plot">Plots &amp; land</a></li>
        <li><a href="properties.php?type=Commercial">Commercial spaces</a></li>
      </ul>
    </div>
    <div>
      <h4>Your account</h4>
      <ul>
        <?php if (user_id()): ?>
          <li><a href="my-properties.php">My listings</a></li>
          <li><a href="my-inquiries.php">My inquiries</a></li>
          <li><a href="sell-property.php">List a property</a></li>
        <?php else: ?>
          <li><a href="login.php">Log in</a></li>
          <li><a href="register.php">Create an account</a></li>
          <li><a href="sell-property.php">List a property</a></li>
        <?php endif; ?>
      </ul>
    </div>
    <div>
      <h4>Team</h4>
      <ul>
        <li><a href="admin-login.php">Admin portal</a></li>
      </ul>
    </div>
  </div>
  <div class="container footer-bottom">
    <span>© <?= date('Y') ?> <?= e(APP_NAME) ?>. All rights reserved.</span>
    <span class="muted">Listings are shown only after admin verification.</span>
  </div>
</footer>
</body>
</html>
