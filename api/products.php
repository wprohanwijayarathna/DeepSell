<?php
/**
 * DeepSell - Products Listing API Endpoint
 * GET /api/products.php
 */

require_once __DIR__ . '/db.php';

try {
    $db = getDBConnection();

    // Query parameters
    $categoryId = isset($_GET['category_id']) && is_numeric($_GET['category_id']) ? (int)$_GET['category_id'] : null;
    $categorySlug = isset($_GET['category']) ? trim($_GET['category']) : null;
    $search = isset($_GET['search']) ? trim($_GET['search']) : null;
    $inStock = isset($_GET['in_stock']) && ($_GET['in_stock'] === '1' || $_GET['in_stock'] === 'true');
    $featured = isset($_GET['featured']) && ($_GET['featured'] === '1' || $_GET['featured'] === 'true');
    $latest = isset($_GET['latest']) && ($_GET['latest'] === '1' || $_GET['latest'] === 'true');
    $sort = isset($_GET['sort']) ? trim($_GET['sort']) : 'newest';
    
    $page = isset($_GET['page']) && is_numeric($_GET['page']) && (int)$_GET['page'] > 0 ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) && is_numeric($_GET['limit']) && (int)$_GET['limit'] > 0 ? min((int)$_GET['limit'], 50) : 12;
    $offset = ($page - 1) * $limit;

    // Base WHERE conditions
    $whereClauses = ["p.status = 'active'"];
    $params = [];

    // Filter by Category ID
    if ($categoryId !== null) {
        $whereClauses[] = "p.category_id = :category_id";
        $params[':category_id'] = $categoryId;
    }

    // Filter by Category Slug
    if ($categorySlug !== null && $categorySlug !== '' && $categorySlug !== 'all') {
        $whereClauses[] = "c.slug = :category_slug";
        $params[':category_slug'] = $categorySlug;
    }

    // Search query
    if ($search !== null && $search !== '') {
        $whereClauses[] = "(p.name LIKE :search_name OR p.description LIKE :search_desc)";
        $params[':search_name'] = '%' . $search . '%';
        $params[':search_desc'] = '%' . $search . '%';
    }

    // In-stock only
    if ($inStock) {
        $whereClauses[] = "p.stock_quantity > 0";
    }

    // Featured products (items with discount or high inventory)
    if ($featured) {
        $whereClauses[] = "(p.discount_price IS NOT NULL AND p.discount_price > 0 AND p.discount_price < p.price)";
    }

    $whereSQL = implode(' AND ', $whereClauses);

    // Sorting definition
    $orderBy = "p.created_at DESC";
    switch ($sort) {
        case 'price_asc':
            $orderBy = "COALESCE(NULLIF(p.discount_price, 0), p.price) ASC";
            break;
        case 'price_desc':
            $orderBy = "COALESCE(NULLIF(p.discount_price, 0), p.price) DESC";
            break;
        case 'name_asc':
            $orderBy = "p.name ASC";
            break;
        case 'name_desc':
            $orderBy = "p.name DESC";
            break;
        case 'oldest':
            $orderBy = "p.created_at ASC";
            break;
        case 'newest':
        default:
            $orderBy = "p.id DESC";
            break;
    }

    // Count Total Records for Pagination
    $countSql = "SELECT COUNT(*) as total_count
                 FROM products p
                 LEFT JOIN categories c ON c.id = p.category_id
                 WHERE {$whereSQL}";

    $countStmt = $db->prepare($countSql);
    foreach ($params as $key => $val) {
        $countStmt->bindValue($key, $val);
    }
    $countStmt->execute();
    $total = (int)$countStmt->fetchColumn();
    $totalPages = $total > 0 ? (int)ceil($total / $limit) : 1;

    // Fetch Products
    $sql = "SELECT p.id, p.category_id, c.name AS category_name, c.slug AS category_slug,
                   p.name, p.slug, p.description, p.price, p.discount_price,
                   p.stock_quantity, p.image, p.status, p.created_at,
                   COALESCE(NULLIF(p.discount_price, 0), p.price) AS current_price
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            WHERE {$whereSQL}
            ORDER BY {$orderBy}
            LIMIT :offset, :limit";

    $stmt = $db->prepare($sql);
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val);
    }
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    $products = $stmt->fetchAll();

    // Format fields
    foreach ($products as &$prod) {
        $prod['id'] = (int)$prod['id'];
        $prod['category_id'] = $prod['category_id'] !== null ? (int)$prod['category_id'] : null;
        $prod['price'] = (float)$prod['price'];
        $prod['discount_price'] = $prod['discount_price'] !== null ? (float)$prod['discount_price'] : null;
        $prod['current_price'] = (float)$prod['current_price'];
        $prod['stock_quantity'] = (int)$prod['stock_quantity'];
        $prod['in_stock'] = $prod['stock_quantity'] > 0;
        
        // Calculate discount percentage if applicable
        if ($prod['discount_price'] && $prod['discount_price'] < $prod['price']) {
            $prod['discount_percent'] = (int)round((($prod['price'] - $prod['discount_price']) / $prod['price']) * 100);
        } else {
            $prod['discount_percent'] = 0;
        }
    }

    jsonResponse([
        'success'    => true,
        'products'   => $products,
        'pagination' => [
            'total'       => $total,
            'page'        => $page,
            'limit'       => $limit,
            'total_pages' => $totalPages
        ]
    ]);
} catch (Exception $e) {
    jsonError('Failed to fetch products: ' . $e->getMessage(), 500);
}
