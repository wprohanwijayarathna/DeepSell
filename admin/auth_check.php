<?php
/**
 * DeepSell - Admin Authentication & Template Helpers
 */

if (session_status() === PHP_SESSION_NONE) {
    // Configure secure session cookies
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

require_once __DIR__ . '/../api/db.php';

/**
 * Check if current user is logged in as administrator
 */
function checkAdminAuth(): void {
    if (!isset($_SESSION['admin_id']) || empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Generate CSRF Token for admin forms
 */
function getCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate submitted CSRF Token
 */
function validateCsrfToken(?string $token): bool {
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Escape HTML output for XSS prevention
 */
function e(?string $string): string {
    return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
}

/**
 * Set session flash message
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type'    => $type, // 'success' or 'error'
        'message' => $message
    ];
}

/**
 * Get and clear session flash message
 */
function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Render admin header and navigation layout
 */
function renderAdminLayoutStart(string $activePage, string $pageTitle = 'Admin Dashboard'): void {
    $adminName = $_SESSION['admin_name'] ?? 'Administrator';
    $flash = getFlash();
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <title><?= e($pageTitle) ?> — DeepSell Admin</title>
      <link rel="stylesheet" href="../css/style.css">
    </head>
    <body class="admin-body">
      <div class="admin-wrapper">
        
        <!-- Sidebar Navigation -->
        <aside class="admin-sidebar" id="adminSidebar">
          <div class="admin-sidebar-brand">
            <img src="../images/logo.png" alt="DeepSell Logo" style="height: 48px; width: auto;">
          </div>

          <nav class="admin-nav">
            <a href="index.php" class="admin-nav-link <?= $activePage === 'dashboard' ? 'active' : '' ?>">
              <span>📊</span>
              <span>Dashboard</span>
            </a>
            <a href="products.php" class="admin-nav-link <?= $activePage === 'products' ? 'active' : '' ?>">
              <span>📦</span>
              <span>Products</span>
            </a>
            <a href="add-product.php" class="admin-nav-link <?= $activePage === 'add-product' ? 'active' : '' ?>">
              <span>➕</span>
              <span>Add Product</span>
            </a>
            <a href="categories.php" class="admin-nav-link <?= $activePage === 'categories' ? 'active' : '' ?>">
              <span>🏷️</span>
              <span>Categories</span>
            </a>
            <a href="orders.php" class="admin-nav-link <?= $activePage === 'orders' ? 'active' : '' ?>">
              <span>🛒</span>
              <span>Orders</span>
            </a>
            <a href="settings.php" class="admin-nav-link <?= $activePage === 'settings' ? 'active' : '' ?>">
              <span>⚙️</span>
              <span>Store Settings</span>
            </a>
          </nav>

          <div style="padding-top: 1.5rem; border-top: 1px solid var(--border-subtle); margin-top: auto;">
            <a href="../index.html" target="_blank" class="admin-nav-link" style="color: var(--text-dim); margin-bottom: 0.5rem;">
              <span>🌐</span>
              <span>View Storefront</span>
            </a>
            <a href="logout.php" class="admin-nav-link" style="color: var(--danger);">
              <span>🚪</span>
              <span>Logout</span>
            </a>
          </div>
        </aside>

        <!-- Main Content Area -->
        <div class="admin-main">
          <!-- Top Header -->
          <header class="admin-header">
            <div style="display: flex; align-items: center; gap: 1rem;">
              <button onclick="document.getElementById('adminSidebar').classList.toggle('open')" style="font-size: 1.3rem; color: var(--text-main); display: none;" class="menu-toggle-btn">☰</button>
              <h1 style="font-size: 1.25rem; font-weight: 800; color: var(--text-white);"><?= e($pageTitle) ?></h1>
            </div>
            <div style="display: flex; align-items: center; gap: 1rem;">
              <div style="font-size: 0.9rem; color: var(--text-muted);">
                Welcome, <strong style="color: var(--text-white);"><?= e($adminName) ?></strong>
              </div>
            </div>
          </header>

          <div class="admin-container">
            <?php if ($flash): ?>
              <div class="toast toast-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" style="position: static; margin-bottom: 1.5rem; max-width: 100%;">
                <?= $flash['type'] === 'success' ? '✓' : '⚠️' ?>
                <span><?= e($flash['message']) ?></span>
              </div>
            <?php endif; ?>
    <?php
}

/**
 * Render admin layout end tags
 */
function renderAdminLayoutEnd(): void {
    ?>
          </div>
        </div>
      </div>
    </body>
    </html>
    <?php
}
