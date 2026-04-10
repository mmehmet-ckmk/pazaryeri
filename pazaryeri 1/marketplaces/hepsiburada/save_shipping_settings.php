<?php
require_once __DIR__ . '/../../assets/db.php';
header('Content-Type: application/json; charset=utf-8');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Geçersiz istek');
    }

    $cargoCompany1 = trim($_POST['cargo_company1'] ?? '');
    $dispatchTime = (int)($_POST['dispatch_time'] ?? 0);

    if ($cargoCompany1 === '') {
        throw new Exception('Kargo firması seçiniz.');
    }

    if ($dispatchTime < 0) {
        throw new Exception('Teslim süresi geçersiz.');
    }

    $stmt = $pdo->prepare("
        UPDATE marketplace_settings
        SET cargo_company1 = :cargo_company1,
            dispatch_time = :dispatch_time
        WHERE market_code = 'hepsiburada'
    ");
    $stmt->execute([
        'cargo_company1' => $cargoCompany1,
        'dispatch_time' => $dispatchTime
    ]);

    echo json_encode([
        'ok' => true,
        'message' => 'Kargo ayarları kaydedildi.'
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}