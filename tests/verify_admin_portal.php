<?php

/**
 * End-to-End Verification Script for The Lankan Nomad Admin Portal
 * Tests MessageService, MailerService, and live HTTP routes (Auth, Inbox, Reply, Delete, Sent, Settings).
 */

define('ROOT_PATH', dirname(__DIR__));
require_once ROOT_PATH . '/bootstrap/app.php';

use App\Services\MessageService;

$failures = 0;
function assertTrue(bool $cond, string $label): void
{
    global $failures;
    echo ($cond ? "[PASS] " : "[FAIL] ") . $label . "\n";
    if (!$cond) {
        $failures++;
    }
}

echo "=== 1. Service Layer Verification ===\n";
$msgService = new MessageService();
$initialStats = $msgService->getStats();
assertTrue($initialStats['total'] > 0, "Loaded existing messages ({$initialStats['total']} total)");

// Append a temporary test enquiry
$enqFile = ROOT_PATH . '/storage/logs/enquiries.log';
$testEntry = [
    'timestamp'       => date('Y-m-d H:i:s'),
    'first_name'      => 'TestAdmin',
    'last_name'       => 'Verification',
    'email'           => 'test.verify@example.com',
    'country'         => 'United Kingdom',
    'whatsapp'        => '+447700900123',
    'arrival_date'    => '2027-01-10',
    'length_of_stay'  => '3 months',
    'travellers'      => '1 solo traveller',
    'destination'     => 'Weligama',
    'help_with'       => ['Accommodation'],
    'budget'          => '$2,000 - $4,000',
    'additional_info' => 'Automated admin portal verification message.'
];
$rawLine = json_encode($testEntry, JSON_UNESCAPED_UNICODE);
file_put_contents($enqFile, $rawLine . PHP_EOL, FILE_APPEND | LOCK_EX);

$testId = 'enq_' . substr(sha1($rawLine), 0, 12);
$found = $msgService->getMessageById($testId);
assertTrue($found !== null && $found['sender_email'] === 'test.verify@example.com', "Found temporary test enquiry ({$testId})");

echo "\n=== 2. Live HTTP Route Verification ===\n";
$base = 'http://127.0.0.1:8765';
$cookieFile = sys_get_temp_dir() . '/avenora_admin_test_cookies.txt';
@unlink($cookieFile);

function httpReq(string $url, string $method = 'GET', array $postData = [], string $cookieFile = '', array $headers = []): array
{
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    if ($cookieFile !== '') {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    }
    if (!empty($headers)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }
    $raw = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return [
        'status' => $status,
        'headers' => substr((string) $raw, 0, $headerSize),
        'body' => substr((string) $raw, $headerSize),
    ];
}

// 2a. Unauthenticated /admin redirects to /admin/login
$r = httpReq($base . '/admin', 'GET', [], $cookieFile);
assertTrue($r['status'] === 302 && stripos($r['headers'], '/admin/login') !== false, "Unauthenticated GET /admin redirects to /admin/login");

// 2b. GET /admin/login renders form & CSRF
$r = httpReq($base . '/admin/login', 'GET', [], $cookieFile);
assertTrue($r['status'] === 200 && strpos($r['body'], 'Sign In to Admin Portal') !== false, "GET /admin/login renders sign-in page");
preg_match('/name="csrf_token" value="([^"]+)"/', $r['body'], $m);
$csrf = $m[1] ?? '';
assertTrue($csrf !== '', "Extracted CSRF token from login form");

// 2c. POST /admin/login with valid credentials
$r = httpReq($base . '/admin/login', 'POST', [
    'csrf_token' => $csrf,
    'email'      => 'admin@thelankannomad.com',
    'password'   => 'Admin@2026!',
], $cookieFile);
assertTrue($r['status'] === 302 && stripos($r['headers'], '/admin') !== false, "POST /admin/login authenticates and redirects to /admin");

// 2d. Authenticated GET /admin
$r = httpReq($base . '/admin', 'GET', [], $cookieFile);
if ($r['status'] !== 200) {
    echo "DEBUG GET /admin status={$r['status']} headers=" . trim($r['headers']) . "\n";
    echo "DEBUG body=" . substr($r['body'], 0, 300) . "\n";
}
assertTrue($r['status'] === 200 && strpos($r['body'], 'Total Messages') !== false, "Authenticated GET /admin renders inbox dashboard");
preg_match('/data-csrf="([^"]+)"/', $r['body'], $m2);
$authCsrf = $m2[1] ?? '';
assertTrue($authCsrf !== '', "Extracted authenticated CSRF token");

// 2e. AJAX GET /admin/message?id=...
$r = httpReq($base . '/admin/message?id=' . urlencode($testId), 'GET', [], $cookieFile, [
    'Accept: application/json',
    'X-Requested-With: XMLHttpRequest',
]);
$json = json_decode($r['body'], true);
assertTrue($r['status'] === 200 && !empty($json['success']) && $json['message']['status'] === 'read', "GET /admin/message marks message as read and returns JSON");

// 2f. AJAX POST /admin/messages/reply
$r = httpReq($base . '/admin/messages/reply', 'POST', [
    'csrf_token' => $authCsrf,
    'id'         => $testId,
    'subject'    => 'Re: Verification Stay Enquiry',
    'reply_body' => 'Hello TestAdmin, this is an automated reply verification.',
], $cookieFile, [
    'Accept: application/json',
    'X-Requested-With: XMLHttpRequest',
]);
$json = json_decode($r['body'], true);
assertTrue($r['status'] === 200 && !empty($json['success']) && $json['message']['status'] === 'replied', "POST /admin/messages/reply sends/archives reply and marks status as replied");

// Clean up generated reply snapshot
$snapshot = $json['message']['replies'][0]['snapshot'] ?? '';
if ($snapshot !== '' && is_file(ROOT_PATH . '/storage/emails/' . basename($snapshot))) {
    @unlink(ROOT_PATH . '/storage/emails/' . basename($snapshot));
}

// 2g. AJAX POST /admin/messages/delete
$r = httpReq($base . '/admin/messages/delete', 'POST', [
    'csrf_token' => $authCsrf,
    'id'         => $testId,
], $cookieFile, [
    'Accept: application/json',
    'X-Requested-With: XMLHttpRequest',
]);
$json = json_decode($r['body'], true);
assertTrue($r['status'] === 200 && !empty($json['success']), "POST /admin/messages/delete removes temporary test message");

// 2h. Verify /admin/sent and /admin/settings
$rSent = httpReq($base . '/admin/sent', 'GET', [], $cookieFile);
assertTrue($rSent['status'] === 200 && strpos($rSent['body'], 'Sent Website Mails') !== false, "GET /admin/sent renders sent emails log");

$rSettings = httpReq($base . '/admin/settings', 'GET', [], $cookieFile);
assertTrue($rSettings['status'] === 200 && strpos($rSettings['body'], 'Website Mail &amp; Security') !== false, "GET /admin/settings renders mail & portal settings");

@unlink($cookieFile);

echo "\n=== Summary ===\n";
if ($failures === 0) {
    echo "ALL ADMIN PORTAL VERIFICATION CHECKS PASSED!\n";
    exit(0);
} else {
    echo "{$failures} CHECK(S) FAILED.\n";
    exit(1);
}
