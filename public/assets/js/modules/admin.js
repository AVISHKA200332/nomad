/**
 * The Lankan Nomad - Admin Portal Interactive Console
 * Handles AJAX message viewing, replying via website mail, deleting, and bulk actions.
 */
(function () {
  'use strict';

  const body = document.body;
  const csrfToken = body.dataset.csrf || '';
  const baseUrl = (body.dataset.base || '').replace(/\/+$/, '');

  const buildUrl = (path) => {
    const clean = path.startsWith('/') ? path : '/' + path;
    return baseUrl + clean;
  };

  // Sidebar mobile toggle
  const sidebar = document.getElementById('adminSidebar');
  const openBtn = document.getElementById('sidebarOpenBtn');
  const closeBtn = document.getElementById('sidebarCloseBtn');
  if (openBtn && sidebar) {
    openBtn.addEventListener('click', () => sidebar.classList.add('is-open'));
  }
  if (closeBtn && sidebar) {
    closeBtn.addEventListener('click', () => sidebar.classList.remove('is-open'));
  }

  // Toast helper
  const toastStack = document.getElementById('adminToastStack');
  function showToast(message, type = 'info') {
    if (!toastStack) return;
    const toast = document.createElement('div');
    toast.className = `admin-toast admin-toast--${type}`;
    toast.textContent = message;
    toastStack.appendChild(toast);
    setTimeout(() => {
      toast.remove();
    }, 4500);
  }

  // Update KPI & sidebar counters
  function updateStats(stats) {
    if (!stats) return;
    const map = {
      statTotal: stats.total,
      statUnread: stats.unread,
      statReplied: stats.replied,
      statRead: stats.read,
      navUnreadCount: stats.unread,
      navWebmailCount: stats.webmail,
      navEnquiryCount: stats.enquiry,
      navFeedbackCount: stats.feedback,
    };
    Object.entries(map).forEach(([elId, val]) => {
      const el = document.getElementById(elId);
      if (el && val !== undefined) el.textContent = val;
    });
  }

  // Escape HTML safely
  function esc(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function nl2br(str) {
    return esc(str).replace(/\r\n|\r|\n/g, '<br>');
  }

  // Delete confirmation modal
  const deleteModal = document.getElementById('deleteConfirmModal');
  const deleteModalMsg = document.getElementById('deleteModalMessage');
  const deleteConfirmBtn = document.getElementById('deleteModalConfirm');
  const deleteCancelBtn = document.getElementById('deleteModalCancel');
  const deleteCancelX = document.getElementById('deleteModalCancelX');
  let pendingDeleteCallback = null;

  function openDeleteModal(text, onConfirm) {
    if (!deleteModal) {
      if (window.confirm(text)) onConfirm();
      return;
    }
    deleteModalMsg.textContent = text;
    pendingDeleteCallback = onConfirm;
    deleteModal.hidden = false;
  }

  function closeDeleteModal() {
    if (deleteModal) deleteModal.hidden = true;
    pendingDeleteCallback = null;
  }

  if (deleteCancelBtn) deleteCancelBtn.addEventListener('click', closeDeleteModal);
  if (deleteCancelX) deleteCancelX.addEventListener('click', closeDeleteModal);
  if (deleteConfirmBtn) {
    deleteConfirmBtn.addEventListener('click', () => {
      const cb = pendingDeleteCallback;
      closeDeleteModal();
      if (typeof cb === 'function') cb();
    });
  }

  // Render active message into detail panel
  let currentMessage = null;

  function renderDetail(msg) {
    currentMessage = msg;
    const panel = document.getElementById('messageDetailPanel');
    if (!panel) return;

    if (!msg) {
      panel.innerHTML = `
        <div class="detail-empty">
          <div class="detail-empty-icon">&#9993;</div>
          <h3>Select a message to read &amp; reply</h3>
          <p>Choose any incoming enquiry or feedback from the list to view full details, reply via website mail, or delete it.</p>
        </div>`;
      return;
    }

    const raw = msg.raw || {};
    const typeLabel = msg.type === 'webmail' ? 'Company Webmail' : (msg.type === 'enquiry' ? 'Stay Enquiry' : 'Guide Feedback');
    const statusLabel = msg.status.charAt(0).toUpperCase() + msg.status.slice(1);
    const defaultSubject = msg.type === 'webmail'
      ? `Re: ${raw.subject || msg.subject_preview}`
      : `Re: ${msg.subject_preview} - The Lankan Nomad`;

    let factsHtml = '';
    if (msg.type === 'webmail') {
      const wFacts = [
        ['Subject', raw.subject || msg.subject_preview],
        ['From', raw.from || msg.sender_email],
      ];
      if (raw.reply_to) wFacts.push(['Reply-To (Client)', raw.reply_to_display || raw.reply_to]);
      wFacts.push(['To', raw.to || 'info@thelankannomad.com']);
      factsHtml = `<div class="detail-facts-grid">${wFacts
        .map(([k, v]) => `<div class="fact-item"><span>${esc(k)}</span><strong>${esc(v)}</strong></div>`)
        .join('')}</div>`;
    } else if (msg.type === 'enquiry') {
      const facts = [
        ['Country', raw.country || 'N/A'],
        ['WhatsApp / Phone', raw.whatsapp || 'N/A'],
        ['Arrival Date', raw.arrival_date || 'N/A'],
        ['Length of Stay', raw.length_of_stay || 'N/A'],
        ['Travellers', raw.travellers || 'N/A'],
        ['Destination', raw.destination || 'N/A'],
      ];
      if (raw.budget) facts.push(['Budget', raw.budget]);
      if (raw.accommodation_type) facts.push(['Accommodation', raw.accommodation_type]);
      if (raw.work_requirements) facts.push(['Work Setup', raw.work_requirements]);
      if (raw.accessibility) facts.push(['Accessibility', raw.accessibility]);

      factsHtml = `<div class="detail-facts-grid">${facts
        .map(([k, v]) => `<div class="fact-item"><span>${esc(k)}</span><strong>${esc(v)}</strong></div>`)
        .join('')}</div>`;

      if (Array.isArray(raw.help_with) && raw.help_with.length > 0) {
        factsHtml += `<div class="detail-tags-row"><span class="fact-label">Needs Help With:</span>${raw.help_with
          .map((hw) => `<span class="info-chip">${esc(hw)}</span>`)
          .join('')}</div>`;
      }
    } else {
      factsHtml = `<div class="detail-facts-grid">
        <div class="fact-item"><span>Topic Area</span><strong>${esc(raw.topic_area || 'General')}</strong></div>
        <div class="fact-item"><span>Rating</span><strong>${Number(raw.rating || 0)} / 5 Stars</strong></div>
      </div>`;
    }

    const replies = Array.isArray(msg.replies) ? msg.replies : [];
    const repliesHtml = replies
      .map(
        (rep) => `
      <div class="reply-history-card">
        <div class="reply-history-head">
          <strong>${esc(rep.subject || 'Reply')}</strong>
          <span>${esc(rep.timestamp || '')} &middot; ${esc(rep.status || '')}</span>
        </div>
        <p>${nl2br(rep.body || '')}</p>
        ${rep.snapshot ? `<a href="${esc(buildUrl('/admin/email-preview?file=' + encodeURIComponent(rep.snapshot)))}" target="_blank" class="reply-snapshot-link">View Sent HTML Email &rarr;</a>` : ''}
      </div>`
      )
      .join('');

    const mailChipStrong = document.querySelector('.admin-mail-chip strong');
    const fromMail = mailChipStrong ? mailChipStrong.textContent : 'info@thelankannomad.com';

    panel.innerHTML = `
      <div class="detail-header">
        <div class="detail-header-info">
          <div class="detail-badges">
            <span class="type-badge type-badge--${esc(msg.type)}">${esc(typeLabel)}</span>
            <span class="status-pill status-pill--${esc(msg.status)}" id="detailStatusPill">${esc(statusLabel)}</span>
          </div>
          <h2 id="detailSenderName">${esc(msg.sender_name)}</h2>
          <p class="detail-meta-line">
            <a href="mailto:${esc(msg.sender_email)}">${esc(msg.display_email || msg.sender_email)}</a>
            &middot; Received ${esc(msg.timestamp)}
          </p>
        </div>
        <div class="detail-actions">
          <button type="button" class="btn-admin btn-admin--ghost btn-admin--sm" id="detailToggleReadBtn" data-id="${esc(msg.id)}" data-next-status="${msg.status === 'unread' ? 'read' : 'unread'}">
            ${msg.status === 'unread' ? 'Mark as Read' : 'Mark Unread'}
          </button>
          <button type="button" class="btn-admin btn-admin--danger btn-admin--sm" id="detailDeleteBtn" data-id="${esc(msg.id)}" data-name="${esc(msg.sender_name)}">
            Delete
          </button>
        </div>
      </div>
      <div class="detail-body">
        ${factsHtml}
        <div class="detail-message-box">
          <h4>Client Message</h4>
          ${
            msg.html_body
              ? `<iframe class="email-html-frame" sandbox="" referrerpolicy="no-referrer" srcdoc="${esc(msg.html_body)}"></iframe>`
              : `<p>${msg.message ? nl2br(msg.message) : '<em>No additional message text provided.</em>'}</p>`
          }
        </div>
        <div class="detail-replies" id="detailRepliesSection" ${replies.length === 0 ? 'hidden' : ''}>
          <h4>Sent Replies (<span id="detailReplyCount">${replies.length}</span>)</h4>
          <div class="reply-history-list" id="detailReplyList">${repliesHtml}</div>
        </div>
        <div class="reply-composer">
          <div class="reply-composer-header">
            <h4>Reply via Website Mail</h4>
            <span class="from-badge">From: ${esc(fromMail)}</span>
          </div>
          <div class="quick-templates">
            <span>Quick Templates:</span>
            <button type="button" class="template-chip" data-template="consultation">Consultation Welcome</button>
            <button type="button" class="template-chip" data-template="availability">Request More Details</button>
            <button type="button" class="template-chip" data-template="feedback">Thank for Feedback</button>
          </div>
          <form id="replyForm" method="POST" action="${esc(buildUrl('/admin/messages/reply'))}">
            <input type="hidden" name="csrf_token" value="${esc(csrfToken)}">
            <input type="hidden" name="id" id="replyMessageId" value="${esc(msg.id)}">
            <div class="form-row-2">
              <div class="form-group">
                <label for="replyTo">To</label>
                <input type="text" id="replyTo" value="${esc(msg.sender_name + ' <' + (msg.display_email || msg.sender_email) + '>')}" readonly>
              </div>
              <div class="form-group">
                <label for="replySubject">Subject</label>
                <input type="text" id="replySubject" name="subject" value="${esc(defaultSubject)}" required>
              </div>
            </div>
            <div class="form-group">
              <label for="replyBody">Message</label>
              <textarea id="replyBody" name="reply_body" rows="6" required placeholder="Write your personal reply to the client..."></textarea>
            </div>
            <div class="reply-composer-actions">
              <button type="submit" class="btn-admin btn-admin--primary" id="sendReplyBtn">Send Reply via Website Mail</button>
            </div>
          </form>
        </div>
      </div>`;

    bindDetailEvents();
  }

  // Update row status pill in the left list
  function updateRowStatus(id, status) {
    const row = document.querySelector(`.msg-row[data-id="${CSS.escape(id)}"]`);
    if (!row) return;
    row.classList.remove('status-unread', 'status-read', 'status-replied');
    row.classList.add(`status-${status}`);
    const pill = row.querySelector(`[data-status-pill="${CSS.escape(id)}"]`);
    if (pill) {
      pill.className = `status-pill status-pill--${status}`;
      pill.textContent = status.charAt(0).toUpperCase() + status.slice(1);
    }
  }

  // Mobile back-to-list button
  document.addEventListener('click', (e) => {
    if (e.target.closest('#mobileBackToListBtn')) {
      const workspace = document.querySelector('.inbox-workspace');
      if (workspace) workspace.classList.remove('is-mobile-detail');
    }
  });

  // Click on message row to load details
  const messageList = document.getElementById('messageList');
  if (messageList) {
    messageList.addEventListener('click', async (e) => {
      const btn = e.target.closest('[data-select-id]');
      if (!btn) return;
      const id = btn.getAttribute('data-select-id');
      if (!id) return;

      document.querySelectorAll('.msg-row.is-selected').forEach((r) => r.classList.remove('is-selected'));
      const row = btn.closest('.msg-row');
      if (row) row.classList.add('is-selected');

      const workspace = document.querySelector('.inbox-workspace');
      if (workspace) workspace.classList.add('is-mobile-detail');

      try {
        const res = await fetch(buildUrl('/admin/message?id=' + encodeURIComponent(id)), {
          headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        const data = await res.json();
        if (data.success && data.message) {
          updateRowStatus(id, data.message.status);
          updateStats(data.stats);
          renderDetail(data.message);
        } else {
          showToast(data.message || 'Could not load message.', 'error');
        }
      } catch (err) {
        showToast('Network error loading message.', 'error');
      }
    });
  }

  // Bind detail panel buttons & reply form
  function bindDetailEvents() {
    const replyForm = document.getElementById('replyForm');
    if (replyForm) {
      replyForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const sendBtn = document.getElementById('sendReplyBtn');
        const origText = sendBtn ? sendBtn.textContent : '';
        if (sendBtn) {
          sendBtn.disabled = true;
          sendBtn.textContent = 'Sending via Website Mail...';
        }

        try {
          const formData = new FormData(replyForm);
          const res = await fetch(buildUrl('/admin/messages/reply'), {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: formData,
          });
          const data = await res.json();
          if (data.success) {
            showToast(data.notice || 'Reply sent!', data.delivered ? 'success' : 'warning');
            updateStats(data.stats);
            if (data.message) {
              updateRowStatus(data.message.id, data.message.status);
              renderDetail(data.message);
            }
          } else {
            showToast(data.message || 'Failed to send reply.', 'error');
          }
        } catch (err) {
          showToast('Network error sending reply.', 'error');
        } finally {
          if (sendBtn) {
            sendBtn.disabled = false;
            sendBtn.textContent = origText;
          }
        }
      });
    }

    // Quick reply templates
    document.querySelectorAll('.template-chip').forEach((chip) => {
      chip.addEventListener('click', () => {
        const type = chip.dataset.template;
        const bodyInput = document.getElementById('replyBody');
        if (!bodyInput) return;
        const dest = currentMessage && currentMessage.destination ? currentMessage.destination : 'Sri Lanka';
        if (type === 'consultation') {
          bodyInput.value = `Thank you for reaching out to The Lankan Nomad regarding your upcoming stay in ${dest}.\n\nWe have reviewed your preferences and would love to share tailored accommodation and local living options that match your timeline. Could you let us know your preferred time for a quick 15-minute intro call, or any must-have amenities (such as fiber internet or workspace setup)?`;
        } else if (type === 'availability') {
          bodyInput.value = `Thank you for your enquiry with The Lankan Nomad.\n\nTo help us curate the best options in ${dest}, could you please confirm:\n1. Your preferred monthly accommodation budget\n2. Whether you need a dedicated remote-work desk / backup power\n3. Any specific dates or neighbourhood preferences\n\nOnce confirmed, we will send over a curated shortlist.`;
        } else if (type === 'feedback') {
          bodyInput.value = `Thank you so much for sharing your feedback with The Lankan Nomad!\n\nWe truly appreciate you taking the time to help us improve our Sri Lanka guides and extended-stay resources. Please let us know if we can assist with any part of your upcoming stay.`;
        }
        bodyInput.focus();
      });
    });

    // Toggle read/unread
    const toggleBtn = document.getElementById('detailToggleReadBtn');
    if (toggleBtn) {
      toggleBtn.addEventListener('click', async () => {
        const id = toggleBtn.dataset.id;
        const nextStatus = toggleBtn.dataset.nextStatus;
        const fd = new FormData();
        fd.append('csrf_token', csrfToken);
        fd.append('id', id);
        fd.append('status', nextStatus);

        try {
          const res = await fetch(buildUrl('/admin/messages/toggle-read'), {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: fd,
          });
          const data = await res.json();
          if (data.success && data.message) {
            updateRowStatus(id, data.message.status);
            updateStats(data.stats);
            renderDetail(data.message);
            showToast(`Marked as ${data.message.status}.`, 'success');
          }
        } catch (err) {
          showToast('Could not update message status.', 'error');
        }
      });
    }

    // Single delete
    const delBtn = document.getElementById('detailDeleteBtn');
    if (delBtn) {
      delBtn.addEventListener('click', () => {
        const id = delBtn.dataset.id;
        const name = delBtn.dataset.name || 'this sender';
        openDeleteModal(
          `Are you sure you want to permanently delete the message from "${name}"? This cannot be undone.`,
          async () => {
            const fd = new FormData();
            fd.append('csrf_token', csrfToken);
            fd.append('id', id);
            try {
              const res = await fetch(buildUrl('/admin/messages/delete'), {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: fd,
              });
              const data = await res.json();
              if (data.success) {
                const row = document.querySelector(`.msg-row[data-id="${CSS.escape(id)}"]`);
                if (row) row.remove();
                updateStats(data.stats);
                renderDetail(null);
                showToast('Message deleted permanently.', 'success');
              } else {
                showToast(data.message || 'Delete failed.', 'error');
              }
            } catch (err) {
              showToast('Network error deleting message.', 'error');
            }
          }
        );
      });
    }
  }

  // Bind initial server-rendered detail panel
  bindDetailEvents();

  // Bulk select & bulk delete
  const selectAllCb = document.getElementById('selectAllMessages');
  const bulkBar = document.getElementById('bulkActionBar');
  const bulkCount = document.getElementById('bulkSelectedCount');
  const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');

  function refreshBulkBar() {
    const checked = Array.from(document.querySelectorAll('.msg-checkbox:checked'));
    if (!bulkBar || !bulkCount) return;
    if (checked.length > 0) {
      bulkBar.hidden = false;
      bulkCount.textContent = `${checked.length} selected`;
    } else {
      bulkBar.hidden = true;
    }
  }

  if (selectAllCb) {
    selectAllCb.addEventListener('change', () => {
      document.querySelectorAll('.msg-checkbox').forEach((cb) => {
        cb.checked = selectAllCb.checked;
      });
      refreshBulkBar();
    });
  }

  if (messageList) {
    messageList.addEventListener('change', (e) => {
      if (e.target.classList.contains('msg-checkbox')) {
        refreshBulkBar();
      }
    });
  }

  if (bulkDeleteBtn) {
    bulkDeleteBtn.addEventListener('click', () => {
      const ids = Array.from(document.querySelectorAll('.msg-checkbox:checked')).map((cb) => cb.value);
      if (ids.length === 0) return;

      openDeleteModal(
        `Are you sure you want to permanently delete ${ids.length} selected message(s)?`,
        async () => {
          const fd = new FormData();
          fd.append('csrf_token', csrfToken);
          ids.forEach((id) => fd.append('ids[]', id));

          try {
            const res = await fetch(buildUrl('/admin/messages/bulk-delete'), {
              method: 'POST',
              headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
              body: fd,
            });
            const data = await res.json();
            if (data.success) {
              ids.forEach((id) => {
                const row = document.querySelector(`.msg-row[data-id="${CSS.escape(id)}"]`);
                if (row) row.remove();
              });
              if (selectAllCb) selectAllCb.checked = false;
              refreshBulkBar();
              updateStats(data.stats);
              renderDetail(null);
              showToast(data.message || 'Selected messages deleted.', 'success');
            } else {
              showToast(data.message || 'Bulk delete failed.', 'error');
            }
          } catch (err) {
            showToast('Network error during bulk delete.', 'error');
          }
        }
      );
    });
  }
})();
