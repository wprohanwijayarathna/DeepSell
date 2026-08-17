<?php
/**
 * DeepSell - Edit Product Form
 */

require_once __DIR__ . '/auth_check.php';
checkAdminAuth();

$db = getDBConnection();
$settings = getStoreSettings();
$currencySymbol = $settings['currency_symbol'] ?? 'Rs. ';

$id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $db->prepare("SELECT * FROM products WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$product = $stmt->fetch();

if (!$product) {
    setFlash('error', 'Product not found.');
    header('Location: products.php');
    exit;
}

$categories = $db->query("SELECT id, name FROM categories WHERE status = 'active' ORDER BY name ASC")->fetchAll();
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
        $slug = trim($_POST['slug'] ?? '');

        if (empty($name)) {
            $error = 'Product name is required.';
        } elseif ($price < 0) {
            $error = 'Price must be a valid positive amount.';
        } else {
            // Slug check
            if (empty($slug)) {
                $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
            }
            $slugCheck = $db->prepare("SELECT id FROM products WHERE slug = :slug AND id != :id LIMIT 1");
            $slugCheck->execute([':slug' => $slug, ':id' => $id]);
            if ($slugCheck->fetch()) {
                $slug = $slug . '-' . time();
            }

            // Image handling
            $imageName = $product['image'];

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
                    $newImageName = 'prod_' . bin2hex(random_bytes(8)) . '.' . $ext;
                    $targetPath = __DIR__ . '/../uploads/products/' . $newImageName;
                    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                        // Delete previous custom image if not default svg
                        if ($imageName && !str_ends_with($imageName, '.svg') && file_exists(__DIR__ . '/../uploads/products/' . $imageName)) {
                            @unlink(__DIR__ . '/../uploads/products/' . $imageName);
                        }
                        $imageName = $newImageName;
                    } else {
                        $error = 'Failed to save uploaded image.';
                    }
                }
            }

            if (empty($error)) {
                try {
                    $updateSql = "UPDATE products 
                                  SET category_id = :category_id,
                                      name = :name,
                                      slug = :slug,
                                      description = :description,
                                      price = :price,
                                      discount_price = :discount_price,
                                      stock_quantity = :stock_quantity,
                                      image = :image,
                                      status = :status,
                                      updated_at = NOW()
                                  WHERE id = :id";
                    $updateStmt = $db->prepare($updateSql);
                    $updateStmt->execute([
                        ':category_id'    => $categoryId,
                        ':name'           => $name,
                        ':slug'           => $slug,
                        ':description'    => $description,
                        ':price'          => $price,
                        ':discount_price' => $discountPrice,
                        ':stock_quantity' => $stockQuantity,
                        ':image'          => $imageName,
                        ':status'         => $status,
                        ':id'             => $id
                    ]);

                    setFlash('success', "Product '{$name}' updated successfully!");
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
renderAdminLayoutStart('products', 'Edit Product #' . $id);
?>

<div style="max-width: 800px; margin: 0 auto;">
  <div style="margin-bottom: 1.5rem;">
    <a href="products.php" style="color: var(--text-dim); font-size: 0.88rem;">← Back to Products List</a>
    <h2 style="font-size: 1.4rem; font-weight: 800; color: var(--text-white); margin-top: 0.5rem;">Edit Product: <?= e($product['name']) ?></h2>
  </div>

  <?php if (!empty($error)): ?>
    <div class="toast toast-error" style="position: static; margin-bottom: 1.5rem; width: 100%;">
      ⚠️ <span><?= e($error) ?></span>
    </div>
  <?php endif; ?>

  <div class="checkout-card">
    <form method="POST" action="edit-product.php?id=<?= (int)$id ?>" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

      <div class="form-group">
        <label class="form-label" for="prod-name">Product Name <span style="color: var(--danger);">*</span></label>
        <input type="text" id="prod-name" name="name" class="form-input" value="<?= e($_POST['name'] ?? $product['name']) ?>" required>
      </div>

      <div class="form-group">
        <label class="form-label" for="prod-slug">URL Slug</label>
        <input type="text" id="prod-slug" name="slug" class="form-input" value="<?= e($_POST['slug'] ?? $product['slug']) ?>">
      </div>

      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
        <div class="form-group">
          <label class="form-label" for="prod-category">Category</label>
          <select id="prod-category" name="category_id" class="form-select">
            <option value="">-- Select Category --</option>
            <?php 
            $selectedCat = $_POST['category_id'] ?? $product['category_id'];
            foreach ($categories as $cat): ?>
              <option value="<?= (int)$cat['id'] ?>" <?= ((int)$selectedCat === (int)$cat['id']) ? 'selected' : '' ?>>
                <?= e($cat['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="prod-status">Catalog Status</label>
          <?php $currentStatus = $_POST['status'] ?? $product['status']; ?>
          <select id="prod-status" name="status" class="form-select">
            <option value="active" <?= $currentStatus === 'active' ? 'selected' : '' ?>>Active (Visible in Store)</option>
            <option value="inactive" <?= $currentStatus === 'inactive' ? 'selected' : '' ?>>Inactive (Hidden)</option>
          </select>
        </div>
      </div>

      <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1.5rem;">
        <div class="form-group">
          <label class="form-label" for="prod-price">Regular Price (<?= e($currencySymbol) ?>) <span style="color: var(--danger);">*</span></label>
          <input type="number" step="0.01" min="0" id="prod-price" name="price" class="form-input" value="<?= e($_POST['price'] ?? $product['price']) ?>" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="prod-discount">Discount Price (<?= e($currencySymbol) ?>)</label>
          <input type="number" step="0.01" min="0" id="prod-discount" name="discount_price" class="form-input" value="<?= e($_POST['discount_price'] ?? $product['discount_price']) ?>" placeholder="Optional sale price">
        </div>

        <div class="form-group">
          <label class="form-label" for="prod-stock">Stock Quantity <span style="color: var(--danger);">*</span></label>
          <input type="number" min="0" id="prod-stock" name="stock_quantity" class="form-input" value="<?= e($_POST['stock_quantity'] ?? $product['stock_quantity']) ?>" required>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="prod-desc">Product Description</label>
        <textarea id="prod-desc" name="description" class="form-textarea" style="min-height: 120px;"><?= e($_POST['description'] ?? $product['description']) ?></textarea>
      </div>

      <!-- Current Image Preview & Upload -->
      <div class="form-group">
        <label class="form-label">Current Product Image</label>
        <div style="display: flex; align-items: center; gap: 1.5rem; background: var(--bg-surface); padding: 1rem; border-radius: var(--radius-sm); border: 1px solid var(--border-medium);">
          <img src="<?= e(!empty($product['image']) ? "../uploads/products/{$product['image']}" : '../uploads/products/default-product.svg') ?>" alt="" style="width: 70px; height: 70px; object-fit: contain; background: var(--bg-card); border-radius: var(--radius-sm); padding: 4px;">
          <div>
            <div style="font-weight: 600; font-size: 0.9rem; color: var(--text-white);"><?= e($product['image'] ?: 'default-product.svg') ?></div>
            <div style="font-size: 0.78rem; color: var(--text-dim); margin-top: 0.25rem;">To replace this image, choose a new file below.</div>
          </div>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="prod-img">Replace Image (Optional)</label>
        <input type="file" id="prod-img" name="image" class="form-input" accept="image/png, image/jpeg, image/webp, image/svg+xml" style="padding: 0.5rem;">
      </div>

      <div style="margin-top: 2rem; display: flex; gap: 1rem;">
        <button type="submit" class="btn btn-primary btn-lg">Update Product</button>
        <a href="products.php" class="btn btn-secondary btn-lg">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php renderAdminLayoutEnd(); ?>
