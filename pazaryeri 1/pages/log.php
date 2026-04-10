<?php
require_once __DIR__ . '/../assets/db.php';

$market = trim($_GET['market'] ?? 'hepsiburada');
$status = trim($_GET['status'] ?? '');
$logType = trim($_GET['log_type'] ?? '');
$q = trim($_GET['q'] ?? '');
$pageNo = max(1, (int)($_GET['p'] ?? 1));
$perPage = 20;
$offset = ($pageNo - 1) * $perPage;

$allowedMarkets = ['trendyol', 'hepsiburada', 'n11'];
if (!in_array($market, $allowedMarkets, true)) {
    $market = 'hepsiburada';
}

$where = ["market_code = :market_code"];
$params = [
    'market_code' => $market
];

if ($status !== '') {
    $where[] = "status = :status";
    $params['status'] = $status;
}

if ($logType !== '') {
    $where[] = "log_type = :log_type";
    $params['log_type'] = $logType;
}

if ($q !== '') {
    $where[] = "(
        product_name LIKE :q
        OR merchant_sku LIKE :q
        OR related_id LIKE :q
        OR message LIKE :q
    )";
    $params['q'] = '%' . $q . '%';
}

$whereSql = ' WHERE ' . implode(' AND ', $where);

$countStmt = $pdo->prepare("
    SELECT COUNT(*) AS total
    FROM marketplace_logs
    {$whereSql}
");
$countStmt->execute($params);
$totalRows = (int)($countStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
$totalPages = max(1, (int)ceil($totalRows / $perPage));
if ($pageNo > $totalPages) {
    $pageNo = $totalPages;
    $offset = ($pageNo - 1) * $perPage;
}

$listStmt = $pdo->prepare("
    SELECT *
    FROM marketplace_logs
    {$whereSql}
    ORDER BY id DESC
    LIMIT {$perPage} OFFSET {$offset}
");
$listStmt->execute($params);
$logs = $listStmt->fetchAll(PDO::FETCH_ASSOC);

function logPageUrl($market, $status, $logType, $q, $pageNo): string {
    $params = [
        'market' => $market,
        'page' => 'log',
        'p' => $pageNo
    ];

    if ($status !== '') $params['status'] = $status;
    if ($logType !== '') $params['log_type'] = $logType;
    if ($q !== '') $params['q'] = $q;

    return '?' . http_build_query($params);
}

$marketNames = [
    'trendyol' => 'Trendyol',
    'hepsiburada' => 'Hepsiburada',
    'n11' => 'N11'
];
?>

<div class="card">
    <div class="card-header">
        <div class="hgroup">
            <h2>Log Kayıtları</h2>
            <p>Pazaryerlerine ait işlem loglarını buradan takip edebilirsin.</p>
        </div>
        <div class="pill">Ayarlar · Log</div>
    </div>

    <div class="card-body">

        <div class="toolbar" style="margin-bottom:14px;">
            <div class="tabs">
                <a class="tab <?= $market === 'trendyol' ? 'active' : '' ?>" href="<?= logPageUrl('trendyol', $status, $logType, $q, 1) ?>">Trendyol Logları</a>
                <a class="tab <?= $market === 'hepsiburada' ? 'active' : '' ?>" href="<?= logPageUrl('hepsiburada', $status, $logType, $q, 1) ?>">Hepsiburada Logları</a>
                <a class="tab <?= $market === 'n11' ? 'active' : '' ?>" href="<?= logPageUrl('n11', $status, $logType, $q, 1) ?>">N11 Logları</a>
            </div>
        </div>

        <div class="section">
            <div class="section-h">FİLTRELER</div>
            <div class="section-b">
                <form method="get" class="form2 twoCol">
                    <input type="hidden" name="page" value="log">
                    <input type="hidden" name="market" value="<?= htmlspecialchars($market) ?>">

                    <div class="flabel">Durum</div>
                    <div>
                        <select class="select" name="status">
                            <option value="">Tümü</option>
                            <option value="success" <?= $status === 'success' ? 'selected' : '' ?>>Başarılı</option>
                            <option value="failed" <?= $status === 'failed' ? 'selected' : '' ?>>Hatalı</option>
                            <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Bekliyor</option>
                            <option value="warning" <?= $status === 'warning' ? 'selected' : '' ?>>Uyarı</option>
                        </select>
                    </div>

                    <div class="flabel">İşlem Tipi</div>
                    <div>
                        <select class="select" name="log_type">
                            <option value="">Tümü</option>
                            <option value="product_send" <?= $logType === 'product_send' ? 'selected' : '' ?>>Ürün Gönderim</option>
                            <option value="price_update" <?= $logType === 'price_update' ? 'selected' : '' ?>>Fiyat Güncelleme</option>
                            <option value="stock_update" <?= $logType === 'stock_update' ? 'selected' : '' ?>>Stok Güncelleme</option>
                            <option value="status_check" <?= $logType === 'status_check' ? 'selected' : '' ?>>Durum Sorgu</option>
                            <option value="category_match" <?= $logType === 'category_match' ? 'selected' : '' ?>>Kategori Eşleme</option>
                            <option value="attribute_match" <?= $logType === 'attribute_match' ? 'selected' : '' ?>>Özellik Eşleme</option>
                        </select>
                    </div>

                    <div class="flabel">Arama</div>
                    <div class="frow full">
                        <input type="text" class="finput" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Ürün adı, merchant sku, referans id veya mesaj ara...">
                    </div>

                    <div class="frow full">
                        <div class="xmlops-actions" style="margin-top:6px;">
                            <button class="btn primary" type="submit">Filtrele</button>
                            <a class="btn" href="?page=log&market=<?= urlencode($market) ?>">Temizle</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="section">
            <div class="section-h"><?= htmlspecialchars($marketNames[$market]) ?> LOG KAYITLARI (<?= $totalRows ?>)</div>
            <div class="section-b">
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Tarih</th>
                                <th>İşlem Tipi</th>
                                <th>Ürün Adı</th>
                                <th>MerchantSku</th>
                                <th>Referans ID</th>
                                <th>Durum</th>
                                <th>Mesaj</th>
                                <th>Detay</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($logs): ?>
                                <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td><?= (int)$log['id'] ?></td>
                                        <td><?= htmlspecialchars($log['created_at'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($log['log_type'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($log['product_name'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($log['merchant_sku'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($log['related_id'] ?? '') ?></td>
                                        <td>
                                            <?php
                                            $statusClass = 'bad';
                                            if (($log['status'] ?? '') === 'success') $statusClass = 'ok';
                                            if (($log['status'] ?? '') === 'pending') $statusClass = 'bad';
                                            if (($log['status'] ?? '') === 'warning') $statusClass = 'bad';
                                            ?>
                                            <span class="badge-pill <?= $statusClass ?>">
                                                <span class="dot"></span>
                                                <?= htmlspecialchars($log['status'] ?? '') ?>
                                            </span>
                                        </td>
                                        <td style="max-width:300px; white-space:normal;">
                                            <?= htmlspecialchars($log['message'] ?? '') ?>
                                        </td>
                                        <td>
                                            <button
                                                type="button"
                                                class="btn small"
                                                onclick="showLogDetail(
                                                    <?= htmlspecialchars(json_encode($log['request_data'] ?? ''), ENT_QUOTES) ?>,
                                                    <?= htmlspecialchars(json_encode($log['response_data'] ?? ''), ENT_QUOTES) ?>
                                                )"
                                            >
                                                Detay
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9">
                                        <div class="empty">
                                            <div class="empty-title">Log kaydı bulunamadı.</div>
                                            <div class="empty-desc">Filtreleri değiştirip tekrar deneyebilirsin.</div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div style="display:flex; justify-content:flex-end; align-items:center; gap:10px; margin-top:12px; flex-wrap:wrap;">
                    <a class="btn <?= $pageNo <= 1 ? 'disabled-btn' : '' ?>"
                       href="<?= $pageNo > 1 ? logPageUrl($market, $status, $logType, $q, $pageNo - 1) : '#' ?>">
                       Önceki
                    </a>

                    <div style="font-weight:950; min-width:70px; text-align:center;">
                        <?= $pageNo ?> / <?= $totalPages ?>
                    </div>

                    <a class="btn <?= $pageNo >= $totalPages ? 'disabled-btn' : '' ?>"
                       href="<?= $pageNo < $totalPages ? logPageUrl($market, $status, $logType, $q, $pageNo + 1) : '#' ?>">
                       Sonraki
                    </a>
                </div>
            </div>
        </div>

    </div>
</div>

<div id="logDetailModal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,.55); z-index:999999; padding:24px; overflow:auto;">
    <div style="max-width:1100px; margin:0 auto; background:#fff; border-radius:18px; border:1px solid rgba(15,23,42,.12); box-shadow:0 20px 60px rgba(2,6,23,.20);">
        <div style="padding:16px 18px; border-bottom:1px solid rgba(15,23,42,.08); display:flex; align-items:center; justify-content:space-between; gap:10px;">
            <div>
                <div style="font-size:20px; font-weight:950;">Log Detayı</div>
                <div style="color:var(--muted); font-weight:850; margin-top:4px;">Request ve Response içerikleri</div>
            </div>
            <button class="btn" type="button" onclick="closeLogDetail()">Kapat</button>
        </div>

        <div style="padding:18px;">
            <div class="section">
                <div class="section-h">REQUEST</div>
                <div class="section-b">
                    <pre id="logRequestBox" style="margin:0; white-space:pre-wrap; word-break:break-word; font-size:13px; line-height:1.45;"></pre>
                </div>
            </div>

            <div class="section">
                <div class="section-h">RESPONSE</div>
                <div class="section-b">
                    <pre id="logResponseBox" style="margin:0; white-space:pre-wrap; word-break:break-word; font-size:13px; line-height:1.45;"></pre>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function showLogDetail(requestData, responseData) {
    document.getElementById('logRequestBox').textContent = prettyJson(requestData);
    document.getElementById('logResponseBox').textContent = prettyJson(responseData);
    document.getElementById('logDetailModal').style.display = 'block';
}

function closeLogDetail() {
    document.getElementById('logDetailModal').style.display = 'none';
}

function prettyJson(value) {
    if (!value) return '-';

    try {
        if (typeof value === 'string') {
            const parsed = JSON.parse(value);
            return JSON.stringify(parsed, null, 2);
        }
        return JSON.stringify(value, null, 2);
    } catch (e) {
        return String(value);
    }
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeLogDetail();
    }
});

document.getElementById('logDetailModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeLogDetail();
    }
});
</script>