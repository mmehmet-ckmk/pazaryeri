<?php
require_once __DIR__ . '/../../assets/db.php';

header('Content-Type: text/plain; charset=utf-8');

try {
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

    $allRows = [];
    $page = 0;
    $size = 1000;

    do {
        $url = 'https://mpop.hepsiburada.com/product/api/categories/get-all-categories'
            . '?status=ACTIVE'
            . '&available=true'
            . '&version=1'
            . '&page=' . $page
            . '&size=' . $size;

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPGET => true,
            CURLOPT_USERPWD => $apiUser . ':' . $apiPass,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'User-Agent: cmticaret_dev'
            ],
            CURLOPT_TIMEOUT => 60,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false || $curlError) {
            throw new Exception('cURL hatası: ' . $curlError);
        }

        if ($httpCode !== 200) {
            throw new Exception('Hepsiburada kategori servisi HTTP ' . $httpCode . ' döndü.');
        }

        $json = json_decode($response, true);
        if (!is_array($json)) {
            throw new Exception('JSON cevap çözümlenemedi.');
        }

        $rows = extractHbCategoryRows($json);

        if (empty($rows)) {
            break;
        }

        $allRows = array_merge($allRows, $rows);

        if (count($rows) < $size) {
            break;
        }

        $page++;
    } while (true);

    if (empty($allRows)) {
        throw new Exception('Kategori verisi bulunamadı.');
    }

    $unique = [];
    foreach ($allRows as $row) {
        $unique[(string)$row['hb_category_id']] = $row;
    }

    $upsert = $pdo->prepare("
        INSERT INTO hb_categories
        (
            hb_category_id,
            parent_hb_category_id,
            category_name,
            full_path,
            leaf,
            available,
            status,
            version_no,
            raw_json
        )
        VALUES
        (
            :hb_category_id,
            :parent_hb_category_id,
            :category_name,
            :full_path,
            :leaf,
            :available,
            :status,
            :version_no,
            :raw_json
        )
        ON DUPLICATE KEY UPDATE
            parent_hb_category_id = VALUES(parent_hb_category_id),
            category_name = VALUES(category_name),
            leaf = VALUES(leaf),
            available = VALUES(available),
            status = VALUES(status),
            version_no = VALUES(version_no),
            raw_json = VALUES(raw_json),
            updated_at = NOW()
    ");

    foreach ($unique as $row) {
        $upsert->execute([
            'hb_category_id' => $row['hb_category_id'],
            'parent_hb_category_id' => $row['parent_hb_category_id'],
            'category_name' => $row['category_name'],
            'full_path' => null,
            'leaf' => $row['leaf'],
            'available' => $row['available'],
            'status' => $row['status'],
            'version_no' => $row['version_no'],
            'raw_json' => json_encode($row['raw_payload'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }

    rebuildHbCategoryPaths($pdo);

    echo 'Hepsiburada kategorileri güncellendi. Toplam kategori: ' . count($unique);
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Hata: ' . $e->getMessage();
}

function extractHbCategoryRows(array $payload): array
{
    $items = findCategoryCandidates($payload);
    $rows = [];

    foreach ($items as $item) {
        $row = normalizeHbCategory($item);
        if ($row !== null) {
            $rows[] = $row;
        }
    }

    return $rows;
}

function findCategoryCandidates(array $data): array
{
    $results = [];

    if (looksLikeCategory($data)) {
        $results[] = $data;
    }

    foreach ($data as $value) {
        if (is_array($value)) {
            $results = array_merge($results, findCategoryCandidates($value));
        }
    }

    $unique = [];
    foreach ($results as $item) {
        $id = $item['categoryId'] ?? $item['id'] ?? $item['category_id'] ?? null;
        if ($id !== null) {
            $unique[(string)$id] = $item;
        }
    }

    return array_values($unique);
}

function looksLikeCategory(array $item): bool
{
    $hasId = isset($item['categoryId']) || isset($item['id']) || isset($item['category_id']);
    $hasName = isset($item['name']) || isset($item['categoryName']) || isset($item['category_name']);
    return $hasId && $hasName;
}

function normalizeHbCategory(array $item): ?array
{
    $id = $item['categoryId'] ?? $item['id'] ?? $item['category_id'] ?? null;
    $name = $item['name'] ?? $item['categoryName'] ?? $item['category_name'] ?? null;

    if ($id === null || $name === null) {
        return null;
    }

    $parentId = $item['parentCategoryId'] ?? $item['parentId'] ?? $item['parent_id'] ?? null;
    $leaf = $item['leaf'] ?? $item['isLeaf'] ?? false;
    $available = $item['available'] ?? $item['isAvailable'] ?? true;
    $status = $item['status'] ?? null;
    $version = $item['version'] ?? $item['versionNo'] ?? null;

    return [
        'hb_category_id' => (int)$id,
        'parent_hb_category_id' => $parentId !== null ? (int)$parentId : null,
        'category_name' => trim((string)$name),
        'leaf' => filter_var($leaf, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
        'available' => filter_var($available, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
        'status' => $status !== null ? trim((string)$status) : null,
        'version_no' => $version !== null ? (int)$version : null,
        'raw_payload' => $item,
    ];
}

function rebuildHbCategoryPaths(PDO $pdo): void
{
    $stmt = $pdo->query("
        SELECT hb_category_id, parent_hb_category_id, category_name
        FROM hb_categories
        ORDER BY hb_category_id ASC
    ");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $map = [];
    foreach ($rows as $row) {
        $map[(string)$row['hb_category_id']] = $row;
    }

    $cache = [];

    $update = $pdo->prepare("
        UPDATE hb_categories
        SET full_path = :full_path,
            updated_at = NOW()
        WHERE hb_category_id = :hb_category_id
    ");

    foreach ($rows as $row) {
        $path = buildFullPath((string)$row['hb_category_id'], $map, $cache);
        $update->execute([
            'full_path' => $path,
            'hb_category_id' => $row['hb_category_id']
        ]);
    }
}

function buildFullPath(string $id, array $map, array &$cache): string
{
    if (isset($cache[$id])) {
        return $cache[$id];
    }

    if (!isset($map[$id])) {
        return '';
    }

    $row = $map[$id];
    $name = trim((string)$row['category_name']);
    $parentId = $row['parent_hb_category_id'] !== null ? (string)$row['parent_hb_category_id'] : '';

    if ($parentId === '' || !isset($map[$parentId])) {
        // 🔥 BURADA ANA KATEGORİYİ KONTROL EDİYORUZ
        // Hepsiburada.com gibi root'ları boş döndür
        if (stripos($name, 'hepsiburada') !== false) {
            $cache[$id] = '';
            return '';
        }

        $cache[$id] = $name;
        return $cache[$id];
    }

    $parentPath = buildFullPath($parentId, $map, $cache);

    // 🔥 parent boşsa sadece kendini yaz
    if ($parentPath === '') {
        $cache[$id] = $name;
    } else {
        $cache[$id] = $parentPath . ' >> ' . $name;
    }

    return $cache[$id];
}