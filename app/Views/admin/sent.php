<section class="admin-page-header">
  <div>
    <h1>Sent Website Mails</h1>
    <p>Audit log of all admin replies and automated consultation notifications sent from <strong><?= htmlspecialchars($mailFromEmail) ?></strong>.</p>
  </div>
  <a href="<?= url('/admin') ?>" class="btn-admin btn-admin--secondary">&larr; Back to Inbox</a>
</section>

<section class="admin-card">
  <?php if (empty($emails)): ?>
    <div class="inbox-empty">
      <p>No sent emails recorded yet.</p>
    </div>
  <?php else: ?>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Timestamp</th>
            <th>Type</th>
            <th>Recipient</th>
            <th>Subject</th>
            <th>Status</th>
            <th>Preview</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($emails as $mail): ?>
            <?php
              $isAdminReply = (($mail['type'] ?? '') === 'ADMIN_REPLY');
              $statusText = (string) ($mail['mail_sent_status'] ?? 'LOGGED');
              $isDelivered = strpos($statusText, 'SENT_') === 0;
            ?>
            <tr>
              <td class="nowrap"><?= htmlspecialchars((string) ($mail['timestamp'] ?? '')) ?></td>
              <td>
                <span class="type-badge type-badge--<?= $isAdminReply ? 'reply' : 'enquiry' ?>">
                  <?= $isAdminReply ? 'Admin Reply' : 'System Notification' ?>
                </span>
              </td>
              <td>
                <strong><?= htmlspecialchars((string) ($mail['client_name'] ?? '')) ?></strong><br>
                <small><?= htmlspecialchars((string) ($mail['to'] ?? ($mail['client_email'] ?? ''))) ?></small>
              </td>
              <td>
                <div class="table-subject"><?= htmlspecialchars((string) ($mail['subject'] ?? '')) ?></div>
                <?php if (!empty($mail['message'])): ?>
                  <small class="table-excerpt"><?= htmlspecialchars(mb_strimwidth((string) $mail['message'], 0, 90, '...')) ?></small>
                <?php endif; ?>
              </td>
              <td>
                <span class="status-pill status-pill--<?= $isDelivered ? 'replied' : 'read' ?>">
                  <?= htmlspecialchars($statusText) ?>
                </span>
              </td>
              <td class="nowrap">
                <?php if (!empty($mail['snapshot'])): ?>
                  <a href="<?= url('/admin/email-preview?file=' . urlencode((string) $mail['snapshot'])) ?>" target="_blank" class="btn-admin btn-admin--ghost btn-admin--sm">
                    View HTML
                  </a>
                <?php else: ?>
                  <span class="text-muted">&mdash;</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
