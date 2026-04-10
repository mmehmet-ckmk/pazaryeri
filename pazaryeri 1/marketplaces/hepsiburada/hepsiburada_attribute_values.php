<?php
require_once __DIR__ . '/../../assets/db.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $categoryId = (int)($_GET['category_id'] ?? 0);
    $attributeId = trim($_GET['attribute_id'] ?? '');

    if ($categoryId <= 0 || $attributeId === '') {
        throw new Exception('Kategori ve attribute gerekli.');
    }

    $stmt = $pdo->prepare("
        SELECT api_user, api_secret
        FROM marketplace_settings
        WHERE market_code = 'hepsiburada'
        LIMIT 1
    ");
    $stmt->execute();
    $settings = $stmt->fetch();

    if (!$settings || empty($settings['api_user']) || empty($settings['api_secret'])) {
        throw new Exception('Hepsiburada API kullanıcı adı veya şifre kayıtlı değil.');
    }

    $apiUser = trim($settings['api_user']);
    $apiPass = trim($settings['api_secret']);

    $page = 0;
    $size = 1000;
    $allValues = [];

    do {
        $url = "https://mpop.hepsiburada.com/product/api/categories/{$categoryId}/attribute/" . rawurlencode($attributeId) . "/values?version=5&page={$page}&size={$size}";

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPGET => true,
            CURLOPT_USERPWD => $apiUser . ':' . $apiPass,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'User-Agent: cmticaret_dev'
            ],
            CURLOPT_TIMEOUT => 60
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false || $curlError) {
            throw new Exception('cURL hatası: ' . $curlError);
        }

        if ($httpCode !== 200) {
            if ($httpCode === 400) {
                echo json_encode([
                    'ok' => true,
                    'data' => []
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                exit;
            }

            throw new Exception('Hepsiburada servisi HTTP ' . $httpCode . ' döndü.');
        }

        $json = json_decode($response, true);
        if (!is_array($json)) {
            throw new Exception('JSON cevap çözümlenemedi.');
        }

        $rows = extractValueItems($json);
        $allValues = array_merge($allValues, $rows);

        if (count($rows) < $size) {
            break;
        }

        $page++;
    } while (true);

    $unique = [];
    foreach ($allValues as $row) {
        $unique[$row['id']] = $row;
    }
    $allValues = array_values($unique);

    $deleteStmt = $pdo->prepare("
        DELETE FROM hb_attribute_values
        WHERE hb_category_id = :category_id
          AND hb_attribute_id = :attribute_id
    ");
    $deleteStmt->execute([
        'category_id' => $categoryId,
        'attribute_id' => $attributeId
    ]);

    $insertStmt = $pdo->prepare("
        INSERT INTO hb_attribute_values
        (
            hb_category_id,
            hb_attribute_id,
            hb_value_id,
            value_name,
            raw_json
        )
        VALUES
        (
            :category_id,
            :attribute_id,
            :value_id,
            :value_name,
            :raw_json
        )
        ON DUPLICATE KEY UPDATE
            value_name = VALUES(value_name),
            raw_json = VALUES(raw_json),
            updated_at = NOW()
    ");

    foreach ($allValues as $row) {
        $insertStmt->execute([
            'category_id' => $categoryId,
            'attribute_id' => $attributeId,
            'value_id' => $row['id'],
            'value_name' => $row['value'],
            'raw_json' => json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        ]);
    }

    echo json_encode([
        'ok' => true,
        'data' => $allValues
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function extractValueItems(array $data): array
{
    $results = [];

    if (looksLikeValueItem($data)) {
        $value = $data['value'] ?? $data['name'] ?? null;
        $id = $data['id'] ?? $data['valueId'] ?? $value ?? null;

        if ($value !== null && trim((string)$value) !== '') {
            $results[] = [
                'id' => trim((string)$id),
                'value' => trim((string)$value)
            ];
        }
    }

    foreach ($data as $item) {
        if (is_array($item)) {
            $results = array_merge($results, extractValueItems($item));
        }
    }

    $unique = [];
    foreach ($results as $row) {
        $unique[$row['id']] = $row;
    }

    return array_values($unique);
}

function looksLikeValueItem(array $item): bool
{
    return array_key_exists('value', $item) || array_key_exists('name', $item);
}