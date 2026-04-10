<?php
require_once __DIR__ . '/../../assets/db.php';
$returnUrl = $_GET['return'] ?? '../../index.php?market=hepsiburada&page=category';
$stmt = $pdo->query("
    SELECT
        p.id,
        p.product_name,
        p.barcode,
        p.stock_code,
        p.price,
        p.stock,
        cm.market_category_name,
        (
            SELECT COUNT(*)
            FROM hb_product_exports e
            WHERE e.product_id = p.id
              AND e.export_status = 'sent'
        ) AS sent_count
    FROM products p
    INNER JOIN product_market_category_matches cm
        ON cm.product_id = p.id
       AND cm.market_code = 'hepsiburada'
       AND cm.market_category_id IS NOT NULL
    ORDER BY p.id DESC
");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
$sendable = array_values(array_filter($rows, fn($r) => (int)$r['sent_count'] > 0));
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Hepsiburada Listing Güncelleme</title>
<link rel="stylesheet" href="../../assets/style.css">
<style>
.page-wrap{padding:20px;max-width:1500px;margin:0 auto}
.page-actions{display:flex;gap:10px;flex-wrap:wrap;justify-content:flex-end;margin-bottom:14px}
.dual-actions{display:flex;gap:10px;flex-wrap:wrap}
.error-card{
    margin-top:14px;
    border:1px solid rgba(239,68,68,.22);
    background:rgba(255,255,255,.88);
}
.error-card .card-header{
    border-bottom:1px solid rgba(239,68,68,.12);
}
.error-card .pill{
    color:#991b1b;
    border-color:rgba(239,68,68,.18);
    background:rgba(239,68,68,.06);
}
.log-card{
    margin-top:14px;
    border:1px solid rgba(37,99,235,.22);
    background:rgba(255,255,255,.88);
}
.log-card .card-header{
    border-bottom:1px solid rgba(37,99,235,.12);
}
.log-card .pill{
    color:#1d4ed8;
    border-color:rgba(37,99,235,.18);
    background:rgba(37,99,235,.06);
}
</style>
</head>
<body>
<div class="page-wrap">
    <div class="page-actions">
       <a class="btn" href="<?= htmlspecialchars($returnUrl) ?>">Geri Dön</a>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="hgroup">
                <h2>Listing Güncelleme</h2>
                <p>Daha önce gönderilmiş ürünlerin fiyat ve stok bilgilerini ayrı ayrı güncelleyebilirsin.</p>
            </div>
            <div class="pill">Hepsiburada · Listing Güncelleme</div>
        </div>

        <div class="card-body">
            <div class="dual-actions" style="margin-bottom:14px;">
                <button class="btn primary" type="button" onclick="runPriceUpdate(this)">Fiyat Güncelle</button>
                <button class="btn" type="button" onclick="runStockUpdate(this)">Stok Güncelle</button>
            </div>

            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Ürün</th>
                        <th>Barkod</th>
                        <th>Stok Kodu</th>
                        <th>Fiyat</th>
                        <th>Stok</th>
                        <th>Kategori</th>
                        <th>Durum</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($sendable): ?>
                        <?php foreach ($sendable as $r): ?>
                            <tr>
                                <td><?= (int)$r['id'] ?></td>
                                <td><?= htmlspecialchars($r['product_name']) ?></td>
                                <td><?= htmlspecialchars($r['barcode']) ?></td>
                                <td><?= htmlspecialchars($r['stock_code']) ?></td>
                                <td><?= number_format((float)$r['price'], 2, ',', '.') ?> TL</td>
                                <td><?= (int)$r['stock'] ?></td>
                                <td><?= htmlspecialchars($r['market_category_name']) ?></td>
                                <td><span class="badge-pill ok"><span class="dot"></span> Güncellenebilir</span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="8">Güncellenecek gönderilmiş ürün bulunamadı.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <div id="psResult" class="xmlops-result is-info" style="margin-top:14px;">Hazır.</div>

            <div id="psErrorBox" class="card error-card" style="display:none;">
                <div class="card-header">
                    <div class="hgroup">
                        <h2>Atlanan Ürünler</h2>
                        <p>İşleme alınamayan ürünler aşağıda listelenmiştir.</p>
                    </div>
                    <div class="pill">Detay</div>
                </div>
                <div class="card-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th style="width:120px;">Ürün ID</th>
                                <th>Ürün Adı</th>
                                <th>Neden</th>
                            </tr>
                        </thead>
                        <tbody id="psErrorTableBody"></tbody>
                    </table>
                </div>
            </div>

            <div id="psLogBox" class="card log-card" style="display:none;">
                <div class="card-header">
                    <div class="hgroup">
                        <h2>İşlem Logları</h2>
                        <p>Hepsiburada’dan dönen işlem detayları aşağıda listelenmiştir.</p>
                    </div>
                    <div class="pill">Log</div>
                </div>
                <div class="card-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th style="width:120px;">Satır No</th>
                                <th>MerchantSku</th>
                                <th>HepsiburadaSku</th>
                                <th>Tip</th>
                                <th>Açıklama</th>
                            </tr>
                        </thead>
                        <tbody id="psLogTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
async function runPriceUpdate(button) {
    await runListingAction(
        button,
        '/pazaryeri/marketplaces/hepsiburada/update_price.php',
        'Fiyat güncelleme başlatıldı...'
    );
}

async function runStockUpdate(button) {
    await runListingAction(
        button,
        '/pazaryeri/marketplaces/hepsiburada/update_stock.php',
        'Stok güncelleme başlatıldı...'
    );
}

async function runListingAction(button, url, loadingText) {
    const oldText = button.textContent;
    const box = document.getElementById('psResult');
    const errorBox = document.getElementById('psErrorBox');
    const errorTableBody = document.getElementById('psErrorTableBody');
    const logBox = document.getElementById('psLogBox');
    const logTableBody = document.getElementById('psLogTableBody');

    try {
        button.disabled = true;
        button.textContent = 'İşleniyor...';

        box.textContent = loadingText;
        box.className = 'xmlops-result is-info';

        errorBox.style.display = 'none';
        errorTableBody.innerHTML = '';

        logBox.style.display = 'none';
        logTableBody.innerHTML = '';

        const res = await fetch(url, {
            method: 'POST'
        });

        const text = await res.text();
        let json;
        try {
            json = JSON.parse(text);
        } catch (e) {
            throw new Error(text.substring(0, 1200));
        }

        if (!json.ok) {
            throw new Error(json.message || 'İşlem başarısız.');
        }

        let msg = json.message;
        if (json.upload_id) msg += ' UploadId: ' + json.upload_id;
        if (json.status) msg += ' Status: ' + json.status;
        if (json.total !== null && json.total !== undefined) msg += ' Total: ' + json.total;

        box.textContent = msg;
        box.className = 'xmlops-result is-ok';

        if (Array.isArray(json.skipped) && json.skipped.length > 0) {
            errorBox.style.display = 'block';

            json.skipped.forEach(item => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${item.product_id ?? ''}</td>
                    <td>${escapeHtml(item.product_name ?? '')}</td>
                    <td>${escapeHtml(item.error ?? '')}</td>
                `;
                errorTableBody.appendChild(tr);
            });
        }

        const response = json.response || {};
        let logs = [];

        if (Array.isArray(response.priceValidations)) {
            response.priceValidations.forEach(item => {
                logs.push({
                    elementNo: item.elementNo ?? '',
                    merchantSku: item.merchantSku ?? '',
                    hepsiburadaSku: item.hepsiburadaSku ?? '',
                    type: item.type ?? 'PriceValidation',
                    description: item.description ?? ''
                });
            });
        }

        if (Array.isArray(response.errors)) {
            response.errors.forEach(item => {
                logs.push({
                    elementNo: item.elementNo ?? '',
                    merchantSku: item.merchantSku ?? '',
                    hepsiburadaSku: item.hepsiburadaSku ?? '',
                    type: 'Error',
                    description: Array.isArray(item.errors) ? item.errors.join(', ') : (item.errors ?? '')
                });
            });
        }

        logBox.style.display = 'block';

if (logs.length > 0) {

    logs.forEach(item => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${escapeHtml(String(item.elementNo ?? ''))}</td>
            <td>${escapeHtml(item.merchantSku ?? '')}</td>
            <td>${escapeHtml(item.hepsiburadaSku ?? '')}</td>
            <td>${escapeHtml(item.type ?? '')}</td>
            <td>${escapeHtml(item.description ?? '')}</td>
        `;
        logTableBody.appendChild(tr);
    });

} else {
    // 👇 BURASI YENİ
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td>-</td>
        <td colspan="4">Hepsiburada log dönmedi. İşlem başarıyla kuyruğa alındı.</td>
    `;
    logTableBody.appendChild(tr);
}
    } catch (e) {
        box.textContent = e.message || 'İşlem sırasında hata oluştu.';
        box.className = 'xmlops-result is-bad';
    } finally {
        button.disabled = false;
        button.textContent = oldText;
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>
</body>
</html>