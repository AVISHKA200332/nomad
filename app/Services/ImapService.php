<?php

namespace App\Services;

use App\Config\AdminConfig;

/**
 * Zero-dependency Pure-PHP IMAP Client
 * Connects to the company webmail INBOX over SSL (993) or STARTTLS/TCP (143)
 * to list, read, mark seen/unseen, and delete real incoming emails.
 */
class ImapService
{
    private $socket = null;
    private int $tagCounter = 0;

    /**
     * Resolve effective IMAP configuration (falling back to SMTP host/credentials when IMAP-specific ones are blank).
     */
    public function getConfig(): array
    {
        $cfg = AdminConfig::getAll();
        return [
            'host'       => trim((string) ($cfg['imap_host'] ?: $cfg['smtp_host'] ?: '')),
            'port'       => (int) ($cfg['imap_port'] ?: 993),
            'encryption' => strtolower((string) ($cfg['imap_encryption'] ?: 'ssl')),
            'username'   => trim((string) ($cfg['imap_username'] ?: $cfg['smtp_username'] ?: '')),
            'password'   => (string) ($cfg['imap_password'] ?: $cfg['smtp_password'] ?: ''),
        ];
    }

    /**
     * Check whether enough IMAP/SMTP details are configured to connect.
     */
    public function isConfigured(): bool
    {
        $cfg = $this->getConfig();
        return $cfg['host'] !== '' && $cfg['username'] !== '' && $cfg['password'] !== '';
    }

