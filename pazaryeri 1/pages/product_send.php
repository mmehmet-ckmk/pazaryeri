<?php
require_once __DIR__ . '/../../assets/db.php';

$stmt = $pdo->query("
    SELECT
        p.id,
        p.product_name,
        p.barcode,
        p.stock_code,
        p.price,
        p.stock,
        p.image_url,
        cm.market_category_id,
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

$unsent = array_values(array_filter($rows, fn($r) => (int)$r['sent_count'] === 0));
$sent   = array_values(array_filter($rows, fn($r) => (int)$r['sent_count'] > 0));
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
</style>
</head>
<body>
<div class="page-wrap">
    <div class="page-actions">
        <a class="btn" href="../../index.php?market=hepsiburada&page=category">Geri Dön</a>
        <button class="btn primary" type="button" onclick="sendUnsentProducts(this)">Gönderilmemiş Ürünleri Gönder</button>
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
                <div class="section-h">Gönderilmeyi Bekleyen Ürünler (<?= count($unsent) ?>)</div>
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
                </div>
            </div>

            <div class="section">
                <div class="section-h">Daha Önce Gönderilmiş Ürünler (<?= count($sent) ?>)</div>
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
                </div>
            </div>

            <div id="sendResult" class="xmlops-result is-info">Hazır.</div>
        </div>
    </div>
</div>

<script>
async function sendUnsentProducts(button) {
    const oldText = button.textContent;
    const box = document.getElementById('sendResult');

    try {
        button.disabled = true;
        button.textContent = 'Gönderiliyor...';
        box.textContent = 'Gönderim başlatıldı...';
        box.className = 'xmlops-result is-info';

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
        box.className = 'xmlops-result is-ok';

        setTimeout(() => location.reload(), 1200);
    } catch (e) {
        box.textContent = e.message || 'Gönderim sırasında hata oluştu.';
        box.className = 'xmlops-result is-bad';
    } finally {
        button.disabled = false;
        button.textContent = oldText;
    }
}
</script>
</body>
</html>