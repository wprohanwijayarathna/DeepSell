<?php
/**
 * DeepSell - Single Product API Endpoint
 * GET /api/product.php?id=1 OR GET /api/product.php?slug=product-slug
 */

require_once __DIR__ . '/db.php';

try {
    $db = getDBConnection();

    $id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : null;
    $slug = isset($_GET['slug']) ? trim($_GET['slug']) : null;

    if ($id === null && empty($slug)) {
        jsonError('Product ID or slug is required', 400);
    }

    if ($id !== null) {
        $stmt = $db->prepare("SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                                     COALESCE(NULLIF(p.discount_price, 0), p.price) AS current_price
                              FROM products p
                              LEFT JOIN categories c ON c.id = p.category_id
                              WHERE p.id = :id AND p.status = 'active'
                              LIMIT 1");
        $stmt->execute([':id' => $id]);
    } else {
        $stmt = $db->prepare("SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                                     COALESCE(NULLIF(p.discount_price, 0), p.price) AS current_price
                              FROM products p
                              LEFT JOIN categories c ON c.id = p.category_id
                              WHERE p.slug = :slug AND p.status = 'active'
                              LIMIT 1");
        $stmt->execute([':slug' => $slug]);
    }

    $product = $stmt->fetch();

    if (!$product) {
        jsonError('Product not found or currently unavailable', 404);
    }

    // Cast and format product
    $product['id'] = (int)$product['id'];
    $product['category_id'] = $product['category_id'] !== null ? (int)$product['category_id'] : null;
    $product['price'] = (float)$product['price'];
    $product['discount_price'] = $product['discount_price'] !== null ? (float)$product['discount_price'] : null;
    $product['current_price'] = (float)$product['current_price'];
    $product['stock_quantity'] = (int)$product['stock_quantity'];
    $product['in_stock'] = $product['stock_quantity'] > 0;
    
    if ($product['discount_price'] && $product['discount_price'] < $product['price']) {
        $product['discount_percent'] = (int)round((($product['price'] - $product['discount_price']) / $product['price']) * 100);
    } else {
        $product['discount_percent'] = 0;
    }

    // Fetch related products (same category, up to 4 items)
    $relatedProducts = [];
    if ($product['category_id']) {
        $relStmt = $db->prepare("SELECT p.id, p.category_id, c.name AS category_name, c.slug AS category_slug,
                                        p.name, p.slug, p.description, p.price, p.discount_price,
                                        p.stock_quantity, p.image, p.status,
                                        COALESCE(NULLIF(p.discount_price, 0), p.price) AS current_price
                                 FROM products p
                                 LEFT JOIN categories c ON c.id = p.category_id
                                 WHERE p.category_id = :cat_id AND p.id != :prod_id AND p.status = 'active'
                                 ORDER BY RAND()
                                 LIMIT 4");
        $relStmt->execute([
            ':cat_id'  => $product['category_id'],
            ':prod_id' => $product['id']
        ]);
        $relatedProducts = $relStmt->fetchAll();

        foreach ($relatedProducts as &$rel) {
            $rel['id'] = (int)$rel['id'];
            $rel['price'] = (float)$rel['price'];
            $rel['discount_price'] = $rel['discount_price'] !== null ? (float)$rel['discount_price'] : null;
            $rel['current_price'] = (float)$rel['current_price'];
            $rel['stock_quantity'] = (int)$rel['stock_quantity'];
            $rel['in_stock'] = $rel['stock_quantity'] > 0;
            if ($rel['discount_price'] && $rel['discount_price'] < $rel['price']) {
                $rel['discount_percent'] = (int)round((($rel['price'] - $rel['discount_price']) / $rel['price']) * 100);
            } else {
                $rel['discount_percent'] = 0;
            }
        }
    }

    jsonResponse([
        'success'          => true,
        'product'          => $product,
        'related_products' => $relatedProducts
    ]);
} catch (Exception $e) {
    jsonError('Failed to fetch product: ' . $e->getMessage(), 500);
}
