<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../assets/db.php';
require_once __DIR__ . '/../../assets/log_helper.php';
require_once __DIR__ . '/build_product_payload.php';

header('Content-Type: application/json; charset=utf-8');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Geçersiz istek');
    }

    $settingsStmt = $pdo->prepare("
        SELECT api_user, api_secret
        FROM marketplace_settings
        WHERE market_code = 'hepsiburada'
        LIMIT 1
    ");
    $settingsStmt->execute();
    $settings = $settingsStmt->fetch(PDO::FETCH_ASSOC);

    if (!$settings || empty($settings['api_user']) || empty($settings['api_secret'])) {
        throw new Exception('Hepsiburada API kullanıcı adı veya şifre kayıtlı değil.');
    }

    $stmt = $pdo->query("
        SELECT DISTINCT p.id, p.product_name
        FROM products p
        INNER JOIN product_market_category_matches cm
            ON cm.product_id = p.id
           AND cm.market_code = 'hepsiburada'
           AND cm.market_category_id IS NOT NULL
        WHERE NOT EXISTS (
            SELECT 1
            FROM hb_product_exports e
            WHERE e.product_id = p.id
              AND e.export_status = 'sent'
        )
        ORDER BY p.id ASC
    ");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$products) {
        throw new Exception('Gönderilecek yeni ürün bulunamadı.');
    }

    $payloads = [];
    $validProductIds = [];
    $errors = [];

    foreach ($products as $row) {
        $productId = (int)$row['id'];

        try {
            [$payload] = hbBuildProductPayload($pdo, $productId);
            $payloads[] = $payload;
            $validProductIds[] = $productId;
        } catch (Throwable $e) {
            $errors[] = [
                'product_id' => $productId,
                'product_name' => $row['product_name'],
                'error' => $e->getMessage()
            ];
        }
    }

    if (!$payloads) {
    echo json_encode([
        'ok' => true,
        'message' => 'Gönderilebilir ürün bulunamadı.',
        'tracking_id' => null,
        'sent_count' => 0,
        'skipped' => $errors
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

    file_put_contents(
        __DIR__ . '/last_hb_payload.json',
        json_encode($payloads, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)
    );

    $tmpFile = tempnam(sys_get_temp_dir(), 'hbjson_');
    $jsonPath = $tmpFile . '.json';
    rename($tmpFile, $jsonPath);

    file_put_contents(
        $jsonPath,
        json_encode($payloads, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)
    );

    $url = 'https://mpop.hepsiburada.com/product/api/products/import?version=1';
    $cfile = new CURLFile($jsonPath, 'application/json', basename($jsonPath));

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_USERPWD => trim($settings['api_user']) . ':' . trim($settings['api_secret']),
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'User-Agent: cmticaret_dev'
        ],
        CURLOPT_POSTFIELDS => ['file' => $cfile],
        CURLOPT_TIMEOUT => 180
    ]);

    $response = curl_exec($ch);

    addMarketplaceLog($pdo, [
    'market_code' => 'hepsiburada',
    'log_type' => 'product_send',
    'status' => 'success',
    'message' => 'Ürün gönderildi',
    'response_data' => $response
]);
    
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    @unlink($jsonPath);

    if ($response === false || $curlError) {
        throw new Exception('cURL hatası: ' . $curlError);
    }

    $responseJson = json_decode($response, true);
    if (!is_array($responseJson)) {
        throw new Exception('Hepsiburada cevabı JSON değil: ' . $response);
    }

    $trackingId = $responseJson['data']['trackingId'] ?? null;
    $exportStatus = ($httpCode === 200 && !empty($responseJson['success'])) ? 'sent' : 'error';

    $logStmt = $pdo->prepare("
        INSERT INTO hb_product_exports
        (
            product_id,
            request_json,
            response_json,
            tracking_id,
            export_status
        )
        VALUES
        (
            :product_id,
            :request_json,
            :response_json,
            :tracking_id,
            :export_status
        )
    ");

    foreach ($validProductIds as $index => $productId) {
        $logStmt->execute([
            'product_id' => $productId,
            'request_json' => json_encode([$payloads[$index]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'response_json' => $response,
            'tracking_id' => $trackingId,
            'export_status' => $exportStatus
        ]);
    }

    if ($httpCode !== 200 || empty($responseJson['success'])) {
        throw new Exception($responseJson['message'] ?? 'Ürün gönderimi başarısız.');
    }

    echo json_encode([
        'ok' => true,
        'message' => 'Gönderilmemiş ürünler başarıyla gönderildi.',
        'tracking_id' => $trackingId,
        'sent_count' => count($payloads),
        'skipped' => $errors
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {


    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}