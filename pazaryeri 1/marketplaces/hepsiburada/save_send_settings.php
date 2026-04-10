<?php
require_once __DIR__ . '/../../assets/db.php';
header('Content-Type: application/json; charset=utf-8');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Geçersiz istek');
    }

    $priceValue = (float)($_POST['price_value'] ?? 0);
    $calcType = trim($_POST['calculation_type'] ?? 'percent');
    $calcDirection = trim($_POST['calculation_direction'] ?? 'increase');
    $extraCost = (float)($_POST['extra_cost'] ?? 0);

    if (!in_array($calcType, ['percent', 'amount'], true)) {
        throw new Exception('Geçersiz hesaplama tipi');
    }

    if (!in_array($calcDirection, ['increase', 'decrease'], true)) {
        throw new Exception('Geçersiz hesaplama yönü');
    }

    $stmt = $pdo->query("SELECT id FROM hb_send_settings ORDER BY id ASC LIMIT 1");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $upd = $pdo->prepare("
            UPDATE hb_send_settings
            SET price_value = :price_value,
                calculation_type = :calculation_type,
                calculation_direction = :calculation_direction,
                extra_cost = :extra_cost
            WHERE id = :id
        ");
        $upd->execute([
            'price_value' => $priceValue,
            'calculation_type' => $calcType,
            'calculation_direction' => $calcDirection,
            'extra_cost' => $extraCost,
            'id' => $row['id']
        ]);
    } else {
        $ins = $pdo->prepare("
            INSERT INTO hb_send_settings (price_value, calculation_type, calculation_direction, extra_cost)
            VALUES (:price_value, :calculation_type, :calculation_direction, :extra_cost)
        ");
        $ins->execute([
            'price_value' => $priceValue,
            'calculation_type' => $calcType,
            'calculation_direction' => $calcDirection,
            'extra_cost' => $extraCost
        ]);
    }

    echo json_encode([
        'ok' => true,
        'message' => 'Ürün gönderim ayarları kaydedildi.'
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}