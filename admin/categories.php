<?php
/**
 * DeepSell - Admin Category Management
 */

require_once __DIR__ . '/auth_check.php';
checkAdminAuth();

$db = getDBConnection();
$error = '';
$csrfToken = getCsrfToken();

// Handle Create Category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_category') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($csrf)) {
        $error = 'Invalid security token.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if (empty($name)) {
            $error = 'Category name is required.';
        } else {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
            if (empty($slug)) $slug = 'cat-' . time();

            // Check slug collision
            $slugCheck = $db->prepare("SELECT id FROM categories WHERE slug = :slug LIMIT 1");
            $slugCheck->execute([':slug' => $slug]);
            if ($slugCheck->fetch()) {
                $slug .= '-' . time();
            }

            try {
                $insert = $db->prepare("INSERT INTO categories (name, slug, description, image, status, created_at)
                                        VALUES (:name, :slug, :description, 'category-audio.svg', :status, NOW())");
                $insert->execute([
                    ':name'        => $name,
                    ':slug'        => $slug,
                    ':description' => $description,
                    ':status'      => $status
                ]);
                setFlash('success', "Category '{$name}' created successfully!");
                header('Location: categories.php');
                exit;
            } catch (Exception $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Handle Delete Category
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $catId = (int)$_GET['id'];
    $csrf = $_GET['csrf'] ?? '';
    if (validateCsrfToken($csrf)) {
        try {
            $del = $db->prepare("DELETE FROM categories WHERE id = :id");
            $del->execute([':id' => $catId]);
            setFlash('success', 'Category removed successfully.');
        } catch (Exception $e) {
            setFlash('error', 'Cannot delete category with attached products: ' . $e->getMessage());
        }
    } else {
        setFlash('error', 'Invalid security token.');
    }
    header('Location: categories.php');
    exit;
}

// Handle Status Toggle
if (isset($_GET['action']) && $_GET['action'] === 'toggle_status' && isset($_GET['id'])) {
    $catId = (int)$_GET['id'];
    $csrf = $_GET['csrf'] ?? '';
    if (validateCsrfToken($csrf)) {
        $stmt = $db->prepare("UPDATE categories SET status = IF(status = 'active', 'inactive', 'active') WHERE id = :id");
        $stmt->execute([':id' => $catId]);
        setFlash('success', 'Category status updated.');
    }
    header('Location: categories.php');
    exit;
}

// Fetch all categories with total product counts
$sql = "SELECT c.*, COUNT(p.id) AS product_count
        FROM categories c
        LEFT JOIN products p ON p.category_id = c.id
        GROUP BY c.id, c.name, c.slug, c.description, c.image, c.status, c.created_at, c.updated_at
        ORDER BY c.name ASC";
$categories = $db->query($sql)->fetchAll();

renderAdminLayoutStart('categories', 'Category Management');
?>

<div style="display: grid; grid-template-columns: 360px 1fr; gap: 2rem; align-items: start;">
  
  <!-- Left: Add New Category Form -->
  <div class="checkout-card">
    <h3 style="font-size: 1.15rem; font-weight: 800; color: var(--text-white); margin-bottom: 1.25rem;">Add New Category</h3>

    <?php if (!empty($error)): ?>
      <div class="toast toast-error" style="position: static; margin-bottom: 1.25rem; width: 100%;">
        ⚠️ <span><?= e($error) ?></span>
      </div>
    <?php endif; ?>

    <form method="POST" action="categories.php">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="action" value="add_category">

      <div class="form-group">
        <label class="form-label" for="cat-name">Category Name <span style="color: var(--danger);">*</span></label>
        <input type="text" id="cat-name" name="name" class="form-input" placeholder="e.g. Smart Lighting" required>
      </div>

      <div class="form-group">
        <label class="form-label" for="cat-desc">Description</label>
        <textarea id="cat-desc" name="description" class="form-textarea" placeholder="Brief category description..."></textarea>
      </div>

      <div class="form-group">
        <label class="form-label" for="cat-status">Status</label>
        <select id="cat-status" name="status" class="form-select">
          <option value="active">Active (Visible)</option>
          <option value="inactive">Inactive (Hidden)</option>
        </select>
      </div>

      <button type="submit" class="btn btn-primary btn-block" style="margin-top: 1rem;">
        <span>Create Category</span>
      </button>
    </form>
  </div>

  <!-- Right: Existing Categories List -->
  <div class="admin-table-card">
    <div class="admin-table-header">
      <h3 style="font-size: 1.1rem; font-weight: 800; color: var(--text-white);">Categories List (<?= count($categories) ?>)</h3>
    </div>

    <table class="admin-table">
      <thead>
        <tr>
          <th>Category Name</th>
          <th>Slug</th>
          <th>Products</th>
          <th>Status</th>
          <th style="text-align: right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($categories as $cat): ?>
          <tr>
            <td>
              <strong style="color: var(--text-white);"><?= e($cat['name']) ?></strong>
              <?php if (!empty($cat['description'])): ?>
                <div style="font-size: 0.78rem; color: var(--text-dim);"><?= e($cat['description']) ?></div>
              <?php endif; ?>
            </td>
            <td>
              <code style="font-size: 0.8rem; color: var(--primary-light); background: var(--bg-surface); padding: 2px 6px; border-radius: 4px;"><?= e($cat['slug']) ?></code>
            </td>
            <td>
              <span style="font-weight: 700; color: var(--text-muted);"><?= (int)$cat['product_count'] ?> items</span>
            </td>
            <td>
              <a href="categories.php?action=toggle_status&id=<?= (int)$cat['id'] ?>&csrf=<?= e($csrfToken) ?>"
                 class="status-pill status-<?= $cat['status'] === 'active' ? 'completed' : 'cancelled' ?>"
                 title="Click to toggle status">
                <?= ucfirst(e($cat['status'])) ?>
              </a>
            </td>
            <td style="text-align: right;">
              <a href="categories.php?action=delete&id=<?= (int)$cat['id'] ?>&csrf=<?= e($csrfToken) ?>" 
                 onclick="return confirm('Delete category \'<?= addslashes(e($cat['name'])) ?>\'?');"
                 class="btn btn-secondary btn-sm" 
                 title="Delete" 
                 style="padding: 0.35rem 0.6rem; color: var(--danger);">
                🗑️
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

</div>

<?php renderAdminLayoutEnd(); ?>
