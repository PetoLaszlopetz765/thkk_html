<?php
declare(strict_types=1);

// Shared hosting contact form endpoint.
$to = 'info@thkk.hu';
$siteName = 'THKK Weboldal';
$basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$contactPage = ($basePath === '' ? '' : $basePath) . '/kapcsolat.html';
$storageDir = __DIR__ . '/storage';
$logFile = $storageDir . '/contact-submissions.log';
$rateLimitFile = $storageDir . '/rate-limit.json';

function redirect(string $contactPage, string $status): never
{
    header('Location: ' . $contactPage . '?status=' . $status);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($contactPage, 'error');
}

// Honeypot spam field: real visitors never fill this hidden input.
// Bots that do are silently "accepted" so they don't learn to avoid it.
if (!empty($_POST['website'] ?? '')) {
    redirect($contactPage, 'ok');
}

// Time-trap: the form sets this via JS on load. Instant/absent submissions
// are typically scripted bots, not humans reading and filling the form.
$formTs = (int)($_POST['form_ts'] ?? 0);
$elapsedMs = $formTs > 0 ? (int)(microtime(true) * 1000) - $formTs : 0;
if ($formTs <= 0 || $elapsedMs < 3000 || $elapsedMs > 3600000) {
    redirect($contactPage, 'ok');
}

$ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');

if (!is_dir($storageDir)) {
    mkdir($storageDir, 0755, true);
}

// Basic per-IP rate limiting: max 5 submissions per hour.
$now = time();
$limits = [];
$fp = fopen($rateLimitFile, 'c+');
if ($fp !== false) {
    flock($fp, LOCK_EX);
    $raw = stream_get_contents($fp);
    $limits = $raw ? (json_decode($raw, true) ?: []) : [];

    $recent = array_filter($limits[$ip] ?? [], static fn ($ts) => $ts > $now - 3600);

    if (count($recent) >= 5) {
        flock($fp, LOCK_UN);
        fclose($fp);
        redirect($contactPage, 'error');
    }

    $recent[] = $now;
    $limits[$ip] = array_values($recent);

    // Keep the file small: drop IPs with no activity in the last day.
    foreach ($limits as $key => $timestamps) {
        $timestamps = array_filter($timestamps, static fn ($ts) => $ts > $now - 86400);
        if (empty($timestamps)) {
            unset($limits[$key]);
        } else {
            $limits[$key] = array_values($timestamps);
        }
    }

    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($limits));
    flock($fp, LOCK_UN);
    fclose($fp);
}

$name = trim((string)($_POST['name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$phone = trim((string)($_POST['phone'] ?? ''));
$topic = trim((string)($_POST['topic'] ?? ''));
$message = trim((string)($_POST['message'] ?? ''));

if ($name === '' || $email === '' || $phone === '' || $message === '') {
    redirect($contactPage, 'error');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirect($contactPage, 'error');
}

// Persist every valid submission locally first, so nothing is lost even if
// mail() fails or the message is filtered as spam by the receiving server.
$logEntry = [
    'time' => date('c', $now),
    'ip' => $ip,
    'name' => $name,
    'email' => $email,
    'phone' => $phone,
    'topic' => $topic,
    'message' => $message,
];
file_put_contents($logFile, json_encode($logEntry, JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX);

$cleanName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
$cleanEmail = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
$cleanPhone = htmlspecialchars($phone, ENT_QUOTES, 'UTF-8');
$cleanTopic = htmlspecialchars($topic, ENT_QUOTES, 'UTF-8');
$cleanMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');

$subject = 'Uj kapcsolatfelvetel - ' . $siteName;
$body = "Nev: {$cleanName}\n" .
        "E-mail: {$cleanEmail}\n" .
        "Telefon: {$cleanPhone}\n" .
        "Temakor: {$cleanTopic}\n\n" .
        "Uzenet:\n{$cleanMessage}\n";

$headers = [];
$headers[] = 'MIME-Version: 1.0';
$headers[] = 'Content-type: text/plain; charset=UTF-8';
$headers[] = 'From: THKK Weboldal <noreply@thkk.hu>';
$headers[] = 'Reply-To: ' . $cleanEmail;

mail($to, $subject, $body, implode("\r\n", $headers));

// The submission is already saved above, so we confirm success to the
// visitor regardless of the mail() outcome (checked separately via storage).
redirect($contactPage, 'ok');
