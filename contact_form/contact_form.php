<?php

header('Content-Type: application/json');

$from = getenv('MAIL_FROM') ?: 'no-reply@localhost';
$sendTo = getenv('CONTACT_TO');
$secret = getenv('RECAPTCHA_SECRET');
$subject = 'New message from contact form';
$fields = ['name' => 'Name', 'email' => 'Email', 'subject' => 'Subject', 'message' => 'Message'];

function respond(string $type, string $message): void
{
    echo json_encode(['type' => $type, 'message' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    respond('danger', 'Method not allowed');
}

if (empty($_POST['g-recaptcha-response'])) {
    respond('danger', 'Please click on the reCAPTCHA box.');
}

// تایید ریکپچا (secret از env، با POST)
$c = curl_init('https://www.google.com/recaptcha/api/siteverify');
curl_setopt_array($c, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'secret' => $secret,
        'response' => $_POST['g-recaptcha-response'],
        'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
    ]),
    CURLOPT_TIMEOUT => 10,
]);
$verify = json_decode((string) curl_exec($c));
curl_close($c);

if (empty($verify->success)) {
    respond('danger', 'Robot verification failed, please try again.');
}

$email = trim($_POST['email'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond('danger', 'Please enter a valid email address.');
}

$body = "You have new message from Contact Form<br>\n";
foreach ($fields as $key => $label) {
    $value = htmlspecialchars(trim($_POST[$key] ?? ''), ENT_QUOTES, 'UTF-8');
    $body .= "$label: " . nl2br($value) . "<br>\n";
}

// جلوگیری از header injection: ایمیل کاربر فقط پس از اعتبارسنجی در Reply-To
$headers = implode("\r\n", [
    'MIME-Version: 1.0',
    'Content-Type: text/html; charset="UTF-8"',
    'From: ' . $from,
    'Reply-To: ' . $email,
]);

if ($sendTo && @mail($sendTo, $subject, $body, $headers)) {
    respond('success', 'Contact form successfully submitted. Thank you, I will get back to you soon!');
}

error_log('contact_form: mail() failed');
respond('danger', 'There was an error while submitting the form. Please try again later');
