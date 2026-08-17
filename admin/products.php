<?php
/**
 * DeepSell - Admin Products List & Management
 */

require_once __DIR__ . '/auth_check.php';
checkAdminAuth();

$db = getDBConnection();
$settings = getStoreSettings();
$currencySymbol = $settings['currency_symbol'] ?? 'Rs. ';

// Handle Status Toggle Action
if (isset($_GET['action']) && $_GET['action'] === 'toggle_status' && isset($_GET['id'])) {
    $prodId = (int)$_GET['id'];
    $csrf = $_GET['csrf'] ?? '';
    if (validateCsrfToken($csrf)) {
        $stmt = $db->prepare("UPDATE products SET status = IF(status = 'active', 'inactive', 'active') WHERE id = :id");
        $stmt->execute([':id' => $prodId]);
        setFlash('success', 'Product status toggled successfully.');
    } else {
        setFlash('error', 'Invalid security token.');
    }
    header('Location: products.php');
    exit;
}

// Handle Delete Product Action
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $prodId = (int)$_GET['id'];
    $csrf = $_GET['csrf'] ?? '';
    if (validateCsrfToken($csrf)) {
        try {
            // Fetch product image to remove if custom
            $imgStmt = $db->prepare("SELECT image FROM products WHERE id = :id");
            $imgStmt->execute([':id' => $prodId]);
            $image = $imgStmt->fetchColumn();

            $delStmt = $db->prepare("DELETE FROM products WHERE id = :id");
            $delStmt->execute([':id' => $prodId]);

            // Clean up custom uploaded file if exists and not default
            if ($image && !str_ends_with($image, '.svg') && file_exists(__DIR__ . '/../uploads/products/' . $image)) {
                @unlink(__DIR__ . '/../uploads/products/' . $image);
            }

            setFlash('success', 'Product deleted successfully.');
        } catch (Exception $e) {
            setFlash('error', 'Cannot delete product: ' . $e->getMessage());
        }
    } else {
        setFlash('error', 'Invalid security token.');
    }
    header('Location: products.php');
    exit;
}

// Filters & Search
$search = trim($_GET['search'] ?? '');
$categoryId = isset($_GET['category_id']) && is_numeric($_GET['category_id']) ? (int)$_GET['category_id'] : null;

$whereClauses = ["1=1"];
$params = [];

