<?php
$market = $_GET['market'] ?? 'trendyol';

$marketNames = [
    'trendyol' => 'Trendyol',
    'hepsiburada' => 'Hepsiburada',
    'n11' => 'N11',
    'amazon' => 'Amazon'
];

require_once __DIR__ . '/../assets/db.php';

$search  = trim($_GET['q'] ?? '');
$perPage = (int)($_GET['per_page'] ?? 10);
$pageNo  = (int)($_GET['p'] ?? 1);
$sort    = trim($_GET['sort'] ?? 'id');
$dir     = strtolower(trim($_GET['dir'] ?? 'desc'));

$allowedPerPage = [10, 25, 50, 75, 100];
if (!in_array($perPage, $allowedPerPage, true)) {
    $perPage = 10;
}

if ($pageNo < 1) {
    $pageNo = 1;
}

$allowedSorts = [
    'id' => 'p.id',
    'product_name' => 'p.product_name',
    'barcode' => 'p.barcode',
    'stock_code' => 'p.stock_code',
    'price' => 'p.price',
    'stock' => 'p.stock',
    'category_name' => 'p.category_name',
    'market_category_name' => 'm.market_category_name'
];

if (!isset($allowedSorts[$sort])) {
    $sort = 'id';
}

if (!in_array($dir, ['asc', 'desc'], true)) {
    $dir = 'desc';
}

$orderBy = $allowedSorts[$sort] . ' ' . strtoupper($dir);

$whereParts = [];
$paramsForCount = [];
$paramsForList = [
    'market_code' => $market
];

if ($search !== '') {
    $whereParts[] = "(
        p.product_name LIKE :search
        OR p.barcode LIKE :search
        OR p.stock_code LIKE :search
        OR p.category_name LIKE :search
    )";
    $paramsForCount['search'] = '%' . $search . '%';
    $paramsForList['search'] = '%' . $search . '%';
}

$whereSql = '';
if (!empty($whereParts)) {
    $whereSql = ' WHERE ' . implode(' AND ', $whereParts);
}

$countSql = "SELECT COUNT(*) AS total FROM products p {$whereSql}";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($paramsForCount);
$totalRows = (int)($countStmt->fetch()['total'] ?? 0);

$totalPages = max(1, (int)ceil($totalRows / $perPage));
if ($pageNo > $totalPages) {
    $pageNo = $totalPages;
}

$offset = ($pageNo - 1) * $perPage;

$listSql = "
    SELECT
        p.id,
        p.product_name,
        p.barcode,
        p.stock_code,
        p.price,
        p.stock,
        p.category_name,
        p.image_url,
        m.market_category_id,
        m.market_category_name
    FROM products p
    LEFT JOIN product_market_category_matches m
        ON m.product_id = p.id
       AND m.market_code = :market_code
    {$whereSql}
    ORDER BY {$orderBy}
    LIMIT {$perPage} OFFSET {$offset}
";

$listStmt = $pdo->prepare($listSql);
$listStmt->execute($paramsForList);
$products = $listStmt->fetchAll(PDO::FETCH_ASSOC);

$rowNo = $offset + 1;

function buildCategoryPageUrl($market, $search, $perPage, $pageNo, $sort = 'id', $dir = 'desc'): string {
    $params = [
        'market' => $market,
        'page' => 'category',
        'per_page' => $perPage,
        'p' => $pageNo,
        'sort' => $sort,
        'dir' => $dir
    ];

    if ($search !== '') {
        $params['q'] = $search;
    }

    return '?' . http_build_query($params);
}

function buildSortUrl($market, $search, $perPage, $pageNo, $sort, $dir): string {
    $params = [
        'market' => $market,
        'page' => 'category',
        'per_page' => $perPage,
        'p' => $pageNo,
        'sort' => $sort,
        'dir' => $dir
    ];

    if ($search !== '') {
        $params['q'] = $search;
    }

    return '?' . http_build_query($params);
}

