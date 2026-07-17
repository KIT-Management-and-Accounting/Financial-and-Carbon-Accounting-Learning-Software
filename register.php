<?php
$pageIsPublic = true;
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

// DB-Verbindung
$pdo = createPdo();
ensureUsersNicknameColumn($pdo);

$errors = [];
$nicknameValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email     = trim($_POST['email'] ?? '');
    $nickname  = trim(preg_replace('/\s+/', ' ', (string)($_POST['nickname'] ?? '')));
    $password  = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';
    $nicknameValue = $nickname;

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    if ($nickname !== '' && strlen($nickname) > 80) {
        $errors[] = "The nickname can be up to 80 characters long.";
    }
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    }
    if ($password !== $password2) {
        $errors[] = "Passwords do not match.";
    }

    if (empty($errors)) {
        // Prüfen, ob E-Mail schon vorhanden ist
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = "This email is already registered.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (email, nickname, password_hash) VALUES (?, ?, ?)");
            $stmt->execute([$email, $nickname !== '' ? $nickname : null, $hash]);

            $_SESSION['user_id'] = (int)$pdo->lastInsertId();
            $_SESSION['email']   = $email;
            $_SESSION['nickname'] = $nickname;

            header('Location: index.php');
            exit;
        }
    }
}

// Seitentitel setzen
$pageTitle = "Registration";

// Layout / Navbar einbinden
include 'templates/header.php';
?>

<div class="container" style="max-width: 500px; margin-top: 80px; margin-bottom: 40px;">
  <div class="card">
    <div class="card-content">
      <span class="card-title center-align">Registration</span>

      <?php foreach ($errors as $msg): ?>
        <p class="red-text center-align"><?php echo htmlspecialchars($msg); ?></p>
      <?php endforeach; ?>

      <form method="post">
        <div class="input-field">
          <input id="email" type="email" name="email" required>
          <label for="email">Email</label>
        </div>

        <div class="input-field">
          <input id="nickname" type="text" name="nickname" maxlength="80" value="<?php echo htmlspecialchars($nicknameValue); ?>">
          <label for="nickname">Nickname (optional)</label>
          <span class="helper-text">If set, this name will be shown on the leaderboard instead of your email.</span>
        </div>

        <div class="input-field">
          <input id="password" type="password" name="password" required>
          <label for="password">Password</label>
        </div>

        <div class="input-field">
          <input id="password2" type="password" name="password2" required>
          <label for="password2">Repeat password</label>
        </div>

        <div class="center-align" style="margin-top: 20px;">
          <button type="submit" class="btn waves-effect waves-light">
            Create account
          </button>
        </div>
      </form>

      <p class="center-align" style="margin-top: 20px;">
        Already have an account?
        <a href="login.php">Log in</a>
      </p>
    </div>
  </div>
</div>

<?php
// Optional: Footer einbinden, falls vorhanden
if (file_exists('templates/footer.php')) {
    include 'templates/footer.php';
}
?>
