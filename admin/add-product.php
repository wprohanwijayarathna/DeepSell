<?php
/**
 * DeepSell - Add New Product Form
 */

require_once __DIR__ . '/auth_check.php';
checkAdminAuth();

$db = getDBConnection();
$categories = $db->query("SELECT id, name FROM categories WHERE status = 'active' ORDER BY name ASC")->fetchAll();
$settings = getStoreSettings();
$currencySymbol = $settings['currency_symbol'] ?? 'Rs. ';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($csrf)) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $categoryId = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $description = trim($_POST['description'] ?? '');
        $price = isset($_POST['price']) ? (float)$_POST['price'] : 0.0;
        $discountPrice = !empty($_POST['discount_price']) ? (float)$_POST['discount_price'] : null;
        $stockQuantity = isset($_POST['stock_quantity']) ? (int)$_POST['stock_quantity'] : 0;
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        // Validations
        if (empty($name)) {
            $error = 'Product name is required.';
        } elseif ($price < 0) {
            $error = 'Price must be a valid positive amount.';
        } else {
            // Generate unique slug
            $slugBase = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
            if (empty($slugBase)) $slugBase = 'product-' . time();
            
            $slug = $slugBase;
            $counter = 1;
            while (true) {
                $checkSlug = $db->prepare("SELECT id FROM products WHERE slug = :slug LIMIT 1");
                $checkSlug->execute([':slug' => $slug]);
                if (!$checkSlug->fetch()) {
                    break;
                }
                $slug = $slugBase . '-' . $counter;
                $counter++;
            }

            // Image Upload Handling
            $imageName = 'default-product.svg';

            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['image'];
                $allowedMimes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/svg+xml'];
                $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
                $mimeType = finfo_file($fileInfo, $file['tmp_name']);
                finfo_close($fileInfo);

                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'svg'];

                if (!in_array($mimeType, $allowedMimes) || !in_array($ext, $allowedExts)) {
                    $error = 'Invalid image type. Only JPG, PNG, WEBP, and SVG files are allowed.';
                } elseif ($file['size'] > 5 * 1024 * 1024) {
                    $error = 'Image file size must be less than 5MB.';
                } else {
                    $imageName = 'prod_' . bin2hex(random_bytes(8)) . '.' . $ext;
                    $targetPath = __DIR__ . '/../uploads/products/' . $imageName;
                    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
                        $error = 'Failed to save uploaded image.';
                    }
                }
            }

            if (empty($error)) {
                try {
                    $insertSql = "INSERT INTO products (category_id, name, slug, description, price, discount_price, stock_quantity, image, status, created_at)
                                  VALUES (:category_id, :name, :slug, :description, :price, :discount_price, :stock_quantity, :image, :status, NOW())";
                    $insertStmt = $db->prepare($insertSql);
                    $insertStmt->execute([
                        ':category_id'    => $categoryId,
                        ':name'           => $name,
                        ':slug'           => $slug,
                        ':description'    => $description,
                        ':price'          => $price,
                        ':discount_price' => $discountPrice,
                        ':stock_quantity' => $stockQuantity,
                        ':image'          => $imageName,
                        ':status'         => $status
                    ]);

                    setFlash('success', "Product '{$name}' created successfully!");
                    header('Location: products.php');
                    exit;
                } catch (Exception $e) {
                    $error = 'Database error: ' . $e->getMessage();
                }
            }
        }
    }
}

$csrfToken = getCsrfToken();
renderAdminLayoutStart('add-product', 'Add New Product');
?>

<div style="max-width: 800px; margin: 0 auto;">
  <div style="margin-bottom: 1.5rem;">
    <a href="products.php" style="color: var(--text-dim); font-size: 0.88rem;">← Back to Products List</a>
    <h2 style="font-size: 1.4rem; font-weight: 800; color: var(--text-white); margin-top: 0.5rem;">Create New Product</h2>
  </div>

  <?php if (!empty($error)): ?>
    <div class="toast toast-error" style="position: static; margin-bottom: 1.5rem; width: 100%;">
      ⚠️ <span><?= e($error) ?></span>
    </div>
  <?php endif; ?>

  <div class="checkout-card">
    <form method="POST" action="add-product.php" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

      <div class="form-group">
        <label class="form-label" for="prod-name">Product Name <span style="color: var(--danger);">*</span></label>
        <input type="text" id="prod-name" name="name" class="form-input" placeholder="e.g. Studio Pro Noise Canceling Headphones" value="<?= e($_POST['name'] ?? '') ?>" required>
      </div>

      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
        <div class="form-group">
          <label class="form-label" for="prod-category">Category</label>
          <select id="prod-category" name="category_id" class="form-select">
            <option value="">-- Select Category --</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int)$cat['id'] ?>" <?= (isset($_POST['category_id']) && (int)$_POST['category_id'] === (int)$cat['id']) ? 'selected' : '' ?>>
                <?= e($cat['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="prod-status">Catalog Status</label>
          <select id="prod-status" name="status" class="form-select">
            <option value="active" <?= ($_POST['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active (Visible in Store)</option>
            <option value="inactive" <?= ($_POST['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive (Hidden)</option>
          </select>
        </div>
      </div>

      <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1.5rem;">
        <div class="form-group">
          <label class="form-label" for="prod-price">Regular Price (<?= e($currencySymbol) ?>) <span style="color: var(--danger);">*</span></label>
          <input type="number" step="0.01" min="0" id="prod-price" name="price" class="form-input" placeholder="0.00" value="<?= e($_POST['price'] ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="prod-discount">Discount Price (<?= e($currencySymbol) ?>)</label>
          <input type="number" step="0.01" min="0" id="prod-discount" name="discount_price" class="form-input" placeholder="Optional sale price" value="<?= e($_POST['discount_price'] ?? '') ?>">
        </div>

        <div class="form-group">
          <label class="form-label" for="prod-stock">Stock Quantity <span style="color: var(--danger);">*</span></label>
          <input type="number" min="0" id="prod-stock" name="stock_quantity" class="form-input" placeholder="e.g. 50" value="<?= e($_POST['stock_quantity'] ?? '10') ?>" required>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="prod-desc">Product Description</label>
        <textarea id="prod-desc" name="description" class="form-textarea" style="min-height: 120px;" placeholder="Detailed specifications, features, warranty details..."><?= e($_POST['description'] ?? '') ?></textarea>
      </div>

      <div class="form-group">
        <label class="form-label" for="prod-img">Product Image</label>
        <input type="file" id="prod-img" name="image" class="form-input" accept="image/png, image/jpeg, image/webp, image/svg+xml" style="padding: 0.5rem;">
        <div style="font-size: 0.78rem; color: var(--text-dim); margin-top: 0.35rem;">
          Supported formats: PNG, JPG, WEBP, SVG (Max 5MB).
        </div>
      </div>

      <div style="margin-top: 2rem; display: flex; gap: 1rem;">
        <button type="submit" class="btn btn-primary btn-lg">Save Product to Database</button>
        <a href="products.php" class="btn btn-secondary btn-lg">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php renderAdminLayoutEnd(); ?>
