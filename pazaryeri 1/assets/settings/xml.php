<?php
$market = $_GET['market'] ?? 'trendyol';
?>

<div class="card">
    <div class="card-header">
        <div class="hgroup">
            <h2>XML İşlemleri</h2>
            <p><?= strtoupper($market) ?> için XML yönetimi</p>
        </div>
        <div class="pill"><?= ucfirst($market) ?> · XML</div>
    </div>

    <div class="card-body">

        <div class="xmlops">

            <div class="xmlops-row">
                <div class="xmlops-label">XML URL</div>

                <div class="xmlops-input">
                    <input type="text" class="finput"
                           value="https://www.cmticaret.com/FaprikaXml/7LTPCU/1/">

                    <div class="xmlops-hint">
                        Ürünleri 1 kere aktarın, sonra sadece stok & fiyat güncelleyin.
                    </div>
                </div>

                <div class="xmlops-actions">
                    <button class="btn primary" onclick="runImport()">Ürünleri Aktar</button>
                    <button class="btn" onclick="runUpdate()">Stok & Fiyat Güncelle</button>
                </div>
            </div>


            <div class="frow">
    <div class="flabel">Fiyat Değeri</div>
    <div>
        <input type="number" step="0.0001" class="finput" name="xml_price_value"
               value="<?= htmlspecialchars($settings['xml_price_value'] ?? '0') ?>">
    </div>
</div>

<div class="frow">
    <div class="flabel">Hesaplama Tipi</div>
    <div>
        <select class="select" name="xml_price_calc_type">
            <option value="percent" <?= (($settings['xml_price_calc_type'] ?? '') === 'percent') ? 'selected' : '' ?>>Yüzde</option>
            <option value="amount" <?= (($settings['xml_price_calc_type'] ?? '') === 'amount') ? 'selected' : '' ?>>Tutar</option>
        </select>
    </div>
</div>

<div class="frow">
    <div class="flabel">Hesaplama Yönü</div>
    <div>
        <select class="select" name="xml_price_direction">
            <option value="increase" <?= (($settings['xml_price_direction'] ?? '') === 'increase') ? 'selected' : '' ?>>Arttır</option>
            <option value="decrease" <?= (($settings['xml_price_direction'] ?? '') === 'decrease') ? 'selected' : '' ?>>Azalt</option>
        </select>
    </div>
</div>
            
                
            <div class="xmlops-result" id="xmlResult">Hazır.</div>



        </div>

    </div>
</div>

<script>
function setLoading(text) {
    const box = document.getElementById("xmlResult");
    box.innerHTML = "⏳ " + text;
    box.className = "xmlops-result is-info";
}

function setSuccess(text) {
    const box = document.getElementById("xmlResult");
    box.innerHTML = "✔ " + text;
    box.className = "xmlops-result is-ok";
}

function setError(text) {
    const box = document.getElementById("xmlResult");
    box.innerHTML = "❌ " + text;
    box.className = "xmlops-result is-bad";
}

function runImport() {
    setLoading("Ürünler aktarılıyor...");

    fetch("assets/xml_import.php")
        .then(res => res.text())
        .then(data => setSuccess(data))
        .catch(() => setError("Hata oluştu"));
}

function runUpdate() {
    setLoading("Stok ve fiyat güncelleniyor...");

    fetch("assets/xml_update.php")
        .then(res => res.text())
        .then(data => setSuccess(data))
        .catch(() => setError("Hata oluştu"));
}
</script>