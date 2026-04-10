<?php
require_once __DIR__ . '/../../assets/db.php';

header('Content-Type: application/json; charset=utf-8');

$q = trim($_GET['q'] ?? '');

$sql = "
    SELECT hb_category_id, category_name, full_path
    FROM hb_categories
    WHERE leaf = 1
      AND available = 1
";

$params = [];

if ($q !== '') {
    $sql .= " AND (category_name LIKE :q OR full_path LIKE :q)";
    $params['q'] = '%' . $q . '%';
}

$sql .= " ORDER BY full_path ASC LIMIT 60";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);