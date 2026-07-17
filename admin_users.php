<?php
// admin_users.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Logged-in users only
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Admins only
if (empty($_SESSION['is_admin'])) {
    http_response_code(403);
    echo "Access denied.";
    exit;
}
require_once __DIR__ . '/config.php';

try {
    $pdo = createPdo();
    ensureUsersNicknameColumn($pdo);
    ensureUsersAvatarColumn($pdo);
} catch (PDOException $e) {
    die("Database connection failed: " . htmlspecialchars($e->getMessage()));
}

function adminAvatarPath(int $avatarId): string
{
    $safeId = max(1, min(25, $avatarId));
    return sprintf('./images/avatars/avatar-%02d.png?v=5', $safeId);
}

$successMsg = '';
$errorMsg   = '';

// Delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $ids = $_POST['user_ids'] ?? [];

    if (!is_array($ids) || count($ids) === 0) {
        $errorMsg = "Please select at least one user to delete.";
    } else {
        // Convert IDs to integers
        $ids = array_map('intval', $ids);

        // Admins cannot delete their own account
        $ids = array_diff($ids, [ (int)$_SESSION['user_id'] ]);

        if (count($ids) === 0) {
            $errorMsg = "You cannot delete your own admin account.";
        } else {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmtDel = $pdo->prepare("DELETE FROM users WHERE id IN ($placeholders)");
            $stmtDel->execute($ids);

            $successMsg = $stmtDel->rowCount() . " user(s) deleted.";
        }
    }
}

// Filter / search
$searchEmail  = trim($_GET['search_email'] ?? '');
$olderThanOne = !empty($_GET['older_than_one_year']);

$sql    = "SELECT id, email, nickname, avatar_id, is_admin, created_at FROM users WHERE 1=1";
$params = [];

if ($searchEmail !== '') {
    $sql .= " AND email LIKE :email";
    $params['email'] = '%' . $searchEmail . '%';
}

if ($olderThanOne) {
    $sql .= " AND created_at < :cutoff";
    $cutoff = (new DateTime('-1 year'))->format('Y-m-d H:i:s');
    $params['cutoff'] = $cutoff;
}

$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Header title
$pageTitle = "Admin - User Management";

require 'templates/header.php';
?>

<style>
  .admin-user-avatar {
    display: block;
    width: 38px;
    height: 38px;
    margin: 0 auto;
    border-radius: 50%;
    object-fit: cover;
    background: #eef7f6;
    box-shadow: 0 4px 10px rgba(17, 24, 39, 0.14);
  }

  .admin-users-table th,
  .admin-users-table td {
    vertical-align: middle;
  }

  .admin-users-table .avatar-cell {
    width: 64px;
    text-align: center;
  }
</style>

<div class="container" style="max-width: 980px;">
  <div class="card">
    <div class="card-content">
      <span class="card-title">User Management</span>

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

      <!-- Filter / search -->
      <form method="get" class="row" style="margin-bottom: 20px;">
        <div class="input-field col s12 m6">
          <input id="search_email" name="search_email" type="text"
                 value="<?= htmlspecialchars($searchEmail) ?>">
          <label for="search_email">Search email</label>
        </div>

        <div class="input-field col s12 m4" style="margin-top: 25px;">
          <label>
            <input type="checkbox" name="older_than_one_year" value="1"
                   <?= $olderThanOne ? 'checked' : '' ?> />
            <span>Only accounts &gt; 1 year</span>
          </label>
        </div>

        <div class="input-field col s12 m2" style="margin-top: 25px;">
          <button type="submit" class="btn waves-effect waves-light">
            Filter
          </button>
        </div>
      </form>

      <?php if (count($users) === 0): ?>
        <p>No users found.</p>
      <?php else: ?>

        <form method="post" onsubmit="return confirm('Do you really want to delete the selected users?');">
          <input type="hidden" name="action" value="delete">

          <table class="highlight responsive-table admin-users-table">
            <thead>
              <tr>
                <th>
                  <label>
                    <input type="checkbox" id="check_all" />
                    <span></span>
                  </label>
                </th>
                <th>ID</th>
                <th class="avatar-cell">Avatar</th>
                <th>Email</th>
                <th>Nickname</th>
                <th>Role</th>
                <th>Created at</th>
              </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
              <tr>
                <td>
                  <label>
                    <input type="checkbox" name="user_ids[]"
                           value="<?= (int)$u['id'] ?>" class="user-checkbox" />
                    <span></span>
                  </label>
                </td>
                <td><?= (int)$u['id'] ?></td>
                <td class="avatar-cell">
                  <img
                    class="admin-user-avatar"
                    src="<?= htmlspecialchars(adminAvatarPath((int)($u['avatar_id'] ?? 1))) ?>"
                    alt=""
                    aria-hidden="true"
                  >
                </td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><?= htmlspecialchars($u['nickname'] ?: '—') ?></td>
                <td><?= $u['is_admin'] ? 'Admin' : 'User' ?></td>
                <td><?= htmlspecialchars($u['created_at']) ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>

          <div style="margin-top: 15px;">
            <button type="submit" class="btn red darken-1 waves-effect waves-light">
              Delete selected
              <i class="material-icons right">delete</i>
            </button>
          </div>
        </form>

      <?php endif; ?>

    </div>
  </div>
</div>

<script>
// Select-all checkbox
document.addEventListener('DOMContentLoaded', function() {
  const checkAll   = document.getElementById('check_all');
  const checkboxes = document.querySelectorAll('.user-checkbox');

  if (checkAll) {
    checkAll.addEventListener('change', function() {
      checkboxes.forEach(cb => cb.checked = checkAll.checked);
    });
  }
});
</script>

<?php
require 'templates/footer.php';
?>
