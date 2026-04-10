<?php
require_once __DIR__ . '/../../assets/db.php';
$config = require __DIR__ . '/config.php';


$productId = (int)($_GET['product_id'] ?? 0);
if ($productId <= 0) {
    die('Geçersiz ürün.');
}

$returnUrl = $_GET['return'] ?? '/pazaryeri/index.php?market=hepsiburada&page=category';

$productStmt = $pdo->prepare("
    SELECT
        p.id,
        p.product_name,
        p.category_name,
        p.barcode,
        p.stock_code,
        p.brand_name,
        p.image_url,
        m.market_category_id,
        m.market_category_name
    FROM products p
    LEFT JOIN product_market_category_matches m
      ON m.product_id = p.id
     AND m.market_code = 'hepsiburada'
    WHERE p.id = :id
    LIMIT 1
");
$productStmt->execute(['id' => $productId]);
$product = $productStmt->fetch();

if (!$product) {
    die('Ürün bulunamadı.');
}

if (empty($product['market_category_id'])) {
    die('Önce kategori eşlemesi yapılmalı.');
}

$productDescription = !empty($product['category_name'])
    ? ($product['product_name'] . ' - ' . $product['category_name'])
    : ($product['product_name'] ?? '');

/* Attribute listesi */
$attrStmt = $pdo->prepare("
    SELECT
        a.hb_attribute_id,
        a.attribute_name,
        a.attribute_type,
        a.is_required,
        a.allows_custom_value,
        m.hb_value_id,
        m.custom_value
    FROM hb_category_attributes a
    LEFT JOIN product_market_attribute_matches m
      ON m.product_id = :product_id
     AND m.market_code = 'hepsiburada'
     AND m.hb_attribute_id = a.hb_attribute_id
    WHERE a.hb_category_id = :category_id
    ORDER BY a.is_required DESC, a.attribute_name ASC
");
$attrStmt->execute([
    'product_id' => $productId,
    'category_id' => $product['market_category_id']
]);
$allAttributes = $attrStmt->fetchAll();

/* Daha önce cachelenmiş değerler */
$valuesStmt = $pdo->prepare("
    SELECT hb_attribute_id, hb_value_id, value_name
    FROM hb_attribute_values
    WHERE hb_category_id = :category_id
    ORDER BY value_name ASC
");
$valuesStmt->execute(['category_id' => $product['market_category_id']]);
$allValues = $valuesStmt->fetchAll();

$valuesByAttr = [];
foreach ($allValues as $v) {
    $valuesByAttr[$v['hb_attribute_id']][] = $v;
}

/* Ekranda gösterilmeyecek sistem alanları */
$hiddenWords = array_map(
    fn($x) => mb_strtolower(trim($x)),
    $config['hidden_system_fields']
);

$attributes = [];

foreach ($allAttributes as $attr) {
    $nameLower = mb_strtolower(trim((string)$attr['attribute_name']));
    $isHidden = false;

    foreach ($hiddenWords as $hiddenWord) {
        if ($hiddenWord !== '' && str_contains($nameLower, $hiddenWord)) {
            $isHidden = true;
            break;
        }
    }

    if (!$isHidden) {
        $attributes[] = $attr;
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Hepsiburada Özellik Eşleme</title>
<link rel="stylesheet" href="../../assets/style.css">
<style>
.attr-page{padding:20px;max-width:1500px;margin:0 auto;}
.attr-grid{display:grid;grid-template-columns:1.3fr .7fr;gap:14px;}
.attr-table{width:100%;border-collapse:separate;border-spacing:0;}
.attr-table th,.attr-table td{padding:12px 10px;border-bottom:1px solid rgba(15,23,42,.08);vertical-align:top;}
.attr-table th{text-align:left;font-size:13px;color:var(--muted);font-weight:900;}
.attr-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:14px;}
.back-link{margin-bottom:14px;display:inline-flex;}
.auto-box{display:grid;gap:10px;}
.auto-item{border:1px solid rgba(15,23,42,.08);border-radius:12px;padding:10px 12px;background:rgba(255,255,255,.72);}
.auto-item b{display:block;margin-bottom:6px;font-size:13px;}
.auto-item span{font-size:13px;color:#334155;word-break:break-word;}
.empty-attr{padding:18px;text-align:center;color:var(--muted);font-weight:800;}
.attr-type{font-size:12.5px;color:var(--muted);font-weight:800;}
.attr-note{margin-top:4px;font-size:12px;color:#991b1b;font-weight:800;}
</style>
</head>
<body>
<div class="attr-page">
    <a class="btn" href="<?= htmlspecialchars($returnUrl) ?>">Geri Dön
</a>

    <div class="attr-grid">
        <div class="card">
            <div class="card-header">
                <div class="hgroup">
                    <h2>Özellik Eşleme</h2>
                    <p>Seçilen kategoriye göre özellikleri eşleştir.</p>
                </div>
                <div class="pill">Hepsiburada · Özellik Eşleme</div>
            </div>

            <div class="card-body">
                <form id="attributeMatchForm">
                    <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                    <input type="hidden" name="market_code" value="hepsiburada">
                    <input type="hidden" name="market_category_id" value="<?= (int)$product['market_category_id'] ?>">

                    <?php if (!empty($attributes)): ?>
                        <table class="attr-table">
                            <thead>
                                <tr>
                                    <th>Özellik</th>
                                    <th>Tür</th>
                                    <th>Değer</th>
                                    <th>Serbest Değer</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attributes as $attr): ?>
                                    <tr>
                                        <td>
                                            <b><?= htmlspecialchars($attr['attribute_name']) ?></b>
                                            <?php if ((int)$attr['is_required'] === 1): ?>
                                                <div class="attr-note">Zorunlu</div>
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <span class="attr-type"><?= htmlspecialchars($attr['attribute_type']) ?></span>
                                        </td>

                                        <td>
                                            <select
                                                class="select hb-attr-select"
                                                data-category-id="<?= (int)$product['market_category_id'] ?>"
                                                data-attribute-id="<?= htmlspecialchars((string)$attr['hb_attribute_id'], ENT_QUOTES, 'UTF-8') ?>"
                                                data-selected="<?= htmlspecialchars((string)($attr['hb_value_id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                                name="matches[<?= htmlspecialchars((string)$attr['hb_attribute_id'], ENT_QUOTES, 'UTF-8') ?>][value_id]"
                                            >
                                                <option value="">Seçiniz</option>

                                                <?php if (!empty($valuesByAttr[$attr['hb_attribute_id']])): ?>
                                                    <?php foreach ($valuesByAttr[$attr['hb_attribute_id']] as $val): ?>
                                                        <option
                                                            value="<?= htmlspecialchars((string)$val['hb_value_id'], ENT_QUOTES, 'UTF-8') ?>"
                                                            <?= (($attr['hb_value_id'] ?? '') == $val['hb_value_id']) ? 'selected' : '' ?>
                                                        >
                                                            <?= htmlspecialchars((string)$val['value_name'], ENT_QUOTES, 'UTF-8') ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </select>
                                        </td>

                                        <td>
                                            <input
                                                class="finput hb-custom-value"
                                                type="text"
                                                name="matches[<?= htmlspecialchars((string)$attr['hb_attribute_id'], ENT_QUOTES, 'UTF-8') ?>][custom_value]"
                                                value="<?= htmlspecialchars((string)($attr['custom_value'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                                placeholder="Gerekirse serbest değer"
                                            >
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="empty-attr">
                            Ekranda gösterilecek attribute kalmadı. Tüm zorunlu sistem alanları otomatik hazırlanacak.
                        </div>
                    <?php endif; ?>

                    <div class="attr-actions">
                        <button type="button" class="btn" onclick="syncAttributes()">Özellikleri Güncelle</button>
                        <button type="button" class="btn primary" onclick="saveAttributeMatches()">Kaydet</button>
                    </div>
                </form>

                <div class="xmlops-result" id="attrResult">Hazır.</div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div class="hgroup">
                    <h2>Otomatik Alanlar</h2>
                    <p>Gösterilmeyen sistem alanları burada hazırlanır.</p>
                </div>
            </div>
            <div class="card-body">
                <div class="auto-box">
                    <div class="auto-item"><b>Barkod</b><span><?= htmlspecialchars($product['barcode'] ?? '-') ?></span></div>
                    <div class="auto-item"><b>Görsel</b><span><?= htmlspecialchars($product['image_url'] ?? '-') ?></span></div>
                    <div class="auto-item"><b>Paket Görseli</b><span><?= htmlspecialchars($product['image_url'] ?? '-') ?></span></div>
                    <div class="auto-item"><b>Marka</b><span><?= htmlspecialchars($product['brand_name'] ?? '-') ?></span></div>
                    <div class="auto-item"><b>Satıcı Stok Kodu</b><span><?= htmlspecialchars($product['stock_code'] ?? '-') ?></span></div>
                    <div class="auto-item"><b>Ürün Adı</b><span><?= htmlspecialchars($product['product_name'] ?? '-') ?></span></div>
                    <div class="auto-item"><b>Ürün Açıklama</b><span><?= htmlspecialchars($productDescription !== '' ? $productDescription : ($product['product_name'] ?? '-')) ?></span></div>
                    <div class="auto-item"><b>Desi</b><span><?= htmlspecialchars($config['fixed_payload_defaults']['desi']) ?></span></div>
                    <div class="auto-item"><b>Garanti Süresi</b><span><?= htmlspecialchars($config['fixed_payload_defaults']['garanti_suresi']) ?></span></div>
                    <div class="auto-item"><b>KDV</b><span><?= htmlspecialchars($config['fixed_payload_defaults']['kdv']) ?></span></div>
                </div>

                <div class="section" style="margin-top:14px;">
                    <div class="section-h">Seçili Kategori</div>
                    <div class="section-b"><?= htmlspecialchars($product['market_category_name'] ?? '-') ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function setAttrResult(text, type='info'){
    const box = document.getElementById('attrResult');
    box.textContent = text;
    box.className = 'xmlops-result';
    if(type === 'ok') box.classList.add('is-ok');
    if(type === 'bad') box.classList.add('is-bad');
    if(type === 'info') box.classList.add('is-info');
}

async function syncAttributes() {
    setAttrResult('Özellikler güncelleniyor...', 'info');
    try {
        const categoryId = <?= (int)$product['market_category_id'] ?>;
        const res = await fetch('hepsiburada_sync_attributes.php?category_id=' + categoryId);
        const json = await res.json();

        if (!json.ok) {
            throw new Error(json.message || 'Hata');
        }

        setAttrResult(json.message + ' Sayfa yenileniyor...', 'ok');
        setTimeout(() => location.reload(), 800);
    } catch (e) {
        setAttrResult(e.message || 'Hata oluştu.', 'bad');
    }
}

async function saveAttributeMatches() {
    setAttrResult('Özellik eşleşmeleri kaydediliyor...', 'info');

    try {
        const form = document.getElementById('attributeMatchForm');
        const fd = new FormData(form);

        const res = await fetch('hepsiburada_save_attribute_matches.php', {
            method: 'POST',
            body: fd
        });

        const json = await res.json();

        if (!json.ok) {
            throw new Error(json.message || 'Hata');
        }

        setAttrResult(json.message, 'ok');
    } catch (e) {
        setAttrResult(e.message || 'Hata oluştu.', 'bad');
    }
}

document.querySelectorAll('.hb-attr-select').forEach(select => {
    select.addEventListener('click', function () {
        loadAttributeValues(this);
    });

    select.addEventListener('focus', function () {
        loadAttributeValues(this);
    });
});

async function loadAttributeValues(select) {
    if (!select || !select.classList.contains('hb-attr-select')) {
        return;
    }

    const categoryId = (select.getAttribute('data-category-id') || '').trim();
    const attributeId = (select.getAttribute('data-attribute-id') || '').trim();
    const selectedValue = select.value || (select.getAttribute('data-selected') || '').trim();

    if (categoryId === '' || attributeId === '') {
        console.warn('Eksik kategori veya attribute', {
            categoryId,
            attributeId,
            select
        });
        return;
    }

    if (select.dataset.loading === '1') {
        return;
    }

    if (select.dataset.loaded === '1' && select.options.length > 1) {
        return;
    }

    select.dataset.loading = '1';
    select.disabled = true;

    try {
        const url =
            'hepsiburada_attribute_values.php?category_id=' +
            encodeURIComponent(categoryId) +
            '&attribute_id=' +
            encodeURIComponent(attributeId);

        const res = await fetch(url);
        const json = await res.json();

        console.log('attribute values:', url, json);

        if (!json.ok) {
            throw new Error(json.message || 'Değerler alınamadı');
        }

        select.innerHTML = '<option value="">Seçiniz</option>';

        if (Array.isArray(json.data) && json.data.length > 0) {
            json.data.forEach(row => {
                const opt = document.createElement('option');
                opt.value = row.id;
                opt.textContent = row.value;

                if (selectedValue !== '' && selectedValue == row.id) {
                    opt.selected = true;
                }

                select.appendChild(opt);
            });
        }

        select.dataset.loaded = '1';
        toggleCustomInput(select);
    } catch (err) {
        console.error(err);
    } finally {
        select.disabled = false;
        select.dataset.loading = '0';
    }
}

document.addEventListener('change', function(e){
    if (!e.target.classList.contains('hb-attr-select')) return;
    toggleCustomInput(e.target);
});

function toggleCustomInput(select) {
    const tr = select.closest('tr');
    if (!tr) return;

    const customInput = tr.querySelector('.hb-custom-value');
    if (!customInput) return;

    if (select.value !== '') {
        customInput.value = '';
        customInput.disabled = true;
        customInput.style.opacity = '0.55';
    } else {
        customInput.disabled = false;
        customInput.style.opacity = '1';
    }
}

document.querySelectorAll('.hb-attr-select').forEach(select => {
    toggleCustomInput(select);
});
</script>
</body>
</html>