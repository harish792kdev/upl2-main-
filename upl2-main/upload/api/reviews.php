<?php
require __DIR__ . '/includes/common.php';

function optional_auth_user(): ?array
{
    $token = get_bearer_token();
    if ($token === null || $token === '') {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT u.id, u.name, u.email, u.role, u.created_at
         FROM auth_tokens t
         INNER JOIN users u ON u.id = t.user_id
         WHERE t.token_hash = :token_hash
           AND t.expires_at > UTC_TIMESTAMP()
         LIMIT 1'
    );
    $stmt->execute([':token_hash' => hash_token($token)]);
    $user = $stmt->fetch();
    return $user ?: null;
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? '');

if ($method === 'GET') {
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $pageSize = max(1, min(100, (int) ($_GET['page_size'] ?? 10)));
    $offset = ($page - 1) * $pageSize;

    $productId = max(0, (int) ($_GET['product_id'] ?? 0));
    $sort = strtolower(trim((string) ($_GET['sort'] ?? 'newest')));
    $includeProducts = (int) ($_GET['include_products'] ?? 0) === 1;

    $orderBy = 'r.created_at DESC';
    if ($sort === 'highest') {
        $orderBy = 'r.rating DESC, r.created_at DESC';
    } elseif ($sort === 'lowest') {
        $orderBy = 'r.rating ASC, r.created_at DESC';
    }

    $where = ['r.status = :status'];
    $params = [':status' => 'approved'];

    if ($productId > 0) {
        $where[] = 'r.product_id = :product_id';
        $params[':product_id'] = $productId;
    }

    $whereSql = 'WHERE ' . implode(' AND ', $where);

    $countStmt = db()->prepare(
        'SELECT COUNT(*) AS c
         FROM reviews r
         ' . $whereSql
    );
    $countStmt->execute($params);
    $total = (int) ($countStmt->fetch()['c'] ?? 0);

    $summaryStmt = db()->prepare(
        'SELECT COALESCE(AVG(r.rating), 0) AS avg_rating, COUNT(*) AS total_reviews
         FROM reviews r
         ' . $whereSql
    );
    $summaryStmt->execute($params);
    $summary = $summaryStmt->fetch() ?: ['avg_rating' => 0, 'total_reviews' => 0];

    $listSql =
        'SELECT
            r.id, r.product_id, r.rating, r.review_text, r.reviewer_name, r.reviewer_email,
            r.photo_url, r.verified_buyer, r.created_at,
            p.name AS product_name
         FROM reviews r
         INNER JOIN products p ON p.id = r.product_id
         ' . $whereSql . '
         ORDER BY ' . $orderBy . '
         LIMIT :limit OFFSET :offset';

    $listStmt = db()->prepare($listSql);
    foreach ($params as $k => $v) {
        if ($k === ':product_id') {
            $listStmt->bindValue($k, (int) $v, PDO::PARAM_INT);
        } else {
            $listStmt->bindValue($k, (string) $v, PDO::PARAM_STR);
        }
    }
    $listStmt->bindValue(':limit', $pageSize, PDO::PARAM_INT);
    $listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $listStmt->execute();

    $response = [
        'reviews' => $listStmt->fetchAll(),
        'page' => $page,
        'page_size' => $pageSize,
        'total' => $total,
        'total_pages' => max(1, (int) ceil($total / $pageSize)),
        'summary' => [
            'avg_rating' => round((float) ($summary['avg_rating'] ?? 0), 2),
            'total_reviews' => (int) ($summary['total_reviews'] ?? 0),
        ],
    ];

    if ($includeProducts) {
        $productStatsStmt = db()->query(
            'SELECT
                p.id AS product_id,
                p.name AS product_name,
                ROUND(COALESCE(AVG(CASE WHEN r.status = "approved" THEN r.rating END), 0), 2) AS avg_rating,
                SUM(CASE WHEN r.status = "approved" THEN 1 ELSE 0 END) AS total_reviews
             FROM products p
             LEFT JOIN reviews r ON r.product_id = p.id
             GROUP BY p.id, p.name
             ORDER BY p.name ASC'
        );
        $response['product_stats'] = $productStatsStmt->fetchAll();
    }

    json_response($response);
}

if ($method === 'POST') {
    $body = read_json_body();
    $authUser = optional_auth_user();

    $productId = (int) ($body['product_id'] ?? 0);
    $rating = (int) ($body['rating'] ?? 0);
    $reviewText = trim((string) ($body['review_text'] ?? $body['reviewText'] ?? ''));
    $reviewerName = trim((string) ($body['reviewer_name'] ?? $body['reviewerName'] ?? ''));
    $reviewerEmail = trim((string) ($body['reviewer_email'] ?? $body['reviewerEmail'] ?? ''));
    $photoUrl = trim((string) ($body['photo_url'] ?? $body['photoUrl'] ?? ''));

    if ($productId <= 0) {
        json_error('product_id is required', 422);
    }
    if ($rating < 1 || $rating > 5) {
        json_error('rating must be between 1 and 5', 422);
    }
    if ($reviewText === '') {
        json_error('review_text is required', 422);
    }
    if ($reviewerEmail !== '' && !filter_var($reviewerEmail, FILTER_VALIDATE_EMAIL)) {
        json_error('reviewer_email is invalid', 422);
    }

    $existsStmt = db()->prepare('SELECT id FROM products WHERE id = :id LIMIT 1');
    $existsStmt->execute([':id' => $productId]);
    if (!$existsStmt->fetch()) {
        json_error('Product not found', 404);
    }

    if ($authUser) {
        if ($reviewerName === '') {
            $reviewerName = (string) ($authUser['name'] ?? '');
        }
        if ($reviewerEmail === '') {
            $reviewerEmail = (string) ($authUser['email'] ?? '');
        }
    }

    if ($reviewerName === '') {
        $reviewerName = 'Anonymous Customer';
    }
    if ($photoUrl === '') {
        $photoUrl = null;
    }

    $verifiedBuyer = $authUser ? 1 : 0;

    $insert = db()->prepare(
        'INSERT INTO reviews (
            product_id, rating, review_text, reviewer_name, reviewer_email,
            photo_url, verified_buyer, status, created_at, updated_at
         ) VALUES (
            :product_id, :rating, :review_text, :reviewer_name, :reviewer_email,
            :photo_url, :verified_buyer, :status, UTC_TIMESTAMP(), UTC_TIMESTAMP()
         )'
    );
    $insert->execute([
        ':product_id' => $productId,
        ':rating' => $rating,
        ':review_text' => $reviewText,
        ':reviewer_name' => $reviewerName,
        ':reviewer_email' => $reviewerEmail === '' ? null : $reviewerEmail,
        ':photo_url' => $photoUrl,
        ':verified_buyer' => $verifiedBuyer,
        ':status' => 'approved',
    ]);

    json_response([
        'id' => (int) db()->lastInsertId(),
        'detail' => 'Review submitted successfully',
    ], 201);
}

json_error('Method not allowed', 405);