function nextSortDir($currentSort, $currentDir, $column): string {
    if ($currentSort === $column) {
        return $currentDir === 'asc' ? 'desc' : 'asc';
    }
    return 'asc';
}

function sortIcon($currentSort, $currentDir, $column): string {
    if ($currentSort !== $column) {
        return '↕';
    }
    return $currentDir === 'asc' ? '↑' : '↓';
}

$currentReturnUrl = '/pazaryeri/index.php' . buildCategoryPageUrl($market, $search, $perPage, $pageNo, $sort, $dir);
?>

<div class="card">
    <div class="card-header">
        <div class="hgroup">
            <h2>Kategori İşlemleri</h2>
            <p>Ürünlerini pazaryeri kategorileriyle eşleştir.</p>
        </div>

        <div class="pill"><?= htmlspecialchars($marketNames[$market] ?? 'Pazaryeri') ?> · Kategori İşlemleri</div>
    </div>

    <div class="card-body">

        <div class="toolbar">
            <form method="get" style="display:flex; gap:10px; flex-wrap:wrap; width:100%; justify-content:space-between; align-items:center;">
                <input type="hidden" name="market" value="<?= htmlspecialchars($market) ?>">
                <input type="hidden" name="page" value="category">
                <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">
                <input type="hidden" name="dir" value="<?= htmlspecialchars($dir) ?>">

                <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                    <div class="searchbox" style="max-width:300px;">
                        <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Ürün ara...">
                    </div>

                    <select class="select" name="per_page" style="width:90px; height:40px;">
                        <?php foreach ($allowedPerPage as $opt): ?>
                            <option value="<?= $opt ?>" <?= $perPage === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                        <?php endforeach; ?>
                    </select>

                    <button class="btn" type="submit">Ara</button>
                </div>

                <div class="actions">
                    <?php if ($market === 'hepsiburada'): ?>
                        <button class="btn" type="button" onclick="syncHbCategories(this)">
                            Hepsiburada Kategorilerini Güncelle
                        </button>

                        <a class="btn" href="/pazaryeri/marketplaces/hepsiburada/product_send_settings.php?return=<?= urlencode($currentReturnUrl) ?>">
                            Ürün Gönderim Ayarları
                        </a>

                        <button class="btn" type="button" onclick="goBulkOperations()">
                            Toplu İşlemler
                        </button>

                        <button class="btn danger" type="button" onclick="deleteSelectedMatches()">
                            Toplu Eşleşme Sil
                        </button>

                        <button class="btn" type="button" onclick="clearStoredSelections()">
                            Seçimleri Temizle
                        </button>

                        <a class="btn primary" href="/pazaryeri/marketplaces/hepsiburada/product_send.php?return=<?= urlencode($currentReturnUrl) ?>">
                            Ürünleri Gönder
                        </a>

                        <a class="btn" href="/pazaryeri/marketplaces/hepsiburada/price_stock_update.php?return=<?= urlencode($currentReturnUrl) ?>">
                            Stok ve Fiyatları Güncelle
                        </a>
                    <?php endif; ?>

                    <a class="btn primary" href="?market=<?= urlencode($market) ?>&page=category">Listeyi Yenile</a>
                </div>
            </form>
        </div>

        <div class="table-wrap">
            <table class="table" id="productTable">
                <thead>
                    <tr>
                        <th style="width:52px; min-width:52px; max-width:52px;">
                            <label style="display:flex; justify-content:center; align-items:center;">
                                <input type="checkbox" id="checkAllProducts">
                            </label>
                            <div class="col-resizer"></div>
                        </th>

                        <th>
                            <a class="th-sort" href="<?= buildSortUrl($market, $search, $perPage, $pageNo, 'id', nextSortDir($sort, $dir, 'id')) ?>">
                                DB ID <?= sortIcon($sort, $dir, 'id') ?>
                            </a>
                            <div class="col-resizer"></div>
                        </th>

                        <th>
                            Resim
                            <div class="col-resizer"></div>
                        </th>

                        <th>
                            <a class="th-sort" href="<?= buildSortUrl($market, $search, $perPage, $pageNo, 'product_name', nextSortDir($sort, $dir, 'product_name')) ?>">
                                Ürün Adı <?= sortIcon($sort, $dir, 'product_name') ?>
                            </a>
                            <div class="col-resizer"></div>
                        </th>

                        <th>
                            <a class="th-sort" href="<?= buildSortUrl($market, $search, $perPage, $pageNo, 'barcode', nextSortDir($sort, $dir, 'barcode')) ?>">
                                Barkod <?= sortIcon($sort, $dir, 'barcode') ?>
                            </a>
                            <div class="col-resizer"></div>
                        </th>

                        <th>
                            <a class="th-sort" href="<?= buildSortUrl($market, $search, $perPage, $pageNo, 'stock_code', nextSortDir($sort, $dir, 'stock_code')) ?>">
                                Stok Kodu <?= sortIcon($sort, $dir, 'stock_code') ?>
                            </a>
                            <div class="col-resizer"></div>
                        </th>

                        <th>
                            <a class="th-sort" href="<?= buildSortUrl($market, $search, $perPage, $pageNo, 'price', nextSortDir($sort, $dir, 'price')) ?>">
                                Fiyat <?= sortIcon($sort, $dir, 'price') ?>
                            </a>
                            <div class="col-resizer"></div>
                        </th>

                        <th>
                            <a class="th-sort" href="<?= buildSortUrl($market, $search, $perPage, $pageNo, 'stock', nextSortDir($sort, $dir, 'stock')) ?>">
                                Stok <?= sortIcon($sort, $dir, 'stock') ?>
                            </a>
                            <div class="col-resizer"></div>
                        </th>

                        <th>
                            <a class="th-sort" href="<?= buildSortUrl($market, $search, $perPage, $pageNo, 'category_name', nextSortDir($sort, $dir, 'category_name')) ?>">
                                Kategori <?= sortIcon($sort, $dir, 'category_name') ?>
                            </a>
                            <div class="col-resizer"></div>
                        </th>

                        <th>
                            <a class="th-sort" href="<?= buildSortUrl($market, $search, $perPage, $pageNo, 'market_category_name', nextSortDir($sort, $dir, 'market_category_name')) ?>">
                                <?= htmlspecialchars($marketNames[$market]) ?> Değer Adı <?= sortIcon($sort, $dir, 'market_category_name') ?>
                            </a>
                            <div class="col-resizer"></div>
                        </th>

                        <th>
                            Durum
                            <div class="col-resizer"></div>
                        </th>

                        <th>
                            Özellik Eşle
                            <div class="col-resizer"></div>
                        </th>
                        <th>
                            Eşleşmeyi Sil
                            <div class="col-resizer"></div>
                        </th>
                        <th>
                            İşlem
                            <div class="col-resizer"></div>
                        </th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!empty($products)): ?>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td style="text-align:center;">
                                    <input
                                        type="checkbox"
                                        class="row-product-check"
                                        value="<?= (int)$product['id'] ?>"
                                        data-name="<?= htmlspecialchars($product['product_name'] ?? '', ENT_QUOTES) ?>"
                                    >
                                </td>

                                <td><?= $rowNo ?></td>

                                <td>
                                    <div class="thumb thumb-sm">
                                        <?php if (!empty($product['image_url'])): ?>
                                            <img src="<?= htmlspecialchars($product['image_url']) ?>" alt="">
                                        <?php else: ?>
                                            <div class="thumb-placeholder">Yok</div>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <td><?= htmlspecialchars($product['product_name'] ?? '') ?></td>
                                <td><?= htmlspecialchars($product['barcode'] ?? '') ?></td>
                                <td><?= htmlspecialchars($product['stock_code'] ?? '') ?></td>
                                <td class="money"><?= number_format((float)($product['price'] ?? 0), 2, ',', '.') ?> TL</td>
                                <td class="stock"><?= (int)($product['stock'] ?? 0) ?></td>
                                <td><?= htmlspecialchars($product['category_name'] ?? '') ?></td>

                                <td class="hb-cell">
                                    <?php if ($market === 'hepsiburada'): ?>
                                        <div class="hb-combo" data-product-id="<?= (int)$product['id'] ?>">
                                            <input
                                                type="text"
                                                class="finput hb-category-input"
                                                placeholder="Seçiniz"
                                                value="<?= htmlspecialchars($product['market_category_name'] ?? '') ?>"
                                                autocomplete="off"
                                            >
                                            <input
                                                type="hidden"
                                                class="hb-category-id"
                                                value="<?= (int)($product['market_category_id'] ?? 0) ?>"
                                            >
                                        </div>
                                    <?php else: ?>
                                        <select class="select">
                                            <option value="">
                                                <?= htmlspecialchars($marketNames[$market]) ?> kategori seçiniz
                                            </option>
                                        </select>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if (!empty($product['market_category_id'])): ?>
                                        <span class="badge-pill ok">
                                            <span class="dot"></span> Kategori Eşlendi
                                        </span>
                                    <?php else: ?>
                                        <span class="badge-pill bad">
                                            <span class="dot"></span> Bekliyor
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
    <?php if ($market === 'hepsiburada' && !empty($product['market_category_id'])): ?>
        <a class="btn small"
           href="/pazaryeri/marketplaces/hepsiburada/attribute_match.php?product_id=<?= (int)$product['id'] ?>&return=<?= urlencode($currentReturnUrl) ?>">
           Eşle
        </a>
    <?php else: ?>
        <button class="btn small" type="button" disabled>Eşle</button>
    <?php endif; ?>
