<?php

namespace App\Controllers;

use App\Config\AdminConfig;
use App\Core\Controller;
use App\Services\MailerService;
use App\Services\MessageService;

class AdminController extends Controller
{
    private MessageService $messages;
    private MailerService $mailer;

    public function __construct()
    {
        $this->messages = new MessageService();
        $this->mailer = new MailerService();
    }

    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            $savePath = session_save_path();
            if ($savePath === '' || !is_dir($savePath) || !is_writable($savePath)) {
                $root = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 2);
                $fallbackPath = $root . '/storage/cache/sessions';
                if (!is_dir($fallbackPath)) {
                    @mkdir($fallbackPath, 0775, true);
                }
                if (is_dir($fallbackPath)) {
                    @session_save_path($fallbackPath);
                }
            }
            @session_start();
        }
    }

    private function csrfToken(): string
    {
        $this->startSession();
        if (empty($_SESSION['admin_csrf'])) {
            $_SESSION['admin_csrf'] = bin2hex(random_bytes(24));
        }
        return $_SESSION['admin_csrf'];
    }

    private function verifyCsrf(): bool
    {
        $this->startSession();
        $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        return !empty($_SESSION['admin_csrf']) && is_string($token) && hash_equals($_SESSION['admin_csrf'], $token);
    }

    private function isAuthenticated(): bool
    {
        $this->startSession();
        return !empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
    }

    private function isAjax(): bool
    {
        return (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);
    }

    private function requireAuth(): bool
    {
        if ($this->isAuthenticated()) {
            return true;
        }

        if ($this->isAjax()) {
            $this->jsonResponse(['success' => false, 'message' => 'Session expired. Please sign in again.'], 401);
            return false;
        }

        if (!headers_sent()) {
            header('Location: ' . url('/admin/login'));
        }
        return false;
    }

    private function jsonResponse(array $payload, int $status = 200): void
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    }

    private function setFlash(string $type, string $message): void
    {
        $this->startSession();
        $_SESSION['admin_flash'] = ['type' => $type, 'message' => $message];
    }

    private function pullFlash(): ?array
    {
        $this->startSession();
        $flash = $_SESSION['admin_flash'] ?? null;
        unset($_SESSION['admin_flash']);
        return is_array($flash) ? $flash : null;
    }

    /**
     * GET /admin/login
     */
    public function loginForm(): void
    {
        if ($this->isAuthenticated()) {
            if (!headers_sent()) {
                header('Location: ' . url('/admin'));
            }
            return;
        }

        $this->render('admin/login', [
            'metaTitle' => 'Admin Sign In | The Lankan Nomad',
            'csrfToken' => $this->csrfToken(),
            'flash'     => $this->pullFlash(),
        ], 'layouts/admin_auth');
    }

    /**
     * POST /admin/login
     */
    public function login(): void
    {
        if (!$this->verifyCsrf()) {
            $this->setFlash('error', 'Security token expired. Please try signing in again.');
            if (!headers_sent()) {
                header('Location: ' . url('/admin/login'));
            }
            return;
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $config = AdminConfig::getAll();

        $validEmail = strcasecmp($email, (string) $config['admin_email']) === 0;
        $validPassword = password_verify($password, (string) $config['password_hash']);

        if (!$validEmail || !$validPassword) {
            $this->setFlash('error', 'Invalid email address or password.');
            if (!headers_sent()) {
                header('Location: ' . url('/admin/login'));
            }
            return;
        }

        $this->startSession();
        if (function_exists('session_regenerate_id')) {
            @session_regenerate_id(true);
        }
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_email'] = $config['admin_email'];
        $_SESSION['admin_name'] = $config['admin_name'];
        $_SESSION['admin_csrf'] = bin2hex(random_bytes(24));

        if (!headers_sent()) {
            header('Location: ' . url('/admin'));
        }
    }

    /**
     * POST|GET /admin/logout
     */
    public function logout(): void
    {
        $this->startSession();
        unset($_SESSION['admin_logged_in'], $_SESSION['admin_email'], $_SESSION['admin_name']);
        $this->setFlash('success', 'You have been signed out safely.');
        if (!headers_sent()) {
            header('Location: ' . url('/admin/login'));
        }
    }

    /**
     * GET /admin or /admin/messages
     */
    public function dashboard(): void
    {
        if (!$this->requireAuth()) {
            return;
        }

        $defaultType = $this->messages->isWebmailConfigured() ? 'webmail' : 'all';
        $type = (string) ($_GET['type'] ?? $defaultType);
        $status = (string) ($_GET['status'] ?? 'all');
        $search = (string) ($_GET['q'] ?? '');
        $selectedId = (string) ($_GET['id'] ?? '');

        $filters = [
            'type'   => in_array($type, ['all', 'webmail', 'enquiry', 'feedback'], true) ? $type : $defaultType,
            'status' => in_array($status, ['all', 'unread', 'read', 'replied'], true) ? $status : 'all',
            'search' => $search,
        ];

        $messages = $this->messages->getAllMessages($filters);
        $stats = $this->messages->getStats();
        $imapError = $this->messages->getImapError();
        $config = AdminConfig::getAll();

        $activeMessage = null;
        if ($selectedId !== '') {
            $activeMessage = $this->messages->getMessageById($selectedId);
            if ($activeMessage && $activeMessage['status'] === 'unread') {
                $this->messages->markAsRead($selectedId);
                $activeMessage = $this->messages->getMessageById($selectedId);
                $stats = $this->messages->getStats();
            }
        } elseif (!empty($messages)) {
            $activeMessage = $this->messages->getMessageById($messages[0]['id']);
        }

        $sectionMap = [
            'webmail'  => 'webmail',
            'enquiry'  => 'enquiries',
            'feedback' => 'feedback',
            'all'      => 'inbox',
        ];

        $this->render('admin/dashboard', [
            'metaTitle'     => 'Messages Inbox | Admin Portal - The Lankan Nomad',
            'adminSection'  => $sectionMap[$filters['type']] ?? 'inbox',
            'adminName'     => $_SESSION['admin_name'] ?? $config['admin_name'],
            'adminEmail'    => $_SESSION['admin_email'] ?? $config['admin_email'],
            'mailFromEmail' => $config['mail_from_email'],
            'mailDriver'    => $config['mail_driver'],
            'imapError'     => $imapError,
            'webmailReady'  => $this->messages->isWebmailConfigured(),
            'csrfToken'     => $this->csrfToken(),
            'flash'         => $this->pullFlash(),
            'filters'       => $filters,
            'stats'         => $stats,
            'messages'      => $messages,
            'activeMessage' => $activeMessage,
        ], 'layouts/admin');
    }

    /**
     * GET /admin/message?id=...
     */
    public function showMessage(): void
    {
        if (!$this->requireAuth()) {
            return;
        }

        $id = trim((string) ($_GET['id'] ?? ''));
        if ($id === '') {
            $this->jsonResponse(['success' => false, 'message' => 'Missing message ID.'], 400);
            return;
        }

        $msg = $this->messages->getMessageById($id);
        if (!$msg) {
            $this->jsonResponse(['success' => false, 'message' => 'Message not found.'], 404);
            return;
        }

        if ($msg['status'] === 'unread') {
            $this->messages->markAsRead($id);
            $msg = $this->messages->getMessageById($id);
        }

        $this->jsonResponse([
            'success' => true,
            'message' => $msg,
            'stats'   => $this->messages->getStats(),
        ]);
    }

    /**
     * POST /admin/messages/reply
     */
    public function reply(): void
    {
        if (!$this->requireAuth()) {
            return;
        }

        if (!$this->verifyCsrf()) {
            if ($this->isAjax()) {
                $this->jsonResponse(['success' => false, 'message' => 'Invalid security token. Please refresh the page.'], 403);
                return;
            }
            $this->setFlash('error', 'Invalid security token.');
            header('Location: ' . url('/admin'));
            return;
        }

        $id = trim((string) ($_POST['id'] ?? ''));
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $replyBody = trim((string) ($_POST['reply_body'] ?? ''));

        $msg = $id !== '' ? $this->messages->getMessageById($id) : null;
        if (!$msg) {
            if ($this->isAjax()) {
                $this->jsonResponse(['success' => false, 'message' => 'Original message not found.'], 404);
                return;
            }
            $this->setFlash('error', 'Original message not found.');
            header('Location: ' . url('/admin'));
            return;
        }

        $recipientEmail = trim((string) ($msg['sender_email'] ?? ''));
        if ($recipientEmail === '' || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            $err = 'This message does not have a valid sender email address to reply to.';
            if ($this->isAjax()) {
                $this->jsonResponse(['success' => false, 'message' => $err], 422);
                return;
            }
            $this->setFlash('error', $err);
            header('Location: ' . url('/admin?id=' . urlencode($id)));
            return;
        }

        if ($subject === '' || $replyBody === '') {
            $err = 'Please enter both a subject and a reply message.';
            if ($this->isAjax()) {
                $this->jsonResponse(['success' => false, 'message' => $err], 422);
                return;
            }
            $this->setFlash('error', $err);
            header('Location: ' . url('/admin?id=' . urlencode($id)));
            return;
        }

        $mailResult = $this->mailer->sendReply(
            $recipientEmail,
            (string) $msg['sender_name'],
            $subject,
            $replyBody,
            $msg
        );

        $this->messages->recordReply($id, $mailResult['record']);
        $updatedMsg = $this->messages->getMessageById($id);
        $stats = $this->messages->getStats();

        $notice = $mailResult['delivered']
            ? "Reply sent to {$recipientEmail} via website mail ({$mailResult['record']['from_email']})."
            : "Reply saved & archived for {$recipientEmail}. Note: " . ($mailResult['error'] ?? 'Configure SMTP in Mail Settings for live delivery from localhost.');

        if ($this->isAjax()) {
            $this->jsonResponse([
                'success'   => true,
                'delivered' => $mailResult['delivered'],
                'notice'    => $notice,
                'message'   => $updatedMsg,
                'stats'     => $stats,
            ]);
            return;
        }

        $this->setFlash($mailResult['delivered'] ? 'success' : 'warning', $notice);
        header('Location: ' . url('/admin?id=' . urlencode($id)));
    }

    /**
     * POST /admin/messages/delete
     */
    public function delete(): void
    {
        if (!$this->requireAuth()) {
            return;
        }

        if (!$this->verifyCsrf()) {
            if ($this->isAjax()) {
                $this->jsonResponse(['success' => false, 'message' => 'Invalid security token.'], 403);
                return;
            }
            $this->setFlash('error', 'Invalid security token.');
            header('Location: ' . url('/admin'));
            return;
        }

        $id = trim((string) ($_POST['id'] ?? ''));
        if ($id === '') {
            if ($this->isAjax()) {
                $this->jsonResponse(['success' => false, 'message' => 'Missing message ID.'], 400);
                return;
            }
            header('Location: ' . url('/admin'));
            return;
        }

        $deleted = $this->messages->deleteMessage($id);
        $stats = $this->messages->getStats();

        if ($this->isAjax()) {
            $this->jsonResponse([
                'success' => $deleted,
                'message' => $deleted ? 'Message deleted permanently.' : 'Message could not be found.',
                'stats'   => $stats,
            ], $deleted ? 200 : 404);
            return;
        }

        $this->setFlash($deleted ? 'success' : 'error', $deleted ? 'Message deleted permanently.' : 'Message not found.');
        header('Location: ' . url('/admin'));
    }

    /**
     * POST /admin/messages/bulk-delete
     */
    public function bulkDelete(): void
    {
        if (!$this->requireAuth()) {
            return;
        }

        if (!$this->verifyCsrf()) {
            if ($this->isAjax()) {
                $this->jsonResponse(['success' => false, 'message' => 'Invalid security token.'], 403);
                return;
            }
            $this->setFlash('error', 'Invalid security token.');
            header('Location: ' . url('/admin'));
            return;
        }

        $ids = $_POST['ids'] ?? [];
        if (is_string($ids)) {
            $ids = array_filter(explode(',', $ids));
        }

        $count = is_array($ids) ? $this->messages->deleteMessages($ids) : 0;
        $stats = $this->messages->getStats();

        if ($this->isAjax()) {
            $this->jsonResponse([
                'success' => $count > 0,
                'deleted' => $count,
                'message' => $count > 0 ? "{$count} message(s) deleted." : 'No messages were deleted.',
                'stats'   => $stats,
            ]);
            return;
        }

        $this->setFlash($count > 0 ? 'success' : 'warning', "{$count} message(s) deleted.");
        header('Location: ' . url('/admin'));
    }

    /**
     * POST /admin/messages/toggle-read
     */
    public function toggleRead(): void
    {
        if (!$this->requireAuth()) {
            return;
        }

        if (!$this->verifyCsrf()) {
            $this->jsonResponse(['success' => false, 'message' => 'Invalid security token.'], 403);
            return;
        }

        $id = trim((string) ($_POST['id'] ?? ''));
        $target = trim((string) ($_POST['status'] ?? 'read'));

        $ok = $target === 'unread'
            ? $this->messages->markAsUnread($id)
            : $this->messages->markAsRead($id);

        $msg = $this->messages->getMessageById($id);
        $this->jsonResponse([
            'success' => $ok && $msg !== null,
            'message' => $msg,
            'stats'   => $this->messages->getStats(),
        ]);
    }

    /**
     * GET /admin/sent
     */
    public function sentEmails(): void
    {
        if (!$this->requireAuth()) {
            return;
        }

        $config = AdminConfig::getAll();
        $emails = $this->messages->getSentEmails(150);
        $stats = $this->messages->getStats();

        $this->render('admin/sent', [
            'metaTitle'     => 'Sent Website Mails | Admin Portal - The Lankan Nomad',
            'adminSection'  => 'sent',
            'adminName'     => $_SESSION['admin_name'] ?? $config['admin_name'],
            'adminEmail'    => $_SESSION['admin_email'] ?? $config['admin_email'],
            'mailFromEmail' => $config['mail_from_email'],
            'mailDriver'    => $config['mail_driver'],
            'csrfToken'     => $this->csrfToken(),
            'flash'         => $this->pullFlash(),
            'stats'         => $stats,
            'emails'        => $emails,
        ], 'layouts/admin');
    }

    /**
     * GET /admin/email-preview?file=...
     */
    public function previewEmail(): void
    {
        if (!$this->requireAuth()) {
            return;
        }

        $file = (string) ($_GET['file'] ?? '');
        $path = $this->messages->resolveEmailSnapshot($file);
        if (!$path) {
            http_response_code(404);
            echo 'Email snapshot not found.';
            return;
        }

        header('Content-Type: text/html; charset=utf-8');
        readfile($path);
    }

    /**
     * GET /admin/settings
     */
    public function settings(): void
    {
        if (!$this->requireAuth()) {
            return;
        }

        $config = AdminConfig::getAll();
        $stats = $this->messages->getStats();

        $this->render('admin/settings', [
            'metaTitle'     => 'Mail & Portal Settings | Admin Portal - The Lankan Nomad',
            'adminSection'  => 'settings',
            'adminName'     => $_SESSION['admin_name'] ?? $config['admin_name'],
            'adminEmail'    => $_SESSION['admin_email'] ?? $config['admin_email'],
            'mailFromEmail' => $config['mail_from_email'],
            'mailDriver'    => $config['mail_driver'],
            'csrfToken'     => $this->csrfToken(),
            'flash'         => $this->pullFlash(),
            'stats'         => $stats,
            'config'        => $config,
        ], 'layouts/admin');
    }

    /**
     * POST /admin/settings
     */
    public function saveSettings(): void
    {
        if (!$this->requireAuth()) {
            return;
        }

        if (!$this->verifyCsrf()) {
            $this->setFlash('error', 'Invalid security token.');
            header('Location: ' . url('/admin/settings'));
            return;
        }

        $updates = [
            'admin_name'      => trim((string) ($_POST['admin_name'] ?? 'Avenora Admin')),
            'mail_driver'     => in_array($_POST['mail_driver'] ?? 'mail', ['mail', 'smtp'], true) ? $_POST['mail_driver'] : 'mail',
            'mail_from_email' => trim((string) ($_POST['mail_from_email'] ?? 'info@thelankannomad.com')),
            'mail_from_name'  => trim((string) ($_POST['mail_from_name'] ?? 'The Lankan Nomad')),
            'mail_reply_to'   => trim((string) ($_POST['mail_reply_to'] ?? 'info@thelankannomad.com')),
            'smtp_host'       => trim((string) ($_POST['smtp_host'] ?? '')),
            'smtp_port'       => (int) ($_POST['smtp_port'] ?? 587),
            'smtp_username'   => trim((string) ($_POST['smtp_username'] ?? '')),
            'smtp_encryption' => in_array($_POST['smtp_encryption'] ?? 'tls', ['tls', 'ssl', 'none'], true) ? $_POST['smtp_encryption'] : 'tls',
            'imap_host'       => trim((string) ($_POST['imap_host'] ?? '')),
            'imap_port'       => (int) ($_POST['imap_port'] ?? 993),
            'imap_username'   => trim((string) ($_POST['imap_username'] ?? '')),
            'imap_encryption' => in_array($_POST['imap_encryption'] ?? 'ssl', ['ssl', 'tls', 'none'], true) ? $_POST['imap_encryption'] : 'ssl',
        ];

        $smtpPass = (string) ($_POST['smtp_password'] ?? '');
        if ($smtpPass !== '') {
            $updates['smtp_password'] = $smtpPass;
        }

        $imapPass = (string) ($_POST['imap_password'] ?? '');
        if ($imapPass !== '') {
            $updates['imap_password'] = $imapPass;
        }

        $newAdminEmail = trim((string) ($_POST['admin_email'] ?? ''));
        if ($newAdminEmail !== '' && filter_var($newAdminEmail, FILTER_VALIDATE_EMAIL)) {
            $updates['admin_email'] = $newAdminEmail;
            $_SESSION['admin_email'] = $newAdminEmail;
        }

        $newPassword = (string) ($_POST['new_password'] ?? '');
        if ($newPassword !== '') {
            if (strlen($newPassword) < 8) {
                $this->setFlash('error', 'New password must be at least 8 characters.');
                header('Location: ' . url('/admin/settings'));
                return;
            }
            $updates['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $_SESSION['admin_name'] = $updates['admin_name'];
        AdminConfig::saveSettings($updates);

        $this->setFlash('success', 'Website mail and portal settings updated.');
        header('Location: ' . url('/admin/settings'));
    }

    /**
     * POST /admin/settings/test-mail
     */
    public function sendTestMail(): void
    {
        if (!$this->requireAuth()) {
            return;
        }

        if (!$this->verifyCsrf()) {
            $this->setFlash('error', 'Invalid security token.');
            header('Location: ' . url('/admin/settings'));
            return;
        }

        $to = trim((string) ($_POST['test_email'] ?? ''));
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->setFlash('error', 'Please enter a valid recipient email for the test.');
            header('Location: ' . url('/admin/settings'));
            return;
        }

        $result = $this->mailer->sendReply(
            $to,
            'Admin Test',
            'Website Mail Configuration Test - The Lankan Nomad',
            "This is a test email sent from The Lankan Nomad Admin Portal.\n\nIf you received this message, your website mail configuration is working properly."
        );

        if ($result['delivered']) {
            $this->setFlash('success', "Test email delivered to {$to} via {$result['driver']}.");
        } else {
            $this->setFlash('warning', "Test email logged to storage/emails/{$result['snapshot']}, but live delivery failed: " . ($result['error'] ?? 'Unknown error'));
        }

        header('Location: ' . url('/admin/settings'));
    }
}
