<?php
// profile.php

// Session & access protection
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/config.php';

try {
    $pdo = createPdo();
    ensureUsersNicknameColumn($pdo);
    ensureUsersAvatarColumn($pdo);
    ensureUsersDeactivatedColumn($pdo);
} catch (PDOException $e) {
    die("Database connection failed: " . htmlspecialchars($e->getMessage()));
}

// --- Load user data ---
$userId = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT email, nickname, avatar_id, created_at, password_hash, deactivated_at FROM users WHERE id = :id");
$stmt->execute(['id' => $userId]);
$userData = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$userData || !empty($userData['deactivated_at'])) {
    // If the user no longer exists in the database
    session_destroy();
    header('Location: login.php?deactivated=1');
    exit;
}

$email       = $userData['email'];
$nickname    = (string)($userData['nickname'] ?? '');
$avatarId    = max(1, min(25, (int)($userData['avatar_id'] ?? 1)));
$created_at  = $userData['created_at'];
$currentHash = $userData['password_hash'];
$createdLabel = $created_at;
try {
    $createdLabel = (new DateTime((string)$created_at))->format('d.m.Y H:i');
} catch (Throwable $e) {
    $createdLabel = (string)$created_at;
}

$avatarOptions = [
    1 => 'Cat',
    2 => 'Dog',
    3 => 'Goldfish',
    4 => 'Parrot',
    5 => 'Rabbit',
    6 => 'Horse',
    7 => 'Sheep',
    8 => 'Rooster',
    9 => 'Pig',
    10 => 'Cow',
    11 => 'Gorilla',
    12 => 'Snake',
    13 => 'Toucan',
    14 => 'Tiger',
    15 => 'Chameleon',
    16 => 'Zebra',
    17 => 'Giraffe',
    18 => 'Elephant',
    19 => 'Gazelle',
    20 => 'Lion',
    21 => 'Koala',
    22 => 'Kangaroo',
    23 => 'Emu',
    24 => 'Platypus',
    25 => 'Tasmanian Devil',
];

function profileAvatarPath(int $avatarId): string
{
    $safeId = max(1, min(25, $avatarId));
    return sprintf('./images/avatars/avatar-%02d.png?v=5', $safeId);
}

// --- Status messages ---
$successMsg = '';
$errorMsg   = '';

// --- Profile / password changes (form POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'change_password';

    if ($action === 'deactivate_account') {
        $upd = $pdo->prepare("
            UPDATE users
            SET deactivated_at = NOW(),
                reset_token = NULL,
                reset_expires = NULL
            WHERE id = :id
              AND deactivated_at IS NULL
        ");
        $upd->execute(['id' => $userId]);

        session_unset();
        session_destroy();
        header('Location: login.php?deactivated=1');
        exit;
    } elseif ($action === 'update_avatar') {
        $newAvatarId = (int)($_POST['avatar_id'] ?? 0);
        if ($newAvatarId < 1 || $newAvatarId > 25) {
            $errorMsg = "Please choose one of the available avatars.";
        } else {
            $upd = $pdo->prepare("UPDATE users SET avatar_id = :avatar_id WHERE id = :id");
            $upd->execute([
                'avatar_id' => $newAvatarId,
                'id' => $userId
            ]);
            $avatarId = $newAvatarId;
            $_SESSION['avatar_id'] = $newAvatarId;
            $successMsg = "Your avatar has been saved.";
        }
    } elseif ($action === 'update_nickname') {
        $newNickname = trim(preg_replace('/\s+/', ' ', (string)($_POST['nickname'] ?? '')));
        if ($newNickname !== '' && strlen($newNickname) > 80) {
            $errorMsg = "The nickname must not be longer than 80 characters.";
        } else {
            $upd = $pdo->prepare("UPDATE users SET nickname = :nickname WHERE id = :id");
            $upd->execute([
                'nickname' => $newNickname !== '' ? $newNickname : null,
                'id' => $userId
            ]);
            $nickname = $newNickname;
            $_SESSION['nickname'] = $newNickname;
            $successMsg = $newNickname !== ''
                ? "Your nickname has been saved."
                : "Your nickname has been removed.";
        }
    } else {
        $oldPassword  = $_POST['old_password'] ?? '';
        $newPassword  = $_POST['new_password'] ?? '';
        $newPassword2 = $_POST['new_password_confirm'] ?? '';

        // 1. Check current password
        if (!password_verify($oldPassword, $currentHash)) {
            $errorMsg = "The current password is incorrect.";
        } else {
            // 2. Check password confirmation
            if ($newPassword !== $newPassword2) {
                $errorMsg = "The new password and confirmation do not match.";
            } else {
                // 3. Check password quality
                if (strlen($newPassword) < 8) {
                    $errorMsg = "The new password must be at least 8 characters long.";
                } elseif (!preg_match('/[A-Za-z]/', $newPassword) || !preg_match('/\d/', $newPassword)) {
                    $errorMsg = "The new password must contain at least one letter and one number.";
                } else {
                    // 4. Save new password
                    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

                    $upd = $pdo->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
                    $upd->execute([
                        'hash' => $newHash,
                        'id'   => $userId
                    ]);

                    $successMsg  = "Your password has been changed successfully.";
                    // Keep the current hash in sync if the form is submitted again.
                    $currentHash = $newHash;
                }
            }
        }
    }
}

