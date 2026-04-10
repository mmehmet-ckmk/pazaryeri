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

    $stmt = $pdo->query("
        SELECT
            p.id,
            p.product_name,
            p.stock,
            p.stock_code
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
        throw new Exception('Stok güncellenecek gönderilmiş ürün bulunamadı.');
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

        $stock = (int)($r['stock'] ?? 0);

        $payload[] = [
            "merchantSku" => $merchantSku,
            "availableStock" => $stock
        ];
    }

    if (!$payload) {
        echo json_encode([
            'ok' => true,
            'message' => 'Gönderilecek geçerli stok kaydı bulunamadı.',
            'upload_id' => null,
            'status' => null,
            'total' => 0,
            'skipped' => $skipped
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    file_put_contents(
        __DIR__ . '/last_hb_stock_payload.json',
        json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)
    );

    $url = "https://listing-external.hepsiburada.com/listings/merchantid/{$merchantId}/stock-uploads";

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

    addMarketplaceLog($pdo, [
    'market_code' => 'hepsiburada',
    'log_type' => 'stock_update',
    'status' => 'success',
    'message' => 'Stok güncellendi',
    'response_data' => $response
]);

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

    echo json_encode([
        'ok' => true,
        'message' => 'Stok güncelleme isteği gönderildi.',
        'upload_id' => $json['id'] ?? null,
        'status' => $json['status'] ?? null,
        'total' => $json['total'] ?? null,
        'skipped' => $skipped,
        'response' => $json
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}