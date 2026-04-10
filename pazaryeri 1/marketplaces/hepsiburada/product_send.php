<?php
require_once __DIR__ . '/../../assets/db.php';
$returnUrl = $_GET['return'] ?? '../../index.php?market=hepsiburada&page=category';
$unsentPage = max(1, (int)($_GET['unsent_page'] ?? 1));
$sentPage   = max(1, (int)($_GET['sent_page'] ?? 1));
$perPage    = 10;

function buildProductSendPageUrl(int $unsentPage, int $sentPage): string {
    return '?unsent_page=' . $unsentPage . '&sent_page=' . $sentPage;
}

/* gönderilmeyi bekleyen toplam */
$unsentCountStmt = $pdo->query("
    SELECT COUNT(*) AS total
    FROM products p
    INNER JOIN product_market_category_matches cm
        ON cm.product_id = p.id
       AND cm.market_code = 'hepsiburada'
       AND cm.market_category_id IS NOT NULL
    WHERE NOT EXISTS (
        SELECT 1
        FROM hb_product_exports e
        WHERE e.product_id = p.id
          AND e.export_status = 'sent'
    )
");
$unsentTotal = (int)($unsentCountStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
$unsentTotalPages = max(1, (int)ceil($unsentTotal / $perPage));
if ($unsentPage > $unsentTotalPages) {
    $unsentPage = $unsentTotalPages;
}
$unsentOffset = ($unsentPage - 1) * $perPage;

/* daha önce gönderilmiş toplam */
$sentCountStmt = $pdo->query("
    SELECT COUNT(*) AS total
    FROM products p
    INNER JOIN product_market_category_matches cm
        ON cm.product_id = p.id
       AND cm.market_code = 'hepsiburada'
       AND cm.market_category_id IS NOT NULL
    WHERE EXISTS (
        SELECT 1
        FROM hb_product_exports e
        WHERE e.product_id = p.id
          AND e.export_status = 'sent'
    )
");
$sentTotal = (int)($sentCountStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
$sentTotalPages = max(1, (int)ceil($sentTotal / $perPage));
if ($sentPage > $sentTotalPages) {
    $sentPage = $sentTotalPages;
}
$sentOffset = ($sentPage - 1) * $perPage;

/* gönderilmeyi bekleyen ürünler */
$unsentStmt = $pdo->query("
    SELECT
        p.id,
        p.product_name,
        p.barcode,
        p.stock_code,
        p.price,
        p.stock,
        p.image_url,
        cm.market_category_id,
        cm.market_category_name
    FROM products p
    INNER JOIN product_market_category_matches cm
        ON cm.product_id = p.id
       AND cm.market_code = 'hepsiburada'
       AND cm.market_category_id IS NOT NULL
    WHERE NOT EXISTS (
        SELECT 1
        FROM hb_product_exports e
        WHERE e.product_id = p.id
          AND e.export_status = 'sent'
    )
    ORDER BY p.id DESC
    LIMIT {$perPage} OFFSET {$unsentOffset}
");
$unsent = $unsentStmt->fetchAll(PDO::FETCH_ASSOC);

/* daha önce gönderilmiş ürünler */
$sentStmt = $pdo->query("
    SELECT
        p.id,
        p.product_name,
        p.barcode,
        p.stock_code,
        p.price,
        p.stock,
        p.image_url,
        cm.market_category_id,
        cm.market_category_name
    FROM products p
    INNER JOIN product_market_category_matches cm
        ON cm.product_id = p.id
       AND cm.market_code = 'hepsiburada'
       AND cm.market_category_id IS NOT NULL
    WHERE EXISTS (
        SELECT 1
        FROM hb_product_exports e
        WHERE e.product_id = p.id
          AND e.export_status = 'sent'
    )
    ORDER BY p.id DESC
    LIMIT {$perPage} OFFSET {$sentOffset}
");
$sent = $sentStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Hepsiburada Ürün Gönderimi</title>
<link rel="stylesheet" href="../../assets/style.css">
<style>
.page-wrap{padding:20px;max-width:1500px;margin:0 auto}
.page-actions{display:flex;gap:10px;flex-wrap:wrap;justify-content:flex-end;margin-bottom:14px}
.tbl td,.tbl th{text-align:left}
.tbl .center{text-align:center}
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
.pager{
    display:flex;
    justify-content:flex-end;
    align-items:center;
    gap:8px;
    margin-top:12px;
    flex-wrap:wrap;
}
.pager-info{
    font-weight:900;
    color:var(--muted);
    min-width:70px;
    text-align:center;
}
</style>
</head>
<body>
<div class="page-wrap">
    <div class="page-actions">
    <a class="btn" href="<?= htmlspecialchars($returnUrl ?? '../../index.php?market=hepsiburada&page=category') ?>">Geri Dön</a>
    <button class="btn primary" type="button" onclick="sendUnsentProducts(this)">Gönderilmemiş Ürünleri Gönder</button>
    <button class="btn" type="button" onclick="checkLastTrackingStatus()">Son Tracking Durumunu Kontrol Et</button>
</div>

    <div class="card">
        <div class="card-header">
            <div class="hgroup">
                <h2>Hepsiburada Ürün Gönderimi</h2>
                <p>Sadece kategori eşleşmiş ve daha önce başarıyla gönderilmemiş ürünler gönderilir.</p>
            </div>
            <div class="pill">Hepsiburada · Ürün Gönderimi</div>
        </div>

        <div class="card-body">
            <div class="section">
                <div class="section-h">Gönderilmeyi Bekleyen Ürünler (<?= $unsentTotal ?>)</div>
                <div class="section-b">
                    <table class="table tbl">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Ürün</th>
                                <th>Barkod</th>
                                <th>Stok Kodu</th>
                                <th>Fiyat</th>
                                <th>Stok</th>
                                <th>Kategori</th>
                                <th class="center">Durum</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($unsent): ?>
                                <?php foreach ($unsent as $r): ?>
                                    <tr>
                                        <td><?= (int)$r['id'] ?></td>
                                        <td><?= htmlspecialchars($r['product_name']) ?></td>
                                        <td><?= htmlspecialchars($r['barcode']) ?></td>
                                        <td><?= htmlspecialchars($r['stock_code']) ?></td>
                                        <td><?= number_format((float)$r['price'], 2, ',', '.') ?> TL</td>
                                        <td><?= (int)$r['stock'] ?></td>
                                        <td><?= htmlspecialchars($r['market_category_name']) ?></td>
                                        <td class="center">
                                            <span class="badge-pill bad"><span class="dot"></span> Gönderilmedi</span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="8">Gönderilmeyi bekleyen ürün bulunamadı.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <div class="pager">
                        <a class="btn <?= $unsentPage <= 1 ? 'disabled-btn' : '' ?>"
                           href="<?= $unsentPage > 1 ? buildProductSendPageUrl($unsentPage - 1, $sentPage) : '#' ?>">
                           Önceki
                        </a>

                        <div class="pager-info"><?= $unsentPage ?> / <?= $unsentTotalPages ?></div>

                        <a class="btn <?= $unsentPage >= $unsentTotalPages ? 'disabled-btn' : '' ?>"
                           href="<?= $unsentPage < $unsentTotalPages ? buildProductSendPageUrl($unsentPage + 1, $sentPage) : '#' ?>">
                           Sonraki
                        </a>
                    </div>
                </div>
            </div>

            <div class="section">
                <div class="section-h">Daha Önce Gönderilmiş Ürünler (<?= $sentTotal ?>)</div>
                <div class="section-b">
                    <table class="table tbl">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Ürün</th>
                                <th>Barkod</th>
                                <th>Stok Kodu</th>
                                <th>Fiyat</th>
                                <th>Stok</th>
                                <th>Kategori</th>
                                <th class="center">Durum</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($sent): ?>
                                <?php foreach ($sent as $r): ?>
                                    <tr>
                                        <td><?= (int)$r['id'] ?></td>
                                        <td><?= htmlspecialchars($r['product_name']) ?></td>
                                        <td><?= htmlspecialchars($r['barcode']) ?></td>
                                        <td><?= htmlspecialchars($r['stock_code']) ?></td>
                                        <td><?= number_format((float)$r['price'], 2, ',', '.') ?> TL</td>
                                        <td><?= (int)$r['stock'] ?></td>
                                        <td><?= htmlspecialchars($r['market_category_name']) ?></td>
                                        <td class="center">
                                            <span class="badge-pill ok"><span class="dot"></span> Gönderildi</span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="8">Gönderilmiş ürün bulunamadı.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <div class="pager">
                        <a class="btn <?= $sentPage <= 1 ? 'disabled-btn' : '' ?>"
                           href="<?= $sentPage > 1 ? buildProductSendPageUrl($unsentPage, $sentPage - 1) : '#' ?>">
                           Önceki
                        </a>

                        <div class="pager-info"><?= $sentPage ?> / <?= $sentTotalPages ?></div>

                        <a class="btn <?= $sentPage >= $sentTotalPages ? 'disabled-btn' : '' ?>"
                           href="<?= $sentPage < $sentTotalPages ? buildProductSendPageUrl($unsentPage, $sentPage + 1) : '#' ?>">
                           Sonraki
                        </a>
                    </div>
                </div>
            </div>

            <div id="sendResult" class="xmlops-result is-info">Hazır.</div>

            <div id="trackingStatusBox" class="card error-card" style="display:none; margin-top:14px;">
    <div class="card-header">
        <div class="hgroup">
            <h2>Tracking Durumu</h2>
            <p>Hepsiburada ürün gönderim sonucu aşağıda listelenmiştir.</p>
        </div>
        <div class="pill">Durum</div>
    </div>
    <div class="card-body">
        <table class="table">
            <thead>
                <tr>
                    <th>Satır</th>
                    <th>MerchantSku</th>
                    <th>Barcode</th>
                    <th>Durum</th>
                    <th>Mesaj</th>
                </tr>
            </thead>
            <tbody id="trackingStatusTableBody"></tbody>
        </table>
    </div>
</div>

            <div id="sendErrorBox" class="card error-card" style="display:none;">
                <div class="card-header">
                    <div class="hgroup">
                        <h2>Gönderilemeyen Ürünler</h2>
                        <p>Ürünlerin gönderilememe nedenleri aşağıda listelenmiştir.</p>
                    </div>
                    <div class="pill">Hata Detayı</div>
                </div>
                <div class="card-body" id="errorTableWrap">
                    <table class="table" id="sendErrorTable">
                        <thead>
                            <tr>
                                <th style="width:120px;">Ürün ID</th>
                                <th>Ürün Adı</th>
                                <th>Gitmeme Nedeni</th>
                            </tr>
                        </thead>
                        <tbody id="sendErrorTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
async function sendUnsentProducts(button) {
    const oldText = button.textContent;
    const box = document.getElementById('sendResult');
    const errorBox = document.getElementById('sendErrorBox');
    const errorTableBody = document.getElementById('sendErrorTableBody');

    try {
        button.disabled = true;
        button.textContent = 'Gönderiliyor...';
        box.textContent = 'Gönderim başlatıldı...';
        box.className = 'xmlops-result is-info';

        errorBox.style.display = 'none';
        errorTableBody.innerHTML = '';

        const res = await fetch('/pazaryeri/marketplaces/hepsiburada/send_unsent_products.php', {
            method: 'POST'
        });

        const text = await res.text();
        let json;
        try {
            json = JSON.parse(text);
        } catch (e) {
            throw new Error(text.substring(0, 1000));
        }

        if (!json.ok) {
            throw new Error(json.message || 'Gönderim başarısız.');
        }

        box.textContent = json.message + (json.tracking_id ? ' TrackingId: ' + json.tracking_id : '');
        if (json.tracking_id) {
    localStorage.setItem('hb_last_tracking_id', json.tracking_id);
}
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
    } catch (e) {
        box.textContent = e.message || 'Gönderim sırasında hata oluştu.';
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
async function checkLastTrackingStatus() {
    const trackingId = localStorage.getItem('hb_last_tracking_id');
    const box = document.getElementById('sendResult');
    const statusBox = document.getElementById('trackingStatusBox');
    const tbody = document.getElementById('trackingStatusTableBody');

    if (!trackingId) {
        alert('Önce ürün gönderimi yapmalısın. TrackingId bulunamadı.');
        return;
    }

    try {
        box.textContent = 'Tracking durumu kontrol ediliyor...';
        box.className = 'xmlops-result is-info';

        statusBox.style.display = 'none';
        tbody.innerHTML = '';

        const res = await fetch('/pazaryeri/marketplaces/hepsiburada/check_product_import_status.php?tracking_id=' + encodeURIComponent(trackingId));
        const text = await res.text();

        let json;
        try {
            json = JSON.parse(text);
        } catch (e) {
            throw new Error(text.substring(0, 1200));
        }

        if (!json.ok) {
            throw new Error(json.message || 'Tracking sorgusu başarısız.');
        }

        const response = json.response || {};
        const data = Array.isArray(response.data) ? response.data : [];

        box.textContent = 'Tracking sorgusu tamamlandı. TrackingId: ' + trackingId;
        box.className = 'xmlops-result is-ok';

        statusBox.style.display = 'block';

        if (!data.length) {
            const tr = document.createElement('tr');
            tr.innerHTML = `<td colspan="5">Kayıt bulunamadı.</td>`;
            tbody.appendChild(tr);
            return;
        }

        data.forEach((item, index) => {
            let msg = '';

            if (Array.isArray(item.importMessages) && item.importMessages.length) {
                msg = item.importMessages.map(x => x.message || '').join(' | ');
            } else if (Array.isArray(item.validationResults) && item.validationResults.length) {
                msg = JSON.stringify(item.validationResults);
            } else {
                msg = '-';
            }

            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${index + 1}</td>
                <td>${escapeHtml(item.merchantSku || '')}</td>
                <td>${escapeHtml(item.barcode || '')}</td>
                <td>${escapeHtml(item.importStatus || '')}</td>
                <td>${escapeHtml(msg)}</td>
            `;
            tbody.appendChild(tr);
        });

    } catch (e) {
        box.textContent = e.message || 'Tracking kontrolünde hata oluştu.';
        box.className = 'xmlops-result is-bad';
    }
}

</script>
</body>
</html>