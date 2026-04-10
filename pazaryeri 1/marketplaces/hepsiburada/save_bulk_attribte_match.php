<?php
require_once __DIR__ . '/../../assets/db.php';
header('Content-Type: application/json; charset=utf-8');

try {
    $productIdsRaw = trim($_POST['product_ids'] ?? '');
    $attributesJson = trim($_POST['attributes_json'] ?? '');

    $productIds = array_values(array_filter(array_map('intval', explode(',', $productIdsRaw))));
    $attributes = json_decode($attributesJson, true);

    if (!$productIds) {
        throw new Exception('Ürün seçiniz.');
    }

    if (!is_array($attributes)) {
        throw new Exception('Özellik verisi geçersiz.');
    }

    $checkStmt = $pdo->prepare("
        SELECT id
        FROM product_market_attribute_matches
        WHERE product_id = :product_id
          AND market_code = 'hepsiburada'
          AND hb_attribute_id = :hb_attribute_id
        LIMIT 1
    ");

    $insertStmt = $pdo->prepare("
        INSERT INTO product_market_attribute_matches
        (product_id, market_code, hb_attribute_id, hb_value_name, custom_value)
        VALUES
        (:product_id, 'hepsiburada', :hb_attribute_id, :hb_value_name, :custom_value)
    ");

    $updateStmt = $pdo->prepare("
        UPDATE product_market_attribute_matches
        SET hb_value_name = :hb_value_name,
            custom_value = :custom_value
        WHERE product_id = :product_id
          AND market_code = 'hepsiburada'
          AND hb_attribute_id = :hb_attribute_id
    ");

    foreach ($productIds as $productId) {
        foreach ($attributes as $attr) {
            $hbAttributeId = trim((string)($attr['hb_attribute_id'] ?? ''));
            $hbValueName = trim((string)($attr['hb_value_name'] ?? ''));
            $customValue = trim((string)($attr['custom_value'] ?? ''));

            if ($hbAttributeId === '') {
                continue;
            }

            if ($hbValueName === '' && $customValue === '') {
                continue;
            }

            $checkStmt->execute([
                'product_id' => $productId,
                'hb_attribute_id' => $hbAttributeId
            ]);
            $exists = $checkStmt->fetch(PDO::FETCH_ASSOC);

            if ($exists) {
                $updateStmt->execute([
                    'product_id' => $productId,
                    'hb_attribute_id' => $hbAttributeId,
                    'hb_value_name' => $hbValueName,
                    'custom_value' => $customValue
                ]);
            } else {
                $insertStmt->execute([
                    'product_id' => $productId,
                    'hb_attribute_id' => $hbAttributeId,
                    'hb_value_name' => $hbValueName,
                    'custom_value' => $customValue
                ]);
            }
        }
    }

    echo json_encode([
        'ok' => true,
        'message' => 'Seçilen özellikler tüm ürünlere uygulandı.'
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}