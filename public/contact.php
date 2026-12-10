<?php
/**
 * NIBG contact form → email.
 *
 * Receives the website's contact form (POST, multipart/form-data) and emails
 * it to NIBG's inbox using the hosting account's own mail server (PHP mail()).
 * Built for the Namecheap shared hosting that serves
 * nigeriaindonesiabusinessgroup.com. Upload it next to index.html.
 *
 * Always answers JSON: {"ok": true} or {"ok": false, "error": "..."}.
 */

// ---- Settings ----------------------------------------------------------
const TO_EMAIL   = 'info@nigeriaindonesiabusinessgroup.com';
// Must be an address on this domain, or the hosting mail server and
// receiving inboxes may reject or spam-folder the message.
const FROM_EMAIL = 'info@nigeriaindonesiabusinessgroup.com';
const FROM_NAME  = 'NIBG Website';

// Pages allowed to post to this script from another address (the copy of the
// site on GitHub Pages). Same-site requests are always allowed.
const ALLOWED_ORIGINS = [
    'https://nigeriaindonesiabusinessgroup.com',
    'https://www.nigeriaindonesiabusinessgroup.com',
    'https://jcsstylesandtech-lab.github.io',
];

// At most this many messages per visitor (IP address) per window.
const RATE_LIMIT  = 5;
const RATE_WINDOW = 600; // seconds
// ------------------------------------------------------------------------

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && in_array($origin, ALLOWED_ORIGINS, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
    header('Access-Control-Allow-Methods: POST, OPTIONS');
}

function reply(int $status, array $body): void {
    http_response_code($status);
    echo json_encode($body);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    reply(204, []);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    reply(405, ['ok' => false, 'error' => 'method']);
}
if ($origin !== '' && !in_array($origin, ALLOWED_ORIGINS, true)) {
    reply(403, ['ok' => false, 'error' => 'origin']);
}

// Hidden "website" field: people never see it, spam bots fill it in.
// Pretend success so bots don't learn to skip it.
if (trim($_POST['website'] ?? '') !== '') {
    reply(200, ['ok' => true]);
}

/** Read a field, trim it, cap its length, and strip control characters. */
function field(string $key, int $max, bool $multiline = false): string {
    $v = trim((string)($_POST[$key] ?? ''));
    $v = $multiline
        ? preg_replace('/[^\P{C}\n\t]/u', '', str_replace("\r\n", "\n", $v))
        : preg_replace('/\p{C}/u', '', $v); // no newlines: blocks header injection
    return mb_substr($v ?? '', 0, $max);
}

$name    = field('name', 100);
$email   = field('email', 160);
$org     = field('organization', 120);
$message = field('message', 3000, true);

if ($name === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    reply(422, ['ok' => false, 'error' => 'invalid']);
}

// Simple per-IP rate limit, kept in the server's temp folder.
$ip   = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$file = sys_get_temp_dir() . '/nibg_contact_' . hash('sha256', $ip);
$now  = time();
$hits = array_filter(
    is_file($file) ? (array)json_decode((string)file_get_contents($file), true) : [],
    fn($t) => is_int($t) && $t > $now - RATE_WINDOW
);
if (count($hits) >= RATE_LIMIT) {
    reply(429, ['ok' => false, 'error' => 'rate']);
}
$hits[] = $now;
@file_put_contents($file, json_encode(array_values($hits)), LOCK_EX);

// Build the email. Encoded headers keep names with accents intact.
$enc = fn(string $s) => '=?UTF-8?B?' . base64_encode($s) . '?=';
$subject = $enc('Website enquiry from ' . $name . ($org !== '' ? ' (' . $org . ')' : ''));

$body = "New message from the NIBG website contact form.\n\n"
      . "Name:         {$name}\n"
      . "Email:        {$email}\n"
      . "Organisation: " . ($org !== '' ? $org : '-') . "\n"
      . "Sent:         " . gmdate('j F Y, H:i') . " UTC\n"
      . "\n----------------------------------------\n\n"
      . $message . "\n\n"
      . "----------------------------------------\n"
      . "Reply to this email to answer {$name} directly.\n";

$headers = implode("\r\n", [
    'From: ' . $enc(FROM_NAME) . ' <' . FROM_EMAIL . '>',
    'Reply-To: ' . $enc($name) . ' <' . $email . '>',
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
    'X-Mailer: NIBG-Website',
]);

// "-f" sets the envelope sender, which many shared hosts require.
$sent = mail(TO_EMAIL, $subject, $body, $headers, '-f' . FROM_EMAIL);

if (!$sent) {
    error_log('NIBG contact form: mail() failed for message from ' . $email);
    reply(500, ['ok' => false, 'error' => 'send']);
}
reply(200, ['ok' => true]);