</td>

<td>
    <div class="cell-actions">
        <?php if ($market === 'hepsiburada' && !empty($product['market_category_id'])): ?>
            <button class="btn small danger" type="button" onclick="deleteHbCategoryMatch(this)">
                Sil
            </button>
        <?php else: ?>
            <button class="btn small" type="button" disabled>Sil</button>
        <?php endif; ?>
    </div>
</td>

<td>
    <div class="cell-actions">
        <?php if ($market === 'hepsiburada'): ?>
            <button class="btn small" type="button" onclick="saveHbCategory(this)">Kaydet</button>
        <?php else: ?>
            <button class="btn small" type="button">Kaydet</button>
        <?php endif; ?>
    </div>
</td>
                            </tr>
                            <?php $rowNo++; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="13">
                                <div class="empty">
                                    <div class="empty-title">Gösterilecek ürün bulunamadı.</div>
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
                    <input type="hidden" name="page" value="category">
                    <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">
                    <input type="hidden" name="dir" value="<?= htmlspecialchars($dir) ?>">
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
                   href="<?= $pageNo > 1 ? buildCategoryPageUrl($market, $search, $perPage, $pageNo - 1, $sort, $dir) : '#' ?>">
                   Önceki
                </a>

                <div style="font-weight:950; min-width:70px; text-align:center;">
                    <?= $pageNo ?> / <?= $totalPages ?>
                </div>

                <a class="btn <?= $pageNo >= $totalPages ? 'disabled-btn' : '' ?>"
                   href="<?= $pageNo < $totalPages ? buildCategoryPageUrl($market, $search, $perPage, $pageNo + 1, $sort, $dir) : '#' ?>">
                   Sonraki
                </a>
            </div>
        </div>

    </div>
