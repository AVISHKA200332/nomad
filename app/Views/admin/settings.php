<section class="admin-page-header">
  <div>
    <h1>Website Mail &amp; Portal Settings</h1>
    <p>Configure the outgoing website email address, SMTP delivery for live sending, and admin credentials.</p>
  </div>
  <a href="<?= url('/admin') ?>" class="btn-admin btn-admin--secondary">&larr; Back to Inbox</a>
</section>

<div class="settings-grid">
  <!-- Mail & Account Configuration Form -->
  <section class="admin-card">
    <h2>Website Mail &amp; Security</h2>
    <form method="POST" action="<?= url('/admin/settings') ?>" class="settings-form">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">

      <div class="form-section-title">Outgoing Website Identity</div>
      <div class="form-row-2">
        <div class="form-group">
          <label for="mail_from_email">Website From Email</label>
          <input type="email" id="mail_from_email" name="mail_from_email" value="<?= htmlspecialchars((string) ($config['mail_from_email'] ?? 'info@thelankannomad.com')) ?>" required>
        </div>
        <div class="form-group">
          <label for="mail_from_name">Sender Display Name</label>
          <input type="text" id="mail_from_name" name="mail_from_name" value="<?= htmlspecialchars((string) ($config['mail_from_name'] ?? 'The Lankan Nomad')) ?>" required>
        </div>
      </div>

      <div class="form-row-2">
        <div class="form-group">
          <label for="mail_reply_to">Reply-To Address</label>
          <input type="email" id="mail_reply_to" name="mail_reply_to" value="<?= htmlspecialchars((string) ($config['mail_reply_to'] ?? 'info@thelankannomad.com')) ?>" required>
        </div>
        <div class="form-group">
          <label for="mail_driver">Mail Delivery Method</label>
          <select id="mail_driver" name="mail_driver">
            <option value="mail" <?= ($config['mail_driver'] ?? 'mail') === 'mail' ? 'selected' : '' ?>>PHP mail() (Server Default)</option>
            <option value="smtp" <?= ($config['mail_driver'] ?? '') === 'smtp' ? 'selected' : '' ?>>Direct SMTP (Recommended for XAMPP / Live)</option>
          </select>
        </div>
      </div>

      <div class="form-section-title">SMTP Server Details (used when Mail Delivery Method = Direct SMTP)</div>
      <div class="form-row-3">
        <div class="form-group">
          <label for="smtp_host">SMTP Host</label>
          <input type="text" id="smtp_host" name="smtp_host" value="<?= htmlspecialchars((string) ($config['smtp_host'] ?? '')) ?>" placeholder="mail.thelankannomad.com">
        </div>
        <div class="form-group">
          <label for="smtp_port">SMTP Port</label>
          <input type="number" id="smtp_port" name="smtp_port" value="<?= (int) ($config['smtp_port'] ?? 587) ?>" placeholder="587">
        </div>
        <div class="form-group">
          <label for="smtp_encryption">Encryption</label>
          <select id="smtp_encryption" name="smtp_encryption">
            <option value="tls" <?= ($config['smtp_encryption'] ?? 'tls') === 'tls' ? 'selected' : '' ?>>TLS (STARTTLS - 587)</option>
            <option value="ssl" <?= ($config['smtp_encryption'] ?? '') === 'ssl' ? 'selected' : '' ?>>SSL (465)</option>
            <option value="none" <?= ($config['smtp_encryption'] ?? '') === 'none' ? 'selected' : '' ?>>None (25)</option>
          </select>
        </div>
      </div>

      <div class="form-row-2">
        <div class="form-group">
          <label for="smtp_username">SMTP Username</label>
          <input type="text" id="smtp_username" name="smtp_username" value="<?= htmlspecialchars((string) ($config['smtp_username'] ?? '')) ?>" placeholder="info@thelankannomad.com">
        </div>
        <div class="form-group">
          <label for="smtp_password">SMTP Password</label>
          <input type="password" id="smtp_password" name="smtp_password" value="" placeholder="<?= !empty($config['smtp_password']) ? '•••••••• (Saved — leave blank to keep)' : 'Enter SMTP password' ?>">
        </div>
      </div>

      <div class="form-section-title">Incoming Webmail (IMAP) — Optional (defaults to SMTP Host &amp; Login)</div>
      <div class="form-row-3">
        <div class="form-group">
          <label for="imap_host">IMAP Host</label>
          <input type="text" id="imap_host" name="imap_host" value="<?= htmlspecialchars((string) ($config['imap_host'] ?? '')) ?>" placeholder="<?= htmlspecialchars((string) ($config['smtp_host'] ?: 'mail.thelankannomad.com')) ?>">
        </div>
        <div class="form-group">
          <label for="imap_port">IMAP Port</label>
          <input type="number" id="imap_port" name="imap_port" value="<?= (int) ($config['imap_port'] ?? 993) ?>" placeholder="993">
        </div>
        <div class="form-group">
          <label for="imap_encryption">Encryption</label>
          <select id="imap_encryption" name="imap_encryption">
            <option value="ssl" <?= ($config['imap_encryption'] ?? 'ssl') === 'ssl' ? 'selected' : '' ?>>SSL (993)</option>
            <option value="tls" <?= ($config['imap_encryption'] ?? '') === 'tls' ? 'selected' : '' ?>>TLS (STARTTLS - 143)</option>
            <option value="none" <?= ($config['imap_encryption'] ?? '') === 'none' ? 'selected' : '' ?>>None (143)</option>
          </select>
        </div>
      </div>
      <div class="form-row-2">
        <div class="form-group">
          <label for="imap_username">IMAP Username <small>(optional)</small></label>
          <input type="text" id="imap_username" name="imap_username" value="<?= htmlspecialchars((string) ($config['imap_username'] ?? '')) ?>" placeholder="Uses SMTP Username if blank">
        </div>
        <div class="form-group">
          <label for="imap_password">IMAP Password <small>(optional)</small></label>
          <input type="password" id="imap_password" name="imap_password" value="" placeholder="<?= !empty($config['imap_password']) ? '•••••••• (Saved — leave blank to keep)' : 'Uses SMTP Password if blank' ?>">
        </div>
      </div>

      <div class="form-section-title">Admin Account Credentials</div>
      <div class="form-row-2">
        <div class="form-group">
          <label for="admin_name">Admin Display Name</label>
          <input type="text" id="admin_name" name="admin_name" value="<?= htmlspecialchars((string) ($config['admin_name'] ?? 'Avenora Admin')) ?>" required>
        </div>
        <div class="form-group">
          <label for="admin_email">Admin Login Email</label>
          <input type="email" id="admin_email" name="admin_email" value="<?= htmlspecialchars((string) ($config['admin_email'] ?? 'admin@thelankannomad.com')) ?>" required>
        </div>
      </div>

      <div class="form-group">
        <label for="new_password">Change Admin Password <small>(leave blank to keep current password)</small></label>
        <input type="password" id="new_password" name="new_password" minlength="8" placeholder="Minimum 8 characters">
      </div>

      <div class="form-actions">
        <button type="submit" class="btn-admin btn-admin--primary">Save Settings</button>
      </div>
    </form>
  </section>

  <!-- Test Website Mail Card -->
  <section class="admin-card admin-card--compact">
    <h2>Send Test Website Email</h2>
    <p class="card-desc">Verify that your website mail (<strong><?= htmlspecialchars((string) ($config['mail_from_email'] ?? 'info@thelankannomad.com')) ?></strong>) can deliver messages using the active driver.</p>

    <form method="POST" action="<?= url('/admin/settings/test-mail') ?>" class="settings-form">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
      <div class="form-group">
        <label for="test_email">Recipient Email</label>
        <input type="email" id="test_email" name="test_email" required placeholder="you@example.com">
      </div>
      <button type="submit" class="btn-admin btn-admin--secondary btn-admin--full">Send Test Email</button>
    </form>
  </section>
</div>
