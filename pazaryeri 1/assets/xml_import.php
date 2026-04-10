<?php
require_once "db.php";

$xmlUrl = "https://www.cmticaret.com/FaprikaXml/7LTPCU/1/";

$xml = simplexml_load_file($xmlUrl);

if (!$xml) {
    die("XML okunamadı");
}

$insert = $pdo->prepare("
INSERT INTO products
(product_name, barcode, stock_code, price, stock, category_name, brand_name, image_url)
VALUES
(:name, :barcode, :sku, :price, :stock, :category, :brand, :image)
");

$check = $pdo->prepare("SELECT id FROM products WHERE barcode = ?");

$added = 0;
$skipped = 0;

foreach ($xml->Product as $item) {

    $name  = (string)$item['Name'];
    $barcode = (string)$item['Gtin'];
    $sku   = (string)$item['Sku'];
    $price = (float)str_replace(",", ".", (string)$item['Price']);
    $stock = (int)$item['StockQuantity'];

    $category = (string)$item->Categories->Category['Path'];
    $brand    = (string)$item->Manufacturers->Manufacturer['Name'];

    $image = "";
    if (isset($item->Pictures->Picture[0])) {
        $image = (string)$item->Pictures->Picture[0]['Path'];
    }

    // Aynı ürün var mı kontrol
    $check->execute([$barcode]);
    if ($check->fetch()) {
        $skipped++;
        continue;
    }

    $insert->execute([
        'name'     => $name,
        'barcode'  => $barcode,
        'sku'      => $sku,
        'price'    => $price,
        'stock'    => $stock,
        'category' => $category,
        'brand'    => $brand,
        'image'    => $image
    ]);

    $added++;
}

echo "✔ Eklenen: $added | ⛔ Atlanan: $skipped";