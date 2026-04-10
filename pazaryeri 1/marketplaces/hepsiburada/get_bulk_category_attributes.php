<?php
require_once __DIR__ . '/../../assets/db.php';
header('Content-Type: application/json; charset=utf-8');

try {
    $categoryId = (int)($_GET['category_id'] ?? 0);
    $productId  = (int)($_GET['product_id'] ?? 0);

    if ($categoryId <= 0) {
        throw new Exception('Kategori gerekli.');
    }

    $configPath = __DIR__ . '/config.php';
    if (!file_exists($configPath)) {
        throw new Exception('Hepsiburada config.php dosyası bulunamadı.');
    }
    $config = require $configPath;

    $stmt = $pdo->prepare("
        SELECT
            a.hb_attribute_id,
            a.attribute_name,
            a.is_required,
            a.attribute_type,
            m.hb_value_name,
            m.custom_value
        FROM hb_category_attributes a
        LEFT JOIN product_market_attribute_matches m
          ON m.hb_attribute_id = a.hb_attribute_id
         AND m.market_code = 'hepsiburada'
         AND m.product_id = :product_id
        WHERE a.hb_category_id = :category_id
        ORDER BY a.attribute_name ASC
    ");
    $stmt->execute([
        'category_id' => $categoryId,
        'product_id'  => $productId
    ]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $hiddenWords = array_map(
        fn($x) => mb_strtolower(trim($x)),
        $config['hidden_system_fields'] ?? []
    );

    $filtered = [];

    foreach ($items as $item) {
        $nameLower = mb_strtolower(trim((string)($item['attribute_name'] ?? '')));
        $isHidden = false;

        foreach ($hiddenWords as $hiddenWord) {
            if ($hiddenWord !== '' && str_contains($nameLower, $hiddenWord)) {
                $isHidden = true;
                break;
            }
        }

        if ($isHidden) {
            continue;
        }

        $filtered[] = $item;
    }

    echo json_encode([
        'ok' => true,
        'items' => $filtered
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}