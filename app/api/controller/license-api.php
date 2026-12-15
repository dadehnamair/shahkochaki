<?php

header('Content-Type: application/json');

function respond(int $code, array $body): void
{
    http_response_code($code);
    echo json_encode($body);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['status' => 'error', 'message' => 'Method not allowed']);
}

$license_key = $_POST['license_key'] ?? '';
$product = $_POST['product'] ?? '';
$domain = $_POST['domain'] ?? '';

try {
    $db = new PDO(
        sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', getenv('DB_HOST') ?: 'db', getenv('DB_NAME')),
        getenv('DB_USER'),
        getenv('DB_PASSWORD'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );

    $stmt = $db->prepare("
        SELECT * FROM licenses
        WHERE license_key = ?
        AND product = ?
        AND (domain = ? OR domain = '*')
        AND status = 'active'
        AND expires_at > NOW()
    ");
    $stmt->execute([$license_key, $product, $domain]);
    $license = $stmt->fetch();

    if ($license) {
        $db->prepare("UPDATE licenses SET last_check = NOW() WHERE id = ?")->execute([$license['id']]);

        respond(200, [
            'status' => 'active',
            'message' => 'License is valid',
            'expires_at' => $license['expires_at'],
            'is_pro' => (bool) $license['pro'],
        ]);
    }

    respond(200, [
        'status' => 'invalid',
        'message' => 'Invalid license or domain not authorized',
    ]);
} catch (PDOException $e) {
    error_log('license-api: ' . $e->getMessage());
    respond(500, ['status' => 'error', 'message' => 'Internal server error']);
}
