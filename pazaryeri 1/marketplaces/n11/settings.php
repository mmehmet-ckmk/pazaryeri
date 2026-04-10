<?php
require_once __DIR__ . '/../../assets/db.php';

$stmt = $pdo->prepare("SELECT * FROM marketplace_settings WHERE market_code = 'n11' LIMIT 1");
$stmt->execute();
$row = $stmt->fetch();

$apiUser   = $row['api_user'] ?? '';
$apiSecret = $row['api_secret'] ?? '';
?>

<div class="card">
    <div class="card-header">
        <div class="hgroup">
            <h2>Ayarlar</h2>
            <p>Pazaryeri ayar ve yönetim alanı.</p>
        </div>
        <div class="pill">N11 · Ayarlar</div>
    </div>

    <div class="card-body">
        <div class="section">
            <div class="section-h">N11 API BİLGİLERİNİZ</div>

            <div class="section-b">
                <div class="card" style="box-shadow:none;">
                    <div class="card-body">
                        <div class="hgroup" style="margin-bottom:18px;">
                            <h2 style="font-size:18px;">API ve Temel Bilgiler</h2>
                        </div>

                        <form id="marketSettingsForm">
                            <input type="hidden" name="market" value="n11">

                            <div class="form2">
                                <div class="flabel">Api Kullanıcı Adı</div>
                                <input class="finput" type="text" name="api_user" value="<?= htmlspecialchars($apiUser) ?>" placeholder="N11 Api Kullanıcı Adı">

                                <div class="flabel">Api Şifre</div>
                                <input class="finput" type="text" name="api_secret" value="<?= htmlspecialchars($apiSecret) ?>" placeholder="N11 Api Şifre">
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