<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$localDevAuth = __DIR__ . '/local_dev_auth.php';
if (file_exists($localDevAuth)) {
    require_once $localDevAuth;
    applyLocalDevLogin();
}
require_once __DIR__ . '/config.php';

// Auto-logout after inactivity (60 minutes)
$inactiveLimit = 3600; // seconds

// If inactivity timeout exceeded → logout
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $inactiveLimit)) {
    session_unset();
    session_destroy();
    header('Location: login.php?timeout=1');
    exit;
}

if (isset($_SESSION['user_id'])) {
    try {
        $pdo = createPdo();
        if (appUserIsDeactivated($pdo, (int)$_SESSION['user_id'])) {
            session_unset();
            session_destroy();
            header('Location: login.php?deactivated=1');
            exit;
        }
    } catch (Throwable $e) {
        // Keep the existing page flow if the database is temporarily unavailable.
    }
}

// If no login: redirect
// if (!isset($_SESSION['user_id'])) {
//     header('Location: login.php');
//     exit;
// }

// update activity timestamp
$_SESSION['last_activity'] = time();
