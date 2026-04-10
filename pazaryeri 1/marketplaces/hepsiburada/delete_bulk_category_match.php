<?php
require_once __DIR__ . '/../../assets/db.php';
header('Content-Type: application/json; charset=utf-8');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Geçersiz istek');
    }

    $productIdsRaw = trim($_POST['product_ids'] ?? '');
    $productIds = array_values(array_filter(array_map('intval', explode(',', $productIdsRaw))));

    if (!$productIds) {
        throw new Exception('Ürün seçiniz.');
    }

    $placeholders = implode(',', array_fill(0, count($productIds), '?'));

    $pdo->beginTransaction();

    $stmt1 = $pdo->prepare("
        DELETE FROM product_market_category_matches
        WHERE market_code = 'hepsiburada'
          AND product_id IN ($placeholders)
    ");
    $stmt1->execute($productIds);

    $stmt2 = $pdo->prepare("
        DELETE FROM product_market_attribute_matches
        WHERE market_code = 'hepsiburada'
          AND product_id IN ($placeholders)
    ");
    $stmt2->execute($productIds);

    $stmt3 = $pdo->prepare("
    DELETE FROM hb_product_exports
    WHERE product_id IN ($placeholders)
");
$stmt3->execute($productIds);

    $pdo->commit();

    echo json_encode([
        'ok' => true,
        'message' => 'Seçilen ürünlerin kategori ve özellik eşleşmeleri silindi.'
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