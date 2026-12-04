<?php
$activeId = $activeMessage['id'] ?? '';
$typeFilter = $filters['type'] ?? 'all';
$statusFilter = $filters['status'] ?? 'all';
$searchQuery = $filters['search'] ?? '';
?>

<!-- KPI Summary Cards -->
<?php if (!empty($imapError)): ?>
  <div class="admin-flash admin-flash--warning" style="margin:0 0 16px;" role="alert">
    <span><strong>Company Webmail IMAP Notice:</strong> <?= htmlspecialchars($imapError) ?> &mdash; Check your IMAP Host/Port in <a href="<?= url('/admin/settings') ?>" style="color:inherit;font-weight:600;">Mail &amp; Settings</a>.</span>
  </div>
<?php endif; ?>

<section class="admin-kpi-grid" aria-label="Message Statistics">
  <div class="kpi-card">
    <div class="kpi-label">Total Messages</div>
    <div class="kpi-value" id="statTotal"><?= (int) ($stats['total'] ?? 0) ?></div>
    <div class="kpi-sub">Enquiries &amp; Feedback</div>
  </div>
  <div class="kpi-card kpi-card--accent">
    <div class="kpi-label">Unread</div>
    <div class="kpi-value" id="statUnread"><?= (int) ($stats['unread'] ?? 0) ?></div>
    <div class="kpi-sub">Awaiting review</div>
  </div>
  <div class="kpi-card kpi-card--success">
    <div class="kpi-label">Replied</div>
    <div class="kpi-value" id="statReplied"><?= (int) ($stats['replied'] ?? 0) ?></div>
    <div class="kpi-sub">Answered via website mail</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Read / Pending</div>
    <div class="kpi-value" id="statRead"><?= (int) ($stats['read'] ?? 0) ?></div>
    <div class="kpi-sub">Opened, not replied yet</div>
  </div>
</section>

<!-- Filter & Search Toolbar -->
<section class="admin-toolbar">
  <form method="GET" action="<?= url('/admin') ?>" class="toolbar-filters">
    <div class="toolbar-search">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
      <input type="search" name="q" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="Search name, email, destination, message...">
    </div>

    <select name="type" onchange="this.form.submit()" aria-label="Filter by message type">
      <option value="all" <?= $typeFilter === 'all' ? 'selected' : '' ?>>All Types</option>
      <option value="webmail" <?= $typeFilter === 'webmail' ? 'selected' : '' ?>>Company Webmail (Live)</option>
      <option value="enquiry" <?= $typeFilter === 'enquiry' ? 'selected' : '' ?>>Stay Enquiries (Form)</option>
      <option value="feedback" <?= $typeFilter === 'feedback' ? 'selected' : '' ?>>Guide Feedback (Form)</option>
    </select>

    <select name="status" onchange="this.form.submit()" aria-label="Filter by status">
      <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Statuses</option>
      <option value="unread" <?= $statusFilter === 'unread' ? 'selected' : '' ?>>Unread</option>
      <option value="read" <?= $statusFilter === 'read' ? 'selected' : '' ?>>Read</option>
      <option value="replied" <?= $statusFilter === 'replied' ? 'selected' : '' ?>>Replied</option>
    </select>

    <button type="submit" class="btn-admin btn-admin--secondary">Filter</button>
    <?php if ($typeFilter !== 'all' || $statusFilter !== 'all' || $searchQuery !== ''): ?>
      <a href="<?= url('/admin') ?>" class="btn-admin btn-admin--ghost">Reset</a>
    <?php endif; ?>
  </form>

  <div class="toolbar-bulk" id="bulkActionBar" hidden>
    <span id="bulkSelectedCount">0 selected</span>
    <button type="button" class="btn-admin btn-admin--danger btn-admin--sm" id="bulkDeleteBtn">Delete Selected</button>
  </div>
</section>

