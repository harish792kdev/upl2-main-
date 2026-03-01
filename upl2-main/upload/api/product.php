<?php
require __DIR__ . '/includes/common.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? '');
$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    json_error('Missing or invalid product id', 422);
}

if ($method === 'GET') {
    $stmt = db()->prepare(
        'SELECT id, name, crop_type, short_description, detailed_description,
                germination_rate, suitable_season, region_suitability,
                packaging_size, image_url, created_at, updated_at
         FROM products
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $product = $stmt->fetch();
    if (!$product) {
        json_error('Product not found', 404);
    }
    json_response($product);
}

if ($method === 'PUT') {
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
        'UPDATE products
         SET name = :name,
             crop_type = :crop_type,
             short_description = :short_description,
             detailed_description = :detailed_description,
             germination_rate = :germination_rate,
             suitable_season = :suitable_season,
             region_suitability = :region_suitability,
             packaging_size = :packaging_size,
             image_url = :image_url,
             updated_at = UTC_TIMESTAMP()
         WHERE id = :id'
    );
    $stmt->execute([
        ':id' => $id,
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
    json_response(['detail' => 'Product updated']);
}

if ($method === 'DELETE') {
    require_auth();
    $stmt = db()->prepare('DELETE FROM products WHERE id = :id');
    $stmt->execute([':id' => $id]);
    json_response(['detail' => 'Product deleted']);
}

json_error('Method not allowed', 405);