</div>

<div id="hbGlobalDropdown" class="hb-global-dropdown" style="display:none;"></div>

<script>
const HB_BASE = '/pazaryeri/marketplaces/hepsiburada/';
const hbGlobalDropdown = document.getElementById('hbGlobalDropdown');
let activeHbCombo = null;
let hbSearchTimer = null;

const STORAGE_KEY = 'hb_category_selected_products';

document.querySelectorAll("#productTable .col-resizer").forEach(resizer => {
    let startX = 0;
    let startWidth = 0;
    let columnIndex = null;
    const table = document.getElementById("productTable");

    resizer.addEventListener("mousedown", function(e) {
        const th = resizer.parentElement;
        const row = th.parentElement;
        columnIndex = Array.from(row.children).indexOf(th);
        startX = e.pageX;
        startWidth = th.offsetWidth;

        document.addEventListener("mousemove", resizeColumn);
        document.addEventListener("mouseup", stopResize);
        e.preventDefault();
    });

    function resizeColumn(e) {
        if (columnIndex === null) return;

        const newWidth = Math.max(60, startWidth + (e.pageX - startX));

        table.querySelectorAll("tr").forEach(tr => {
            if (tr.children[columnIndex]) {
                tr.children[columnIndex].style.width = newWidth + "px";
                tr.children[columnIndex].style.minWidth = newWidth + "px";
                tr.children[columnIndex].style.maxWidth = newWidth + "px";
            }
        });
    }

    function stopResize() {
        document.removeEventListener("mousemove", resizeColumn);
        document.removeEventListener("mouseup", stopResize);
        columnIndex = null;
    }
});

