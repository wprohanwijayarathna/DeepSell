<?php
/**
 * DeepSell - Admin Dashboard
 */

require_once __DIR__ . '/auth_check.php';
checkAdminAuth();

$db = getDBConnection();
$settings = getStoreSettings();
$currencySymbol = $settings['currency_symbol'] ?? 'Rs. ';

// 1. Fetch Metrics
$totalProducts = (int)$db->query("SELECT COUNT(*) FROM products")->fetchColumn();
$activeProducts = (int)$db->query("SELECT COUNT(*) FROM products WHERE status = 'active'")->fetchColumn();
$outOfStock = (int)$db->query("SELECT COUNT(*) FROM products WHERE stock_quantity <= 0")->fetchColumn();
$totalOrders = (int)$db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalRevenue = (float)$db->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status != 'Cancelled'")->fetchColumn();

// 2. Fetch 5 Recent Orders
$recentOrdersStmt = $db->query("SELECT id, customer_name, customer_phone, total_amount, status, created_at
                                FROM orders
                                ORDER BY id DESC
                                LIMIT 5");
$recentOrders = $recentOrdersStmt->fetchAll();

// 3. Fetch 5 Recent Products
$recentProductsStmt = $db->query("SELECT p.id, p.name, p.price, p.discount_price, p.stock_quantity, p.image, p.status, c.name AS category_name
                                  FROM products p
                                  LEFT JOIN categories c ON c.id = p.category_id
                                  ORDER BY p.id DESC
                                  LIMIT 5");
$recentProducts = $recentProductsStmt->fetchAll();

renderAdminLayoutStart('dashboard', 'Overview Dashboard');
?>

<!-- Statistics Overview Cards -->
<div class="stats-grid">
  <div class="stat-card">
    <div>
      <div class="stat-value"><?= number_format($totalProducts) ?></div>
      <div class="stat-label">Total Products</div>
    </div>
    <div class="stat-icon-wrap">📦</div>
  </div>

  <div class="stat-card">
    <div>
      <div class="stat-value" style="color: var(--success);"><?= number_format($activeProducts) ?></div>
      <div class="stat-label">Active in Store</div>
    </div>
    <div class="stat-icon-wrap" style="color: var(--success);">✓</div>
  </div>

  <div class="stat-card">
    <div>
      <div class="stat-value" style="color: <?= $outOfStock > 0 ? 'var(--danger)' : 'var(--text-white)' ?>;"><?= number_format($outOfStock) ?></div>
      <div class="stat-label">Out of Stock</div>
    </div>
    <div class="stat-icon-wrap" style="color: var(--danger);">⚠️</div>
  </div>

  <div class="stat-card">
    <div>
      <div class="stat-value" style="color: var(--primary-light);"><?= number_format($totalOrders) ?></div>
      <div class="stat-label">Total Orders</div>
    </div>
    <div class="stat-icon-wrap" style="color: var(--primary-light);">🛒</div>
  </div>

  <div class="stat-card">
    <div>
      <div class="stat-value" style="font-size: 1.5rem; color: #38bdf8;"><?= e($currencySymbol) ?><?= number_format($totalRevenue, 0) ?></div>
      <div class="stat-label">Recorded Sales Revenue</div>
    </div>
    <div class="stat-icon-wrap" style="color: #38bdf8;">💰</div>
  </div>
</div>

<!-- Quick Action Shortcuts -->
<div style="display: flex; gap: 1rem; margin-bottom: 2rem; flex-wrap: wrap;">
  <a href="add-product.php" class="btn btn-primary btn-sm">
    <span>+ Add New Product</span>
  </a>
  <a href="categories.php" class="btn btn-secondary btn-sm">
    <span>Manage Categories</span>
  </a>
  <a href="orders.php" class="btn btn-secondary btn-sm">
    <span>View All Orders</span>
  </a>
  <a href="settings.php" class="btn btn-secondary btn-sm">
    <span>Configure WhatsApp Number</span>
  </a>
</div>

<!-- Two-Column Tables Grid -->
<div style="display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 2rem; align-items: start;">
  
  <!-- Recent Orders Table -->
  <div class="admin-table-card">
    <div class="admin-table-header">
      <h3 style="font-size: 1.1rem; font-weight: 800; color: var(--text-white);">Recent Orders</h3>
      <a href="orders.php" style="font-size: 0.85rem; color: var(--primary-light); font-weight: 700;">View All Orders →</a>
    </div>

    <?php if (empty($recentOrders)): ?>
      <div style="padding: 3rem 1.5rem; text-align: center; color: var(--text-muted);">
        No customer orders recorded yet. Once customers place orders through WhatsApp checkout, they will appear here!
      </div>
    <?php else: ?>
      <table class="admin-table">
        <thead>
          <tr>
            <th>Order #</th>
            <th>Customer</th>
            <th>Total</th>
            <th>Status</th>
            <th>Date</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentOrders as $ord): ?>
            <tr>
              <td><strong style="color: var(--primary-light);">#<?= (int)$ord['id'] ?></strong></td>
              <td>
                <div style="font-weight: 600; color: var(--text-white);"><?= e($ord['customer_name']) ?></div>
                <div style="font-size: 0.78rem; color: var(--text-dim);"><?= e($ord['customer_phone']) ?></div>
              </td>
              <td><strong style="color: var(--text-white);"><?= e($currencySymbol) ?><?= number_format($ord['total_amount'], 0) ?></strong></td>
              <td>
                <span class="status-pill status-<?= strtolower(e($ord['status'])) ?>">
                  <?= e($ord['status']) ?>
                </span>
              </td>
              <td style="font-size: 0.8rem; color: var(--text-dim);"><?= date('M d, H:i', strtotime($ord['created_at'])) ?></td>
              <td>
                <a href="orders.php?view=<?= (int)$ord['id'] ?>" class="btn btn-secondary btn-sm" style="padding: 0.35rem 0.65rem; font-size: 0.8rem;">Details</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>

  <!-- Recent Products Table -->
  <div class="admin-table-card">
    <div class="admin-table-header">
      <h3 style="font-size: 1.1rem; font-weight: 800; color: var(--text-white);">Latest Products</h3>
      <a href="products.php" style="font-size: 0.85rem; color: var(--primary-light); font-weight: 700;">All Products →</a>
    </div>

    <table class="admin-table">
      <thead>
        <tr>
          <th>Product</th>
          <th>Price</th>
          <th>Stock</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($recentProducts as $prod): 
          $img = !empty($prod['image']) ? "../uploads/products/{$prod['image']}" : '../uploads/products/default-product.svg';
        ?>
          <tr>
            <td>
              <div style="display: flex; align-items: center; gap: 0.75rem;">
                <img src="<?= e($img) ?>" alt="" style="width: 38px; height: 38px; object-fit: contain; background: var(--bg-surface); border-radius: var(--radius-sm); padding: 2px;">
                <div>
                  <a href="edit-product.php?id=<?= (int)$prod['id'] ?>" style="font-weight: 700; color: var(--text-white); display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden;"><?= e($prod['name']) ?></a>
                  <span style="font-size: 0.75rem; color: var(--text-dim);"><?= e($prod['category_name'] ?? 'Uncategorized') ?></span>
                </div>
              </div>
            </td>
            <td>
              <strong><?= e($currencySymbol) ?><?= number_format($prod['discount_price'] ?: $prod['price'], 0) ?></strong>
            </td>
            <td>
              <span style="color: <?= $prod['stock_quantity'] > 0 ? 'var(--text-main)' : 'var(--danger)' ?>; font-weight: 700;">
                <?= (int)$prod['stock_quantity'] ?>
              </span>
            </td>
            <td>
              <span class="status-pill status-<?= $prod['status'] === 'active' ? 'completed' : 'cancelled' ?>">
                <?= ucfirst(e($prod['status'])) ?>
              </span>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

</div>

<?php renderAdminLayoutEnd(); ?>
