<div class="auth-card">
  <div class="auth-card-header">
    <div class="auth-logo-mark">LN</div>
    <h1>The Lankan Nomad</h1>
    <p>Admin Portal &amp; Website Mail Console</p>
  </div>

  <?php if (!empty($flash)): ?>
    <div class="admin-flash admin-flash--<?= htmlspecialchars($flash['type'] ?? 'info') ?>" role="alert">
      <span><?= htmlspecialchars($flash['message'] ?? '') ?></span>
    </div>
  <?php endif; ?>

  <form method="POST" action="<?= url('/admin/login') ?>" class="auth-form">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">

    <div class="form-group">
      <label for="admin-email">Admin Email</label>
      <input type="email" id="admin-email" name="email" required autocomplete="username" placeholder="admin@thelankannomad.com" autofocus>
    </div>

    <div class="form-group">
      <label for="admin-password">Password</label>
      <input type="password" id="admin-password" name="password" required autocomplete="current-password" placeholder="Enter your password">
    </div>

    <button type="submit" class="btn-admin btn-admin--primary btn-admin--full">
      Sign In to Admin Portal
    </button>
  </form>

  <div class="auth-card-footer">
    <a href="<?= url('/') ?>">&larr; Return to The Lankan Nomad</a>
  </div>
</div>