function getStoredSelection() {
    try {
        return JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
    } catch (e) {
        return [];
    }
}

function setStoredSelection(ids) {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(ids));
}

function updateStoredSelection(id, checked) {
    let ids = getStoredSelection();

    if (checked) {
        if (!ids.includes(String(id))) {
            ids.push(String(id));
        }
    } else {
        ids = ids.filter(x => x !== String(id));
    }

    setStoredSelection(ids);
}

function restoreStoredSelections() {
    const ids = getStoredSelection();

    document.querySelectorAll('.row-product-check').forEach(cb => {
        cb.checked = ids.includes(String(cb.value));
    });

    syncHeaderCheckbox();
}

document.addEventListener('DOMContentLoaded', function () {
    restoreStoredSelections();
});

document.addEventListener('change', function(e) {
    if (e.target.id === 'checkAllProducts') {
        const checked = e.target.checked;
        document.querySelectorAll('.row-product-check').forEach(cb => {
            cb.checked = checked;
            updateStoredSelection(cb.value, checked);
        });
        syncHeaderCheckbox();
    }

    if (e.target.classList.contains('row-product-check')) {
        updateStoredSelection(e.target.value, e.target.checked);
        syncHeaderCheckbox();
    }
});

function syncHeaderCheckbox() {
    const all = Array.from(document.querySelectorAll('.row-product-check'));
    const checked = all.filter(cb => cb.checked);

    const head = document.getElementById('checkAllProducts');
    if (!head) return;

    if (all.length === 0) {
        head.checked = false;
        head.indeterminate = false;
        return;
    }

    head.checked = checked.length === all.length;
    head.indeterminate = checked.length > 0 && checked.length < all.length;
}

function getSelectedProductIds() {
    return getStoredSelection();
}

function clearStoredSelections() {
    localStorage.removeItem(STORAGE_KEY);
    document.querySelectorAll('.row-product-check').forEach(cb => cb.checked = false);
    syncHeaderCheckbox();
}

function goBulkOperations() {
    const ids = getSelectedProductIds();

    if (!ids.length) {
        alert('Lütfen en az 1 ürün seçiniz.');
        return;
    }

    const returnUrl = '/pazaryeri/index.php?market=<?= urlencode($market) ?>&page=category&per_page=<?= (int)$perPage ?>&p=<?= (int)$pageNo ?>&sort=<?= urlencode($sort) ?>&dir=<?= urlencode($dir) ?><?= $search !== '' ? '&q=' . urlencode($search) : '' ?>';
    const url =
        '/pazaryeri/marketplaces/hepsiburada/bulk_operations.php?ids=' +
        encodeURIComponent(ids.join(',')) +
        '&return=' + encodeURIComponent(returnUrl);

    window.location.href = url;
}

async function syncHbCategories(button) {
    const oldText = button.textContent;

    try {
        button.disabled = true;
        button.textContent = 'Güncelleniyor...';

        const res = await fetch(HB_BASE + 'hepsiburada_sync_categories.php');
        const text = await res.text();

        if (!res.ok) {
            throw new Error(text || 'Kategori güncelleme başarısız.');
        }

        alert(text);
        button.textContent = 'Güncellendi';

        setTimeout(() => {
            button.textContent = oldText;
            button.disabled = false;
        }, 1200);

    } catch (e) {
        alert(e.message || 'Kategori güncelleme sırasında hata oluştu.');
        button.textContent = oldText;
        button.disabled = false;
    }
}

