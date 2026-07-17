<?php
$pageIsPublic = true;
include 'templates/header.php';
// forgot_password.php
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

// Mail-Funktion
require_once __DIR__ . '/mailer.php';

$pageTitle  = "Reset Password";
$successMsg = '';
$errorMsg   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if ($email === '') {
        $errorMsg = "Please enter your email address.";
    } else {
        // User suchen
        $stmt = $pdo->prepare("SELECT id, deactivated_at FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // nach außen immer gleiche Meldung
        $successMsg = "If an account with this email exists, a reset link has been sent.";

        if ($user && empty($user['deactivated_at'])) {
            $userId = $user['id'];

            // Token & Ablauf
            $token  = bin2hex(random_bytes(32));
            $expiry = (new DateTime('+1 hour'))->format('Y-m-d H:i:s');

            $upd = $pdo->prepare("
                UPDATE users
                SET reset_token = :token,
                    reset_expires = :exp
                WHERE id = :id
            ");
            $upd->execute([
                'token' => $token,
                'exp'   => $expiry,
                'id'    => $userId
            ]);

            // 🔗 Reset-URL: **WICHTIG: reset_password.php**
            $resetUrl = sprintf(
                '%s://%s%sreset_password.php?token=%s',
                (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http',
                $_SERVER['HTTP_HOST'],
                rtrim(dirname($_SERVER['PHP_SELF']), '/\\') . '/',
                urlencode($token)
            );

            // Mail versenden (Fehler nur loggen)
            sendPasswordResetMail($email, $resetUrl);
        }
    }
}

require 'templates/header.php';
?>

<div class="container" style="max-width: 600px;">

  <div class="card">
    <div class="card-content">
      <span class="card-title">Reset Password</span>

      <?php if ($successMsg): ?>
        <div class="card-panel green lighten-4 green-text text-darken-4">
          <?= htmlspecialchars($successMsg) ?>
        </div>
      <?php endif; ?>

      <?php if ($errorMsg): ?>
        <div class="card-panel red lighten-4 red-text text-darken-4">
          <?= htmlspecialchars($errorMsg) ?>
        </div>
      <?php endif; ?>

      <p class="grey-text text-darken-1">
        Enter your registered email address.
        If an account exists, you will receive an email with a reset link.
      </p>

      <form method="post" action="forgot_password.php">
        <div class="input-field">
          <input id="email" name="email" type="email" required>
          <label for="email">Email Address</label>
        </div>

        <button class="btn waves-effect waves-light" type="submit">
          REQUEST RESET LINK
          <i class="material-icons right">email</i>
        </button>
      </form>

      <p style="margin-top: 20px;">
        <a href="login.php">Back to login</a>
      </p>
    </div>
  </div>

</div>

<?php require 'templates/footer.php'; ?>
