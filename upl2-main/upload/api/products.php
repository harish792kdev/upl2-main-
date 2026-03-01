<?php
require __DIR__ . '/includes/common.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? '');

if ($method === 'GET') {
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $pageSize = max(1, min(100, (int) ($_GET['page_size'] ?? 12)));
    $offset = ($page - 1) * $pageSize;

    $where = [];
    $params = [];

    $search = trim((string) ($_GET['search'] ?? ''));
    $cropType = trim((string) ($_GET['crop_type'] ?? $_GET['cropType'] ?? ''));
    $season = trim((string) ($_GET['season'] ?? $_GET['suitable_season'] ?? $_GET['suitableSeason'] ?? ''));
    $region = trim((string) ($_GET['region'] ?? $_GET['region_suitability'] ?? $_GET['regionSuitability'] ?? ''));

    if ($search !== '') {
        $where[] = '(name LIKE :search OR short_description LIKE :search OR detailed_description LIKE :search)';
        $params[':search'] = '%' . $search . '%';
    }
    if ($cropType !== '') {
        $where[] = 'crop_type = :crop_type';
        $params[':crop_type'] = $cropType;
    }
    if ($season !== '') {
        $where[] = 'suitable_season = :season';
        $params[':season'] = $season;
    }
    if ($region !== '') {
        $where[] = 'region_suitability = :region';
        $params[':region'] = $region;
    }

    $whereSql = count($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

    $countSql = 'SELECT COUNT(*) AS c FROM products ' . $whereSql;
    $countStmt = db()->prepare($countSql);
    $countStmt->execute($params);
    $total = (int) ($countStmt->fetch()['c'] ?? 0);

    $listSql = 'SELECT id, name, crop_type, short_description, detailed_description,
                       germination_rate, suitable_season, region_suitability,
                       packaging_size, image_url, created_at, updated_at
                FROM products ' . $whereSql . '
                ORDER BY created_at DESC
                LIMIT :limit OFFSET :offset';
    $listStmt = db()->prepare($listSql);
    foreach ($params as $k => $v) {
        $listStmt->bindValue($k, $v, PDO::PARAM_STR);
    }
    $listStmt->bindValue(':limit', $pageSize, PDO::PARAM_INT);
    $listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $listStmt->execute();

    $totalPages = max(1, (int) ceil($total / $pageSize));
    json_response([
        'products' => $listStmt->fetchAll(),
        'page' => $page,
        'total' => $total,
        'total_pages' => $totalPages,
    ]);
}

if ($method === 'POST') {
    require_auth();
    $body = read_json_body();

    $name = trim((string) ($body['name'] ?? $body['product_name'] ?? ''));
    $shortDescription = trim((string) ($body['short_description'] ?? $body['shortDescription'] ?? ''));
    $detailedDescription = trim((string) ($body['detailed_description'] ?? $body['detailedDescription'] ?? $body['description'] ?? ''));
    if ($name === '' || $shortDescription === '' || $detailedDescription === '') {
        json_error('name, short_description and detailed_description are required', 422);
    }

    // Accept both snake_case and camelCase payloads from different frontend builds.
    $cropType = trim((string) ($body['crop_type'] ?? $body['cropType'] ?? $body['category'] ?? '')) ?: 'General';
    $germinationRate = trim((string) ($body['germination_rate'] ?? $body['germinationRate'] ?? '')) ?: 'N/A';
    $suitableSeason = trim((string) ($body['suitable_season'] ?? $body['suitableSeason'] ?? '')) ?: 'N/A';
    $regionSuitability = trim((string) ($body['region_suitability'] ?? $body['regionSuitability'] ?? '')) ?: 'N/A';
    $packagingSize = trim((string) ($body['packaging_size'] ?? $body['packagingSize'] ?? '')) ?: 'N/A';
    $imageUrl = trim((string) ($body['image_url'] ?? $body['imageUrl'] ?? $body['image'] ?? '')) ?: null;

    $stmt = db()->prepare(
        'INSERT INTO products (
            name, crop_type, short_description, detailed_description,
            germination_rate, suitable_season, region_suitability,
            packaging_size, image_url, created_at, updated_at
         ) VALUES (
            :name, :crop_type, :short_description, :detailed_description,
            :germination_rate, :suitable_season, :region_suitability,
            :packaging_size, :image_url, UTC_TIMESTAMP(), UTC_TIMESTAMP()
         )'
    );
    $stmt->execute([
        ':name' => $name,
        ':crop_type' => $cropType,
        ':short_description' => $shortDescription,
        ':detailed_description' => $detailedDescription,
        ':germination_rate' => $germinationRate,
        ':suitable_season' => $suitableSeason,
        ':region_suitability' => $regionSuitability,
        ':packaging_size' => $packagingSize,
        ':image_url' => $imageUrl,
    ]);

    json_response(['id' => (int) db()->lastInsertId(), 'detail' => 'Product created'], 201);
}

json_error('Method not allowed', 405);
