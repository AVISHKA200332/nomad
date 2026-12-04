<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?= htmlspecialchars($metaTitle ?? 'Admin Portal | The Lankan Nomad') ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= asset('assets/images/logo/favicon.svg') ?>?v=3">
  <link rel="shortcut icon" href="<?= asset('favicon.ico') ?>?v=3">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('assets/css/variables.css') ?>?v=6.1">
  <link rel="stylesheet" href="<?= asset('assets/css/reset.css') ?>?v=6.0">
  <link rel="stylesheet" href="<?= asset('assets/css/pages/admin.css') ?>?v=1.0">
</head>
<body class="admin-body" data-csrf="<?= htmlspecialchars($csrfToken ?? '') ?>" data-base="<?= htmlspecialchars(url('')) ?>">
  <div class="admin-shell">
    <!-- Sidebar -->
    <aside class="admin-sidebar" id="adminSidebar">
      <div class="admin-brand">
        <a href="<?= url('/admin') ?>" class="admin-brand-link">
          <span class="admin-brand-mark">LN</span>
          <span class="admin-brand-text">
            <strong>The Lankan Nomad</strong>
            <small>Admin Portal</small>
          </span>
        </a>
        <button type="button" class="admin-sidebar-close" id="sidebarCloseBtn" aria-label="Close navigation">&times;</button>
      </div>

      <nav class="admin-nav" aria-label="Admin Navigation">
        <span class="admin-nav-group">Messages</span>
        <a href="<?= url('/admin?type=webmail') ?>" class="admin-nav-item <?= ($adminSection ?? '') === 'webmail' ? 'is-active' : '' ?>">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
          <span>Company Webmail</span>
          <span class="admin-nav-pill" id="navWebmailCount"><?= (int) ($stats['webmail'] ?? 0) ?></span>
        </a>
        <a href="<?= url('/admin?type=all') ?>" class="admin-nav-item <?= ($adminSection ?? '') === 'inbox' ? 'is-active' : '' ?>">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"></polyline><path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"></path></svg>
          <span>All Inbox</span>
          <span class="admin-nav-badge" id="navUnreadCount"><?= (int) ($stats['unread'] ?? 0) ?></span>
        </a>
        <a href="<?= url('/admin?type=enquiry') ?>" class="admin-nav-item <?= ($adminSection ?? '') === 'enquiries' ? 'is-active' : '' ?>">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
          <span>Stay Enquiries</span>
          <span class="admin-nav-pill" id="navEnquiryCount"><?= (int) ($stats['enquiry'] ?? 0) ?></span>
        </a>
        <a href="<?= url('/admin?type=feedback') ?>" class="admin-nav-item <?= ($adminSection ?? '') === 'feedback' ? 'is-active' : '' ?>">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
          <span>Guide Feedback</span>
          <span class="admin-nav-pill" id="navFeedbackCount"><?= (int) ($stats['feedback'] ?? 0) ?></span>
        </a>

        <span class="admin-nav-group">Website Mail</span>
        <a href="<?= url('/admin/sent') ?>" class="admin-nav-item <?= ($adminSection ?? '') === 'sent' ? 'is-active' : '' ?>">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
          <span>Sent Replies &amp; Mails</span>
        </a>
        <a href="<?= url('/admin/settings') ?>" class="admin-nav-item <?= ($adminSection ?? '') === 'settings' ? 'is-active' : '' ?>">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
          <span>Mail &amp; Settings</span>
        </a>
      </nav>

      <div class="admin-sidebar-footer">
        <a href="<?= url('/') ?>" target="_blank" rel="noopener" class="admin-nav-item">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
          <span>View Live Site</span>
        </a>
        <form method="POST" action="<?= url('/admin/logout') ?>" class="admin-logout-form">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
          <button type="submit" class="admin-nav-item admin-logout-btn">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
            <span>Sign Out</span>
          </button>
        </form>
      </div>
    </aside>

    <!-- Main Content Area -->
    <div class="admin-main">
      <header class="admin-topbar">
        <div class="admin-topbar-left">
          <button type="button" class="admin-menu-btn" id="sidebarOpenBtn" aria-label="Open navigation">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
          </button>
          <div class="admin-mail-chip" title="Outgoing website email address">
            <span class="status-dot"></span>
            <span>Website Mail: <strong><?= htmlspecialchars($mailFromEmail ?? 'info@thelankannomad.com') ?></strong></span>
            <span class="driver-tag"><?= strtoupper(htmlspecialchars($mailDriver ?? 'mail')) ?></span>
          </div>
        </div>
        <div class="admin-topbar-right">
          <div class="admin-user-pill">
            <span class="user-avatar"><?= strtoupper(substr((string) ($adminName ?? 'A'), 0, 1)) ?></span>
            <div class="user-meta">
              <strong><?= htmlspecialchars($adminName ?? 'Admin') ?></strong>
              <small><?= htmlspecialchars($adminEmail ?? '') ?></small>
            </div>
          </div>
        </div>
      </header>

      <?php if (!empty($flash)): ?>
        <div class="admin-flash admin-flash--<?= htmlspecialchars($flash['type'] ?? 'info') ?>" role="alert">
          <span><?= htmlspecialchars($flash['message'] ?? '') ?></span>
          <button type="button" class="flash-close" onclick="this.parentElement.remove()">&times;</button>
        </div>
      <?php endif; ?>

      <div class="admin-content">
        <?= $content ?>
      </div>
    </div>
  </div>

  <!-- Toast Notification Container -->
  <div class="admin-toast-stack" id="adminToastStack" aria-live="polite"></div>

  <!-- Delete Confirmation Modal -->
  <div class="admin-modal-backdrop" id="deleteConfirmModal" hidden>
    <div class="admin-modal" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
      <div class="admin-modal-header">
        <h3 id="deleteModalTitle">Confirm Deletion</h3>
        <button type="button" class="admin-modal-close" id="deleteModalCancelX">&times;</button>
      </div>
      <div class="admin-modal-body">
        <p id="deleteModalMessage">Are you sure you want to permanently delete this message? This action cannot be undone.</p>
      </div>
      <div class="admin-modal-footer">
        <button type="button" class="btn-admin btn-admin--ghost" id="deleteModalCancel">Cancel</button>
        <button type="button" class="btn-admin btn-admin--danger" id="deleteModalConfirm">Delete Permanently</button>
      </div>
    </div>
  </div>

  <script src="<?= asset('assets/js/modules/admin.js') ?>?v=1.0"></script>
</body>
</html>
