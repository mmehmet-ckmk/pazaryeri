<?php
$market = $_GET['market'] ?? 'trendyol';
$page   = $_GET['page'] ?? 'settings';
$sub    = $_GET['sub'] ?? '';
?>

<aside class="sidebar">
    <div class="brand-badge">Panel</div>

    <div class="market-list">
        <a class="market-btn <?= $market==='trendyol' ? 'active' : '' ?>" href="?market=trendyol&page=settings">
            <div class="market-icon">TY</div>
            <div class="market-name">Trendyol</div>
        </a>

        <a class="market-btn <?= $market==='hepsiburada' ? 'active' : '' ?>" href="?market=hepsiburada&page=settings">
            <div class="market-icon">HB</div>
            <div class="market-name">Hepsiburada</div>
        </a>

        <a class="market-btn <?= $market==='n11' ? 'active' : '' ?>" href="?market=n11&page=settings">
            <div class="market-icon">11</div>
            <div class="market-name">N11</div>
        </a>

        <a class="market-btn <?= $market==='amazon' ? 'active' : '' ?>" href="?market=amazon&page=settings">
            <div class="market-icon">A</div>
            <div class="market-name">Amazon</div>
        </a>
    </div>

    <div class="sidebar-spacer"></div>

    <div class="sidebar-bottom">
        <button type="button" class="settings-toggle <?= ($sub !== '') ? 'open' : '' ?>" id="settingsToggle">
            <span>Ayarlar</span>
            <span class="settings-arrow">▾</span>
        </button>

        <div class="settings-submenu <?= ($sub !== '') ? 'open' : '' ?>" id="settingsSubmenu">
            <a class="settings-subbtn <?= ($sub==='xml') ? 'active' : '' ?>" href="?market=<?= $market ?>&page=settings&sub=xml">
                XML İşlemleri
            </a>

            <a class="settings-subbtn <?= ($sub==='general') ? 'active' : '' ?>" href="?market=<?= $market ?>&page=settings&sub=general">
                Genel Ayarlar
            </a>

            <a class="settings-subbtn <?= $page === 'log' ? 'active' : '' ?>"
   href="?market=<?= urlencode($market) ?>&page=log&p=1">
   Log
</a>
        </div>
    </div>
</aside>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('settingsToggle');
    const submenu = document.getElementById('settingsSubmenu');

    if (toggle && submenu) {
        toggle.addEventListener('click', function () {
            submenu.classList.toggle('open');
            toggle.classList.toggle('open');
        });
    }
});
</script>