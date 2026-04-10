<?php
require_once __DIR__ . '/../../assets/db.php';
header('Content-Type: application/json; charset=utf-8');

try {
    $stmt = $pdo->prepare("
        SELECT merchant_id, api_user, api_secret
        FROM marketplace_settings
        WHERE market_code = 'hepsiburada'
        LIMIT 1
    ");
    $stmt->execute();
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);

    if (
        !$settings ||
        empty($settings['merchant_id']) ||
        empty($settings['api_user']) ||
        empty($settings['api_secret'])
    ) {
        throw new Exception('Hepsiburada merchant/api bilgileri eksik.');
    }

    $merchantId = trim((string)$settings['merchant_id']);
    $username   = trim((string)$settings['api_user']);
    $password   = trim((string)$settings['api_secret']);

    $url = "https://shipping-external.hepsiburada.com/cargoFirms/" . rawurlencode($merchantId);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => true,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'User-Agent: cmticaret_dev'
        ],
        CURLOPT_USERPWD => $username . ':' . $password,
        CURLOPT_TIMEOUT => 60
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false || $curlError) {
        throw new Exception('cURL hatası: ' . $curlError);
    }

    $json = json_decode($response, true);
    if (!is_array($json)) {
        throw new Exception('Sunucu JSON dönmedi: ' . $response);
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        throw new Exception('Hepsiburada hata döndü: ' . $response);
    }

    $data = $json['data'] ?? $json;

    echo json_encode([
        'ok' => true,
        'items' => $data
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}