    /**
     * Fetch latest emails from INBOX (headers + metadata).
     *
     * @return array{success: bool, messages: array, total: int, error: ?string}
     */
    public function fetchInbox(int $limit = 40): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'messages' => [], 'total' => 0, 'error' => 'Webmail IMAP/SMTP credentials are not configured.'];
        }

        $conn = $this->connectAndSelect();
        if (!$conn['success']) {
            return ['success' => false, 'messages' => [], 'total' => 0, 'error' => $conn['error']];
        }

        $exists = $conn['exists'];
        if ($exists <= 0) {
            $this->disconnect();
            return ['success' => true, 'messages' => [], 'total' => 0, 'error' => null];
        }

        $start = max(1, $exists - $limit + 1);
        $range = "{$start}:{$exists}";

        $resp = $this->command("FETCH {$range} (UID FLAGS INTERNALDATE BODY.PEEK[HEADER.FIELDS (FROM REPLY-TO TO SUBJECT DATE MESSAGE-ID)])");
        $this->disconnect();

        if (!$resp['ok']) {
            return ['success' => false, 'messages' => [], 'total' => $exists, 'error' => $resp['statusLine']];
        }

        $items = $this->parseFetchBlocks($resp['blocks']);
        $messages = [];

        foreach ($items as $item) {
            $uid = $item['uid'];
            if ($uid <= 0) {
                continue;
            }

            $headers = $this->parseHeaders($item['literals'][0] ?? '');
            $from = $this->parseAddress($headers['from'] ?? '');
            $replyTo = $this->parseAddress($headers['reply-to'] ?? '');
            $flags = strtoupper($item['flags'] ?? '');
            $isSeen = strpos($flags, '\SEEN') !== false;

            $dateStr = $headers['date'] ?? ($item['internaldate'] ?? '');
            $ts = $dateStr !== '' ? strtotime($dateStr) : false;
            $timestamp = $ts ? date('Y-m-d H:i:s', $ts) : date('Y-m-d H:i:s');

            $subject = $this->decodeMimeHeader($headers['subject'] ?? '(No Subject)');
            if ($subject === '') {
                $subject = '(No Subject)';
            }

            $effectiveEmail = $replyTo['email'] !== '' ? $replyTo['email'] : $from['email'];
            $effectiveName = $replyTo['email'] !== ''
                ? ($replyTo['name'] !== '' ? $replyTo['name'] : $replyTo['email'])
                : ($from['name'] !== '' ? $from['name'] : ($from['email'] ?: 'Unknown Sender'));

            $messages[] = [
                'id'              => 'imap_' . $uid,
                'uid'             => $uid,
                'type'            => 'webmail',
                'status'          => $isSeen ? 'read' : 'unread',
                'timestamp'       => $timestamp,
                'sender_name'     => $effectiveName,
                'sender_email'    => $effectiveEmail,
                'country'         => '',
                'whatsapp'        => '',
                'destination'     => 'Company Webmail',
                'subject_preview' => $subject,
                'message'         => '',
                'raw'             => [
                    'uid'            => $uid,
                    'from'           => $this->decodeMimeHeader($headers['from'] ?? ''),
                    'reply_to'       => $this->decodeMimeHeader($headers['reply-to'] ?? ''),
                    'reply_to_email' => $replyTo['email'],
                    'to'             => $this->decodeMimeHeader($headers['to'] ?? ''),
                    'subject'        => $subject,
                    'message_id'     => $headers['message-id'] ?? '',
                    'date'           => $dateStr,
                    'flags'          => $item['flags'] ?? '',
                ],
                'read_at'         => null,
                'replied_at'      => null,
                'replies'         => [],
            ];
        }

        // Newest first
        usort($messages, fn(array $a, array $b) => strcmp($b['timestamp'], $a['timestamp']));

        return ['success' => true, 'messages' => $messages, 'total' => $exists, 'error' => null];
    }

    /**
     * Fetch full body of a single email by UID and mark it \Seen.
     *
     * @return array{success: bool, body: string, html: string, headers: array, error: ?string}
     */
    public function fetchMessageBody(int $uid, bool $markSeen = true): array
    {
        $conn = $this->connectAndSelect();
        if (!$conn['success']) {
            return ['success' => false, 'body' => '', 'html' => '', 'headers' => [], 'error' => $conn['error']];
        }

        $fetchItem = $markSeen ? 'BODY[]' : 'BODY.PEEK[]';
        $resp = $this->command("UID FETCH {$uid} (UID FLAGS {$fetchItem})");
        $this->disconnect();

        if (!$resp['ok'] || empty($resp['blocks'])) {
            return ['success' => false, 'body' => '', 'html' => '', 'headers' => [], 'error' => $resp['statusLine'] ?? 'Message not found on server.'];
        }

        $items = $this->parseFetchBlocks($resp['blocks']);
        $rawEmail = $items[0]['literals'][0] ?? '';
        if ($rawEmail === '') {
            return ['success' => false, 'body' => '', 'html' => '', 'headers' => [], 'error' => 'Empty message payload.'];
        }

        $parsed = $this->parseMimeMessage($rawEmail);
        return [
            'success' => true,
            'body'    => $parsed['text'],
            'html'    => $parsed['html'],
            'headers' => $parsed['headers'],
            'error'   => null,
        ];
    }

    /**
     * Mark a message as \Seen or unseen on the IMAP server.
     */
    public function markSeen(int $uid, bool $seen = true): bool
    {
        $conn = $this->connectAndSelect();
        if (!$conn['success']) {
            return false;
        }
        $op = $seen ? '+FLAGS.SILENT' : '-FLAGS.SILENT';
        $resp = $this->command("UID STORE {$uid} {$op} (\\Seen)");
        $this->disconnect();
        return $resp['ok'];
    }

    /**
     * Delete one or more messages by UID from the IMAP server (\Deleted + EXPUNGE).
     */
    public function deleteMessages(array $uids): int
    {
        $cleanUids = array_values(array_filter(array_map('intval', $uids), fn($u) => $u > 0));
        if (empty($cleanUids)) {
            return 0;
        }

        $conn = $this->connectAndSelect();
        if (!$conn['success']) {
            return 0;
        }

        $uidSet = implode(',', $cleanUids);
        $resp = $this->command("UID STORE {$uidSet} +FLAGS.SILENT (\\Deleted)");
        if ($resp['ok']) {
            $this->command('EXPUNGE');
        }
        $this->disconnect();

        return $resp['ok'] ? count($cleanUids) : 0;
    }

    /**
     * Connect, authenticate, and SELECT INBOX.
     */
    private function connectAndSelect(): array
    {
        $cfg = $this->getConfig();
        if ($cfg['host'] === '' || $cfg['username'] === '' || $cfg['password'] === '') {
            return ['success' => false, 'exists' => 0, 'error' => 'Missing IMAP host or credentials.'];
        }

        $remote = ($cfg['encryption'] === 'ssl' ? 'ssl://' : 'tcp://') . $cfg['host'] . ':' . $cfg['port'];
        $errno = 0;
        $errstr = '';
        $ctx = stream_context_create([
            'ssl' => [
                'verify_peer'      => false,
                'verify_peer_name' => false,
            ],
        ]);
        $this->socket = @stream_socket_client($remote, $errno, $errstr, 12, STREAM_CLIENT_CONNECT, $ctx);
        if (!$this->socket) {
            return ['success' => false, 'exists' => 0, 'error' => "IMAP connection failed ({$remote}): {$errstr} ({$errno})"];
        }

        stream_set_timeout($this->socket, 15);

        // Read greeting
        $greeting = fgets($this->socket, 4096);
        if ($greeting === false || stripos($greeting, '* OK') === false) {
            $this->disconnect();
            return ['success' => false, 'exists' => 0, 'error' => 'Invalid IMAP greeting: ' . trim((string) $greeting)];
        }

        if ($cfg['encryption'] === 'tls') {
            $tls = $this->command('STARTTLS');
            if (!$tls['ok']) {
                $this->disconnect();
                return ['success' => false, 'exists' => 0, 'error' => 'IMAP STARTTLS failed.'];
            }
            $crypto = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
            if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
                $crypto |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
            }
            if (!@stream_socket_enable_crypto($this->socket, true, $crypto)) {
                $this->disconnect();
                return ['success' => false, 'exists' => 0, 'error' => 'Failed to enable IMAP TLS.'];
            }
        }

        $userEsc = $this->quoteString($cfg['username']);
        $passEsc = $this->quoteString($cfg['password']);
        $login = $this->command("LOGIN {$userEsc} {$passEsc}");
        if (!$login['ok']) {
            $this->disconnect();
            return ['success' => false, 'exists' => 0, 'error' => 'IMAP login failed: ' . $login['statusLine']];
        }

        $select = $this->command('SELECT INBOX');
        if (!$select['ok']) {
            $this->disconnect();
            return ['success' => false, 'exists' => 0, 'error' => 'Could not select INBOX: ' . $select['statusLine']];
        }

        $exists = 0;
        foreach ($select['lines'] as $line) {
            if (preg_match('/^\*\s+(\d+)\s+EXISTS/i', $line, $m)) {
                $exists = (int) $m[1];
            }
        }

        return ['success' => true, 'exists' => $exists, 'error' => null];
    }

    private function disconnect(): void
    {
        if (is_resource($this->socket)) {
            @fwrite($this->socket, "A999 LOGOUT\r\n");
            @fclose($this->socket);
        }
        $this->socket = null;
    }

    private function quoteString(string $str): string
    {
        return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $str) . '"';
    }

    /**
     * Send a tagged IMAP command and collect untagged lines + literal blocks.
     */
    private function command(string $cmd): array
    {
        if (!is_resource($this->socket)) {
            return ['ok' => false, 'lines' => [], 'blocks' => [], 'statusLine' => 'Not connected'];
        }

        $this->tagCounter++;
        $tag = sprintf('A%03d', $this->tagCounter);
        fwrite($this->socket, "{$tag} {$cmd}\r\n");

        $lines = [];
        $blocks = [];
        $currentBlock = null;
        $statusLine = '';
        $ok = false;

        while (($line = fgets($this->socket, 8192)) !== false) {
            $trimmed = rtrim($line, "\r\n");

            if (preg_match('/^' . preg_quote($tag, '/') . '\s+(OK|NO|BAD)\s*(.*)$/i', $trimmed, $m)) {
                $ok = strtoupper($m[1]) === 'OK';
                $statusLine = $trimmed;
                if ($currentBlock !== null) {
                    $blocks[] = $currentBlock;
                    $currentBlock = null;
                }
                break;
            }

            $lines[] = $trimmed;

            if (strpos($trimmed, '* ') === 0 && preg_match('/^\*\s+\d+\s+FETCH\b/i', $trimmed)) {
                if ($currentBlock !== null) {
                    $blocks[] = $currentBlock;
                }
                $currentBlock = ['header' => $trimmed, 'literals' => [], 'tail' => ''];
            } elseif ($currentBlock !== null) {
                $currentBlock['tail'] .= $trimmed . "\n";
            }

            // Check if line ends with a literal byte count {1234}
            if (preg_match('/\{(\d+)\}$/', $trimmed, $lm)) {
                $bytes = (int) $lm[1];
                $literal = '';
                while (strlen($literal) < $bytes && !feof($this->socket)) {
                    $chunk = fread($this->socket, $bytes - strlen($literal));
                    if ($chunk === false || $chunk === '') {
                        break;
                    }
                    $literal .= $chunk;
                }
                if ($currentBlock !== null) {
                    $currentBlock['literals'][] = $literal;
                }
            }
        }

        return [
            'ok'         => $ok,
            'lines'      => $lines,
            'blocks'     => $blocks,
            'statusLine' => $statusLine,
        ];
    }

    /**
     * Parse FETCH response blocks into UID, FLAGS, INTERNALDATE, and literal payloads.
     */
    private function parseFetchBlocks(array $blocks): array
    {
        $parsed = [];
        foreach ($blocks as $block) {
            $meta = $block['header'] . ' ' . $block['tail'];
            $uid = 0;
            if (preg_match('/\bUID\s+(\d+)/i', $meta, $m)) {
                $uid = (int) $m[1];
            }
            $flags = '';
            if (preg_match('/\bFLAGS\s+\(([^)]*)\)/i', $meta, $m)) {
                $flags = $m[1];
            }
            $internalDate = '';
            if (preg_match('/\bINTERNALDATE\s+"([^"]+)"/i', $meta, $m)) {
                $internalDate = $m[1];
            }

            $parsed[] = [
                'uid'          => $uid,
                'flags'        => $flags,
                'internaldate' => $internalDate,
                'literals'     => $block['literals'],
            ];
        }
        return $parsed;
    }

    /**
     * Parse raw RFC822 header block into lowercase-keyed array.
     */
    private function parseHeaders(string $rawHeaders): array
    {
        $unfolded = preg_replace("/\r?\n[ \t]+/", ' ', $rawHeaders);
        $lines = preg_split("/\r?\n/", (string) $unfolded);
        $headers = [];
        foreach ($lines as $line) {
            if (strpos($line, ':') === false) {
                continue;
            }
            [$name, $val] = explode(':', $line, 2);
            $key = strtolower(trim($name));
            $headers[$key] = trim($val);
        }
        return $headers;
    }

    /**
     * Decode RFC2047 MIME encoded-words (=?UTF-8?B?...?= / =?UTF-8?Q?...?=).
     */
    public function decodeMimeHeader(string $value): string
    {
        if ($value === '') {
            return '';
        }
        if (function_exists('mb_decode_mimeheader')) {
            return trim((string) @mb_decode_mimeheader($value));
        }
        return trim((string) preg_replace_callback('/=\?([^?]+)\?([BQ])\?([^?]*)\?=/i', function ($m) {
            $enc = strtoupper($m[2]);
            $data = $m[3];
            return $enc === 'B' ? (string) base64_decode($data) : quoted_printable_decode(str_replace('_', ' ', $data));
        }, $value));
    }

    /**
     * Parse "Display Name <email@domain.com>" into ['name' => ..., 'email' => ...].
     */
    private function parseAddress(string $raw): array
    {
        $decoded = $this->decodeMimeHeader($raw);
        if (preg_match('/^(.*)<([^>]+)>/', $decoded, $m)) {
            $name = trim($m[1], " \t\n\r\0\x0B\"'");
            $email = trim($m[2]);
            return ['name' => $name, 'email' => $email];
        }
        $email = trim($decoded);
        return ['name' => '', 'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : ''];
    }

    /**
     * Parse a full RFC822 MIME email into plain text and HTML.
     */
    public function parseMimeMessage(string $rawEmail): array
    {
        $parts = preg_split("/\r?\n\r?\n/", $rawEmail, 2);
        $rawHeaders = $parts[0] ?? '';
        $body = $parts[1] ?? '';
        $headers = $this->parseHeaders($rawHeaders);

        $extracted = $this->extractParts($headers, $body);
        $text = trim($extracted['text']);
        $html = trim($extracted['html']);

        if ($text === '' && $html !== '') {
            $cleanHtml = preg_replace('/<(head|style|script)[^>]*>.*?<\/\1>/is', '', $html);
            $cleanHtml = preg_replace('/<\/t[dh]>\s*<t[dh][^>]*>/i', ' ', (string) $cleanHtml);
            $cleanHtml = preg_replace('/<(br|\/p|\/div|\/tr|\/li|\/h[1-6])[^>]*>/i', "\n", (string) $cleanHtml);
            $text = html_entity_decode(strip_tags((string) $cleanHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $text = preg_replace('/[ \t]+/', ' ', $text);
            $text = preg_replace('/\n[ \t]+/', "\n", (string) $text);
            $text = trim((string) preg_replace("/\n{3,}/", "\n\n", (string) $text));
        }

        return [
            'headers' => $headers,
            'text'    => $text,
            'html'    => $html,
        ];
    }

    private function extractParts(array $headers, string $body): array
    {
        $contentType = $headers['content-type'] ?? 'text/plain';
        $encoding = strtolower($headers['content-transfer-encoding'] ?? '');

        if (preg_match('/multipart\/[^;]+;\s*boundary="?([^"\s;]+)"?/i', $contentType, $m)) {
            $boundary = $m[1];
            $segments = explode('--' . $boundary, $body);
            $result = ['text' => '', 'html' => ''];

            foreach ($segments as $seg) {
                $segTrim = ltrim($seg, "\r\n");
                if ($segTrim === '' || str_starts_with($segTrim, '--')) {
                    continue;
                }
                $subParts = preg_split("/\r?\n\r?\n/", $segTrim, 2);
                if (count($subParts) < 2) {
                    continue;
                }
                $subHeaders = $this->parseHeaders($subParts[0]);
                $subExtracted = $this->extractParts($subHeaders, $subParts[1]);
                if ($result['text'] === '' && $subExtracted['text'] !== '') {
                    $result['text'] = $subExtracted['text'];
                }
                if ($result['html'] === '' && $subExtracted['html'] !== '') {
                    $result['html'] = $subExtracted['html'];
                }
            }
            return $result;
        }

        $decoded = $body;
        if ($encoding === 'base64') {
            $decoded = (string) base64_decode($body);
        } elseif ($encoding === 'quoted-printable') {
            $decoded = quoted_printable_decode($body);
        }

        if (stripos($contentType, 'text/html') !== false) {
            return ['text' => '', 'html' => $decoded];
        }
        return ['text' => $decoded, 'html' => ''];
    }
}
