<?php
require_once __DIR__ . '/../../assets/db.php';
header('Content-Type: application/json; charset=utf-8');

try {
    $productIdsRaw = trim($_POST['product_ids'] ?? '');
    $categoryId = (int)($_POST['market_category_id'] ?? 0);

    $productIds = array_values(array_filter(array_map('intval', explode(',', $productIdsRaw))));

    if (!$productIds) {
        throw new Exception('Ürün seçiniz.');
    }

    if ($categoryId <= 0) {
        throw new Exception('Kategori seçiniz.');
    }

    $catStmt = $pdo->prepare("
        SELECT hb_category_id, category_name, full_path
        FROM hb_categories
        WHERE hb_category_id = :id
        LIMIT 1
    ");
    $catStmt->execute(['id' => $categoryId]);
    $cat = $catStmt->fetch(PDO::FETCH_ASSOC);

    if (!$cat) {
        throw new Exception('Kategori bulunamadı.');
    }

    $checkStmt = $pdo->prepare("
        SELECT id
        FROM product_market_category_matches
        WHERE product_id = :product_id
          AND market_code = 'hepsiburada'
        LIMIT 1
    ");

    $insertStmt = $pdo->prepare("
        INSERT INTO product_market_category_matches
        (product_id, market_code, market_category_id, market_category_name)
        VALUES
        (:product_id, 'hepsiburada', :market_category_id, :market_category_name)
    ");

    $updateStmt = $pdo->prepare("
        UPDATE product_market_category_matches
        SET market_category_id = :market_category_id,
            market_category_name = :market_category_name
        WHERE product_id = :product_id
          AND market_code = 'hepsiburada'
    ");

    foreach ($productIds as $productId) {
        $checkStmt->execute(['product_id' => $productId]);
        $exists = $checkStmt->fetch(PDO::FETCH_ASSOC);

        if ($exists) {
            $updateStmt->execute([
                'product_id' => $productId,
                'market_category_id' => $cat['hb_category_id'],
                'market_category_name' => $cat['full_path'] ?: $cat['category_name']
            ]);
        } else {
            $insertStmt->execute([
                'product_id' => $productId,
                'market_category_id' => $cat['hb_category_id'],
                'market_category_name' => $cat['full_path'] ?: $cat['category_name']
            ]);
        }
    }

    echo json_encode([
        'ok' => true,
        'message' => 'Seçilen ürünlere kategori başarıyla kaydedildi.'
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}