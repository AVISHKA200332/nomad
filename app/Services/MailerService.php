<?php

namespace App\Services;

use App\Config\AdminConfig;

/**
 * Website Mailer Service
 * Sends branded HTML replies using the website's configured mail address
 * (PHP mail() or direct SMTP) and archives HTML snapshots & logs.
 */
class MailerService
{
    private string $rootPath;

    public function __construct()
    {
        $this->rootPath = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 2);
    }

    /**
     * Send an admin reply to a user's incoming message.
     *
     * @return array{success: bool, status: string, driver: string, error: ?string, snapshot: string}
     */
    public function sendReply(
        string $toEmail,
        string $toName,
        string $subject,
        string $replyBody,
        array $originalContext = []
    ): array {
        $config = AdminConfig::getAll();
        $fromEmail = $config['mail_from_email'] ?: 'info@thelankannomad.com';
        $fromName  = $config['mail_from_name'] ?: 'The Lankan Nomad';
        $replyTo   = $config['mail_reply_to'] ?: $fromEmail;

        $htmlBody = $this->buildReplyHtml($toName, $subject, $replyBody, $fromEmail, $originalContext);
        $plainBody = $this->buildPlainText($toName, $replyBody, $fromEmail, $originalContext);

        $driver = ($config['mail_driver'] ?? 'mail') === 'smtp' && !empty($config['smtp_host'])
            ? 'smtp'
            : 'mail';

        $sent = false;
        $error = null;

        if ($driver === 'smtp') {
            $smtpResult = $this->sendViaSmtp(
                $config,
                $fromEmail,
                $fromName,
                $replyTo,
                $toEmail,
                $toName,
                $subject,
                $htmlBody,
                $plainBody
            );
            $sent = $smtpResult['success'];
            $error = $smtpResult['error'];
            $status = $sent ? 'SENT_VIA_SMTP' : 'LOGGED_SMTP_ERROR';
        } else {
            $sent = $this->sendViaPhpMail($fromEmail, $fromName, $replyTo, $toEmail, $toName, $subject, $htmlBody);
            $status = $sent ? 'SENT_VIA_MAIL' : 'LOGGED_STORED';
            if (!$sent) {
                $error = 'PHP mail() returned false (local mail server may not be configured). Reply was logged and archived.';
            }
        }

        // Save HTML snapshot
        $emailDir = $this->rootPath . '/storage/emails';
        if (!is_dir($emailDir)) {
            @mkdir($emailDir, 0775, true);
        }
        $safeRecipient = preg_replace('/[^a-zA-Z0-9]/', '_', $toName !== '' ? $toName : $toEmail);
        $snapshotFile = date('Ymd_His') . '_REPLY_' . substr($safeRecipient, 0, 40) . '.html';
        @file_put_contents($emailDir . '/' . $snapshotFile, $htmlBody);

        // Log to admin_replies.log
        $logDir = $this->rootPath . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }

        $record = [
            'id'           => 'rep_' . bin2hex(random_bytes(6)),
            'timestamp'    => date('Y-m-d H:i:s'),
            'message_id'   => $originalContext['id'] ?? null,
            'to_email'     => $toEmail,
            'to_name'      => $toName,
            'from_email'   => $fromEmail,
            'from_name'    => $fromName,
            'reply_to'     => $replyTo,
            'subject'      => $subject,
            'body'         => $replyBody,
            'driver'       => $driver,
            'status'       => $status,
            'error'        => $error,
            'snapshot'     => $snapshotFile,
        ];

        @file_put_contents(
            $logDir . '/admin_replies.log',
            json_encode($record, JSON_UNESCAPED_UNICODE) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );

        // Also append to sent_emails.log for unified audit trail
        $auditRecord = [
            'timestamp'        => $record['timestamp'],
            'type'             => 'ADMIN_REPLY',
            'to'               => $toEmail,
            'from'             => $fromEmail,
            'reply_to'         => $replyTo,
            'subject'          => $subject,
            'client_name'      => $toName,
            'client_email'     => $toEmail,
            'message'          => $replyBody,
            'mail_sent_status' => $status,
            'snapshot'         => $snapshotFile,
        ];
        @file_put_contents(
            $logDir . '/sent_emails.log',
            json_encode($auditRecord, JSON_UNESCAPED_UNICODE) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );

        return [
            'success'  => true,
            'delivered' => $sent,
            'status'   => $status,
            'driver'   => $driver,
            'error'    => $error,
            'snapshot' => $snapshotFile,
            'record'   => $record,
        ];
    }

    /**
     * Send email via PHP native mail().
     */
    private function sendViaPhpMail(
        string $fromEmail,
        string $fromName,
        string $replyTo,
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody
    ): bool {
        $encodedName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $toHeader = $toName !== '' ? '=?UTF-8?B?' . base64_encode($toName) . '?= <' . $toEmail . '>' : $toEmail;

        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $encodedName . ' <' . $fromEmail . '>',
            'Reply-To: ' . $encodedName . ' <' . $replyTo . '>',
            'X-Mailer: TheLankanNomad-Admin/' . phpversion(),
        ];

        return @mail($toHeader, $encodedSubject, $htmlBody, implode("\r\n", $headers));
    }

    /**
     * Zero-dependency SMTP client supporting SSL/TLS, STARTTLS, and AUTH LOGIN.
     *
     * @return array{success: bool, error: ?string}
     */
    private function sendViaSmtp(
        array $config,
        string $fromEmail,
        string $fromName,
        string $replyTo,
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody,
        string $plainBody
    ): array {
        $host = trim((string) ($config['smtp_host'] ?? ''));
        $port = (int) ($config['smtp_port'] ?? 587);
        $user = (string) ($config['smtp_username'] ?? '');
        $pass = (string) ($config['smtp_password'] ?? '');
        $enc  = strtolower((string) ($config['smtp_encryption'] ?? 'tls'));

        if ($host === '') {
            return ['success' => false, 'error' => 'SMTP host is not configured.'];
        }

        $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client($remote, $errno, $errstr, 12);
        if (!$socket) {
            return ['success' => false, 'error' => "SMTP connection failed: {$errstr} ({$errno})"];
        }

        stream_set_timeout($socket, 12);

        $readResponse = function () use ($socket): array {
            $data = '';
            $code = 0;
            while (($line = fgets($socket, 515)) !== false) {
                $data .= $line;
                if (preg_match('/^(\d{3})([ -])/', $line, $m)) {
                    $code = (int) $m[1];
                    if ($m[2] === ' ') {
                        break;
                    }
                } else {
                    break;
                }
            }
            return [$code, trim($data)];
        };

        $sendCmd = function (string $cmd, array $expectedCodes) use ($socket, $readResponse): array {
            fwrite($socket, $cmd . "\r\n");
            [$code, $resp] = $readResponse();
            if (!in_array($code, $expectedCodes, true)) {
                return [false, "Unexpected SMTP response ({$code}): {$resp}"];
            }
            return [true, $resp];
        };

        try {
            [$code, $banner] = $readResponse();
            if ($code !== 220) {
                fclose($socket);
                return ['success' => false, 'error' => "SMTP greeting failed ({$code}): {$banner}"];
            }

            $serverName = $_SERVER['SERVER_NAME'] ?? 'thelankannomad.com';
            [$ok, $msg] = $sendCmd("EHLO {$serverName}", [250]);
            if (!$ok) {
                fclose($socket);
                return ['success' => false, 'error' => $msg];
            }

            if ($enc === 'tls') {
                [$ok, $msg] = $sendCmd('STARTTLS', [220]);
                if (!$ok) {
                    fclose($socket);
                    return ['success' => false, 'error' => $msg];
                }
                $cryptoMethod = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
                    $cryptoMethod |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
                }
                if (!@stream_socket_enable_crypto($socket, true, $cryptoMethod)) {
                    fclose($socket);
                    return ['success' => false, 'error' => 'Failed to enable STARTTLS encryption.'];
                }
                [$ok, $msg] = $sendCmd("EHLO {$serverName}", [250]);
                if (!$ok) {
                    fclose($socket);
                    return ['success' => false, 'error' => $msg];
                }
            }

            if ($user !== '' && $pass !== '') {
                [$ok, $msg] = $sendCmd('AUTH LOGIN', [334]);
                if (!$ok) {
                    fclose($socket);
                    return ['success' => false, 'error' => $msg];
                }
                [$ok, $msg] = $sendCmd(base64_encode($user), [334]);
                if (!$ok) {
                    fclose($socket);
                    return ['success' => false, 'error' => $msg];
                }
                [$ok, $msg] = $sendCmd(base64_encode($pass), [235]);
                if (!$ok) {
                    fclose($socket);
                    return ['success' => false, 'error' => 'SMTP authentication failed: ' . $msg];
                }
            }

            [$ok, $msg] = $sendCmd("MAIL FROM:<{$fromEmail}>", [250]);
            if (!$ok) {
                fclose($socket);
                return ['success' => false, 'error' => $msg];
            }

            [$ok, $msg] = $sendCmd("RCPT TO:<{$toEmail}>", [250, 251]);
            if (!$ok) {
                fclose($socket);
                return ['success' => false, 'error' => $msg];
            }

            [$ok, $msg] = $sendCmd('DATA', [354]);
            if (!$ok) {
                fclose($socket);
                return ['success' => false, 'error' => $msg];
            }

            $boundary = 'bnd_' . bin2hex(random_bytes(8));
            $encodedFrom = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $toHeader = $toName !== '' ? '=?UTF-8?B?' . base64_encode($toName) . '?= <' . $toEmail . '>' : $toEmail;

            $rawMessage = implode("\r\n", [
                'Date: ' . date('r'),
                'From: ' . $encodedFrom . ' <' . $fromEmail . '>',
                'Reply-To: ' . $encodedFrom . ' <' . $replyTo . '>',
                'To: ' . $toHeader,
                'Subject: ' . $encodedSubject,
                'MIME-Version: 1.0',
                'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
                '',
                '--' . $boundary,
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
                '',
                chunk_split(base64_encode($plainBody)),
                '--' . $boundary,
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
                '',
                chunk_split(base64_encode($htmlBody)),
                '--' . $boundary . '--',
                '.',
            ]);

            fwrite($socket, $rawMessage . "\r\n");
            [$code, $resp] = $readResponse();
            $sendCmd('QUIT', [221, 250]);
            fclose($socket);

            if ($code !== 250) {
                return ['success' => false, 'error' => "SMTP DATA rejected ({$code}): {$resp}"];
            }

            return ['success' => true, 'error' => null];
        } catch (\Throwable $e) {
            if (is_resource($socket)) {
                fclose($socket);
            }
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Build branded HTML email for admin replies.
     */
    private function buildReplyHtml(
        string $toName,
        string $subject,
        string $replyBody,
        string $fromEmail,
        array $originalContext
    ): string {
        $safeName = htmlspecialchars($toName !== '' ? $toName : 'Traveller');
        $safeSubject = htmlspecialchars($subject);
        $safeReply = nl2br(htmlspecialchars($replyBody));
        $safeFrom = htmlspecialchars($fromEmail);

        $quoteHtml = '';
        if (!empty($originalContext['message']) || !empty($originalContext['timestamp'])) {
            $origTime = htmlspecialchars($originalContext['timestamp'] ?? '');
            $origMsg = !empty($originalContext['message'])
                ? nl2br(htmlspecialchars((string) $originalContext['message']))
                : '<em>Consultation enquiry submitted via website</em>';
            $quoteHtml = '
            <div style="margin-top:28px;padding-top:20px;border-top:1px solid #d4e3ee;">
              <p style="margin:0 0 8px;font-size:12px;font-weight:600;color:#5d7891;text-transform:uppercase;letter-spacing:0.04em;">Your Original Message' . ($origTime ? ' (' . $origTime . ')' : '') . '</p>
              <div style="background:#f4f8fc;border-left:3px solid #129be0;border-radius:6px;padding:14px 16px;font-size:13px;line-height:1.6;color:#24415c;">
                ' . $origMsg . '
              </div>
            </div>';
        }

        return '<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>' . $safeSubject . '</title>
</head>
<body style="font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Arial,sans-serif;background:#f4f8fc;color:#00223f;margin:0;padding:24px;">
  <div style="max-width:620px;margin:0 auto;background:#fefcff;border-radius:16px;border:1px solid #d4e3ee;overflow:hidden;box-shadow:0 4px 20px rgba(0,71,130,0.08);">
    <div style="background:#004782;color:#fefcff;padding:28px 32px;border-bottom:3px solid #129be0;">
      <h2 style="margin:0 0 4px;font-size:21px;font-weight:600;">The Lankan Nomad</h2>
      <p style="margin:0;font-size:13px;color:#8caec7;">Personal Concierge &amp; Extended Stay Support</p>
    </div>
    <div style="padding:32px;">
      <p style="margin:0 0 16px;font-size:15px;color:#00223f;">Hello <strong>' . $safeName . '</strong>,</p>
      <div style="font-size:15px;line-height:1.7;color:#24415c;">
        ' . $safeReply . '
      </div>
      ' . $quoteHtml . '
      <p style="margin:28px 0 0;font-size:14px;color:#24415c;">
        Warm regards,<br>
        <strong style="color:#004782;">The Lankan Nomad Team</strong><br>
        <a href="mailto:' . $safeFrom . '" style="color:#129be0;text-decoration:none;">' . $safeFrom . '</a>
      </p>
    </div>
    <div style="background:#f4f8fc;padding:18px 32px;border-top:1px solid #d4e3ee;font-size:12px;color:#5d7891;text-align:center;">
      Sent from <strong>The Lankan Nomad</strong> (' . $safeFrom . ') &middot; Live Sri Lanka, Your Way.
    </div>
  </div>
</body>
</html>';
    }

    /**
     * Build plain-text fallback body.
     */
    private function buildPlainText(
        string $toName,
        string $replyBody,
        string $fromEmail,
        array $originalContext
    ): string {
        $name = $toName !== '' ? $toName : 'Traveller';
        $text = "Hello {$name},\n\n{$replyBody}\n\nWarm regards,\nThe Lankan Nomad Team\n{$fromEmail}\n";
        if (!empty($originalContext['message'])) {
            $text .= "\n---\nOriginal Message (" . ($originalContext['timestamp'] ?? '') . "):\n" . $originalContext['message'] . "\n";
        }
        return $text;
    }
}
