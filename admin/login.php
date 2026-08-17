<?php
/**
 * DeepSell - Admin Login Page
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../api/db.php';
require_once __DIR__ . '/auth_check.php';

// If already logged in, redirect to dashboard
if (isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

// Handle Login POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrf = $_POST['csrf_token'] ?? '';

    if (!validateCsrfToken($csrf)) {
        $error = 'Invalid security token. Please refresh and try again.';
    } elseif (empty($email) || empty($password)) {
        $error = 'Please enter both your email address and password.';
    } else {
        try {
            $db = getDBConnection();
            $stmt = $db->prepare("SELECT id, name, email, password_hash FROM admins WHERE email = :email LIMIT 1");
            $stmt->execute([':email' => $email]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                $_SESSION['admin_email'] = $admin['email'];
                header('Location: index.php');
                exit;
            } else {
                $error = 'Invalid email address or password.';
            }
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login — DeepSell</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body style="display: flex; align-items: center; justify-content: center; min-height: 100vh; background: radial-gradient(circle at center, #1e293b 0%, #0b0f19 100%);">

  <div style="width: 100%; max-width: 420px; padding: 1.5rem;">
    <div style="text-align: center; margin-bottom: 2rem;">
      <div style="display: inline-flex; align-items: center; justify-content: center; background: #ffffff; padding: 10px 22px; border-radius: 16px; box-shadow: 0 6px 24px rgba(0, 0, 0, 0.35), 0 0 25px rgba(255, 102, 0, 0.25); border: 1.5px solid rgba(255, 255, 255, 0.9); margin-bottom: 1.25rem;">
        <img src="../images/logo.png" alt="DeepSell Logo" style="height: 60px; max-width: 250px; display: block;">
      </div>
      <h2 style="font-size: 1.3rem; font-weight: 800; color: var(--text-white);">Admin Portal</h2>
      <p style="color: var(--text-muted); font-size: 0.88rem; margin-top: 0.25rem;">Sign in to manage catalog, orders, and store settings</p>
    </div>

    <div class="checkout-card" style="box-shadow: var(--shadow-lg);">
      <?php if (!empty($error)): ?>
        <div class="toast toast-error" style="position: static; margin-bottom: 1.5rem; width: 100%;">
          ⚠️ <span><?= e($error) ?></span>
        </div>
      <?php endif; ?>

      <form method="POST" action="login.php">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div class="form-group">
          <label class="form-label" for="login-email">Email Address</label>
          <input type="email" id="login-email" name="email" class="form-input" placeholder="admin@deepsell.com" value="<?= e($_POST['email'] ?? 'admin@deepsell.com') ?>" required autofocus>
        </div>

        <div class="form-group">
          <label class="form-label" for="login-pass">Password</label>
          <input type="password" id="login-pass" name="password" class="form-input" placeholder="••••••••" value="<?= empty($_POST) ? 'admin123' : '' ?>" required>
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top: 1rem;">
          <span>Sign In to Dashboard</span>
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg>
        </button>
      </form>

      <div style="margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid var(--border-subtle); text-align: center; font-size: 0.8rem; color: var(--text-dim);">
        Default Credentials: <strong style="color: var(--text-muted);">admin@deepsell.com</strong> / <strong style="color: var(--text-muted);">admin123</strong>
      </div>
    </div>

    <div style="text-align: center; margin-top: 1.5rem;">
      <a href="../index.html" style="font-size: 0.85rem; color: var(--text-muted);">← Return to Customer Storefront</a>
    </div>
  </div>

</body>
</html>
