<?php
// license-api.php در سرور شما

header('Content-Type: application/json');

// اتصال به دیتابیس
$db = new PDO('mysql:host=localhost;dbname=shahkoch_Licen_se12Ve__56rifY', 'shahkoch_LiC_45Ver__fYCesnse', 'f6QqtTaB)I7(C9HltO');

$license_key = $_POST['license_key'] ?? '';
$product = $_POST['product'] ?? '';
$domain = $_POST['domain'] ?? '';

// بررسی لایسنس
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
    // به‌روزرسانی آخرین استفاده
    $stmt = $db->prepare("UPDATE licenses SET last_check = NOW() WHERE id = ?");
    $stmt->execute([$license['id']]);

    echo json_encode([
        'status' => 'active',
        'message' => 'License is valid',
        'expires_at' => $license['expires_at'],
        'is_pro' => ($license['pro'] ? true : false)
    ]);
} else {
    echo json_encode([
        'trace' => $license,
        'status' => 'invalid',
        'message' => 'Invalid license or domain not authorized'
    ]);
}