<?php
require_once __DIR__ . '/../../assets/db.php';

$stmt = $pdo->prepare("SELECT * FROM marketplace_settings WHERE market_code = 'trendyol' LIMIT 1");
$stmt->execute();
$row = $stmt->fetch();

$supplierId = $row['supplier_id'] ?? '';
$apiKey     = $row['api_key'] ?? '';
$apiSecret  = $row['api_secret'] ?? '';
?>

<div class="card">
    <div class="card-header">
        <div class="hgroup">
            <h2>Ayarlar</h2>
            <p>Pazaryeri ayar ve yönetim alanı.</p>
        </div>
        <div class="pill">Trendyol · Ayarlar</div>
    </div>

    <div class="card-body">
        <div class="section">
            <div class="section-h">TRENDYOL API BİLGİLERİNİZ</div>

            <div class="section-b">
                <div class="card" style="box-shadow:none;">
                    <div class="card-body">
                        <div class="hgroup" style="margin-bottom:18px;">
                            <h2 style="font-size:18px;">API ve Temel Bilgiler</h2>
                        </div>

                        <form id="marketSettingsForm">
                            <input type="hidden" name="market" value="trendyol">

                            <div class="form2">
                                <div class="flabel">Supplier ID</div>
                                <input class="finput" type="text" name="supplier_id" value="<?= htmlspecialchars($supplierId) ?>" placeholder="Trendyol Supplier ID">

                                <div class="flabel">Api Key</div>
                                <input class="finput" type="text" name="api_key" value="<?= htmlspecialchars($apiKey) ?>" placeholder="Trendyol Api Key">

                                <div class="flabel">Api Secret</div>
                                <input class="finput" type="text" name="api_secret" value="<?= htmlspecialchars($apiSecret) ?>" placeholder="Trendyol Api Secret">
                            </div>

                            <div style="margin-top:18px; display:flex; justify-content:flex-end;">
                                <button type="button" class="btn primary" onclick="saveMarketSettings()">Ayarları Kaydet</button>
                            </div>
                        </form>

                        <div class="xmlops-result" id="settingsResult" style="margin-top:14px;">Hazır.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function saveMarketSettings() {
    const form = document.getElementById('marketSettingsForm');
    const resultBox = document.getElementById('settingsResult');
    const formData = new FormData(form);

    resultBox.innerHTML = '⏳ Ayarlar kaydediliyor...';
    resultBox.className = 'xmlops-result is-info';

    fetch('assets/save_market_settings.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.text())
    .then(data => {
        resultBox.innerHTML = '✔ ' + data;
        resultBox.className = 'xmlops-result is-ok';
    })
    .catch(() => {
        resultBox.innerHTML = '❌ Kayıt sırasında hata oluştu.';
        resultBox.className = 'xmlops-result is-bad';
    });
}
</script>