document.addEventListener('input', function (e) {
    if (!e.target.classList.contains('hb-category-input')) return;

    clearTimeout(hbSearchTimer);

    hbSearchTimer = setTimeout(async () => {
        const combo = e.target.closest('.hb-combo');
        const input = combo.querySelector('.hb-category-input');
        const q = input.value.trim();

        activeHbCombo = combo;

        if (q.length < 1) {
            closeHbDropdown();
            return;
        }

        try {
            const res = await fetch(HB_BASE + 'hepsiburada_categories_search.php?q=' + encodeURIComponent(q));
            const rows = await res.json();

            hbGlobalDropdown.innerHTML = '';

            if (!rows.length) {
                hbGlobalDropdown.innerHTML = '<div class="hb-option empty">Sonuç bulunamadı</div>';
                openHbDropdown(combo);
                return;
            }

            rows.forEach(row => {
                const item = document.createElement('div');
                item.className = 'hb-option';
                item.textContent = row.full_path || row.category_name;
                item.dataset.id = row.hb_category_id;
                item.dataset.name = row.full_path || row.category_name;

                item.addEventListener('click', function () {
                    const currentInput = combo.querySelector('.hb-category-input');
                    const currentHidden = combo.querySelector('.hb-category-id');

                    currentInput.value = this.dataset.name;
                    currentHidden.value = this.dataset.id;

                    currentInput.classList.add('saved');
                    setTimeout(() => currentInput.classList.remove('saved'), 800);

                    closeHbDropdown();
                });

                hbGlobalDropdown.appendChild(item);
            });

            openHbDropdown(combo);
        } catch (err) {
            hbGlobalDropdown.innerHTML = '<div class="hb-option empty">Hata oluştu</div>';
            openHbDropdown(combo);
        }
    }, 250);
});

document.addEventListener('focusin', function(e){
    if (!e.target.classList.contains('hb-category-input')) return;
    activeHbCombo = e.target.closest('.hb-combo');
});

document.addEventListener('click', function (e) {
    if (activeHbCombo && activeHbCombo.contains(e.target)) {
        return;
    }

    if (hbGlobalDropdown.contains(e.target)) {
        return;
    }

    closeHbDropdown();
});

window.addEventListener('resize', function () {
    if (activeHbCombo && hbGlobalDropdown.style.display !== 'none') {
        positionHbDropdown(activeHbCombo);
    }
});

window.addEventListener('scroll', function () {
    if (activeHbCombo && hbGlobalDropdown.style.display !== 'none') {
        positionHbDropdown(activeHbCombo);
    }
}, true);

function openHbDropdown(combo) {
    activeHbCombo = combo;
    positionHbDropdown(combo);
    hbGlobalDropdown.style.display = 'block';
}

function closeHbDropdown() {
    hbGlobalDropdown.style.display = 'none';
    hbGlobalDropdown.innerHTML = '';
    activeHbCombo = null;
}

function positionHbDropdown(combo) {
    const input = combo.querySelector('.hb-category-input');
    const rect = input.getBoundingClientRect();

    hbGlobalDropdown.style.left = rect.left + 'px';
    hbGlobalDropdown.style.top = (rect.bottom + 6) + 'px';
    hbGlobalDropdown.style.width = rect.width + 'px';
}

