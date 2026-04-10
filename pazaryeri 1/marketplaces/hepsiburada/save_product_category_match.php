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

    if ($productId <= 0) {
        throw new Exception('Geçersiz ürün');
    }

    if ($marketCode !== 'hepsiburada') {
        throw new Exception('Şimdilik sadece Hepsiburada destekleniyor.');
    }

    if ($marketCategoryId <= 0) {
        throw new Exception('Kategori seçiniz');
    }
    
    $oldStmt = $pdo->prepare("
    SELECT market_category_id
    FROM product_market_category_matches
    WHERE product_id = :product_id
      AND market_code = :market_code
    LIMIT 1
");
$oldStmt->execute([
    'product_id' => $productId,
    'market_code' => $marketCode
]);
$oldRow = $oldStmt->fetch(PDO::FETCH_ASSOC);

$oldCategoryId = (int)($oldRow['market_category_id'] ?? 0);
$categoryChanged = ($oldCategoryId > 0 && $oldCategoryId !== $marketCategoryId);

    $catStmt = $pdo->prepare("
        SELECT hb_category_id, full_path
        FROM hb_categories
        WHERE hb_category_id = :id
        LIMIT 1
    ");
    $catStmt->execute(['id' => $marketCategoryId]);
    $cat = $catStmt->fetch();

    if (!$cat) {
        throw new Exception('Kategori bulunamadı');
    }

    $upsert = $pdo->prepare("
        INSERT INTO product_market_category_matches
        (
            product_id,
            market_code,
            market_category_id,
            market_category_name
        )
        VALUES
        (
            :product_id,
            :market_code,
            :market_category_id,
            :market_category_name
        )
        ON DUPLICATE KEY UPDATE
            market_category_id = VALUES(market_category_id),
            market_category_name = VALUES(market_category_name),
            updated_at = NOW()
    ");

    $upsert->execute([
        'product_id' => $productId,
        'market_code' => $marketCode,
        'market_category_id' => $cat['hb_category_id'],
        'market_category_name' => $cat['full_path'],
    ]);


    if ($categoryChanged) {
    $delAttr = $pdo->prepare("
        DELETE FROM product_market_attribute_matches
        WHERE product_id = :product_id
          AND market_code = :market_code
    ");
    $delAttr->execute([
        'product_id' => $productId,
        'market_code' => $marketCode
    ]);

    $delExport = $pdo->prepare("
        DELETE FROM hb_product_exports
        WHERE product_id = :product_id
    ");
    $delExport->execute([
        'product_id' => $productId
    ]);
}
    
    echo json_encode([
        'ok' => true,
        'message' => 'Kategori eşleşmesi kaydedildi.',
        'category_name' => $cat['full_path'],
        'status_text' => 'Kategori Eşlendi'
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}