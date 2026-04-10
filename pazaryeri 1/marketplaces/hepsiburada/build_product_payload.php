<?php
require_once __DIR__ . '/../../assets/db.php';

function hbBuildProductPayload(PDO $pdo, int $productId): array
{
    $configPath = __DIR__ . '/config.php';
    if (!file_exists($configPath)) {
        throw new Exception('Hepsiburada config.php dosyası bulunamadı.');
    }
    $config = require $configPath;

    $productStmt = $pdo->prepare("
        SELECT
            p.*,
            m.market_category_id,
            m.market_category_name
        FROM products p
        LEFT JOIN product_market_category_matches m
          ON m.product_id = p.id
         AND m.market_code = 'hepsiburada'
        WHERE p.id = :id
        LIMIT 1
    ");
    $productStmt->execute(['id' => $productId]);
    $product = $productStmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        throw new Exception("Ürün bulunamadı: {$productId}");
    }

    if (empty($product['market_category_id'])) {
        throw new Exception("Ürün için kategori eşleşmesi yok: {$productId}");
    }

    $settingsStmt = $pdo->prepare("
    SELECT merchant_id, cargo_company1, dispatch_time
    FROM marketplace_settings
    WHERE market_code = 'hepsiburada'
    LIMIT 1
");
    $settingsStmt->execute();
    $hbSettings = $settingsStmt->fetch(PDO::FETCH_ASSOC);

    $merchant = trim((string)($hbSettings['merchant_id'] ?? ''));
    if ($merchant === '') {
        throw new Exception('Hepsiburada merchant_id boş.');
    }


    $cargoCompany1 = trim((string)($hbSettings['cargo_company1'] ?? ''));
    $dispatchTime = (int)($hbSettings['dispatch_time'] ?? 0);

    $title =
        trim((string)($product['product_name'] ?? '')) ?:
        trim((string)($product['name'] ?? '')) ?:
        trim((string)($product['title'] ?? ''));

    if ($title === '') {
        throw new Exception("Ürün adı boş: {$productId}");
    }

    /* Satıcı stok kodu */
    $merchantSku = trim((string)($product['stock_code'] ?? ''));
    if ($merchantSku === '') {
        $merchantSku = trim((string)($product['stok_kodu'] ?? ''));
    }
    if ($merchantSku === '') {
        $merchantSku = trim((string)($product['sku'] ?? ''));
    }
    if ($merchantSku === '') {
        $merchantSku = trim((string)($product['model_code'] ?? ''));
    }

    $merchantSku = strtoupper(str_replace(' ', '', $merchantSku));

    if ($merchantSku === '') {
        throw new Exception("Satıcı stok kodu boş: {$title}");
    }

    $barcode = trim((string)($product['barcode'] ?? ''));
    if ($barcode === '') {
        throw new Exception("Barkod boş: {$title}");
    }

    $brand =
        trim((string)($product['brand_name'] ?? '')) ?:
        trim((string)($product['brand'] ?? '')) ?:
        trim((string)($product['manufacturer'] ?? ''));

    if ($brand === '') {
        throw new Exception("Marka boş: {$title}");
    }

    $image1 =
        trim((string)($product['image_url'] ?? '')) ?:
        trim((string)($product['image'] ?? '')) ?:
        trim((string)($product['picture'] ?? ''));

    if ($image1 === '') {
        throw new Exception("Görsel boş: {$title}");
    }

    $description =
        trim((string)($product['description'] ?? '')) ?:
        trim((string)($product['full_description'] ?? '')) ?:
        trim((string)($product['short_description'] ?? ''));

    if ($description === '') {
        $description = $title;
    }

    $basePrice = (float)($product['price'] ?? 0);
if ($basePrice <= 0) {
    throw new Exception("Fiyat sıfır/boş: {$title}");
}

$stock = (int)($product['stock'] ?? $product['stock_quantity'] ?? 0);

/* gönderim ayarları */
$sendSettingsStmt = $pdo->query("SELECT * FROM hb_send_settings ORDER BY id ASC LIMIT 1");
$sendSettings = $sendSettingsStmt->fetch(PDO::FETCH_ASSOC);

$priceValue = (float)($sendSettings['price_value'] ?? 0);
$calcType = (string)($sendSettings['calculation_type'] ?? 'percent');
$calcDirection = (string)($sendSettings['calculation_direction'] ?? 'increase');
$extraCost = (float)($sendSettings['extra_cost'] ?? 0);

$calculatedPrice = $basePrice;

if ($calcType === 'percent') {
    $delta = $basePrice * ($priceValue / 100);
} else {
    $delta = $priceValue;
}

if ($calcDirection === 'increase') {
    $calculatedPrice += $delta;
} else {
    $calculatedPrice -= $delta;
}

$calculatedPrice += $extraCost;

if ($calculatedPrice < 0) {
    $calculatedPrice = 0;
}

$priceFormatted = number_format($calculatedPrice, 2, ',', '');
$stockFormatted = (string)$stock;

    $attrStmt = $pdo->prepare("
        SELECT
            a.hb_attribute_id,
            a.attribute_name,
            a.is_required,
            m.hb_value_name,
            m.custom_value
        FROM hb_category_attributes a
        LEFT JOIN product_market_attribute_matches m
          ON m.product_id = :product_id
         AND m.market_code = 'hepsiburada'
         AND m.hb_attribute_id = a.hb_attribute_id
        WHERE a.hb_category_id = :category_id
        ORDER BY a.attribute_name ASC
    ");
    $attrStmt->execute([
        'product_id' => $productId,
        'category_id' => $product['market_category_id']
    ]);
    $attributes = $attrStmt->fetchAll(PDO::FETCH_ASSOC);

    $hiddenWords = array_map(
        fn($x) => mb_strtolower(trim($x)),
        $config['hidden_system_fields'] ?? []
    );

    $payloadAttributes = [];

    foreach ($attributes as $attr) {
        $nameLower = mb_strtolower(trim((string)($attr['attribute_name'] ?? '')));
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

        $value = trim((string)($attr['hb_value_name'] ?? ''));
        if ($value === '') {
            $value = trim((string)($attr['custom_value'] ?? ''));
        }

        if ((int)($attr['is_required'] ?? 0) === 1 && $value === '') {
            throw new Exception("Zorunlu özellik boş: {$attr['attribute_name']} / {$title}");
        }

        if ($value !== '') {
            $payloadAttributes[$attr['hb_attribute_id']] = $value;
        }
    }

    $garanti = (int)($config['fixed_payload_defaults']['garanti_suresi'] ?? 12);
    $desi = (string)($config['fixed_payload_defaults']['desi'] ?? '1');
    $kdv = (string)($config['fixed_payload_defaults']['kdv'] ?? '0');

    $hbAttributes = array_merge($payloadAttributes, [
        'merchantSku'    => $merchantSku,
        'VaryantGroupID' => 'GRP-' . $product['id'],
        'Barcode'        => $barcode,
        'UrunAdi'        => $title,
        'UrunAciklamasi' => $description,
        'Marka'          => $brand,
        'GarantiSuresi'  => $garanti,
        'kg'             => $desi,
        'price'          => $priceFormatted,
        'stock'          => $stockFormatted,
        'Image1'         => $image1,
        'tax_vat_rate'   => $kdv,
        'dispatchTime'   => $dispatchTime
    ]);
    $cargoCompany1 = trim((string)($hbSettings['cargo_company1'] ?? ''));
$dispatchTime = (int)($hbSettings['dispatch_time'] ?? 0);

    $payload = [
        'categoryId' => (int)$product['market_category_id'],
        'merchant'   => $merchant,
        'attributes' => $hbAttributes,
    ];

    return [$payload, $product];
}