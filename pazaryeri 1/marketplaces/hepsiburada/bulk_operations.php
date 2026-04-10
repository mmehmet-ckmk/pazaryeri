<?php
require_once __DIR__ . '/../../assets/db.php';
$returnUrl = $_GET['return'] ?? '../../index.php?market=hepsiburada&page=category';
$idsRaw = trim($_GET['ids'] ?? '');
$idList = array_values(array_filter(array_map('intval', explode(',', $idsRaw))));

if (!$idList) {
    die('Seçili ürün yok.');
}

$placeholders = implode(',', array_fill(0, count($idList), '?'));

$stmt = $pdo->prepare("
    SELECT id, product_name, barcode, stock_code, category_name
    FROM products
    WHERE id IN ($placeholders)
    ORDER BY id DESC
");
$stmt->execute($idList);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Toplu İşlemler</title>
<link rel="stylesheet" href="../../assets/style.css">
<style>
.page-wrap{padding:20px;max-width:1500px;margin:0 auto}
.bulk-hidden{display:none}
</style>
</head>
<body>
<div class="page-wrap">
    <div class="page-actions" style="display:flex;justify-content:flex-end;gap:10px;margin-bottom:14px;">
       <a class="btn" href="<?= htmlspecialchars($returnUrl) ?>">Geri Dön</a>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="hgroup">
                <h2>Toplu İşlemler</h2>
                <p>Seçilen ürünlere toplu kategori ve özellik eşlemesi uygula.</p>
            </div>
            <div class="pill">Hepsiburada · Toplu İşlemler</div>
        </div>

        <div class="card-body">
            <div class="section">
                <div class="section-h">Seçilen Ürünler (<?= count($products) ?>)</div>
                <div class="section-b">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Ürün</th>
                                <th>Barkod</th>
                                <th>Stok Kodu</th>
                                <th>Kategori</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $p): ?>
                                <tr>
                                    <td><?= (int)$p['id'] ?></td>
                                    <td><?= htmlspecialchars($p['product_name']) ?></td>
                                    <td><?= htmlspecialchars($p['barcode']) ?></td>
                                    <td><?= htmlspecialchars($p['stock_code']) ?></td>
                                    <td><?= htmlspecialchars($p['category_name']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="section">
                <div class="section-h">TOPLU KATEGORİ EŞLEME</div>
                <div class="section-b">
                    <input type="hidden" id="bulkProductIds" value="<?= htmlspecialchars(implode(',', $idList)) ?>">
                    <input type="hidden" id="bulkPrimaryProductId" value="<?= (int)$idList[0] ?>">

                    <div class="form2">
                        <div class="flabel">Hepsiburada Kategorisi</div>
                        <div class="hb-cell">
                            <div class="hb-combo" id="bulkCategoryCombo">
                                <input type="text" class="finput hb-category-input" id="bulkCategoryInput" placeholder="Kategori arayın">
                                <input type="hidden" id="bulkCategoryId">
                            </div>
                        </div>
                    </div>

                    <div class="xmlops-actions" style="margin-top:12px;">
                        <button type="button" class="btn primary" onclick="saveBulkCategory()">Kategoriyi Kaydet</button>
                    </div>

                    <div id="bulkCategoryResult" class="xmlops-result is-info">Hazır.</div>
                </div>
            </div>

            <div class="section bulk-hidden" id="bulkAttributeSection">
                <div class="section-h">TOPLU ÖZELLİK EŞLEME</div>
                <div class="section-b">
                    <div id="bulkAttributeArea"></div>

                    <div class="xmlops-actions" style="margin-top:12px;">
                        <button type="button" class="btn primary" onclick="saveBulkAttributes()">Özellikleri Kaydet</button>
                    </div>

                    <div id="bulkAttributeResult" class="xmlops-result is-info">Hazır.</div>
                </div>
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

document.addEventListener('input', function (e) {
    if (e.target.id !== 'bulkCategoryInput') return;

    clearTimeout(hbSearchTimer);

    hbSearchTimer = setTimeout(async () => {
        const combo = document.getElementById('bulkCategoryCombo');
        const input = document.getElementById('bulkCategoryInput');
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
                    document.getElementById('bulkCategoryInput').value = this.dataset.name;
                    document.getElementById('bulkCategoryId').value = this.dataset.id;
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

document.addEventListener('click', function (e) {
    if (activeHbCombo && activeHbCombo.contains(e.target)) return;
    if (hbGlobalDropdown.contains(e.target)) return;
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

async function saveBulkCategory() {
    const ids = document.getElementById('bulkProductIds').value;
    const categoryId = document.getElementById('bulkCategoryId').value;
    const resultBox = document.getElementById('bulkCategoryResult');

    if (!categoryId) {
        alert('Kategori seçiniz.');
        return;
    }

    try {
        resultBox.textContent = 'Kaydediliyor...';
        resultBox.className = 'xmlops-result is-info';

        const fd = new FormData();
        fd.append('product_ids', ids);
        fd.append('market_category_id', categoryId);

        const res = await fetch(HB_BASE + 'save_bulk_category_match.php', {
            method: 'POST',
            body: fd
        });

        const json = await res.json();
        if (!json.ok) {
            throw new Error(json.message || 'Toplu kategori kaydı başarısız');
        }

        resultBox.textContent = json.message;
        resultBox.className = 'xmlops-result is-ok';

        loadBulkAttributes(categoryId);
    } catch (e) {
        resultBox.textContent = e.message || 'Hata oluştu';
        resultBox.className = 'xmlops-result is-bad';
    }
}

async function loadBulkAttributes(categoryId) {
    const area = document.getElementById('bulkAttributeArea');
    const section = document.getElementById('bulkAttributeSection');
    const productId = document.getElementById('bulkPrimaryProductId').value;

    try {
        area.innerHTML = 'Yükleniyor...';

        const res = await fetch(
            HB_BASE + 'get_bulk_category_attributes.php?category_id=' +
            encodeURIComponent(categoryId) +
            '&product_id=' + encodeURIComponent(productId)
        );
        const json = await res.json();

        if (!json.ok) {
            throw new Error(json.message || 'Özellikler alınamadı');
        }

        let html = '<table class="table"><thead><tr><th>Özellik</th><th>Zorunlu</th><th>Tür</th><th>Değer</th><th>Serbest Değer</th></tr></thead><tbody>';

        json.items.forEach(item => {
            const selectedHbValue = item.hb_value_name || '';
            const selectedCustomValue = item.custom_value || '';

            let valueField = `
                <input type="hidden" class="bulk-attr-id" value="${escapeHtml(item.hb_attribute_id || '')}">
                <input type="text" class="finput bulk-attr-value" value="${escapeHtml(selectedHbValue)}" placeholder="Hepsiburada değeri">
            `;

            if ((item.attribute_type || '').toLowerCase() === 'enum') {
                valueField = `
                    <input type="hidden" class="bulk-attr-id" value="${escapeHtml(item.hb_attribute_id || '')}">
                    <select class="select bulk-attr-value"
                            data-attr-id="${escapeHtml(item.hb_attribute_id || '')}"
                            data-category-id="${escapeHtml(String(categoryId))}"
                            data-selected="${escapeHtml(selectedHbValue)}">
                        <option value="">Yükleniyor...</option>
                    </select>
                `;
            }

            html += `
                <tr>
                    <td>${escapeHtml(item.attribute_name || '')}</td>
                    <td>${item.is_required == 1
                        ? '<span class="badge-pill bad"><span class="dot"></span> Zorunlu</span>'
                        : '<span class="badge-pill ok"><span class="dot"></span> Opsiyonel</span>'}</td>
                    <td>${escapeHtml(item.attribute_type || '')}</td>
                    <td>${valueField}</td>
                    <td>
                        <input type="text" class="finput bulk-attr-custom"
                               value="${escapeHtml(selectedCustomValue)}"
                               placeholder="Gerekirse serbest değer">
                    </td>
                </tr>
            `;
        });

        html += '</tbody></table>';
        area.innerHTML = html;
        section.classList.remove('bulk-hidden');

        await loadBulkEnumOptions();
    } catch (e) {
        area.innerHTML = '<div class="alert">' + escapeHtml(e.message || 'Hata oluştu') + '</div>';
        section.classList.remove('bulk-hidden');
    }
}


async function loadBulkEnumOptions() {
    const selects = Array.from(document.querySelectorAll('.bulk-attr-value[data-attr-id]'));

    for (const select of selects) {
        const attrId = select.dataset.attrId;
        const categoryId = select.dataset.categoryId;
        const selected = select.dataset.selected || '';

        try {
            const res = await fetch(
                HB_BASE + 'hepsiburada_attribute_values.php?category_id=' +
                encodeURIComponent(categoryId) +
                '&attribute_id=' + encodeURIComponent(attrId)
            );

            const json = await res.json();

            select.innerHTML = '<option value="">Seçiniz</option>';

            if (json.ok && Array.isArray(json.data)) {
                json.data.forEach(val => {
                    const option = document.createElement('option');
                    option.value = val.value || '';
                    option.textContent = val.value || '';

                    if ((val.value || '') === selected) {
                        option.selected = true;
                    }

                    select.appendChild(option);
                });
            }
        } catch (e) {
            select.innerHTML = '<option value="">Seçiniz</option>';
        }
    }
}


async function saveBulkAttributes() {
    const ids = document.getElementById('bulkProductIds').value;
    const resultBox = document.getElementById('bulkAttributeResult');

    const rows = Array.from(document.querySelectorAll('#bulkAttributeArea tbody tr')).map(tr => ({
        hb_attribute_id: tr.querySelector('.bulk-attr-id')?.value || '',
        hb_value_name: tr.querySelector('.bulk-attr-value')?.value || '',
        custom_value: tr.querySelector('.bulk-attr-custom')?.value || ''
    }));

    try {
        resultBox.textContent = 'Kaydediliyor...';
        resultBox.className = 'xmlops-result is-info';

        const fd = new FormData();
        fd.append('product_ids', ids);
        fd.append('attributes_json', JSON.stringify(rows));

        const res = await fetch(HB_BASE + 'save_bulk_attribute_match.php', {
            method: 'POST',
            body: fd
        });

        const json = await res.json();
        if (!json.ok) {
            throw new Error(json.message || 'Toplu özellik kaydı başarısız');
        }

        resultBox.textContent = json.message;
        resultBox.className = 'xmlops-result is-ok';
    } catch (e) {
        resultBox.textContent = e.message || 'Hata oluştu';
        resultBox.className = 'xmlops-result is-bad';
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
