<?php
/**
 * DeepSell - Admin Orders Management & Status Control
 */

require_once __DIR__ . '/auth_check.php';
checkAdminAuth();

$db = getDBConnection();
$settings = getStoreSettings();
$currencySymbol = $settings['currency_symbol'] ?? 'Rs. ';
$csrfToken = getCsrfToken();

// Handle Status Update POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $newStatus = trim($_POST['status'] ?? '');
    $csrf = $_POST['csrf_token'] ?? '';

    $allowedStatuses = ['Pending', 'Confirmed', 'Processing', 'Completed', 'Cancelled'];

    if (!validateCsrfToken($csrf)) {
        setFlash('error', 'Invalid security token.');
    } elseif (!in_array($newStatus, $allowedStatuses)) {
        setFlash('error', 'Invalid order status value.');
    } else {
        $update = $db->prepare("UPDATE orders SET status = :status WHERE id = :id");
        $update->execute([':status' => $newStatus, ':id' => $orderId]);
        setFlash('success', "Order #{$orderId} status changed to '{$newStatus}'.");
    }
    header('Location: orders.php' . (isset($_GET['status']) ? '?status=' . urlencode($_GET['status']) : ''));
    exit;
}

// Filter by Status
$statusFilter = trim($_GET['status'] ?? '');
$whereSQL = "1=1";
$params = [];

if ($statusFilter !== '' && $statusFilter !== 'All') {
    $whereSQL = "status = :status";
    $params[':status'] = $statusFilter;
}

$ordersStmt = $db->prepare("SELECT * FROM orders WHERE {$whereSQL} ORDER BY id DESC");
$ordersStmt->execute($params);
$orders = $ordersStmt->fetchAll();

// Check if viewing single order details
$viewOrderId = isset($_GET['view']) && is_numeric($_GET['view']) ? (int)$_GET['view'] : null;
$viewOrder = null;
$viewItems = [];

