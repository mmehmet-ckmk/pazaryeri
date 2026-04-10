<?php
$market = $_GET['market'] ?? 'trendyol';

$marketNames = [
    'trendyol' => 'Trendyol',
    'hepsiburada' => 'Hepsiburada',
    'n11' => 'N11',
    'amazon' => 'Amazon'
];

require_once __DIR__ . '/../assets/db.php';

$search = trim($_GET['q'] ?? '');
$perPage = (int)($_GET['per_page'] ?? 10);
$pageNo = (int)($_GET['p'] ?? 1);

$allowedPerPage = [10, 25, 50, 75, 100];
if (!in_array($perPage, $allowedPerPage, true)) {
    $perPage = 10;
}

if ($pageNo < 1) {
    $pageNo = 1;
}

$whereSql = " WHERE brand_name IS NOT NULL AND brand_name <> '' ";
$params = [];

if ($search !== '') {
    $whereSql .= " AND brand_name LIKE :search ";
    $params['search'] = '%' . $search . '%';
}

/* toplam kayıt */
$countSql = "SELECT COUNT(*) as total FROM (
    SELECT DISTINCT brand_name
    FROM products
    {$whereSql}
) t";

$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetch()['total'];

$totalPages = max(1, (int)ceil($totalRows / $perPage));
if ($pageNo > $totalPages) {
    $pageNo = $totalPages;
}

$offset = ($pageNo - 1) * $perPage;

/* kayıtlar */
$listSql = "
    SELECT DISTINCT brand_name
    FROM products
    {$whereSql}
    ORDER BY brand_name ASC
    LIMIT {$perPage} OFFSET {$offset}
";

$listStmt = $pdo->prepare($listSql);
$listStmt->execute($params);
$brands = $listStmt->fetchAll();

/* sıra numarası 1 den devam etsin */
$rowNo = $offset + 1;

/* query helper */
function buildBrandPageUrl($market, $search, $perPage, $pageNo) {
    $params = [
        'market' => $market,
        'page' => 'brand',
        'per_page' => $perPage,
        'p' => $pageNo
    ];

    if ($search !== '') {
        $params['q'] = $search;
    }

    return '?' . http_build_query($params);
}
?>

<div class="card">
    <div class="card-header">
        <div class="hgroup">
            <h2>Marka Eşleştir</h2>
            <p>Veritabanındaki markaları pazaryerindeki markalarla eşleştir.</p>
        </div>

        <div class="pill"><?= htmlspecialchars($marketNames[$market] ?? 'Pazaryeri') ?> · Marka Eşleştir</div>
    </div>

    <div class="card-body">

        <div class="toolbar">
            <form method="get" style="display:flex; gap:10px; flex-wrap:wrap; width:100%; justify-content:space-between; align-items:center;">
                <input type="hidden" name="market" value="<?= htmlspecialchars($market) ?>">
                <input type="hidden" name="page" value="brand">

                <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                    <div class="searchbox" style="max-width:240px;">
                        <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Marka ara...">
                    </div>

                    <select class="select" name="per_page" style="width:90px; height:40px;">
                        <?php foreach ($allowedPerPage as $opt): ?>
                            <option value="<?= $opt ?>" <?= $perPage === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                        <?php endforeach; ?>
                    </select>

                    <button class="btn" type="submit">Ara</button>
                    <a class="btn primary" href="?market=<?= urlencode($market) ?>&page=brand">Listeyi Yenile</a>
                </div>
            </form>
        </div>

        <div class="table-wrap">
            <table class="table" id="brandTable">
                <thead>
                    <tr>
                        <th style="width:110px;">DB Marka ID<div class="col-resizer"></div></th>
                        <th>Marka Adı<div class="col-resizer"></div></th>
                        <th><?= htmlspecialchars($marketNames[$market] ?? 'Pazaryeri') ?> Değer Adı<div class="col-resizer"></div></th>
                        <th style="width:140px;">Durum<div class="col-resizer"></div></th>
                        <th style="width:120px; text-align:right;">İşlem</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!empty($brands)): ?>
                        <?php foreach ($brands as $brand): ?>
                            <tr>
                                <td><?= $rowNo ?></td>
                                <td><?= htmlspecialchars($brand['brand_name']) ?></td>
                                <td>
                                    <select class="select">
                                        <option value="">Seçiniz</option>
                                    </select>
                                </td>
                                <td>
                                    <span class="badge-pill bad">
                                        <span class="dot"></span> Bekliyor
                                    </span>
                                </td>
                                <td>
                                    <div class="cell-actions">
                                        <button class="btn small" type="button">Kaydet</button>
                                    </div>
                                </td>
                            </tr>
                            <?php $rowNo++; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5">
                                <div class="empty">
                                    <div class="empty-title">Gösterilecek marka bulunamadı.</div>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; margin-top:12px; gap:12px; flex-wrap:wrap;">
            <div style="font-weight:900; color:var(--muted);">
                Toplam kayıt: <?= $totalRows ?>
            </div>

            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                <form method="get" style="display:flex; align-items:center; gap:8px; margin:0;">
                    <input type="hidden" name="market" value="<?= htmlspecialchars($market) ?>">
                    <input type="hidden" name="page" value="brand">
                    <?php if ($search !== ''): ?>
                        <input type="hidden" name="q" value="<?= htmlspecialchars($search) ?>">
                    <?php endif; ?>

                    <span style="font-weight:900; color:var(--muted);">Sayfada</span>
                    <select class="select" name="per_page" onchange="this.form.submit()" style="width:90px; height:40px;">
                        <?php foreach ($allowedPerPage as $opt): ?>
                            <option value="<?= $opt ?>" <?= $perPage === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="p" value="1">
                </form>

                <a class="btn <?= $pageNo <= 1 ? 'disabled-btn' : '' ?>"
                   href="<?= $pageNo > 1 ? buildBrandPageUrl($market, $search, $perPage, $pageNo - 1) : '#' ?>">
                   Önceki
                </a>

                <div style="font-weight:950; min-width:70px; text-align:center;">
                    <?= $pageNo ?> / <?= $totalPages ?>
                </div>

                <a class="btn <?= $pageNo >= $totalPages ? 'disabled-btn' : '' ?>"
                   href="<?= $pageNo < $totalPages ? buildBrandPageUrl($market, $search, $perPage, $pageNo + 1) : '#' ?>">
                   Sonraki
                </a>
            </div>
        </div>

    </div>
</div>

<script>
document.querySelectorAll("#brandTable .col-resizer").forEach(resizer => {
    let startX = 0;
    let startWidth = 0;
    let column = null;

    resizer.addEventListener("mousedown", function(e) {
        column = resizer.parentElement;
        startX = e.pageX;
        startWidth = column.offsetWidth;

        document.addEventListener("mousemove", resizeColumn);
        document.addEventListener("mouseup", stopResize);
        e.preventDefault();
    });

    function resizeColumn(e) {
        if (!column) return;
        const newWidth = Math.max(60, startWidth + (e.pageX - startX));
        column.style.width = newWidth + "px";
    }

    function stopResize() {
        document.removeEventListener("mousemove", resizeColumn);
        document.removeEventListener("mouseup", stopResize);
        column = null;
    }
});
</script>