<!-- Split-Pane Inbox -->
<section class="inbox-workspace">
  <!-- Left: Message List -->
  <div class="inbox-list-panel">
    <div class="inbox-list-header">
      <label class="checkbox-wrap">
        <input type="checkbox" id="selectAllMessages">
        <span>Select all (<?= count($messages) ?>)</span>
      </label>
    </div>

    <div class="inbox-list" id="messageList">
      <?php if (empty($messages)): ?>
        <div class="inbox-empty">
          <p>No messages match your current filters.</p>
        </div>
      <?php else: ?>
        <?php foreach ($messages as $msg): ?>
          <?php
            $isActive = ($msg['id'] === $activeId);
            $statusClass = 'status-' . $msg['status'];
          ?>
          <article class="msg-row <?= $isActive ? 'is-selected' : '' ?> <?= $statusClass ?>" data-id="<?= htmlspecialchars($msg['id']) ?>">
            <div class="msg-row-check">
              <input type="checkbox" class="msg-checkbox" value="<?= htmlspecialchars($msg['id']) ?>" aria-label="Select message from <?= htmlspecialchars($msg['sender_name']) ?>">
            </div>
            <button type="button" class="msg-row-btn" data-select-id="<?= htmlspecialchars($msg['id']) ?>">
              <div class="msg-row-top">
                <span class="msg-sender"><?= htmlspecialchars($msg['sender_name']) ?></span>
                <span class="msg-time"><?= htmlspecialchars(substr($msg['timestamp'], 0, 16)) ?></span>
              </div>
              <div class="msg-row-subject">
                <span class="type-badge type-badge--<?= htmlspecialchars($msg['type']) ?>">
                  <?= $msg['type'] === 'webmail' ? 'Webmail' : ($msg['type'] === 'enquiry' ? 'Enquiry' : 'Feedback') ?>
                </span>
                <span class="status-pill status-pill--<?= htmlspecialchars($msg['status']) ?>" data-status-pill="<?= htmlspecialchars($msg['id']) ?>">
                  <?= ucfirst(htmlspecialchars($msg['status'])) ?>
                </span>
              </div>
              <div class="msg-row-preview">
                <?= htmlspecialchars($msg['subject_preview']) ?>
                <?php if ($msg['message'] !== ''): ?>
                  &mdash; <?= htmlspecialchars(mb_strimwidth($msg['message'], 0, 72, '...')) ?>
                <?php endif; ?>
              </div>
            </button>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- Right: Message Detail & Reply Composer -->
  <div class="inbox-detail-panel" id="messageDetailPanel">
    <?php if (!$activeMessage): ?>
      <div class="detail-empty">
        <div class="detail-empty-icon">&#9993;</div>
        <h3>Select a message to read &amp; reply</h3>
        <p>Choose any incoming enquiry or feedback from the list to view full details, reply via website mail (<strong><?= htmlspecialchars($mailFromEmail) ?></strong>), or delete it.</p>
      </div>
    <?php else: ?>
      <?php
        $raw = $activeMessage['raw'] ?? [];
        $defaultSubject = 'Re: ' . $activeMessage['subject_preview'] . ' - The Lankan Nomad';
      ?>
      <div class="detail-header">
        <div class="detail-header-info">
          <button type="button" class="btn-admin btn-admin--ghost btn-admin--sm mobile-back-btn" id="mobileBackToListBtn">
            &larr; Back to Messages
          </button>
          <div class="detail-badges">
            <span class="type-badge type-badge--<?= htmlspecialchars($activeMessage['type']) ?>">
              <?= $activeMessage['type'] === 'webmail' ? 'Company Webmail' : ($activeMessage['type'] === 'enquiry' ? 'Stay Enquiry' : 'Guide Feedback') ?>
            </span>
            <span class="status-pill status-pill--<?= htmlspecialchars($activeMessage['status']) ?>" id="detailStatusPill">
              <?= ucfirst(htmlspecialchars($activeMessage['status'])) ?>
            </span>
          </div>
          <h2 id="detailSenderName"><?= htmlspecialchars($activeMessage['sender_name']) ?></h2>
          <p class="detail-meta-line" id="detailMetaLine">
            <?php $shownEmail = $activeMessage['display_email'] ?? $activeMessage['sender_email']; ?>
            <a href="mailto:<?= htmlspecialchars($activeMessage['sender_email']) ?>"><?= htmlspecialchars($shownEmail) ?></a>
            &middot; Received <?= htmlspecialchars($activeMessage['timestamp']) ?>
          </p>
        </div>

        <div class="detail-actions">
          <button type="button" class="btn-admin btn-admin--ghost btn-admin--sm" id="detailToggleReadBtn" data-id="<?= htmlspecialchars($activeMessage['id']) ?>" data-next-status="<?= $activeMessage['status'] === 'unread' ? 'read' : 'unread' ?>">
            <?= $activeMessage['status'] === 'unread' ? 'Mark as Read' : 'Mark Unread' ?>
          </button>
          <button type="button" class="btn-admin btn-admin--danger btn-admin--sm" id="detailDeleteBtn" data-id="<?= htmlspecialchars($activeMessage['id']) ?>" data-name="<?= htmlspecialchars($activeMessage['sender_name']) ?>">
            Delete
          </button>
        </div>
      </div>

      <!-- Structured Details Grid -->
      <div class="detail-body" id="detailBodyContent">
        <?php if ($activeMessage['type'] === 'webmail'): ?>
          <div class="detail-facts-grid">
            <div class="fact-item"><span>Subject</span><strong><?= htmlspecialchars($raw['subject'] ?? $activeMessage['subject_preview']) ?></strong></div>
            <div class="fact-item"><span>From</span><strong><?= htmlspecialchars(($raw['from'] ?? '') !== '' ? $raw['from'] : $activeMessage['sender_email']) ?></strong></div>
            <?php if (!empty($raw['reply_to'])): ?>
              <div class="fact-item"><span>Reply-To (Client)</span><strong><?= htmlspecialchars($raw['reply_to_display'] ?? $raw['reply_to']) ?></strong></div>
            <?php endif; ?>
            <div class="fact-item"><span>To</span><strong><?= htmlspecialchars(($raw['to'] ?? '') !== '' ? $raw['to'] : $mailFromEmail) ?></strong></div>
          </div>
        <?php elseif ($activeMessage['type'] === 'enquiry'): ?>
          <div class="detail-facts-grid">
            <div class="fact-item"><span>Country</span><strong><?= htmlspecialchars($raw['country'] ?? 'N/A') ?></strong></div>
            <div class="fact-item"><span>WhatsApp / Phone</span><strong><?= htmlspecialchars(($raw['whatsapp'] ?? '') !== '' ? $raw['whatsapp'] : 'N/A') ?></strong></div>
            <div class="fact-item"><span>Arrival Date</span><strong><?= htmlspecialchars($raw['arrival_date'] ?? 'N/A') ?></strong></div>
            <div class="fact-item"><span>Length of Stay</span><strong><?= htmlspecialchars($raw['length_of_stay'] ?? 'N/A') ?></strong></div>
            <div class="fact-item"><span>Travellers</span><strong><?= htmlspecialchars($raw['travellers'] ?? 'N/A') ?></strong></div>
            <div class="fact-item"><span>Destination</span><strong><?= htmlspecialchars($raw['destination'] ?? 'N/A') ?></strong></div>
            <?php if (!empty($raw['budget'])): ?>
              <div class="fact-item"><span>Budget</span><strong><?= htmlspecialchars($raw['budget']) ?></strong></div>
            <?php endif; ?>
            <?php if (!empty($raw['accommodation_type'])): ?>
              <div class="fact-item"><span>Accommodation</span><strong><?= htmlspecialchars($raw['accommodation_type']) ?></strong></div>
            <?php endif; ?>
            <?php if (!empty($raw['work_requirements'])): ?>
              <div class="fact-item"><span>Work Setup</span><strong><?= htmlspecialchars($raw['work_requirements']) ?></strong></div>
            <?php endif; ?>
            <?php if (!empty($raw['accessibility'])): ?>
              <div class="fact-item"><span>Accessibility</span><strong><?= htmlspecialchars($raw['accessibility']) ?></strong></div>
            <?php endif; ?>
          </div>
          <?php if (!empty($raw['help_with']) && is_array($raw['help_with'])): ?>
            <div class="detail-tags-row">
              <span class="fact-label">Needs Help With:</span>
              <?php foreach ($raw['help_with'] as $hw): ?>
                <span class="info-chip"><?= htmlspecialchars((string) $hw) ?></span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        <?php else: ?>
          <div class="detail-facts-grid">
            <div class="fact-item"><span>Topic Area</span><strong><?= htmlspecialchars($raw['topic_area'] ?? 'General') ?></strong></div>
            <div class="fact-item"><span>Rating</span><strong><?= (int) ($raw['rating'] ?? 0) ?> / 5 Stars</strong></div>
          </div>
        <?php endif; ?>

        <div class="detail-message-box">
          <h4>Client Message</h4>
          <?php if (!empty($activeMessage['html_body'])): ?>
            <iframe class="email-html-frame" sandbox="" referrerpolicy="no-referrer" srcdoc="<?= htmlspecialchars((string) $activeMessage['html_body']) ?>"></iframe>
          <?php else: ?>
            <p><?= $activeMessage['message'] !== '' ? nl2br(htmlspecialchars($activeMessage['message'])) : '<em>No additional message text provided.</em>' ?></p>
          <?php endif; ?>
        </div>

        <!-- Reply History -->
        <div class="detail-replies" id="detailRepliesSection" <?= empty($activeMessage['replies']) ? 'hidden' : '' ?>>
          <h4>Sent Replies (<span id="detailReplyCount"><?= count($activeMessage['replies'] ?? []) ?></span>)</h4>
          <div class="reply-history-list" id="detailReplyList">
            <?php foreach ($activeMessage['replies'] ?? [] as $rep): ?>
              <div class="reply-history-card">
                <div class="reply-history-head">
                  <strong><?= htmlspecialchars($rep['subject'] ?? 'Reply') ?></strong>
                  <span><?= htmlspecialchars($rep['timestamp'] ?? '') ?> &middot; <?= htmlspecialchars($rep['status'] ?? '') ?></span>
                </div>
                <p><?= nl2br(htmlspecialchars($rep['body'] ?? '')) ?></p>
                <?php if (!empty($rep['snapshot'])): ?>
                  <a href="<?= url('/admin/email-preview?file=' . urlencode($rep['snapshot'])) ?>" target="_blank" class="reply-snapshot-link">View Sent HTML Email &rarr;</a>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Website Mail Reply Composer -->
        <div class="reply-composer">
          <div class="reply-composer-header">
            <h4>Reply via Website Mail</h4>
            <span class="from-badge">From: <?= htmlspecialchars($mailFromEmail) ?></span>
          </div>

          <div class="quick-templates">
            <span>Quick Templates:</span>
            <button type="button" class="template-chip" data-template="consultation">Consultation Welcome</button>
            <button type="button" class="template-chip" data-template="availability">Request More Details</button>
            <button type="button" class="template-chip" data-template="feedback">Thank for Feedback</button>
          </div>

          <form id="replyForm" method="POST" action="<?= url('/admin/messages/reply') ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
            <input type="hidden" name="id" id="replyMessageId" value="<?= htmlspecialchars($activeMessage['id']) ?>">

            <div class="form-row-2">
              <div class="form-group">
                <label for="replyTo">To</label>
                <input type="text" id="replyTo" value="<?= htmlspecialchars($activeMessage['sender_name'] . ' <' . ($activeMessage['display_email'] ?? $activeMessage['sender_email']) . '>') ?>" readonly>
              </div>
              <div class="form-group">
                <label for="replySubject">Subject</label>
                <input type="text" id="replySubject" name="subject" value="<?= htmlspecialchars($defaultSubject) ?>" required>
              </div>
            </div>

            <div class="form-group">
              <label for="replyBody">Message</label>
              <textarea id="replyBody" name="reply_body" rows="6" required placeholder="Write your personal reply to the client..."></textarea>
            </div>

            <div class="reply-composer-actions">
              <button type="submit" class="btn-admin btn-admin--primary" id="sendReplyBtn">
                Send Reply via Website Mail
              </button>
            </div>
          </form>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>