if ($search !== '') {
    $whereClauses[] = "(p.name LIKE :search OR p.description LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}
if ($categoryId !== null && $categoryId > 0) {
    $whereClauses[] = "p.category_id = :category_id";
    $params[':category_id'] = $categoryId;
}

$whereSQL = implode(' AND ', $whereClauses);

// Fetch categories for filter dropdown
$categories = $db->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();

// Fetch products
$sql = "SELECT p.*, c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE {$whereSQL}
        ORDER BY p.id DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$csrfToken = getCsrfToken();
renderAdminLayoutStart('products', 'Product Catalog');
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
  <div>
    <h2 style="font-size: 1.3rem; font-weight: 800; color: var(--text-white);">Products Inventory (<?= count($products) ?>)</h2>
    <p style="font-size: 0.85rem; color: var(--text-muted);">Manage product listings, inventory stock levels, prices, and status.</p>
  </div>
  <a href="add-product.php" class="btn btn-primary">
    <span>+ Add New Product</span>
  </a>
</div>

<!-- Search & Filter Controls -->
<div class="admin-table-card" style="padding: 1.25rem; margin-bottom: 1.5rem;">
  <form method="GET" action="products.php" style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
    <div style="flex: 1; min-width: 240px;">
      <input type="text" name="search" class="form-input" placeholder="Search by name or keyword..." value="<?= e($search) ?>">
    </div>
    
    <div style="min-width: 200px;">
      <select name="category_id" class="form-select">
        <option value="">All Categories</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int)$cat['id'] ?>" <?= $categoryId === (int)$cat['id'] ? 'selected' : '' ?>>
            <?= e($cat['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
    <?php if ($search !== '' || $categoryId !== null): ?>
      <a href="products.php" class="btn btn-outline btn-sm" style="color: var(--text-dim); border-color: var(--border-medium);">Reset</a>
    <?php endif; ?>
  </form>
</div>

<!-- Products Table -->
<div class="admin-table-card">
  <?php if (empty($products)): ?>
    <div style="padding: 4rem 1.5rem; text-align: center; color: var(--text-muted);">
      No products match your search query. <br>
      <a href="add-product.php" class="btn btn-primary btn-sm" style="margin-top: 1rem;">Add First Product</a>
    </div>
  <?php else: ?>
    <table class="admin-table">
      <thead>
        <tr>
          <th style="width: 70px;">Image</th>
          <th>Product Name</th>
          <th>Category</th>
          <th>Price</th>
          <th>Discount</th>
          <th>Stock</th>
          <th>Status</th>
          <th style="text-align: right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($products as $prod): 
          $img = !empty($prod['image']) ? "../uploads/products/{$prod['image']}" : '../uploads/products/default-product.svg';
        ?>
          <tr>
            <td>
              <img src="<?= e($img) ?>" alt="" style="width: 48px; height: 48px; object-fit: contain; background: var(--bg-surface); border-radius: var(--radius-sm); padding: 4px; border: 1px solid var(--border-subtle);" onerror="this.src='../uploads/products/default-product.svg'">
            </td>
            <td>
              <div style="font-weight: 700; color: var(--text-white);"><?= e($prod['name']) ?></div>
              <div style="font-size: 0.75rem; color: var(--text-dim);">Slug: <?= e($prod['slug']) ?></div>
            </td>
            <td>
              <span style="font-size: 0.85rem; color: var(--primary-light);"><?= e($prod['category_name'] ?? 'Uncategorized') ?></span>
            </td>
            <td>
              <strong><?= e($currencySymbol) ?><?= number_format($prod['price'], 0) ?></strong>
            </td>
            <td>
              <?php if (!empty($prod['discount_price']) && $prod['discount_price'] > 0): ?>
                <span style="color: var(--success); font-weight: 700;"><?= e($currencySymbol) ?><?= number_format($prod['discount_price'], 0) ?></span>
              <?php else: ?>
                <span style="color: var(--text-dim);">-</span>
              <?php endif; ?>
            </td>
            <td>
              <span style="font-weight: 700; color: <?= $prod['stock_quantity'] > 0 ? 'var(--text-main)' : 'var(--danger)' ?>;">
                <?= (int)$prod['stock_quantity'] ?>
              </span>
            </td>
            <td>
              <a href="products.php?action=toggle_status&id=<?= (int)$prod['id'] ?>&csrf=<?= e($csrfToken) ?>" 
                 title="Click to toggle status"
                 class="status-pill status-<?= $prod['status'] === 'active' ? 'completed' : 'cancelled' ?>" 
                 style="text-decoration: none; cursor: pointer;">
                <?= ucfirst(e($prod['status'])) ?>
              </a>
            </td>
            <td style="text-align: right;">
              <div style="display: inline-flex; gap: 0.4rem;">
                <a href="../product.html?id=<?= (int)$prod['id'] ?>" target="_blank" class="btn btn-secondary btn-sm" title="View on site" style="padding: 0.35rem 0.6rem;">
                  👁️
                </a>
                <a href="edit-product.php?id=<?= (int)$prod['id'] ?>" class="btn btn-secondary btn-sm" title="Edit Product" style="padding: 0.35rem 0.6rem;">
                  ✏️
                </a>
                <a href="products.php?action=delete&id=<?= (int)$prod['id'] ?>&csrf=<?= e($csrfToken) ?>" 
                   onclick="return confirm('Are you sure you want to permanently delete this product?');"
                   class="btn btn-secondary btn-sm" 
                   title="Delete Product" 
                   style="padding: 0.35rem 0.6rem; color: var(--danger);">
                  🗑️
                </a>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?php renderAdminLayoutEnd(); ?>
