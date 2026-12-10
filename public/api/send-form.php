<?php
header('Content-Type: application/json');

function respond($code, $ok, $message)
{
    http_response_code($code);
    echo json_encode(['ok' => $ok, 'message' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, false, 'Method not allowed.');
}

// public_html/api/send-form.php  →  ../../private_html/form-config.php
$configPath = __DIR__ . '/../../private_html/form-config.php';
if (!is_file($configPath)) {
    error_log('Form config not found at ' . $configPath);
    respond(500, false, 'Server configuration error.');
}
$config = require $configPath;

// Honeypot: bots fill it, humans can't see it. Pretend success.
if (!empty($_POST['website'])) {
    respond(200, true, 'Thanks! Your message has been sent.');
}

$formId = $_POST['formId'] ?? '';
$route = $config['routes'][$formId] ?? null;
if (!$route) {
    respond(400, false, 'Unknown form.');
}

$email = trim($_POST['email'] ?? '');
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(400, false, 'Please enter a valid email.');
}

// Build an HTML table of all submitted fields
$ignored = ['formId', 'website'];
$rows = '';
foreach ($_POST as $key => $value) {
    if (in_array($key, $ignored, true))
        continue;
    if (is_array($value))
        $value = implode(', ', $value);
    $k = htmlspecialchars($key, ENT_QUOTES, 'UTF-8');
    $v = htmlspecialchars(substr((string) $value, 0, 5000), ENT_QUOTES, 'UTF-8');
    $rows .= "<tr><td style=\"padding:6px 12px;font-weight:bold;vertical-align:top\">{$k}</td>"
        . "<td style=\"padding:6px 12px;white-space:pre-wrap\">{$v}</td></tr>";
}
$subject = $route['subject'];
$html = '<h2>' . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . "</h2><table>{$rows}</table>";

$recipients = ['To' => $route['to']];
if (!empty($route['cc']))
    $recipients['CC'] = $route['cc'];

$content = [
    'From' => "{$config['from_name']} <{$config['from_email']}>",
    'Subject' => $subject,
    'Body' => [['ContentType' => 'HTML', 'Charset' => 'utf-8', 'Content' => $html]],
];
if ($email !== '')
    $content['ReplyTo'] = $email; // hit Reply to answer the sender

$ch = curl_init('https://api.elasticemail.com/v4/emails/transactional');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'X-ElasticEmail-ApiKey: ' . $config['api_key'],
    ],
    CURLOPT_POSTFIELDS => json_encode(['Recipients' => $recipients, 'Content' => $content]),
]);
$response = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);

if ($response === false || $status >= 300) {
    error_log("Elastic Email error ({$status}): " . ($error ?: $response));
    respond(502, false, 'Sorry, something went wrong. Please try again.');
}

respond(200, true, 'Thanks! Your message has been sent.');