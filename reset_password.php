<?php
$pageIsPublic = true;
include 'templates/header.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config.php';

try {
    $pdo = createPdo();
    ensureUsersDeactivatedColumn($pdo);
} catch (PDOException $e) {
    die("Database connection failed: " . htmlspecialchars($e->getMessage()));
}

$pageTitle  = "Set new password";
$successMsg = '';
$errorMsg   = '';

$token = $_GET['token'] ?? '';

if ($token === '') {
    $errorMsg = "Invalid or missing link. Please request a new reset link.";
} else {
    $stmt = $pdo->prepare("
        SELECT id, reset_expires, deactivated_at
        FROM users
        WHERE reset_token = :token
        LIMIT 1
    ");
    $stmt->execute(['token' => $token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $errorMsg = "This reset link is invalid. Please request a new link.";
    } elseif (!empty($user['deactivated_at'])) {
        $errorMsg = "This account has been deactivated. The password can no longer be changed.";
    } else {
        $now = new DateTime();
        $exp = new DateTime($user['reset_expires']);

        if ($exp < $now) {
            $errorMsg = "This reset link has expired. Please request a new link.";
        } else {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $newPassword  = $_POST['new_password'] ?? '';
                $confirm      = $_POST['new_password_confirm'] ?? '';

                if ($newPassword !== $confirm) {
                    $errorMsg = "The new password and confirmation do not match.";
                } elseif (strlen($newPassword) < 8) {
                    $errorMsg = "The new password must be at least 8 characters long.";
                } elseif (!preg_match('/[A-Za-z]/', $newPassword) || !preg_match('/\d/', $newPassword)) {
                    $errorMsg = "The new password must contain at least one letter and one number.";
                } else {
                    $hash = password_hash($newPassword, PASSWORD_DEFAULT);

                    $upd = $pdo->prepare("
                        UPDATE users
                        SET password_hash = :hash,
                            reset_token   = NULL,
                            reset_expires = NULL
                        WHERE id = :id
                    ");
                    $upd->execute([
                        'hash' => $hash,
                        'id'   => $user['id']
                    ]);

                    $successMsg = "Your password has been changed successfully. You can now log in.";
                }
            }
        }
    }
}

require 'templates/header.php';
?>

<div class="container" style="max-width: 600px;">

  <div class="card">
    <div class="card-content">
      <span class="card-title">Set new password</span>

      <?php if ($successMsg): ?>
        <div class="card-panel green lighten-4 green-text text-darken-4">
          <?= htmlspecialchars($successMsg) ?>
        </div>
        <p><a href="login.php">Back to login</a></p>

      <?php else: ?>

        <?php if ($errorMsg): ?>
          <div class="card-panel red lighten-4 red-text text-darken-4">
            <?= htmlspecialchars($errorMsg) ?>
          </div>
        <?php endif; ?>

        <?php if (!$errorMsg): ?>
          <p class="grey-text text-darken-1">
            Please choose a new password for your account.
          </p>

          <form method="post" action="reset_password.php?token=<?= urlencode($token) ?>">

            <div class="input-field">
              <input id="new_password" name="new_password" type="password" required>
              <label for="new_password">New password</label>
              <span class="helper-text">
                At least 8 characters, at least one letter and one number.
              </span>
            </div>

            <div class="input-field">
              <input id="new_password_confirm" name="new_password_confirm" type="password" required>
              <label for="new_password_confirm">New password (repeat)</label>
            </div>

            <button class="btn waves-effect waves-light" type="submit">
              Save password
              <i class="material-icons right">lock</i>
            </button>
          </form>

        <?php else: ?>
          <p>
            <a href="forgot_password.php">Request new reset link</a>
          </p>
        <?php endif; ?>

      <?php endif; ?>
    </div>
  </div>

</div>

<?php require 'templates/footer.php'; ?>
