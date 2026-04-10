<?php
require_once __DIR__ . '/../../assets/db.php';

$stmt = $pdo->query("SELECT * FROM hb_send_settings ORDER BY id ASC LIMIT 1");
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$settings) {
    $pdo->exec("
        INSERT INTO hb_send_settings (price_value, calculation_type, calculation_direction, extra_cost)
        VALUES (1.2500, 'percent', 'increase', 95.0000)
    ");
    $stmt = $pdo->query("SELECT * FROM hb_send_settings ORDER BY id ASC LIMIT 1");
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ürün Gönderim Ayarları</title>
<link rel="stylesheet" href="../../assets/style.css">
<style>
.ps-wrap{padding:20px;max-width:1100px;margin:0 auto}
.ps-box{
  max-width:720px;
  margin:40px auto 0;
  background:rgba(255,255,255,.82);
  border:1px solid var(--line);
  border-radius:18px;
  box-shadow:0 18px 50px rgba(2,6,23,.06);
  padding:28px 28px;
}
.ps-grid{
  display:grid;
  grid-template-columns: 220px 1fr;
  gap:18px 24px;
  align-items:center;
}
.ps-label{
  font-weight:900;
  color:#5b6478;
  font-size:15px;
}
.ps-field .finput,
.ps-field .select{
  height:44px;
  font-size:15px;
  border-radius:0;
}
.ps-title{
  font-size:20px;
  font-weight:950;
  margin-bottom:8px;
}
.ps-sub{
  color:var(--muted);
  font-weight:850;
  margin-bottom:22px;
}
.ps-actions{
  display:flex;
  justify-content:flex-end;
  gap:10px;
  margin-top:26px;
}
</style>
</head>
<body>
<div class="ps-wrap">
    <div class="page-actions" style="display:flex;justify-content:flex-end;gap:10px;">
        <a class="btn" href="../../index.php?market=hepsiburada&page=category">Geri Dön</a>
    </div>

    <div class="ps-box">
        <div class="ps-title">Ürün Gönderim Ayarları</div>
        <div class="ps-sub">Gönderilecek fiyat hesaplama ayarlarını düzenleyin.</div>

        <form id="sendSettingsForm">
            <div class="ps-grid">
                <div class="ps-label">Fiyat Değeri</div>
                <div class="ps-field">
                    <input class="finput" type="number" step="0.0001" name="price_value" value="<?= htmlspecialchars($settings['price_value']) ?>">
                </div>

                <div class="ps-label">Hesaplama Tipi</div>
                <div class="ps-field">
                    <select class="select" name="calculation_type">
                        <option value="percent" <?= $settings['calculation_type'] === 'percent' ? 'selected' : '' ?>>(%) Yüzde</option>
                        <option value="amount" <?= $settings['calculation_type'] === 'amount' ? 'selected' : '' ?>>Tutar</option>
                    </select>
                </div>

                <div class="ps-label">Hesaplama Yönü</div>
                <div class="ps-field">
                    <select class="select" name="calculation_direction">
                        <option value="increase" <?= $settings['calculation_direction'] === 'increase' ? 'selected' : '' ?>>(+) Arttır</option>
                        <option value="decrease" <?= $settings['calculation_direction'] === 'decrease' ? 'selected' : '' ?>>(−) Azalt</option>
                    </select>
                </div>

                <div class="ps-label">Ek Maliyet (tutar)</div>
                <div class="ps-field">
                    <input class="finput" type="number" step="0.0001" name="extra_cost" value="<?= htmlspecialchars($settings['extra_cost']) ?>">
                </div>
            </div>

            <div class="ps-actions">
                <button type="button" class="btn primary" onclick="saveSendSettings()">Kaydet</button>
            </div>
        </form>

        <div id="sendSettingsResult" class="xmlops-result is-info" style="margin-top:18px;">Hazır.</div>
    </div>
</div>

<script>
async function saveSendSettings() {
    const form = document.getElementById('sendSettingsForm');
    const box = document.getElementById('sendSettingsResult');

    try {
        box.textContent = 'Kaydediliyor...';
        box.className = 'xmlops-result is-info';

        const fd = new FormData(form);

        const res = await fetch('/pazaryeri/marketplaces/hepsiburada/save_send_settings.php', {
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
</body>
</html>