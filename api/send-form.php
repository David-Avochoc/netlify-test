<?php

header('Content-Type: application/json');

const MAX_TRANSCRIPT_SIZE = 5 * 1024 * 1024; // 5 MB

function respond($code, $ok, $message)
{
    http_response_code($code);

    echo json_encode([
        'ok' => $ok,
        'message' => $message,
    ]);

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, false, 'Method not allowed.');
}

// Load private configuration.
$configPath = __DIR__ . '/../../private_html/form-config.php';

if (!is_file($configPath)) {
    error_log('Form config not found at ' . $configPath);
    respond(500, false, 'Server configuration error.');
}

$config = require $configPath;

// Honeypot: pretend success if a bot fills this field.
if (!empty($_POST['website'])) {
    respond(200, true, 'Thanks! Your message has been sent.');
}

// Identify the form route.
$formId = $_POST['formId'] ?? '';
$route = $config['routes'][$formId] ?? null;

if (!$route) {
    respond(400, false, 'Unknown form.');
}

// Validate email address.
$email = $_POST['email'] ?? '';

if (!is_string($email)) {
    respond(400, false, 'Please enter a valid email.');
}

$email = trim($email);

if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(400, false, 'Please enter a valid email.');
}

// Process the transcript upload.
// The transcript is required for the application form only.
$attachment = null;
$transcriptRequired = ($formId === 'application');

if (isset($_FILES['transcript'])) {
    $file = $_FILES['transcript'];

    if (!is_array($file) || !isset($file['error'])) {
        respond(400, false, 'Invalid transcript upload.');
    }

    if (is_array($file['error'])) {
        respond(400, false, 'Please upload one PDF transcript.');
    }

    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        if ($transcriptRequired) {
            respond(400, false, 'Please upload your academic transcript.');
        }
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        switch ($file['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                respond(400, false, 'The transcript must not exceed 5 MB.');

            case UPLOAD_ERR_PARTIAL:
                respond(400, false, 'The transcript upload was incomplete.');

            case UPLOAD_ERR_NO_TMP_DIR:
            case UPLOAD_ERR_CANT_WRITE:
                error_log('Transcript upload failed due to a server storage error.');
                respond(500, false, 'Unable to process the upload. Please try again.');

            default:
                respond(400, false, 'The transcript could not be uploaded.');
        }
    } else {
        $tmpPath = $file['tmp_name'] ?? '';
        $originalName = $file['name'] ?? '';
        $fileSize = $file['size'] ?? 0;

        if (
            !is_string($tmpPath) ||
            !is_uploaded_file($tmpPath) ||
            !is_string($originalName) ||
            !is_int($fileSize) ||
            $fileSize <= 0
        ) {
            respond(400, false, 'Invalid transcript upload.');
        }

        // Enforce the 5 MB limit on the server.
        if ($fileSize > MAX_TRANSCRIPT_SIZE) {
            respond(400, false, 'The transcript must not exceed 5 MB.');
        }

        // Check the filename extension.
        if (strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) !== 'pdf') {
            respond(400, false, 'Please upload your transcript as a PDF.');
        }

        // Detect the actual file MIME type instead of trusting the browser.
        if (!class_exists('finfo')) {
            error_log('PHP fileinfo extension is not available.');
            respond(500, false, 'Unable to validate the uploaded file.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($tmpPath);

        if ($mimeType !== 'application/pdf') {
            respond(400, false, 'The uploaded file must be a valid PDF.');
        }

        // Check the PDF signature.
        $handle = fopen($tmpPath, 'rb');

        if ($handle === false) {
            respond(400, false, 'Unable to read the uploaded transcript.');
        }

        $signature = fread($handle, 5);
        fclose($handle);

        if ($signature !== '%PDF-') {
            respond(400, false, 'The uploaded file is not a valid PDF.');
        }

        // Read the validated PDF for the Elastic Email attachment.
        $pdfContent = file_get_contents($tmpPath);

        if ($pdfContent === false) {
            error_log('Unable to read uploaded transcript.');
            respond(500, false, 'Unable to process the transcript. Please try again.');
        }

        // Strip any path components from the supplied filename.
        $safeFilename = basename(str_replace('\\', '/', $originalName));

        // Elastic Email expects base64 content in BinaryContent.
        $attachment = [
            'BinaryContent' => base64_encode($pdfContent),
            'Name' => $safeFilename,
            'ContentType' => 'application/pdf',
            'Size' => $fileSize,
        ];

        unset($pdfContent);
    }
} elseif ($transcriptRequired) {
    respond(400, false, 'Please upload your academic transcript.');
}

// Build an HTML table of submitted fields.
$ignored = ['formId', 'website'];
$rows = '';

foreach ($_POST as $key => $value) {
    if (in_array($key, $ignored, true)) {
        continue;
    }

    if (is_array($value)) {
        $value = implode(', ', array_map(
            static fn($item) => is_scalar($item) ? (string) $item : '',
            $value
        ));
    } elseif (!is_scalar($value)) {
        continue;
    }

    $k = htmlspecialchars((string) $key, ENT_QUOTES, 'UTF-8');
    $v = htmlspecialchars(
        substr((string) $value, 0, 5000),
        ENT_QUOTES,
        'UTF-8'
    );

    $rows .= '<tr>'
        . '<td style="padding:6px 12px;font-weight:bold;vertical-align:top">'
        . $k
        . '</td>'
        . '<td style="padding:6px 12px;white-space:pre-wrap">'
        . $v
        . '</td>'
        . '</tr>';
}

// Include the attachment filename in the email body.
if ($attachment !== null) {
    $filename = htmlspecialchars(
        $attachment['Name'],
        ENT_QUOTES,
        'UTF-8'
    );

    $rows .= '<tr>'
        . '<td style="padding:6px 12px;font-weight:bold;vertical-align:top">'
        . 'Transcript'
        . '</td>'
        . '<td style="padding:6px 12px">'
        . $filename
        . ' (PDF attachment)'
        . '</td>'
        . '</tr>';
}

$subject = $route['subject'];

$html = '<h2>'
    . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8')
    . '</h2><table>'
    . $rows
    . '</table>';

// Configure recipients.
$recipients = [
    'To' => $route['to'],
];

if (!empty($route['cc'])) {
    $recipients['CC'] = $route['cc'];
}

// Build the email content.
$content = [
    'From' => "{$config['from_name']} <{$config['from_email']}>",
    'Subject' => $subject,
    'Body' => [
        [
            'ContentType' => 'HTML',
            'Charset' => 'utf-8',
            'Content' => $html,
        ],
    ],
];

if ($email !== '') {
    $content['ReplyTo'] = $email;
}

// Attach the PDF only when one has been uploaded.
if ($attachment !== null) {
    $content['Attachments'] = [$attachment];
}

// Send through Elastic Email.
$payload = [
    'Recipients' => $recipients,
    'Content' => $content,
];

$jsonPayload = json_encode($payload);

if ($jsonPayload === false) {
    error_log('Unable to encode the Elastic Email request.');
    respond(500, false, 'Sorry, something went wrong. Please try again.');
}

$ch = curl_init('https://api.elasticemail.com/v4/emails/transactional');

curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'X-ElasticEmail-ApiKey: ' . $config['api_key'],
    ],
    CURLOPT_POSTFIELDS => $jsonPayload,
]);

$response = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);

if ($response === false || $status < 200 || $status >= 300) {
    error_log(
        "Elastic Email error ({$status}): "
        . ($error ?: (string) $response)
    );

    respond(502, false, 'Sorry, something went wrong. Please try again.');
}

respond(200, true, 'Thanks! Your message has been sent.');
