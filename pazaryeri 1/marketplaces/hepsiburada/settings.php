<?php
require_once __DIR__ . '/../../assets/db.php';

$stmt = $pdo->prepare("SELECT * FROM marketplace_settings WHERE market_code = 'hepsiburada' LIMIT 1");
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
        <div class="pill">Hepsiburada · Ayarlar</div>
    </div>

    <div class="card-body">
        <div class="section">
            <div class="section-h">HEPSİBURADA API BİLGİLERİNİZ</div>

            <div class="section-b hb-settings-box">
                <div class="card" style="box-shadow:none;">
                    <div class="card-body">
                        <div class="hgroup" style="margin-bottom:18px;">
                            <h2 style="font-size:18px;">API ve Temel Bilgiler</h2>
                        </div>

                        <form id="marketSettingsForm">
                            <input type="hidden" name="market" value="hepsiburada">

                            <div class="form2">
                                <div class="flabel">Api Kullanıcı Adı</div>
                                <input class="finput" type="text" name="api_user" value="<?= htmlspecialchars($apiUser) ?>" placeholder="Hepsiburada Api Kullanıcı Adı">

                                <div class="flabel">Api Şifre</div>
                                <input class="finput" type="text" name="api_secret" value="<?= htmlspecialchars($apiSecret) ?>" placeholder="Hepsiburada Api Şifre">
                            </div>

                            <div style="margin-top:18px; display:flex; justify-content:flex-end;">
                                <button type="button" class="btn primary" onclick="saveMarketSettings()">Ayarları Kaydet</button>
                            </div>
                        </form>

                        <div class="xmlops-result" id="settingsResult" style="margin-top:14px;">Hazır.</div>
                    </div>


                    <div class="section" style="margin-top:14px;">
    <div class="section-h">KARGO AYARLARI</div>
    <div class="section-b">
        <div class="form2">
            <div class="flabel">Kargo Firması</div>
            <div>
                <select class="select" id="hbCargoCompany1">
                    <option value="">Yükleniyor...</option>
                </select>
            </div>

            <div class="flabel">Ürünlerin Kargoya Teslim Süresi</div>
            <div>
                <input
                    type="number"
                    min="0"
                    class="finput"
                    id="hbDispatchTime"
                    value="<?= htmlspecialchars((string)($settings['dispatch_time'] ?? '0')) ?>"
                    placeholder="Örn: 3"
                >
            </div>
        </div>

        <div class="xmlops-actions" style="margin-top:12px;">
            <button type="button" class="btn primary" onclick="saveHbShippingSettings()">Kargo Ayarlarını Kaydet</button>
        </div>

        <div id="hbShippingResult" class="xmlops-result is-info" style="margin-top:12px;">Hazır.</div>
    </div>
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


<script>
document.addEventListener('DOMContentLoaded', function () {
    loadHbCargoFirms();
});

async function loadHbCargoFirms() {
    const select = document.getElementById('hbCargoCompany1');
    const selectedValue = <?= json_encode((string)($settings['cargo_company1'] ?? '')) ?>;

    try {
        select.innerHTML = '<option value="">Yükleniyor...</option>';

        const res = await fetch('/pazaryeri/marketplaces/hepsiburada/get_cargo_firms.php');
        const json = await res.json();

        if (!json.ok) {
            throw new Error(json.message || 'Kargolar alınamadı');
        }

        const items = Array.isArray(json.items) ? json.items : [];
        select.innerHTML = '<option value="">Kargo firması seçiniz</option>';

        items.forEach(item => {
            let value = '';
            let label = '';

            if (typeof item === 'string') {
                value = item;
                label = item;
            } else {
                value = item.name || item.cargoFirmName || item.value || '';
                label = item.name || item.cargoFirmName || item.label || value;
            }

            if (!value) return;

            const opt = document.createElement('option');
            opt.value = value;
            opt.textContent = label;

            if (selectedValue !== '' && selectedValue === value) {
                opt.selected = true;
            }

            select.appendChild(opt);
        });
    } catch (e) {
        select.innerHTML = '<option value="">Kargolar alınamadı</option>';
    }
}

async function saveHbShippingSettings() {
    const box = document.getElementById('hbShippingResult');
    const cargoCompany1 = document.getElementById('hbCargoCompany1').value;
    const dispatchTime = document.getElementById('hbDispatchTime').value;

    try {
        box.textContent = 'Kaydediliyor...';
        box.className = 'xmlops-result is-info';

        const fd = new FormData();
        fd.append('cargo_company1', cargoCompany1);
        fd.append('dispatch_time', dispatchTime);

        const res = await fetch('/pazaryeri/marketplaces/hepsiburada/save_shipping_settings.php', {
            method: 'POST',
            body: fd
        });

        const json = await res.json();

        if (!json.ok) {
            throw new Error(json.message || 'Kayıt başarısız');
        }

        box.textContent = json.message;
        box.className = 'xmlops-result is-ok';
    } catch (e) {
        box.textContent = e.message || 'Hata oluştu';
        box.className = 'xmlops-result is-bad';
    }
}
</script>