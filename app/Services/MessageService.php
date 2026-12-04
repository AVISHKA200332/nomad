<?php

namespace App\Services;

/**
 * Message Repository Service
 * Unifies incoming Contact/Stay Enquiries (enquiries.log) and Guide Feedback (feedback.log),
 * manages read/replied metadata (message_meta.json), reply history, and safe deletion.
 */
class MessageService
{
    private string $logDir;
    private string $emailDir;
    private ImapService $imap;
    private ?array $imapCache = null;
    private ?string $imapError = null;

    public function __construct()
    {
        $root = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 2);
        $this->logDir = $root . '/storage/logs';
        $this->emailDir = $root . '/storage/emails';
        $this->imap = new ImapService();
    }

    public function getImapError(): ?string
    {
        return $this->imapError;
    }

    public function isWebmailConfigured(): bool
    {
        return $this->imap->isConfigured();
    }

    /**
     * Load all incoming messages (Company Webmail via IMAP + Website Form Logs),
     * optionally filtered by type, status, or search query.
     */
    public function getAllMessages(array $filters = []): array
    {
        $meta = $this->loadMeta();
        $webmail = $this->loadImapMessages($meta);

        $messages = array_merge(
            $webmail,
            $this->readLogFile($this->logDir . '/enquiries.log', 'enquiry', $meta),
            $this->readLogFile($this->logDir . '/feedback.log', 'feedback', $meta)
        );

        // Sort newest first
        usort($messages, function (array $a, array $b): int {
            return strcmp($b['timestamp'] ?? '', $a['timestamp'] ?? '');
        });

        $typeFilter = $filters['type'] ?? 'all';
        $statusFilter = $filters['status'] ?? 'all';
        $search = strtolower(trim((string) ($filters['search'] ?? '')));

        if ($typeFilter === 'all' && $statusFilter === 'all' && $search === '') {
            return $messages;
        }

        return array_values(array_filter($messages, function (array $msg) use ($typeFilter, $statusFilter, $search): bool {
            if ($typeFilter !== 'all' && $msg['type'] !== $typeFilter) {
                return false;
            }
            if ($statusFilter !== 'all' && $msg['status'] !== $statusFilter) {
                return false;
            }
            if ($search !== '') {
                $haystack = strtolower(implode(' ', [
                    $msg['sender_name'],
                    $msg['sender_email'],
                    $msg['country'],
                    $msg['destination'],
                    $msg['subject_preview'],
                    $msg['message'],
                    $msg['whatsapp'],
                ]));
                if (strpos($haystack, $search) === false) {
                    return false;
                }
            }
            return true;
        }));
    }

    /**
     * Fetch and cache IMAP messages for the current request, merging reply metadata.
     */
    private function loadImapMessages(array $meta): array
    {
        if (!$this->imap->isConfigured()) {
            return [];
        }

        if ($this->imapCache === null) {
            $res = $this->imap->fetchInbox(40);
            $this->imapCache = $res['messages'];
            $this->imapError = $res['error'];
        }

        $merged = [];
        foreach ($this->imapCache as $msg) {
            $id = $msg['id'];
            $msgMeta = $meta[$id] ?? [];
            if (!empty($msgMeta['replies'])) {
                $msg['status'] = 'replied';
                $msg['replies'] = $msgMeta['replies'];
                $msg['replied_at'] = $msgMeta['replied_at'] ?? null;
            }
            $msg['display_email'] = $this->cleanDisplayEmail((string) ($msg['sender_email'] ?? ''));
            if (!empty($msg['raw']['reply_to'])) {
                $msg['raw']['reply_to_display'] = $this->cleanDisplayEmailsInText((string) $msg['raw']['reply_to']);
            }
            $merged[] = $msg;
        }
        return $merged;
    }

    /**
     * Strip Gmail/plus-addressing prefix (e.g. "alias+real.name@gmail.com" -> "real.name@gmail.com") for clean display.
     */
    private function cleanDisplayEmail(string $email): string
    {
        return (string) preg_replace('/^[^+@\s]+\+([^@\s]+@[^\s]+)$/', '$1', trim($email));
    }

    /**
     * Clean plus-addressed emails inside a text or HTML string for display only.
     */
    private function cleanDisplayEmailsInText(string $text): string
    {
        return (string) preg_replace('/\b[a-zA-Z0-9._%\-]+\+([a-zA-Z0-9._%\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,})\b/', '$1', $text);
    }

    /**
     * Get summary counts across all messages.
     */
    public function getStats(): array
    {
        $all = $this->getAllMessages();
        $stats = [
            'total'    => count($all),
            'unread'   => 0,
            'read'     => 0,
            'replied'  => 0,
            'webmail'  => 0,
            'enquiry'  => 0,
            'feedback' => 0,
        ];

        foreach ($all as $msg) {
            $stats[$msg['status']] = ($stats[$msg['status']] ?? 0) + 1;
            $stats[$msg['type']] = ($stats[$msg['type']] ?? 0) + 1;
        }

        return $stats;
    }

    /**
     * Find a single message by ID (and load full IMAP body when applicable).
     */
    public function getMessageById(string $id, bool $withBody = true): ?array
    {
        foreach ($this->getAllMessages() as $msg) {
            if ($msg['id'] === $id) {
                if ($withBody && str_starts_with($id, 'imap_')) {
                    $uid = (int) substr($id, 5);
                    if ($uid > 0) {
                        $bodyRes = $this->imap->fetchMessageBody($uid, true);
                        if ($bodyRes['success']) {
                            $msg['message'] = $this->cleanDisplayEmailsInText($bodyRes['body']);
                            $msg['html_body'] = $this->cleanDisplayEmailsInText($bodyRes['html']);
                            if ($msg['status'] === 'unread') {
                                $msg['status'] = 'read';
                            }
                            if (is_array($this->imapCache)) {
                                foreach ($this->imapCache as &$cached) {
                                    if ($cached['id'] === $id && $cached['status'] === 'unread') {
                                        $cached['status'] = 'read';
                                    }
                                }
                                unset($cached);
                            }
                        } else {
                            $msg['message'] = '[Could not load email body: ' . ($bodyRes['error'] ?? 'Unknown error') . ']';
                        }
                    }
                }
                return $msg;
            }
        }
        return null;
    }

    /**
     * Mark a message as read (unless already replied).
     */
    public function markAsRead(string $id): bool
    {
        if (str_starts_with($id, 'imap_')) {
            $uid = (int) substr($id, 5);
            if ($uid > 0) {
                $this->imap->markSeen($uid, true);
                if (is_array($this->imapCache)) {
                    foreach ($this->imapCache as &$cached) {
                        if ($cached['id'] === $id && $cached['status'] === 'unread') {
                            $cached['status'] = 'read';
                        }
                    }
                    unset($cached);
                }
            }
        }

        $meta = $this->loadMeta();
        $current = $meta[$id] ?? [];
        if (($current['status'] ?? 'unread') === 'replied') {
            return true;
        }
        $current['status'] = 'read';
        $current['read_at'] = $current['read_at'] ?? date('Y-m-d H:i:s');
        $meta[$id] = $current;
        return $this->saveMeta($meta);
    }

    /**
     * Mark a message as unread.
     */
    public function markAsUnread(string $id): bool
    {
        if (str_starts_with($id, 'imap_')) {
            $uid = (int) substr($id, 5);
            if ($uid > 0) {
                $this->imap->markSeen($uid, false);
                if (is_array($this->imapCache)) {
                    foreach ($this->imapCache as &$cached) {
                        if ($cached['id'] === $id) {
                            $cached['status'] = 'unread';
                        }
                    }
                    unset($cached);
                }
            }
        }

        $meta = $this->loadMeta();
        $current = $meta[$id] ?? [];
        $current['status'] = 'unread';
        unset($current['read_at']);
        $meta[$id] = $current;
        return $this->saveMeta($meta);
    }

    /**
     * Record a sent reply against a message ID and update its status to 'replied'.
     */
    public function recordReply(string $id, array $replyRecord): bool
    {
        $meta = $this->loadMeta();
        $current = $meta[$id] ?? [];
        $current['status'] = 'replied';
        $current['read_at'] = $current['read_at'] ?? date('Y-m-d H:i:s');
        $current['replied_at'] = date('Y-m-d H:i:s');
        $replies = $current['replies'] ?? [];
        $replies[] = [
            'id'        => $replyRecord['id'] ?? ('rep_' . bin2hex(random_bytes(4))),
            'timestamp' => $replyRecord['timestamp'] ?? date('Y-m-d H:i:s'),
            'subject'   => $replyRecord['subject'] ?? '',
            'body'      => $replyRecord['body'] ?? '',
            'from'      => $replyRecord['from_email'] ?? 'info@thelankannomad.com',
            'to'        => $replyRecord['to_email'] ?? '',
            'status'    => $replyRecord['status'] ?? 'SENT_VIA_MAIL',
            'snapshot'  => $replyRecord['snapshot'] ?? '',
        ];
        $current['replies'] = $replies;
        $meta[$id] = $current;
        return $this->saveMeta($meta);
    }

    /**
     * Delete a single message by ID from its log file and clean up metadata.
     */
    public function deleteMessage(string $id): bool
    {
        return $this->deleteMessages([$id]) > 0;
    }

    /**
     * Delete multiple messages by ID (from IMAP server and/or local logs). Returns number of deleted messages.
     */
    public function deleteMessages(array $ids): int
    {
        $cleanIds = array_values(array_filter(array_map('strval', $ids)));
        if (empty($cleanIds)) {
            return 0;
        }

        $imapUids = [];
        $logIds = [];
        foreach ($cleanIds as $id) {
            if (str_starts_with($id, 'imap_')) {
                $uid = (int) substr($id, 5);
                if ($uid > 0) {
                    $imapUids[] = $uid;
                }
            } else {
                $logIds[$id] = true;
            }
        }

        $deleted = 0;
        if (!empty($imapUids)) {
            $deleted += $this->imap->deleteMessages($imapUids);
            $this->imapCache = null;
        }
        if (!empty($logIds)) {
            $deleted += $this->removeIdsFromLogFile($this->logDir . '/enquiries.log', 'enquiry', $logIds);
            $deleted += $this->removeIdsFromLogFile($this->logDir . '/feedback.log', 'feedback', $logIds);
        }

        if ($deleted > 0) {
            $meta = $this->loadMeta();
            foreach ($cleanIds as $id) {
                unset($meta[$id]);
            }
            $this->saveMeta($meta);
        }

        return $deleted;
    }

    /**
     * Load sent emails & admin replies from sent_emails.log (newest first).
     */
    public function getSentEmails(int $limit = 150): array
    {
        $file = $this->logDir . '/sent_emails.log';
        if (!is_file($file)) {
            return [];
        }

        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            return [];
        }

        $items = [];
        foreach (array_reverse($lines) as $line) {
            $decoded = json_decode($line, true);
            if (!is_array($decoded)) {
                continue;
            }
            $items[] = $decoded;
            if (count($items) >= $limit) {
                break;
            }
        }

        return $items;
    }

    /**
     * Safely resolve an HTML email snapshot path inside storage/emails.
     */
    public function resolveEmailSnapshot(string $filename): ?string
    {
        $clean = basename($filename);
        if ($clean === '' || !preg_match('/^[a-zA-Z0-9_.\-]+\.html$/', $clean)) {
            return null;
        }
        $path = $this->emailDir . '/' . $clean;
        if (!is_file($path)) {
            return null;
        }
        return $path;
    }

    /**
     * Read and normalize entries from a JSON-lines log file.
     */
    private function readLogFile(string $filePath, string $type, array $meta): array
    {
        if (!is_file($filePath)) {
            return [];
        }

        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            return [];
        }

        $prefix = $type === 'enquiry' ? 'enq_' : 'fb_';
        $seenHashes = [];
        $results = [];

        foreach ($lines as $rawLine) {
            $decoded = json_decode($rawLine, true);
            if (!is_array($decoded)) {
                continue;
            }

            $baseHash = substr(sha1($rawLine), 0, 12);
            $seenHashes[$baseHash] = ($seenHashes[$baseHash] ?? 0) + 1;
            $suffix = $seenHashes[$baseHash] > 1 ? '_' . $seenHashes[$baseHash] : '';
            $id = $decoded['id'] ?? ($prefix . $baseHash . $suffix);

            $msgMeta = $meta[$id] ?? [];
            $status = $msgMeta['status'] ?? 'unread';
            if (!in_array($status, ['unread', 'read', 'replied'], true)) {
                $status = 'unread';
            }

            if ($type === 'enquiry') {
                $senderName = trim(($decoded['first_name'] ?? '') . ' ' . ($decoded['last_name'] ?? ''));
                if ($senderName === '') {
                    $senderName = 'Website Visitor';
                }
                $destination = (string) ($decoded['destination'] ?? '');
                $stay = (string) ($decoded['length_of_stay'] ?? '');
                $subjectPreview = 'Stay Enquiry' . ($destination !== '' ? ': ' . $destination : '') . ($stay !== '' ? ' (' . $stay . ')' : '');
                $body = (string) ($decoded['additional_info'] ?? '');
            } else {
                $senderName = trim((string) ($decoded['name'] ?? 'Anonymous'));
                $topic = (string) ($decoded['topic_area'] ?? 'Guide Feedback');
                $rating = (int) ($decoded['rating'] ?? 0);
                $subjectPreview = 'Guide Feedback: ' . $topic . ($rating > 0 ? " ({$rating}/5)" : '');
                $body = (string) ($decoded['message'] ?? '');
                $destination = $topic;
            }

            $results[] = [
                'id'              => $id,
                'type'            => $type,
                'status'          => $status,
                'timestamp'       => (string) ($decoded['timestamp'] ?? ''),
                'sender_name'     => $senderName,
                'sender_email'    => (string) ($decoded['email'] ?? ''),
                'country'         => (string) ($decoded['country'] ?? ''),
                'whatsapp'        => (string) ($decoded['whatsapp'] ?? ''),
                'destination'     => $destination,
                'subject_preview' => $subjectPreview,
                'message'         => $body,
                'raw'             => $decoded,
                'read_at'         => $msgMeta['read_at'] ?? null,
                'replied_at'      => $msgMeta['replied_at'] ?? null,
                'replies'         => $msgMeta['replies'] ?? [],
            ];
        }

        return $results;
    }

    /**
     * Rewrite a log file excluding any entries whose computed ID is in $idMap.
     */
    private function removeIdsFromLogFile(string $filePath, string $type, array $idMap): int
    {
        if (!is_file($filePath)) {
            return 0;
        }

        $fp = @fopen($filePath, 'c+');
        if (!$fp) {
            return 0;
        }

        $removed = 0;
        if (flock($fp, LOCK_EX)) {
            $content = stream_get_contents($fp);
            $lines = $content !== false ? preg_split('/\r\n|\r|\n/', $content) : [];
            $prefix = $type === 'enquiry' ? 'enq_' : 'fb_';
            $seenHashes = [];
            $keptLines = [];

            foreach ($lines as $rawLine) {
                if (trim($rawLine) === '') {
                    continue;
                }
                $decoded = json_decode($rawLine, true);
                if (!is_array($decoded)) {
                    $keptLines[] = $rawLine;
                    continue;
                }

                $baseHash = substr(sha1($rawLine), 0, 12);
                $seenHashes[$baseHash] = ($seenHashes[$baseHash] ?? 0) + 1;
                $suffix = $seenHashes[$baseHash] > 1 ? '_' . $seenHashes[$baseHash] : '';
                $id = $decoded['id'] ?? ($prefix . $baseHash . $suffix);

                if (isset($idMap[$id])) {
                    $removed++;
                } else {
                    $keptLines[] = $rawLine;
                }
            }

            if ($removed > 0) {
                ftruncate($fp, 0);
                rewind($fp);
                $newContent = empty($keptLines) ? '' : implode(PHP_EOL, $keptLines) . PHP_EOL;
                fwrite($fp, $newContent);
                fflush($fp);
            }

            flock($fp, LOCK_UN);
        }

        fclose($fp);
        return $removed;
    }

    /**
     * Load message_meta.json.
     */
    private function loadMeta(): array
    {
        $path = $this->logDir . '/message_meta.json';
        if (!is_file($path)) {
            return [];
        }
        $raw = @file_get_contents($path);
        $decoded = $raw ? json_decode($raw, true) : null;
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Save message_meta.json atomically.
     */
    private function saveMeta(array $meta): bool
    {
        if (!is_dir($this->logDir)) {
            @mkdir($this->logDir, 0775, true);
        }
        $path = $this->logDir . '/message_meta.json';
        return @file_put_contents(
            $path,
            json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        ) !== false;
    }
}
