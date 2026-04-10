<?php

function addMarketplaceLog(PDO $pdo, array $data): void
{
    $stmt = $pdo->prepare("
        INSERT INTO marketplace_logs
        (
            market_code,
            log_type,
            related_id,
            product_id,
            product_name,
            merchant_sku,
            hb_sku,
            status,
            message,
            request_data,
            response_data
        )
        VALUES
        (
            :market_code,
            :log_type,
            :related_id,
            :product_id,
            :product_name,
            :merchant_sku,
            :hb_sku,
            :status,
            :message,
            :request_data,
            :response_data
        )
    ");

    $stmt->execute([
        'market_code'   => $data['market_code'] ?? null,
        'log_type'      => $data['log_type'] ?? null,
        'related_id'    => $data['related_id'] ?? null,
        'product_id'    => $data['product_id'] ?? null,
        'product_name'  => $data['product_name'] ?? null,
        'merchant_sku'  => $data['merchant_sku'] ?? null,
        'hb_sku'        => $data['hb_sku'] ?? null,
        'status'        => $data['status'] ?? null,
        'message'       => $data['message'] ?? null,
        'request_data'  => $data['request_data'] ?? null,
        'response_data' => $data['response_data'] ?? null,
    ]);
}