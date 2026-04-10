<?php
$market = $_GET['market'] ?? 'trendyol';
$page   = $_GET['page'] ?? 'settings';

$marketNames = [
    'trendyol' => 'Trendyol',
    'hepsiburada' => 'Hepsiburada',
    'n11' => 'N11',
    'amazon' => 'Amazon'
];
?>

<header class="topbar">
    <div class="topbar-left">
        <div class="title">
            <h1><?= $marketNames[$market] ?? 'Pazaryeri' ?></h1>
            <small>Seçili pazaryeri için ayarlar ve işlemler</small>
        </div>

        <nav class="tabs">
            
            <a class="tab <?= $page==='settings' ? 'active' : '' ?>" href="?market=<?= $market ?>&page=settings">Ayarlar</a>
            <a class="tab <?= $page==='brand' ? 'active' : '' ?>" href="?market=<?= $market ?>&page=brand">Marka Eşleştir</a>
            <a class="tab <?= $page==='category' ? 'active' : '' ?>" href="?market=<?= $market ?>&page=category">Kategori İşlemleri</a>
            <a class="tab <?= $page==='orders' ? 'active' : '' ?>" href="?market=<?= $market ?>&page=orders">Siparişlerim</a>
            <a class="tab <?= $page==='status' ? 'active' : '' ?>" href="?market=<?= $market ?>&page=status">Sipariş Durum İşlemleri</a>
            <a class="tab <?= $page==='returns' ? 'active' : '' ?>" href="?market=<?= $market ?>&page=returns">İade İşlemleri</a>
        </nav>
    </div>
</header>