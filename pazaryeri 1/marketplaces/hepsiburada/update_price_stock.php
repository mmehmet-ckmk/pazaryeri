<?php
http_response_code(410);
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'ok' => false,
    'message' => 'Bu dosya devre dışı bırakıldı. update_price.php veya update_stock.php kullanın.'
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);