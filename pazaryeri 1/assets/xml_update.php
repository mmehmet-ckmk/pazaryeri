<?php
require_once "db.php";

$xmlUrl = "https://www.cmticaret.com/FaprikaXml/7LTPCU/1/";

$xml = simplexml_load_file($xmlUrl);

if (!$xml) {
    die("XML okunamadı");
}

$update = $pdo->prepare("
UPDATE products 
SET price = :price,
    stock = :stock,
    updated_at = NOW()
WHERE barcode = :barcode
");

$updated = 0;
$notFound = 0;

foreach ($xml->Product as $item) {

    $barcode = (string)$item['Gtin'];
    $price   = (float)str_replace(",", ".", (string)$item['Price']);
    $stock   = (int)$item['StockQuantity'];

    if (!$barcode) continue;

    $update->execute([
        'price'   => $price,
        'stock'   => $stock,
        'barcode' => $barcode
    ]);

    if ($update->rowCount()) {
        $updated++;
    } else {
        $notFound++;
    }
}

echo "✔ Güncellenen: $updated | ❌ Bulunamayan: $notFound";