// Page title for header
$pageTitle = "Profile & Password";

// Include header
require 'templates/header.php';
?>

<style>
  .profile-shell {
    max-width: 980px;
    margin: 32px auto 56px;
    padding: 0 20px;
  }

  .profile-panel {
    background: #fff;
    border: 1px solid #dcebea;
    border-radius: 8px;
    box-shadow: 0 18px 45px rgba(17, 24, 39, 0.08);
    overflow: hidden;
  }

  .profile-hero {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    padding: 28px 32px;
    border-bottom: 1px solid #e5eeee;
    background: linear-gradient(135deg, #ffffff 0%, #f3fbfa 100%);
  }

  .profile-title {
    margin: 0;
    color: #182334;
    font-size: 28px;
    font-weight: 800;
    line-height: 1.15;
  }

  .profile-subtitle {
    margin: 8px 0 0;
    color: #607080;
    font-size: 15px;
  }

  .profile-logout {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 42px;
    padding: 0 18px;
    border: 1px solid #ffcdd2;
    border-radius: 8px;
    color: #c62828;
    font-weight: 800;
    background: #fff7f7;
  }

  .profile-logout:hover,
  .profile-logout:focus {
    background: #ffebee;
  }

  .profile-body {
    display: grid;
    grid-template-columns: 280px minmax(0, 1fr);
    gap: 0;
  }

  .profile-summary {
    padding: 28px 28px 32px;
    border-right: 1px solid #e5eeee;
    background: #fbfdfd;
  }

  .profile-avatar {
    display: block;
    width: 64px;
    height: 64px;
    margin-bottom: 18px;
    border-radius: 50%;
    background-color: #eef7f6;
    object-fit: cover;
    box-shadow: 0 10px 22px rgba(17, 24, 39, 0.18);
  }

  .profile-summary-label {
    margin: 18px 0 4px;
    color: #7a8794;
    font-size: 12px;
    font-weight: 800;
    text-transform: uppercase;
  }

  .profile-summary-value {
    color: #1f2937;
    font-size: 15px;
    font-weight: 700;
    overflow-wrap: anywhere;
  }

  .profile-settings {
    padding: 28px 32px 32px;
  }

  .profile-alert {
    margin: 0 0 18px;
    border-radius: 8px;
    box-shadow: none;
  }

  .settings-section {
    padding: 24px 0;
    border-top: 1px solid #edf2f2;
  }

  .settings-section:first-of-type {
    padding-top: 0;
    border-top: 0;
  }

  .settings-heading {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 8px;
  }

  .settings-icon {
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border-radius: 8px;
    background: #e7f6f4;
    color: #008776;
  }

  .settings-heading h2 {
    margin: 0;
    color: #1f2937;
    font-size: 18px;
    font-weight: 800;
  }

  .settings-copy {
    margin: 0 0 18px;
    color: #667685;
    font-size: 14px;
    line-height: 1.55;
  }

  .avatar-picker {
    display: grid;
    grid-template-columns: repeat(5, minmax(54px, 1fr));
    gap: 12px;
    margin: 18px 0 20px;
  }

  .avatar-choice {
    position: relative;
    display: grid;
    place-items: center;
    min-width: 0;
    cursor: pointer;
  }

  .avatar-choice input {
    position: absolute;
    opacity: 0;
    pointer-events: none;
  }

  .avatar-choice input[type="radio"] + .avatar-choice-preview {
    display: block;
    width: 58px;
    height: 58px;
    padding: 0;
    border-radius: 50%;
    background-color: #eef7f6;
    object-fit: cover;
    box-shadow: 0 8px 18px rgba(17, 24, 39, 0.14);
    outline: 3px solid transparent;
    outline-offset: 3px;
    transition: transform 160ms ease, outline-color 160ms ease, box-shadow 160ms ease;
  }

  .avatar-choice input[type="radio"] + .avatar-choice-preview::before,
  .avatar-choice input[type="radio"] + .avatar-choice-preview::after {
    display: none;
    content: none;
  }

  .avatar-choice:hover .avatar-choice-preview,
  .avatar-choice input:focus + .avatar-choice-preview {
    transform: translateY(-2px);
    box-shadow: 0 12px 24px rgba(17, 24, 39, 0.2);
  }

  .avatar-choice input:checked + .avatar-choice-preview {
    outline-color: #009982;
    box-shadow: 0 0 0 2px #ffffff, 0 0 0 6px rgba(0, 153, 130, 0.28), 0 12px 24px rgba(17, 24, 39, 0.16);
  }

  .profile-action {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 42px;
    padding: 0 18px;
    border: 0;
    border-radius: 8px;
    background: #009982;
    color: #fff;
    font-weight: 800;
    box-shadow: 0 8px 18px rgba(0, 153, 130, 0.18);
    cursor: pointer;
  }

  .profile-action:hover,
  .profile-action:focus {
    background: #008776;
  }

  .danger-zone {
    padding: 22px;
    border: 1px solid #f2c6c6;
    border-left: 5px solid #d93025;
    border-radius: 8px;
    background: #fffafa;
  }

  .danger-zone .settings-heading {
    margin-bottom: 10px;
  }

  .danger-zone .settings-icon {
    background: #ffebee;
    color: #c62828;
  }

  .danger-action {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 42px;
    padding: 0 18px;
    border: 0;
    border-radius: 8px;
    background: #d93025;
    color: #fff;
    font-weight: 800;
    box-shadow: 0 8px 18px rgba(217, 48, 37, 0.18);
    cursor: pointer;
  }

  .danger-action:hover,
  .danger-action:focus {
    background: #b3261e;
  }

  .profile-shell .input-field {
    margin-top: 22px;
    margin-bottom: 18px;
  }

  @media (max-width: 820px) {
    .profile-hero {
      align-items: flex-start;
      flex-direction: column;
      padding: 24px;
    }

    .profile-body {
      grid-template-columns: 1fr;
    }

    .profile-summary {
      border-right: 0;
      border-bottom: 1px solid #e5eeee;
    }

    .profile-settings {
      padding: 24px;
    }

    .avatar-picker {
      grid-template-columns: repeat(5, minmax(46px, 1fr));
      gap: 10px;
    }

    .avatar-choice-preview {
      width: 50px;
      height: 50px;
    }
  }
</style>

<div class="profile-shell">
  <div class="profile-panel">
    <div class="profile-hero">
      <div>
        <h1 class="profile-title">My Profile</h1>
        <p class="profile-subtitle">Manage your name, password, and account access.</p>
      </div>
      <a href="logout.php" class="profile-logout">
        <i class="material-icons">exit_to_app</i>
        Logout
      </a>
    </div>

    <div class="profile-body">
      <aside class="profile-summary">
        <img
          class="profile-avatar"
          src="<?= htmlspecialchars(profileAvatarPath($avatarId)) ?>"
          alt="<?= htmlspecialchars($avatarOptions[$avatarId] ?? 'Selected avatar') ?>"
        >

        <div class="profile-summary-label">E-Mail</div>
        <div class="profile-summary-value"><?= htmlspecialchars($email) ?></div>

        <div class="profile-summary-label">Leaderboard-Name</div>
        <div class="profile-summary-value">
          <?= $nickname !== '' ? htmlspecialchars($nickname) : '<span class="grey-text">Not set</span>' ?>
        </div>

        <div class="profile-summary-label">Created at</div>
        <div class="profile-summary-value"><?= htmlspecialchars($createdLabel) ?></div>
      </aside>

      <main class="profile-settings">
        <?php if ($successMsg): ?>
          <div class="profile-alert card-panel green lighten-4 green-text text-darken-4">
            <?= htmlspecialchars($successMsg) ?>
          </div>
        <?php endif; ?>

        <?php if ($errorMsg): ?>
          <div class="profile-alert card-panel red lighten-4 red-text text-darken-4">
            <?= htmlspecialchars($errorMsg) ?>
          </div>
        <?php endif; ?>

        <section class="settings-section">
          <div class="settings-heading">
            <span class="settings-icon"><i class="material-icons">face</i></span>
            <h2>Avatar</h2>
          </div>
          <p class="settings-copy">
            Choose one of the preset profile pictures. Your avatar is shown in your profile.
          </p>

          <form method="post" action="profile.php">
            <input type="hidden" name="action" value="update_avatar">
            <div class="avatar-picker" role="radiogroup" aria-label="Choose an avatar">
              <?php foreach ($avatarOptions as $optionId => $optionLabel): ?>
                <label class="avatar-choice" title="<?= htmlspecialchars($optionLabel) ?>">
                  <input
                    type="radio"
                    name="avatar_id"
                    value="<?= (int)$optionId ?>"
                    aria-label="<?= htmlspecialchars($optionLabel) ?>"
                    <?= $avatarId === (int)$optionId ? 'checked' : '' ?>
                  >
                  <img
                    class="avatar-choice-preview"
                    src="<?= htmlspecialchars(profileAvatarPath((int)$optionId)) ?>"
                    alt=""
                    aria-hidden="true"
                  >
                </label>
              <?php endforeach; ?>
            </div>

            <button class="profile-action" type="submit">
              Save avatar
              <i class="material-icons">face</i>
            </button>
          </form>
        </section>

        <section class="settings-section">
          <div class="settings-heading">
            <span class="settings-icon"><i class="material-icons">badge</i></span>
            <h2>Nickname</h2>
          </div>
          <p class="settings-copy">
            Optional. If you save a nickname, the Test your knowledge leaderboard will show only this name instead of your email address.
          </p>

          <form method="post" action="profile.php">
            <input type="hidden" name="action" value="update_nickname">
            <div class="input-field">
              <input id="nickname" name="nickname" type="text" maxlength="80" value="<?= htmlspecialchars($nickname) ?>">
              <label for="nickname" class="<?= $nickname !== '' ? 'active' : '' ?>">Nickname (optional)</label>
            </div>

            <button class="profile-action" type="submit">
              Save nickname
              <i class="material-icons">person</i>
            </button>
          </form>
        </section>

        <section class="settings-section">
          <div class="settings-heading">
            <span class="settings-icon"><i class="material-icons">lock</i></span>
            <h2>Change password</h2>
          </div>
          <p class="settings-copy">
            Enter your current password and choose a new password.
          </p>

          <form method="post" action="profile.php">
            <input type="hidden" name="action" value="change_password">

            <div class="input-field">
              <input id="old_password" name="old_password" type="password" required>
              <label for="old_password">Current password</label>
            </div>

            <div class="input-field">
              <input id="new_password" name="new_password" type="password" required>
              <label for="new_password">New password</label>
              <span class="helper-text">At least 8 characters, including at least one letter and one number.</span>
            </div>

            <div class="input-field">
              <input id="new_password_confirm" name="new_password_confirm" type="password" required>
              <label for="new_password_confirm">Repeat new password</label>
            </div>

            <button class="profile-action" type="submit">
              Change password
              <i class="material-icons">lock</i>
            </button>
          </form>
        </section>

        <section class="settings-section">
          <div class="danger-zone">
            <div class="settings-heading">
              <span class="settings-icon"><i class="material-icons">warning</i></span>
              <h2>Deactivate account</h2>
            </div>
            <p class="settings-copy">
              This will permanently deactivate your account. You will not be able to log in again.
              Your existing content will remain available.
            </p>

            <form method="post" action="profile.php" onsubmit="return confirm('Do you really want to permanently deactivate your account? You will not be able to log in again. Your content will remain available.');">
              <input type="hidden" name="action" value="deactivate_account">
              <button class="danger-action" type="submit">
                Deactivate account
                <i class="material-icons">block</i>
              </button>
            </form>
          </div>
        </section>
      </main>
    </div>
  </div>
</div>

<?php
// Include footer
require 'templates/footer.php';
?>