if ($viewOrderId) {
    $vStmt = $db->prepare("SELECT * FROM orders WHERE id = :id LIMIT 1");
    $vStmt->execute([':id' => $viewOrderId]);
    $viewOrder = $vStmt->fetch();

    if ($viewOrder) {
        $iStmt = $db->prepare("SELECT oi.*, p.image 
                              FROM order_items oi
                              LEFT JOIN products p ON p.id = oi.product_id
                              WHERE oi.order_id = :order_id");
        $iStmt->execute([':order_id' => $viewOrderId]);
        $viewItems = $iStmt->fetchAll();
    }
}

renderAdminLayoutStart('orders', 'Orders Management');
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
  <div>
    <h2 style="font-size: 1.3rem; font-weight: 800; color: var(--text-white);">Customer Orders (<?= count($orders) ?>)</h2>
    <p style="font-size: 0.85rem; color: var(--text-muted);">Manage order statuses, view line items, and verify customer delivery details.</p>
  </div>

  <!-- Status Filter Pills -->
  <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
    <?php
    $filters = ['All', 'Pending', 'Confirmed', 'Processing', 'Completed', 'Cancelled'];
    foreach ($filters as $f): 
      $isActive = ($statusFilter === $f) || ($statusFilter === '' && $f === 'All');
    ?>
      <a href="orders.php<?= $f === 'All' ? '' : '?status=' . urlencode($f) ?>" 
         class="btn btn-sm <?= $isActive ? 'btn-primary' : 'btn-secondary' ?>">
        <?= $f ?>
      </a>
    <?php endforeach; ?>
  </div>
</div>

<?php if ($viewOrder): ?>
  <!-- Single Order Details Modal / Card -->
  <div class="checkout-card" style="margin-bottom: 2rem; border-color: var(--primary-light);">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1.5rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 1rem; flex-wrap: wrap; gap: 1rem;">
      <div>
        <span style="font-size: 0.8rem; text-transform: uppercase; color: var(--primary-light); font-weight: 700;">Order Details</span>
        <h3 style="font-size: 1.5rem; font-weight: 800; color: var(--text-white);">Order #<?= (int)$viewOrder['id'] ?></h3>
        <div style="font-size: 0.85rem; color: var(--text-dim);">Placed on <?= date('F d, Y \a\t H:i A', strtotime($viewOrder['created_at'])) ?></div>
      </div>

      <div style="display: flex; align-items: center; gap: 1rem;">
        <!-- Status Form -->
        <form method="POST" action="orders.php" style="display: flex; align-items: center; gap: 0.5rem;">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
          <input type="hidden" name="action" value="update_status">
          <input type="hidden" name="order_id" value="<?= (int)$viewOrder['id'] ?>">

          <select name="status" class="form-select" style="padding: 0.4rem 0.8rem; font-size: 0.88rem;">
            <?php foreach (['Pending', 'Confirmed', 'Processing', 'Completed', 'Cancelled'] as $st): ?>
              <option value="<?= $st ?>" <?= $viewOrder['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn-primary btn-sm">Update</button>
        </form>

        <a href="orders.php" class="btn btn-secondary btn-sm">✕ Close Details</a>
      </div>
    </div>

    <!-- Customer Information Grid -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.5rem; margin-bottom: 2rem; background: var(--bg-surface); padding: 1.5rem; border-radius: var(--radius-md); border: 1px solid var(--border-medium);">
      <div>
        <div style="font-size: 0.78rem; font-weight: 700; color: var(--text-dim); text-transform: uppercase;">Customer Name</div>
        <div style="font-size: 1.1rem; font-weight: 800; color: var(--text-white); margin-top: 0.2rem;"><?= e($viewOrder['customer_name']) ?></div>
      </div>

      <div>
        <div style="font-size: 0.78rem; font-weight: 700; color: var(--text-dim); text-transform: uppercase;">Phone Number</div>
        <div style="font-size: 1.1rem; font-weight: 800; color: var(--text-white); margin-top: 0.2rem;">
          <?= e($viewOrder['customer_phone']) ?>
          <?php 
            $cleanPhone = preg_replace('/[^0-9]/', '', $viewOrder['customer_phone']);
          ?>
          <a href="https://wa.me/<?= e($cleanPhone) ?>" target="_blank" class="btn btn-whatsapp btn-sm" style="padding: 0.2rem 0.5rem; font-size: 0.75rem; margin-left: 0.5rem;">
            WhatsApp
          </a>
        </div>
      </div>

      <div>
        <div style="font-size: 0.78rem; font-weight: 700; color: var(--text-dim); text-transform: uppercase;">Delivery Address</div>
        <div style="font-size: 0.95rem; color: var(--text-main); margin-top: 0.2rem;"><?= nl2br(e($viewOrder['customer_address'])) ?></div>
      </div>

      <?php if (!empty($viewOrder['customer_note'])): ?>
        <div style="grid-column: 1/-1;">
          <div style="font-size: 0.78rem; font-weight: 700; color: var(--text-dim); text-transform: uppercase;">Order Notes</div>
          <div style="font-size: 0.95rem; color: #fbbf24; margin-top: 0.2rem;"><?= nl2br(e($viewOrder['customer_note'])) ?></div>
        </div>
      <?php endif; ?>
    </div>

    <!-- Line Items Table -->
    <h4 style="font-size: 1.1rem; font-weight: 800; color: var(--text-white); margin-bottom: 1rem;">Purchased Items</h4>
    <table class="admin-table" style="background: var(--bg-surface); border-radius: var(--radius-sm); overflow: hidden;">
      <thead>
        <tr>
          <th>Product</th>
          <th>Unit Price</th>
          <th>Quantity</th>
          <th style="text-align: right;">Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($viewItems as $item): 
          $img = !empty($item['image']) ? "../uploads/products/{$item['image']}" : '../uploads/products/default-product.svg';
        ?>
          <tr>
            <td>
              <div style="display: flex; align-items: center; gap: 0.75rem;">
                <img src="<?= e($img) ?>" alt="" style="width: 40px; height: 40px; object-fit: contain; background: var(--bg-card); border-radius: var(--radius-sm); padding: 3px;">
                <div>
                  <div style="font-weight: 700; color: var(--text-white);"><?= e($item['product_name']) ?></div>
                  <?php if ($item['product_id']): ?>
                    <a href="edit-product.php?id=<?= (int)$item['product_id'] ?>" style="font-size: 0.75rem; color: var(--primary-light);">Product #<?= (int)$item['product_id'] ?></a>
                  <?php endif; ?>
                </div>
              </div>
            </td>
            <td><?= e($currencySymbol) ?><?= number_format($item['unit_price'], 0) ?></td>
            <td><strong>&times; <?= (int)$item['quantity'] ?></strong></td>
            <td style="text-align: right; font-weight: 800; color: var(--primary-light);">
              <?= e($currencySymbol) ?><?= number_format($item['subtotal'], 0) ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <td colspan="3" style="text-align: right; font-weight: 800; font-size: 1.1rem; color: var(--text-white); padding-top: 1.25rem;">Total Amount:</td>
          <td style="text-align: right; font-weight: 800; font-size: 1.25rem; color: var(--primary-light); padding-top: 1.25rem;">
            <?= e($currencySymbol) ?><?= number_format($viewOrder['total_amount'], 0) ?>
          </td>
        </tr>
      </tfoot>
    </table>
  </div>
<?php endif; ?>

<!-- All Orders Table -->
<div class="admin-table-card">
  <?php if (empty($orders)): ?>
    <div style="padding: 4rem 1.5rem; text-align: center; color: var(--text-muted);">
      No orders found matching the filter criteria.
    </div>
  <?php else: ?>
    <table class="admin-table">
      <thead>
        <tr>
          <th>Order #</th>
          <th>Customer Info</th>
          <th>Address</th>
          <th>Total</th>
          <th>Status</th>
          <th>Order Date</th>
          <th style="text-align: right;">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $ord): ?>
          <tr>
            <td>
              <strong style="color: var(--primary-light);">#<?= (int)$ord['id'] ?></strong>
            </td>
            <td>
              <div style="font-weight: 700; color: var(--text-white);"><?= e($ord['customer_name']) ?></div>
              <div style="font-size: 0.8rem; color: var(--text-dim);"><?= e($ord['customer_phone']) ?></div>
            </td>
            <td>
              <div style="font-size: 0.85rem; color: var(--text-muted); max-width: 260px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                <?= e($ord['customer_address']) ?>
              </div>
            </td>
            <td>
              <strong style="font-size: 1rem; color: var(--text-white);"><?= e($currencySymbol) ?><?= number_format($ord['total_amount'], 0) ?></strong>
            </td>
            <td>
              <form method="POST" action="orders.php" style="margin: 0;">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">

                <select name="status" onchange="this.form.submit()" class="form-select status-pill status-<?= strtolower(e($ord['status'])) ?>" style="cursor: pointer; padding: 0.25rem 0.5rem; border: none; font-weight: 700;">
                  <?php foreach (['Pending', 'Confirmed', 'Processing', 'Completed', 'Cancelled'] as $st): ?>
                    <option value="<?= $st ?>" <?= $ord['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                  <?php endforeach; ?>
                </select>
              </form>
            </td>
            <td style="font-size: 0.82rem; color: var(--text-dim);">
              <?= date('M d, Y H:i', strtotime($ord['created_at'])) ?>
            </td>
            <td style="text-align: right;">
              <a href="orders.php?view=<?= (int)$ord['id'] ?>" class="btn btn-secondary btn-sm" style="padding: 0.35rem 0.75rem;">
                View Details
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?php renderAdminLayoutEnd(); ?>
