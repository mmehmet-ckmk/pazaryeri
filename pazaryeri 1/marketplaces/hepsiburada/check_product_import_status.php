<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../assets/db.php';
require_once __DIR__ . '/../../assets/log_helper.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $trackingId = trim($_GET['tracking_id'] ?? '');

    if ($trackingId === '') {
        throw new Exception('tracking_id gerekli.');
    }

    $stmt = $pdo->prepare("
        SELECT api_user, api_secret
        FROM marketplace_settings
        WHERE market_code = 'hepsiburada'
        LIMIT 1
    ");
    $stmt->execute();
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$settings || empty($settings['api_user']) || empty($settings['api_secret'])) {
        throw new Exception('Hepsiburada API bilgileri eksik.');
    }

    $username = trim((string)$settings['api_user']);
    $password = trim((string)$settings['api_secret']);

    $url = "https://mpop.hepsiburada.com/product/api/products/status/" . rawurlencode($trackingId) . "?page=0&size=100";

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => true,
        CURLOPT_USERPWD => $username . ':' . $password,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'User-Agent: cmticaret_dev'
        ],
        CURLOPT_TIMEOUT => 120
    ]);

    $response = curl_exec($ch);



    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false || $curlError) {
        throw new Exception('cURL hatası: ' . $curlError);
    }

    $json = json_decode($response, true);

    addMarketplaceLog($pdo, [
    'market_code' => 'hepsiburada',
    'log_type' => 'status_check',
    'status' => 'success',
    'message' => 'Durum sorgulandı',
    'response_data' => json_encode($json)
]);

    if (!is_array($json)) {
        throw new Exception('Sunucu JSON dönmedi: ' . $response);
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        throw new Exception('Hepsiburada hata döndü: ' . $response);
    }

    echo json_encode([
        'ok' => true,
        'response' => $json
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {


    addMarketplaceLog($pdo, [
    'market_code' => 'hepsiburada',
    'log_type' => 'status_check',
    'related_id' => $trackingId ?? null,
    'status' => 'failed',
    'message' => $e->getMessage()
]);
    
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}