<?php
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Geçersiz istek');
}

$market = trim($_POST['market'] ?? '');

$allowedMarkets = ['trendyol', 'hepsiburada', 'n11'];
if (!in_array($market, $allowedMarkets, true)) {
    http_response_code(400);
    exit('Geçersiz pazaryeri');
}

$supplierId = trim($_POST['supplier_id'] ?? '');
$apiUser    = trim($_POST['api_user'] ?? '');
$apiKey     = trim($_POST['api_key'] ?? '');
$apiSecret  = trim($_POST['api_secret'] ?? '');

$checkStmt = $pdo->prepare("SELECT id FROM marketplace_settings WHERE market_code = :market LIMIT 1");
$checkStmt->execute(['market' => $market]);
$exists = $checkStmt->fetch();

if ($exists) {
    $updateStmt = $pdo->prepare("
        UPDATE marketplace_settings
        SET supplier_id = :supplier_id,
            api_user    = :api_user,
            api_key     = :api_key,
            api_secret  = :api_secret,
            updated_at  = NOW()
        WHERE market_code = :market
    ");

    $updateStmt->execute([
        'supplier_id' => $supplierId !== '' ? $supplierId : null,
        'api_user'    => $apiUser !== '' ? $apiUser : null,
        'api_key'     => $apiKey !== '' ? $apiKey : null,
        'api_secret'  => $apiSecret !== '' ? $apiSecret : null,
        'market'      => $market
    ]);
} else {
    $insertStmt = $pdo->prepare("
        INSERT INTO marketplace_settings (market_code, supplier_id, api_user, api_key, api_secret)
        VALUES (:market, :supplier_id, :api_user, :api_key, :api_secret)
    ");

    $insertStmt->execute([
        'market'      => $market,
        'supplier_id' => $supplierId !== '' ? $supplierId : null,
        'api_user'    => $apiUser !== '' ? $apiUser : null,
        'api_key'     => $apiKey !== '' ? $apiKey : null,
        'api_secret'  => $apiSecret !== '' ? $apiSecret : null
    ]);
}

echo 'Ayarlar başarıyla kaydedildi.';