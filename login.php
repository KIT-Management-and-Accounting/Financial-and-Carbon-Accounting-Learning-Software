<?php
// ----------------------------
// Login (Aufbau wie register.php)
// ----------------------------
$pageIsPublic = true;
$pageTitle = "Login";

// Debug (später aus)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Session starten
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config.php';

// Wenn schon eingeloggt -> direkt zur Startseite
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

try {
    $pdo = createPdo();
    ensureUsersDeactivatedColumn($pdo);
    ensureUsersAvatarColumn($pdo);
} catch (PDOException $e) {
    die("DB-Verbindungsfehler: " . htmlspecialchars($e->getMessage()));
}

$errors = [];
$notices = [];
$emailValue = "";

if (isset($_GET['deactivated'])) {
    $notices[] = "Your account has been deactivated. Logging in is no longer possible.";
}

// ----------------------------
// Login-Logik
// ----------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailValue = trim($_POST['email'] ?? '');
    $password   = $_POST['password'] ?? '';

    try {
        // is_admin direkt mit abfragen
        $stmt = $pdo->prepare("SELECT id, password_hash, is_admin, avatar_id, deactivated_at FROM users WHERE email = ?");
        $stmt->execute([$emailValue]);
        $userRow = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($userRow && password_verify($password, $userRow['password_hash'])) {
            if (!empty($userRow['deactivated_at'])) {
                $errors[] = "This account has been deactivated. Logging in is no longer possible.";
            } else {

                // Session setzen
                $_SESSION['user_id']  = (int)$userRow['id'];
                $_SESSION['email']    = $emailValue;
                $_SESSION['is_admin'] = (int)$userRow['is_admin'];
                $_SESSION['avatar_id'] = max(1, min(25, (int)($userRow['avatar_id'] ?? 1)));

                header('Location: index.php');
                exit;
            }

        } else {
            $errors[] = "Email or password is incorrect.";
        }

    } catch (Exception $e) {
        $errors[] = "Internal login error: " . htmlspecialchars($e->getMessage());
    }
}

// ----------------------------
// Layout / Navbar einbinden
// ----------------------------
include 'templates/header.php';
?>

<!-- optional: falls du global caret-color: transparent hast -->
<style>
input, textarea, select {
  caret-color: auto !important;
  user-select: text !important;
  -webkit-user-select: text !important;
  pointer-events: auto !important;
}
</style>

<div class="container" style="max-width: 500px; margin-top: 80px; margin-bottom: 40px;">
  <div class="card">
    <div class="card-content">
      <span class="card-title center-align">Login</span>

      <?php foreach ($notices as $msg): ?>
        <div class="card-panel yellow lighten-4 orange-text text-darken-4">
          <?php echo htmlspecialchars($msg); ?>
        </div>
      <?php endforeach; ?>

      <?php foreach ($errors as $msg): ?>
        <p class="red-text center-align"><?php echo htmlspecialchars($msg); ?></p>
      <?php endforeach; ?>

      <form method="post" action="login.php" autocomplete="on">
        <div class="input-field">
          <input
            id="email"
            type="email"
            name="email"
            required
            autocomplete="email"
            value="<?php echo htmlspecialchars($emailValue); ?>"
          >
          <label for="email">Email</label>
        </div>

        <div class="input-field">
          <input
            id="password"
            type="password"
            name="password"
            required
            autocomplete="current-password"
          >
          <label for="password">Password</label>
        </div>

        <div class="center-align" style="margin-top: 20px;">
          <button type="submit" class="btn waves-effect waves-light">
            Log in
          </button>
        </div>
      </form>

      <p class="center-align" style="margin-top: 15px;">
        <a href="forgot_password.php">Forgot your password?</a>
      </p>

      <p class="center-align" style="margin-top: 20px;">
        Don't have an account yet?
        <a href="register.php">Register now</a>
      </p>
    </div>
  </div>
</div>

<?php
// Footer einbinden
if (file_exists('templates/footer.php')) {
    include 'templates/footer.php';
}
?>

