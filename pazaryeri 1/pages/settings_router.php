<?php
$market = $_GET['market'] ?? 'trendyol';
$sub    = $_GET['sub'] ?? '';

$allowedMarkets = ['trendyol', 'hepsiburada', 'n11'];

if (!in_array($market, $allowedMarkets, true)) {
    echo "Geçersiz pazaryeri";
    return;
}

/* 🔥 ALT AYARLAR (GLOBAL) */
if ($sub === 'xml') {
    include __DIR__ . '/../assets/settings/xml.php';
    return;
}

if ($sub === 'general') {
    include __DIR__ . '/../assets/settings/general.php';
    return;
}

if ($sub === 'log') {
    include __DIR__ . '/../assets/settings/log.php';
    return;
}

/* 🔥 ANA AYARLAR (MARKET ÖZEL) */
$file = __DIR__ . '/../marketplaces/' . $market . '/settings.php';

if (file_exists($file)) {
    include $file;
} else {
    echo "Ayar sayfası bulunamadı.";
}