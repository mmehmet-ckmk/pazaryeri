<?php
require_once __DIR__ . '/../../assets/db.php';

header('Content-Type: application/json; charset=utf-8');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Geçersiz istek');
    }

    $productId = (int)($_POST['product_id'] ?? 0);
    $marketCode = trim($_POST['market_code'] ?? '');
    $marketCategoryId = (int)($_POST['market_category_id'] ?? 0);
    $matches = $_POST['matches'] ?? [];

    if ($productId <= 0 || $marketCategoryId <= 0 || $marketCode !== 'hepsiburada') {
        throw new Exception('Geçersiz veri');
    }

    if (!is_array($matches)) {
        $matches = [];
    }

    $attrStmt = $pdo->prepare("
        SELECT hb_attribute_id, attribute_name, is_required
        FROM hb_category_attributes
        WHERE hb_category_id = :category_id
          AND hb_attribute_id = :attribute_id
        LIMIT 1
    ");

    $valStmt = $pdo->prepare("
        SELECT hb_value_id, value_name
        FROM hb_attribute_values
        WHERE hb_category_id = :category_id
          AND hb_attribute_id = :attribute_id
          AND hb_value_id = :value_id
        LIMIT 1
    ");

    $upsert = $pdo->prepare("
        INSERT INTO product_market_attribute_matches
        (
            product_id,
            market_code,
            market_category_id,
            hb_attribute_id,
            hb_attribute_name,
            hb_value_id,
            hb_value_name,
            custom_value
        )
        VALUES
        (
            :product_id,
            :market_code,
            :market_category_id,
            :hb_attribute_id,
            :hb_attribute_name,
            :hb_value_id,
            :hb_value_name,
            :custom_value
        )
        ON DUPLICATE KEY UPDATE
            hb_value_id = VALUES(hb_value_id),
            hb_value_name = VALUES(hb_value_name),
            custom_value = VALUES(custom_value),
            updated_at = NOW()
    ");

    foreach ($matches as $attributeId => $row) {
        $attributeId = (string)$attributeId;
        $valueId = trim((string)($row['value_id'] ?? ''));
        $customValue = trim((string)($row['custom_value'] ?? ''));

        $attrStmt->execute([
            'category_id' => $marketCategoryId,
            'attribute_id' => $attributeId
        ]);
        $attr = $attrStmt->fetch();

        if (!$attr) {
            continue;
        }

        $valueName = null;
        if ($valueId !== '') {
            $valStmt->execute([
                'category_id' => $marketCategoryId,
                'attribute_id' => $attributeId,
                'value_id' => $valueId
            ]);
            $val = $valStmt->fetch();
            $valueName = $val['value_name'] ?? $valueId;
        }

        if ((int)$attr['is_required'] === 1 && $valueId === '' && $customValue === '') {
            throw new Exception('Zorunlu özellik boş bırakılamaz: ' . $attr['attribute_name']);
        }

        $upsert->execute([
            'product_id' => $productId,
            'market_code' => $marketCode,
            'market_category_id' => $marketCategoryId,
            'hb_attribute_id' => $attributeId,
            'hb_attribute_name' => $attr['attribute_name'],
            'hb_value_id' => $valueId !== '' ? $valueId : null,
            'hb_value_name' => $valueName,
            'custom_value' => $customValue !== '' ? $customValue : null,
        ]);
    }

    echo json_encode([
        'ok' => true,
        'message' => 'Özellik eşleşmeleri kaydedildi.'
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}