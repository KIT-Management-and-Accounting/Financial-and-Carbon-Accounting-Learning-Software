<?php
// Admin-Seite zum Zurücksetzen von Nutzerpasswörtern

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config.php';

$ADMIN_PIN = appConfig()['admin']['reset_pin'];

$pdo = createPdo();

$loginError = '';
$message    = '';

// Werte für Suche
$searchEmail = trim($_GET['search_email'] ?? '');
$searchId    = trim($_GET['search_id'] ?? '');

// POST auswerten
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1) Admin-PIN-Check
    if (isset($_POST['admin_pin'])) {
        if ($_POST['admin_pin'] === $ADMIN_PIN) {
            $_SESSION['is_admin'] = true;
        } else {
            $loginError = "Falscher Admin-PIN.";
            $_SESSION['is_admin'] = false;
        }
    }
    // 2) Passwort-Reset (nur wenn bereits als Admin verifiziert)
    elseif (isset($_POST['user_id'], $_POST['new_password']) && ($_SESSION['is_admin'] ?? false)) {
        $userId      = (int)$_POST['user_id'];
        $newPassword = $_POST['new_password'];

        if (strlen($newPassword) < 6) {
            $message = "Neues Passwort muss mindestens 6 Zeichen haben.";
        } else {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt->execute([$hash, $userId]);
            $message = "Passwort erfolgreich geändert.";
        }

        // nach dem Setzen die Suche beibehalten
        $searchEmail = trim($_POST['keep_search_email'] ?? $searchEmail);
        $searchId    = trim($_POST['keep_search_id'] ?? $searchId);
    }
}

$isAdmin = $_SESSION['is_admin'] ?? false;

// Seitentitel für Header
$pageTitle = "Admin – Passwort zurücksetzen";

// Normales Seitenlayout (Navbar etc.) einbinden
include 'templates/header.php';
?>

<div class="container" style="max-width: 1000px; margin-top: 80px; margin-bottom: 40px;">
  <div class="card">
    <div class="card-content">
      <span class="card-title">Admin – Passwort zurücksetzen</span>

      <?php if (!$isAdmin): ?>
        <p>Diese Seite ist nur für Lehrende/Admins gedacht.</p>

        <?php if ($loginError): ?>
          <p class="red-text"><?php echo htmlspecialchars($loginError); ?></p>
        <?php endif; ?>

        <form method="post">
          <div class="input-field" style="margin-top: 20px;">
            <input id="admin_pin" type="password" name="admin_pin" required>
            <label for="admin_pin">Admin-PIN</label>
          </div>
          <div class="center-align" style="margin-top: 20px;">
            <button type="submit" class="btn waves-effect waves-light">
              Weiter
            </button>
          </div>
        </form>

      <?php else: ?>
        <?php if ($message): ?>
          <p class="green-text"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>

        <p>Sie sind als Admin verifiziert. Suchen Sie nach einem Nutzer und setzen Sie bei Bedarf das Passwort neu.</p>

        <!-- 🔍 Suchleiste -->
        <form method="get" style="margin-top: 20px; margin-bottom: 10px;">
          <div class="row" style="margin-bottom: 0;">
            <div class="input-field col s12 m5">
              <input id="search_email" type="text" name="search_email"
                     value="<?php echo htmlspecialchars($searchEmail); ?>">
              <label for="search_email">E-Mail (oder Teil davon)</label>
            </div>
            <div class="input-field col s6 m3">
              <input id="search_id" type="number" name="search_id"
                     value="<?php echo htmlspecialchars($searchId); ?>">
              <label for="search_id">User-ID</label>
            </div>
            <div class="input-field col s6 m4" style="display:flex; align-items:center; gap:8px; margin-top: 16px;">
              <button type="submit" class="btn waves-effect waves-light">
                Suchen
              </button>
              <a href="admin_reset_user.php" class="btn-flat">Zurücksetzen</a>
            </div>
          </div>
        </form>

        <?php
        // SQL mit optionalen Filtern aufbauen
        $sql = "SELECT id, email, created_at FROM users WHERE 1=1";
        $params = [];

        if ($searchEmail !== '') {
            $sql .= " AND email LIKE :email";
            $params['email'] = '%' . $searchEmail . '%';
        }
        if ($searchId !== '') {
            $sql .= " AND id = :id";
            $params['id'] = (int)$searchId;
        }

        $sql .= " ORDER BY id ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        ?>

        <?php if (empty($users)): ?>
          <p class="grey-text" style="margin-top: 20px;">Keine Nutzer gefunden. Suchkriterien anpassen.</p>
        <?php else: ?>
          <table class="striped responsive-table" style="margin-top: 20px;">
            <thead>
              <tr>
                <th>ID</th>
                <th>E-Mail</th>
                <th>Erstellt am</th>
                <th>Neues Passwort setzen</th>
              </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
              <tr>
                <td><?php echo (int)$u['id']; ?></td>
                <td><?php echo htmlspecialchars($u['email']); ?></td>
                <td><?php echo htmlspecialchars($u['created_at']); ?></td>
                <td>
                  <form method="post" style="margin:0; display:flex; gap:8px; align-items:center;">
                    <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
                    <!-- aktuelle Suchfilter beibehalten -->
                    <input type="hidden" name="keep_search_email" value="<?php echo htmlspecialchars($searchEmail); ?>">
                    <input type="hidden" name="keep_search_id" value="<?php echo htmlspecialchars($searchId); ?>">

                    <div class="input-field" style="margin:0; flex:1;">
                      <input id="pw_<?php echo (int)$u['id']; ?>" type="password" name="new_password" required>
                      <label for="pw_<?php echo (int)$u['id']; ?>">Neues Passwort</label>
                    </div>
                    <button type="submit" class="btn-small waves-effect waves-light">
                      Setzen
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>

      <?php endif; ?>
    </div>
  </div>
</div>

<?php
// Optional: Footer einbinden, falls vorhanden
if (file_exists('templates/footer.php')) {
    include 'templates/footer.php';
}
?>
