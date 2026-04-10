<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../assets/db.php';
require_once __DIR__ . '/../../assets/log_helper.php';
header('Content-Type: application/json; charset=utf-8');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Geçersiz istek');
    }

    $settingsStmt = $pdo->prepare("
        SELECT merchant_id, api_user, api_secret
        FROM marketplace_settings
        WHERE market_code = 'hepsiburada'
        LIMIT 1
    ");
    $settingsStmt->execute();
    $settings = $settingsStmt->fetch(PDO::FETCH_ASSOC);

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

    $sendSettingsStmt = $pdo->query("SELECT * FROM hb_send_settings ORDER BY id ASC LIMIT 1");
    $sendSettings = $sendSettingsStmt->fetch(PDO::FETCH_ASSOC);

    $priceValue = (float)($sendSettings['price_value'] ?? 0);
    $calcType = (string)($sendSettings['calculation_type'] ?? 'percent');
    $calcDirection = (string)($sendSettings['calculation_direction'] ?? 'increase');
    $extraCost = (float)($sendSettings['extra_cost'] ?? 0);

    $stmt = $pdo->query("
        SELECT
            p.id,
            p.product_name,
            p.price,
            p.stock_code,
            p.barcode
        FROM products p
        WHERE EXISTS (
            SELECT 1
            FROM hb_product_exports e
            WHERE e.product_id = p.id
              AND e.export_status = 'sent'
        )
        ORDER BY p.id ASC
    ");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) {
        throw new Exception('Fiyat güncellenecek gönderilmiş ürün bulunamadı.');
    }

    $payload = [];
    $skipped = [];

    foreach ($rows as $r) {
        $merchantSku = strtoupper(str_replace(' ', '', trim((string)($r['stock_code'] ?? ''))));

        if ($merchantSku === '') {
            $skipped[] = [
                'product_id' => $r['id'],
                'product_name' => $r['product_name'],
                'error' => 'MerchantSku / stok kodu boş'
            ];
            continue;
        }

        $basePrice = (float)($r['price'] ?? 0);
        if ($basePrice <= 0) {
            $skipped[] = [
                'product_id' => $r['id'],
                'product_name' => $r['product_name'],
                'error' => 'Temel fiyat boş veya sıfır'
            ];
            continue;
        }

        $calculatedPrice = $basePrice;

        if ($calcType === 'percent') {
            $delta = $basePrice * ($priceValue / 100);
        } else {
            $delta = $priceValue;
        }

        if ($calcDirection === 'increase') {
            $calculatedPrice += $delta;
        } else {
            $calculatedPrice -= $delta;
        }

        $calculatedPrice += $extraCost;

        if ($calculatedPrice < 0) {
            $calculatedPrice = 0;
        }

        $payload[] = [
            "merchantSku" => $merchantSku,
            "price" => round($calculatedPrice, 2)
        ];
    }

    if (!$payload) {
        throw new Exception('Gönderilecek geçerli fiyat kaydı bulunamadı.');
    }

    file_put_contents(
        __DIR__ . '/last_hb_price_payload.json',
        json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)
    );

    $url = "https://listing-external.hepsiburada.com/listings/merchantid/{$merchantId}/price-uploads";

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json",
            "Accept: application/json",
            "User-Agent: cmticaret_dev"
        ],
        CURLOPT_USERPWD => $username . ":" . $password,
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
    'market_code'   => 'hepsiburada',
    'log_type'      => 'price_update',
    'related_id'    => $json['id'] ?? null,
    'product_id'    => null,
    'product_name'  => null,
    'merchant_sku'  => null,
    'hb_sku'        => null,
    'status'        => 'success',
    'message'       => 'Fiyat güncelleme isteği gönderildi.',
    'request_data'  => json_encode($data, JSON_UNESCAPED_UNICODE),
    'response_data' => json_encode($json, JSON_UNESCAPED_UNICODE),
]);

    if (!is_array($json)) {
        throw new Exception('Sunucu JSON dönmedi: ' . $response);
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        throw new Exception('Hepsiburada hata döndü: ' . $response);
    }

    echo json_encode([
        'ok' => true,
        'message' => 'Fiyat güncelleme isteği gönderildi.',
        'upload_id' => $json['id'] ?? null,
        'status' => $json['status'] ?? null,
        'total' => $json['total'] ?? null,
        'skipped' => $skipped,
        'response' => $json
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {

    addMarketplaceLog($pdo, [
    'market_code'   => 'hepsiburada',
    'log_type'      => 'price_update',
    'status'        => 'failed',
    'message'       => $e->getMessage()
]);

    
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}