<?php
$market = $_GET['market'] ?? 'trendyol';
$sub    = $_GET['sub'] ?? '';

$marketNames = [
    'trendyol' => 'Trendyol',
    'hepsiburada' => 'Hepsiburada',
    'n11' => 'N11',
    'amazon' => 'Amazon'
];

$resultText = "Hazır.";
?>

<div class="card">
    <div class="card-header">
        <div class="hgroup">
            <h2>Ayarlar</h2>
            <p>Pazaryeri ayar ve yönetim alanı.</p>
        </div>
        <div class="pill"><?= $marketNames[$market] ?> · Ayarlar</div>
    </div>

    <div class="card-body">

        <?php if ($sub === ''): ?>
            <div class="section">
                <div class="section-b">
                    <div class="empty">
                        <div class="empty-title"><?= $marketNames[$market] ?> ayarları burada olacak.</div>
                        <div class="empty-desc">
                            Sol alttaki Ayarlar menüsünden XML İşlemleri, Genel Ayarlar veya Log alanını seçebilirsiniz.
                        </div>
                    </div>
                </div>
            </div>

        <?php elseif ($sub === 'xml'): ?>
            <div class="section">
                <div class="section-h">XML İŞLEMLERİ</div>

                <div class="xmlops">
                    <div class="xmlops-row">
                        <div class="xmlops-label">XML URL</div>

                        <div class="xmlops-input">
                            <input
                                type="text"
                                class="finput"
                                value="https://www.cmticaret.com/FaprikaXml/7LTPCU/1/"
                            >
                            <div class="xmlops-hint">
                                Ürünleri 1 kere aktarın, sonra sadece stok & fiyat güncelleyin.
                            </div>
                        </div>

                        <div class="xmlops-actions">
                            <button class="btn primary" type="button" onclick="runImport()">Ürünleri Aktar</button>
                            <button class="btn" type="button" onclick="runUpdate()">Stok & Fiyat Güncelle</button>
                        </div>
                    </div>

                    <div class="xmlops-result" id="xmlResult"><?= $resultText ?></div>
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

        <?php elseif ($sub === 'general'): ?>
            <div class="section">
                <div class="section-h">GENEL AYARLAR</div>
                <div class="section-b">
                    <div class="empty">
                        <div class="empty-title"><?= $marketNames[$market] ?> genel ayarları burada olacak.</div>
                    </div>
                </div>
            </div>

        <?php elseif ($sub === 'log'): ?>
            <div class="section">
                <div class="section-h">LOG</div>
                <div class="section-b">
                    <div class="empty">
                        <div class="empty-title"><?= $marketNames[$market] ?> log kayıtları burada olacak.</div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    </div>
</div>