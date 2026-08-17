<?php
/**
 * DeepSell - Categories API Endpoint
 * GET /api/categories.php
 */

require_once __DIR__ . '/db.php';

try {
    $db = getDBConnection();

    // Query active categories with active product count
    $sql = "SELECT c.id, c.name, c.slug, c.description, c.image, c.status,
                   COUNT(p.id) AS product_count
            FROM categories c
            LEFT JOIN products p ON p.category_id = c.id AND p.status = 'active'
            WHERE c.status = 'active'
            GROUP BY c.id, c.name, c.slug, c.description, c.image, c.status
            ORDER BY c.name ASC";

    $stmt = $db->query($sql);
    $categories = $stmt->fetchAll();

    // Cast numeric fields properly
    foreach ($categories as &$cat) {
        $cat['id'] = (int)$cat['id'];
        $cat['product_count'] = (int)$cat['product_count'];
    }

    jsonResponse([
        'success'    => true,
        'categories' => $categories
    ]);
} catch (Exception $e) {
    jsonError('Failed to fetch categories: ' . $e->getMessage(), 500);
}
