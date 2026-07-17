<?php
if (!isset($pageIsPublic)) {
    $pageIsPublic = false;
}
if (!isset($pageIsEmbedded)) {
    $pageIsEmbedded = false;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$localDevAuth = __DIR__ . '/../local_dev_auth.php';
if (file_exists($localDevAuth)) {
    require_once $localDevAuth;
    applyLocalDevLogin();
}

// UTF-8 Header setzen, bevor Output beginnt
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}

// Seiten, die OHNE Login erreichbar sind
$publicPages = ['login.php', 'register.php', 'forgot_password.php', 'reset_password.php','index.php'];

$currentPage = basename($_SERVER['PHP_SELF']);

// --- Navigation: Active Link (ohne "Du bist hier") ---
if (!function_exists('navActive')) {
    function navActive(string $file, string $currentPage): string {
        return $file === $currentPage ? 'active-nav' : '';
    }
}
if (!function_exists('navActiveAny')) {
    function navActiveAny(array $files, string $currentPage): string {
        return in_array($currentPage, $files, true) ? 'active-nav' : '';
    }
}
if (!function_exists('headerAvatarPath')) {
    function headerAvatarPath($avatarId): string {
        $safeId = max(1, min(25, (int)$avatarId));
        return sprintf('./images/avatars/avatar-%02d.png?v=5', $safeId);
    }
}

if (isset($_SESSION['user_id'])) {
    require_once __DIR__ . '/../config.php';
    try {
        $pdoForAccountStatus = createPdo();
        if (appUserIsDeactivated($pdoForAccountStatus, (int)$_SESSION['user_id'])) {
            session_unset();
            session_destroy();
            header('Location: login.php?deactivated=1');
            exit;
        }
        ensureUsersAvatarColumn($pdoForAccountStatus);
        $avatarStmt = $pdoForAccountStatus->prepare("SELECT COALESCE(avatar_id, 1) AS avatar_id FROM users WHERE id = :id LIMIT 1");
        $avatarStmt->execute(['id' => (int)$_SESSION['user_id']]);
        $avatarRow = $avatarStmt->fetch(PDO::FETCH_ASSOC);
        $_SESSION['avatar_id'] = max(1, min(25, (int)($avatarRow['avatar_id'] ?? ($_SESSION['avatar_id'] ?? 1))));
    } catch (Throwable $e) {
        // Do not block rendering if the status check cannot be completed.
    }
}

// Login-Schutz für alle anderen Seiten
if (!in_array($currentPage, $publicPages) && !isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title><?php echo $pageTitle ?? "Financial Accounting Site"; ?></title>

  <!-- jQuery -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

  <!-- Materialize CSS -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css" rel="stylesheet">

  <!-- Material Icons -->
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">

  <!-- Custom Stylesheet -->
  <link rel="stylesheet" type="text/css" href="templates/style.php?v=<?php echo time(); ?>">

  <?php if (!in_array($currentPage, $publicPages, true)): ?>
    <script src="calculator.js?v=<?php echo time(); ?>"></script>
    <script src="script.js?v=<?php echo time(); ?>"></script>
<?php endif; ?>


  <style>
    body {
      margin: 0;
      padding-top: <?php echo $pageIsEmbedded ? '0' : '70px'; ?>; /* nur Header */
    }

    /* Neuer kompakter Header */
	    .app-header {
	      display: flex;
	      align-items: center;
	      gap: 32px;
	      padding: 12px 40px;
	      background: white;
	      border-bottom: 1px solid #eee;
      position: fixed;
      top: 0;
      width: 100%;
      z-index: 1001;
    }

	    .header-left {
	      display: flex;
	      align-items: center;
	      gap: 15px;
	      flex: 0 0 auto;
	    }

    .logo {
      height: 45px;
    }

    .title {
      font-size: 20px;
      font-weight: 600;
      color: #009682;
      white-space: nowrap;
    }

	    .header-nav a {
	      text-decoration: none;
	      color: #009682;
	      font-size: 16px;
	      font-weight: 500;
	      white-space: nowrap;
	    }

	    .header-nav {
	      display: flex;
	      align-items: center;
	      justify-content: flex-end;
	      gap: 22px;
	      margin-left: auto;
	    }

    .header-nav a:hover {
      color: #009682;
    }

    /* Active Nav Link markieren */
    .header-nav a.active-nav {
      font-weight: 800;
      color: #009682;
      text-decoration: underline;
      text-underline-offset: 6px;
    }

    .header-nav a.profile-nav-link {
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }

    .profile-nav-avatar {
      width: 24px;
      height: 24px;
      border-radius: 50%;
      object-fit: cover;
      flex: 0 0 auto;
      box-shadow: 0 2px 6px rgba(15, 23, 42, 0.14);
    }

    .profile-nav-label {
      line-height: 1;
    }
  </style>
</head>
<body>

<!-- Navbar -->
<?php if (!$pageIsPublic && !$pageIsEmbedded): ?>
<header class="app-header">
  <div class="header-left">
    <a href="index.php" class="header-logo-link">
      <img src="images\kit_image.png" class="logo" alt="KIT Logo">
    </a>
    <span class="title">Financial Accounting & Corporate Carbon</span>
  </div>

  <div class="header-nav">
    <a class="<?= navActive('index.php', $currentPage) ?>" href="index.php">Home</a>
    <a class="<?= navActiveAny(['testKnowledge.php', 'basic.php', 'studentGame.php'], $currentPage) ?>" href="testKnowledge.php">Test your knowledge</a>
    <a class="<?= navActive('buildyourworld.php', $currentPage) ?>" href="buildyourworld.php">Build your world</a>
    <a class="<?= navActive('faq.php', $currentPage) ?>" href="faq.php">FAQ</a>

    <?php if (isset($_SESSION['user_id'])): ?>
      <a class="<?= navActive('profile.php', $currentPage) ?> profile-nav-link" href="profile.php">
        <img
          class="profile-nav-avatar"
          src="<?php echo htmlspecialchars(headerAvatarPath($_SESSION['avatar_id'] ?? 1)); ?>"
          alt=""
          aria-hidden="true"
        >
        <span class="profile-nav-label">Profile (<?php echo htmlspecialchars($_SESSION['email']); ?>)</span>
      </a>

      <?php if (!empty($_SESSION['is_admin'])): ?>
        <a class="<?= navActive('admin_users.php', $currentPage) ?>" href="admin_users.php">Admin</a>
      <?php endif; ?>

    <?php else: ?>
      <a class="<?= navActive('login.php', $currentPage) ?>" href="login.php">Login</a>
    <?php endif; ?>
  </div>
</header>
<?php endif; ?>

<!-- Mobile Sidenav (optional / Materialize) -->
<?php if (!$pageIsEmbedded): ?>
<ul class="sidenav" id="mobile-demo">
  <li><a href="index.php">Home</a></li>
  <li><a href="testKnowledge.php">Test your knowledge</a></li>
  <li><a href="buildyourworld.php">Build your world</a></li>
  <li><a href="faq.php">FAQ</a></li>
</ul>
<?php endif; ?>

<div class="main-content">
<!-- Ende von templates/header.php -->
