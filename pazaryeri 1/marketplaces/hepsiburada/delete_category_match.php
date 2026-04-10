<?php
require_once __DIR__ . '/../../assets/db.php';
header('Content-Type: application/json; charset=utf-8');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Geçersiz istek');
    }

    $productId = (int)($_POST['product_id'] ?? 0);
    if ($productId <= 0) {
        throw new Exception('Geçersiz ürün.');
    }

    $pdo->beginTransaction();

    $stmt1 = $pdo->prepare("
        DELETE FROM product_market_category_matches
        WHERE product_id = :product_id
          AND market_code = 'hepsiburada'
    ");
    $stmt1->execute([
        'product_id' => $productId
    ]);

    $stmt2 = $pdo->prepare("
        DELETE FROM product_market_attribute_matches
        WHERE product_id = :product_id
          AND market_code = 'hepsiburada'
    ");
    $stmt2->execute([
        'product_id' => $productId
    ]);

    $stmt3 = $pdo->prepare("
    DELETE FROM hb_product_exports
    WHERE product_id = :product_id
");
$stmt3->execute([
    'product_id' => $productId
]);
    
    $pdo->commit();

    echo json_encode([
        'ok' => true,
        'message' => 'Kategori ve bağlı özellik eşleşmeleri silindi.'
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}