async function saveHbCategory(button) {
    const tr = button.closest('tr');
    const combo = tr.querySelector('.hb-combo');
    const productId = combo.dataset.productId;
    const categoryId = combo.querySelector('.hb-category-id').value;
    const categoryInput = combo.querySelector('.hb-category-input');
    const statusCell = tr.children[10];
    const featureCell = tr.children[11];

    if (!categoryId) {
        alert('Kategori seçiniz.');
        return;
    }

    const fd = new FormData();
    fd.append('product_id', productId);
    fd.append('market_code', 'hepsiburada');
    fd.append('market_category_id', categoryId);

    const oldText = button.textContent;
    button.disabled = true;
    button.textContent = 'Kaydediliyor...';

    try {
        const res = await fetch(HB_BASE + 'save_product_category_match.php', {
            method: 'POST',
            body: fd
        });

        const json = await res.json();

        if (!json.ok) {
            throw new Error(json.message || 'Kayıt hatası');
        }

        categoryInput.value = json.category_name;

        statusCell.innerHTML = `
            <span class="badge-pill ok">
                <span class="dot"></span> Kategori Eşlendi
            </span>
        `;

        featureCell.innerHTML = `
            <a class="btn small" href="/pazaryeri/marketplaces/hepsiburada/attribute_match.php?product_id=${productId}&return=${encodeURIComponent('<?= $currentReturnUrl ?>')}">
                Eşle
            </a>
        `;

        button.textContent = 'Kaydedildi';

        setTimeout(() => {
            button.textContent = oldText;
            button.disabled = false;
        }, 1200);

    } catch (err) {
        alert(err.message || 'Kayıt sırasında hata oluştu.');
        button.textContent = oldText;
        button.disabled = false;
    }
}


async function deleteHbCategoryMatch(button) {
    const tr = button.closest('tr');
    const combo = tr.querySelector('.hb-combo');
    const productId = combo.dataset.productId;
    const categoryInput = combo.querySelector('.hb-category-input');
    const categoryHidden = combo.querySelector('.hb-category-id');
    const statusCell = tr.children[10];
    const featureCell = tr.children[11];

    if (!confirm('Bu ürünün kategori eşleşmesini silmek istiyor musun?')) {
        return;
    }

    const oldText = button.textContent;
    button.disabled = true;
    button.textContent = 'Siliniyor...';

    try {
        const fd = new FormData();
        fd.append('product_id', productId);

        const res = await fetch('/pazaryeri/marketplaces/hepsiburada/delete_category_match.php', {
            method: 'POST',
            body: fd
        });

        const text = await res.text();
        let json;
        try {
            json = JSON.parse(text);
        } catch (e) {
            throw new Error(text.substring(0, 1000));
        }

        if (!json.ok) {
            throw new Error(json.message || 'Silme işlemi başarısız.');
        }

        categoryInput.value = '';
        categoryHidden.value = '';

        statusCell.innerHTML = `
            <span class="badge-pill bad">
                <span class="dot"></span> Bekliyor
            </span>
        `;

        featureCell.innerHTML = `
            <button class="btn small" type="button" disabled>Eşle</button>
        `;

        button.textContent = 'Silindi';

        setTimeout(() => {
            button.textContent = oldText;
            button.disabled = false;
        }, 1200);

    } catch (e) {
        alert(e.message || 'Silme sırasında hata oluştu.');
        button.textContent = oldText;
        button.disabled = false;
    }
}


async function deleteSelectedMatches() {
    const ids = getSelectedProductIds();

    if (!ids.length) {
        alert('Lütfen en az 1 ürün seçiniz.');
        return;
    }

    if (!confirm('Seçilen ürünlerin kategori ve özellik eşleşmelerini silmek istiyor musun?')) {
        return;
    }

    try {
        const fd = new FormData();
        fd.append('product_ids', ids.join(','));

        const res = await fetch('/pazaryeri/marketplaces/hepsiburada/delete_bulk_category_match.php', {
            method: 'POST',
            body: fd
        });

        const text = await res.text();
        let json;
        try {
            json = JSON.parse(text);
        } catch (e) {
            throw new Error(text.substring(0, 1000));
        }

        if (!json.ok) {
            throw new Error(json.message || 'Toplu silme başarısız.');
        }

        alert(json.message);
        localStorage.removeItem(STORAGE_KEY);
        window.location.reload();
    } catch (e) {
        alert(e.message || 'Toplu silme sırasında hata oluştu.');
    }
}


</script>