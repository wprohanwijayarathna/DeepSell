<?php
/**
 * DeepSell - Admin Store & Security Settings
 */

require_once __DIR__ . '/auth_check.php';
checkAdminAuth();

$db = getDBConnection();
$csrfToken = getCsrfToken();
$error = '';

// Handle Store Settings Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_settings') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($csrf)) {
        $error = 'Invalid security token.';
    } else {
        $settingsToUpdate = [
            'store_name'      => trim($_POST['store_name'] ?? 'DeepSell'),
            'whatsapp_number' => preg_replace('/[^0-9]/', '', $_POST['whatsapp_number'] ?? ''),
            'store_phone'     => trim($_POST['store_phone'] ?? ''),
            'store_email'     => trim($_POST['store_email'] ?? ''),
            'store_address'   => trim($_POST['store_address'] ?? ''),
            'currency'        => trim($_POST['currency'] ?? 'LKR'),
            'currency_symbol' => trim($_POST['currency_symbol'] ?? 'Rs. ')
        ];

        if (empty($settingsToUpdate['store_name'])) {
            $error = 'Store Name cannot be blank.';
        } elseif (empty($settingsToUpdate['whatsapp_number'])) {
            $error = 'WhatsApp Number is required for customer order redirection.';
        } else {
            try {
                $upsertStmt = $db->prepare("INSERT INTO settings (setting_key, setting_value)
                                            VALUES (:key, :val)
                                            ON DUPLICATE KEY UPDATE setting_value = :val2");
                foreach ($settingsToUpdate as $k => $v) {
                    $upsertStmt->execute([
                        ':key'  => $k,
                        ':val'  => $v,
                        ':val2' => $v
                    ]);
                }
                setFlash('success', 'Store settings updated successfully.');
                header('Location: settings.php');
                exit;
            } catch (Exception $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Handle Admin Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($csrf)) {
        $error = 'Invalid security token.';
    } else {
        $currentPass = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        if (empty($currentPass) || empty($newPass)) {
            $error = 'Please fill out all password fields.';
        } elseif (strlen($newPass) < 6) {
            $error = 'New password must be at least 6 characters long.';
        } elseif ($newPass !== $confirmPass) {
            $error = 'New password and confirmation do not match.';
        } else {
            $adminId = $_SESSION['admin_id'];
            $stmt = $db->prepare("SELECT password_hash FROM admins WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $adminId]);
            $hash = $stmt->fetchColumn();

            if (!$hash || !password_verify($currentPass, $hash)) {
                $error = 'Incorrect current password.';
            } else {
                $newHash = password_hash($newPass, PASSWORD_BCRYPT);
                $upd = $db->prepare("UPDATE admins SET password_hash = :hash WHERE id = :id");
                $upd->execute([':hash' => $newHash, ':id' => $adminId]);
                setFlash('success', 'Admin password changed successfully!');
                header('Location: settings.php');
                exit;
            }
        }
    }
}

$settings = getStoreSettings();
renderAdminLayoutStart('settings', 'Store Settings');
?>

<div style="max-width: 850px; margin: 0 auto;">
  
  <?php if (!empty($error)): ?>
    <div class="toast toast-error" style="position: static; margin-bottom: 1.5rem; width: 100%;">
      ⚠️ <span><?= e($error) ?></span>
    </div>
  <?php endif; ?>

  <!-- 1. Store Configuration -->
  <div class="checkout-card" style="margin-bottom: 2rem;">
    <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--text-white); margin-bottom: 0.5rem;">General Store &amp; WhatsApp Configuration</h3>
    <p style="color: var(--text-muted); font-size: 0.88rem; margin-bottom: 1.5rem;">Configure the store name, currency symbol, and the WhatsApp number that receives customer orders.</p>

    <form method="POST" action="settings.php">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="action" value="save_settings">

      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
        <div class="form-group">
          <label class="form-label" for="st-name">Store Name <span style="color: var(--danger);">*</span></label>
          <input type="text" id="st-name" name="store_name" class="form-input" value="<?= e($settings['store_name'] ?? 'DeepSell') ?>" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="st-wa">
            WhatsApp Order Number <span style="color: var(--danger);">*</span>
          </label>
          <input type="text" id="st-wa" name="whatsapp_number" class="form-input" value="<?= e($settings['whatsapp_number'] ?? '94771234567') ?>" placeholder="e.g. 94771234567" required>
          <div style="font-size: 0.75rem; color: var(--whatsapp); margin-top: 0.35rem;">
            Include country code without leading '+' or spaces (e.g. <code>94771234567</code> for Sri Lanka).
          </div>
        </div>
      </div>

      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
        <div class="form-group">
          <label class="form-label" for="st-curr">Currency Code</label>
          <input type="text" id="st-curr" name="currency" class="form-input" value="<?= e($settings['currency'] ?? 'LKR') ?>" placeholder="e.g. LKR or USD">
        </div>

        <div class="form-group">
          <label class="form-label" for="st-sym">Currency Display Symbol</label>
          <input type="text" id="st-sym" name="currency_symbol" class="form-input" value="<?= e($settings['currency_symbol'] ?? 'Rs. ') ?>" placeholder="e.g. Rs. or $">
        </div>
      </div>

      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
        <div class="form-group">
          <label class="form-label" for="st-phone">Store Contact Phone</label>
          <input type="text" id="st-phone" name="store_phone" class="form-input" value="<?= e($settings['store_phone'] ?? '+94 77 123 4567') ?>">
        </div>

        <div class="form-group">
          <label class="form-label" for="st-email">Store Contact Email</label>
          <input type="email" id="st-email" name="store_email" class="form-input" value="<?= e($settings['store_email'] ?? 'support@deepsell.lk') ?>">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="st-address">Store Physical Address</label>
        <textarea id="st-address" name="store_address" class="form-textarea"><?= e($settings['store_address'] ?? '123 Galle Road, Colombo 03, Sri Lanka') ?></textarea>
      </div>

      <button type="submit" class="btn btn-primary btn-lg">Save Store Settings</button>
    </form>
  </div>

  <!-- 2. Security & Password Update -->
  <div class="checkout-card">
    <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--text-white); margin-bottom: 0.5rem;">Security &amp; Admin Password</h3>
    <p style="color: var(--text-muted); font-size: 0.88rem; margin-bottom: 1.5rem;">Change your administrative account password securely.</p>

    <form method="POST" action="settings.php">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="action" value="change_password">

      <div class="form-group">
        <label class="form-label" for="curr-pass">Current Password <span style="color: var(--danger);">*</span></label>
        <input type="password" id="curr-pass" name="current_password" class="form-input" required>
      </div>

      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
        <div class="form-group">
          <label class="form-label" for="new-pass">New Password (min 6 characters) <span style="color: var(--danger);">*</span></label>
          <input type="password" id="new-pass" name="new_password" class="form-input" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="conf-pass">Confirm New Password <span style="color: var(--danger);">*</span></label>
          <input type="password" id="conf-pass" name="confirm_password" class="form-input" required>
        </div>
      </div>

      <button type="submit" class="btn btn-secondary btn-lg">Change Admin Password</button>
    </form>
  </div>

</div>

<?php renderAdminLayoutEnd(); ?>
