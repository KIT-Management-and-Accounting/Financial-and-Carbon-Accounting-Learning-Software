<?php
ob_start();
ini_set('display_errors', '0');
error_reporting(E_ALL);
register_shutdown_function(function () {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => 'error',
            'message' => $error['message'],
            'file' => basename($error['file']),
            'line' => $error['line']
        ]);
    }
});
session_start();
$localDevAuth = __DIR__ . '/local_dev_auth.php';
if (file_exists($localDevAuth)) {
    require_once $localDevAuth;
    applyLocalDevLogin();
}
require_once __DIR__ . '/config.php';

// API nur für eingeloggte Nutzer
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Not logged in']);
    exit;
}
$userId = (int)$_SESSION['user_id'];

try {
    $statusPdo = createPdo();
    if (appUserIsDeactivated($statusPdo, $userId)) {
        session_unset();
        session_destroy();
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'error', 'message' => 'account_deactivated']);
        exit;
    }
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'error', 'message' => 'account_status_check_failed']);
    exit;
}

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

$json    = file_get_contents("php://input");
$input   = json_decode($json, true);
if (!is_array($input)) {
    $input = [];
}
$command = $input['command'] ?? '';

// Challenge sheets can be persisted for the logged-in user. If the server API
// fails, testKnowledge.php still keeps a browser-local fallback.
$challengeStorageEnabled = true;
if (!$challengeStorageEnabled) {
    switch ($command) {
        case "getChallengeSheets":
            echo json_encode([
                'status' => 'success',
                'sheets' => []
            ]);
            exit;

        case "getChallengeSheet":
        case "getChallengeSheetByCode":
            echo json_encode([
                'status' => 'error',
                'message' => 'challenge_account_storage_disabled'
            ]);
            exit;

        case "saveChallengeSheet":
        case "deleteChallengeSheet":
            echo json_encode([
                'status' => 'error',
                'message' => 'challenge_account_storage_disabled'
            ]);
            exit;
    }
}

// kleine Hilfsfunktion für Invite-Code
function generateInviteToken($length = 8) {
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $token = '';
    $max = strlen($alphabet) - 1;
    for ($i = 0; $i < $length; $i++) {
        $token .= $alphabet[mt_rand(0, $max)];
    }
    return $token;
}

function generateChallengeCode($length = 8) {
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    $max = strlen($alphabet) - 1;
    for ($i = 0; $i < $length; $i++) {
        $code .= $alphabet[random_int(0, $max)];
    }
    return $code;
}

function decodeChallengePayload($payload) {
    if (is_array($payload)) {
        return $payload;
    }
    $decoded = json_decode((string)$payload, true);
    return is_array($decoded) ? $decoded : ['version' => 1, 'rows' => []];
}

function payloadChallengeCode($payload) {
    return strtoupper(preg_replace('/[^A-Z0-9]/', '', (string)($payload['shareCode'] ?? $payload['share_code'] ?? '')));
}

function tableColumnExists(PDO $pdo, $table, $column) {
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$table);
    $column = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$column);
    if ($table === '' || $column === '') {
        return false;
    }

    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `$table` LIKE " . $pdo->quote($column));
        return (bool)$stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return false;
    }
}

function tableExists(PDO $pdo, $table) {
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$table);
    if ($table === '') {
        return false;
    }

    try {
        $stmt = $pdo->query("SHOW TABLES LIKE " . $pdo->quote($table));
        return (bool)$stmt->fetch(PDO::FETCH_NUM);
    } catch (Exception $e) {
        return false;
    }
}

function ensureWorldTables(PDO $pdo) {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS worlds (
            id INT NOT NULL AUTO_INCREMENT,
            name VARCHAR(255) NOT NULL,
            created_by_user_id INT NULL,
            is_multi_user TINYINT(1) NOT NULL DEFAULT 0,
            invite_token VARCHAR(64) DEFAULT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY worlds_created_by_idx (created_by_user_id),
            KEY worlds_invite_idx (invite_token)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS world_users (
            world_id INT NOT NULL,
            user_id INT NOT NULL,
            role VARCHAR(50) NOT NULL DEFAULT 'member',
            joined_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (world_id, user_id),
            KEY world_users_user_idx (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    if (!tableColumnExists($pdo, 'worlds', 'created_by_user_id')) {
        $pdo->exec("ALTER TABLE worlds ADD COLUMN created_by_user_id INT NULL");
    }
    if (!tableColumnExists($pdo, 'worlds', 'is_multi_user')) {
        $pdo->exec("ALTER TABLE worlds ADD COLUMN is_multi_user TINYINT(1) NOT NULL DEFAULT 0");
    }
    if (!tableColumnExists($pdo, 'worlds', 'invite_token')) {
        $pdo->exec("ALTER TABLE worlds ADD COLUMN invite_token VARCHAR(64) DEFAULT NULL");
    }
    if (!tableColumnExists($pdo, 'worlds', 'created_at')) {
        $pdo->exec("ALTER TABLE worlds ADD COLUMN created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP");
    }
    if (!tableColumnExists($pdo, 'world_users', 'role')) {
        $pdo->exec("ALTER TABLE world_users ADD COLUMN role VARCHAR(50) NOT NULL DEFAULT 'member'");
    }
    if (!tableColumnExists($pdo, 'world_users', 'joined_at')) {
        $pdo->exec("ALTER TABLE world_users ADD COLUMN joined_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP");
    }
}

function challengeShareCodeColumnExists(PDO $pdo) {
    return tableColumnExists($pdo, 'challenge_sheets', 'share_code');
}

function challengeCodeExists(PDO $pdo, $code) {
    $code = strtoupper(preg_replace('/[^A-Z0-9]/', '', $code));
    if ($code === '') {
        return false;
    }

    $hasShareCodeColumn = challengeShareCodeColumnExists($pdo);
    $stmt = $pdo->query($hasShareCodeColumn
        ? "SELECT share_code, payload FROM challenge_sheets"
        : "SELECT payload FROM challenge_sheets"
    );
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $rowCode = $hasShareCodeColumn
            ? strtoupper(preg_replace('/[^A-Z0-9]/', '', (string)($row['share_code'] ?? '')))
            : '';
        $rowCode = $rowCode ?: payloadChallengeCode(decodeChallengePayload($row['payload'] ?? ''));
        if ($rowCode === $code) {
            return true;
        }
    }

    return false;
}

function uniqueChallengeCode(PDO $pdo) {
    do {
        $code = generateChallengeCode(8);
    } while (challengeCodeExists($pdo, $code));

    return $code;
}

function ensureChallengeSheetsTable(PDO $pdo) {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS challenge_sheets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            name VARCHAR(120) NOT NULL,
            share_code VARCHAR(16) DEFAULT NULL,
            payload LONGTEXT NOT NULL,
            is_assessment TINYINT(1) NOT NULL DEFAULT 0,
            assessment_published_at DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            INDEX idx_challenge_sheets_user (user_id),
            INDEX idx_challenge_sheets_share_code (share_code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    if (!tableColumnExists($pdo, 'challenge_sheets', 'share_code')) {
        $pdo->exec("ALTER TABLE challenge_sheets ADD COLUMN share_code VARCHAR(16) DEFAULT NULL");
        $pdo->exec("ALTER TABLE challenge_sheets ADD INDEX idx_challenge_sheets_share_code (share_code)");
    }
    if (!tableColumnExists($pdo, 'challenge_sheets', 'is_assessment')) {
        $pdo->exec("ALTER TABLE challenge_sheets ADD COLUMN is_assessment TINYINT(1) NOT NULL DEFAULT 0");
    }
    if (!tableColumnExists($pdo, 'challenge_sheets', 'assessment_published_at')) {
        $pdo->exec("ALTER TABLE challenge_sheets ADD COLUMN assessment_published_at DATETIME DEFAULT NULL");
    }

    $hasShareCodeColumn = challengeShareCodeColumnExists($pdo);
    $stmt = $pdo->query($hasShareCodeColumn
        ? "SELECT id, share_code, payload FROM challenge_sheets"
        : "SELECT id, payload FROM challenge_sheets"
    );
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $payload = decodeChallengePayload($row['payload'] ?? '');
        $code = $hasShareCodeColumn
            ? strtoupper(preg_replace('/[^A-Z0-9]/', '', (string)($row['share_code'] ?? '')))
            : '';
        $code = $code ?: payloadChallengeCode($payload);
        if ($code === '') {
            $code = uniqueChallengeCode($pdo);
        }

        if (payloadChallengeCode($payload) === '') {
            $payload['shareCode'] = $code;
            if ($hasShareCodeColumn) {
                $update = $pdo->prepare("UPDATE challenge_sheets SET share_code = :share_code, payload = :payload, updated_at = NOW() WHERE id = :id");
                $update->execute([
                    ':share_code' => $code,
                    ':payload' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                    ':id' => (int)$row['id']
                ]);
            } else {
                $update = $pdo->prepare("UPDATE challenge_sheets SET payload = :payload, updated_at = NOW() WHERE id = :id");
                $update->execute([
                    ':payload' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                    ':id' => (int)$row['id']
                ]);
            }
        }
    }
}

function ensureChallengeSubmissionTable(PDO $pdo) {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS challenge_submissions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            sheet_id INT NOT NULL,
            user_id INT NOT NULL,
            score_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
            correct_count INT NOT NULL DEFAULT 0,
            total_count INT NOT NULL DEFAULT 0,
            stars TINYINT NOT NULL DEFAULT 0,
            submitted_at DATETIME NOT NULL,
            UNIQUE KEY uniq_challenge_submission_user (sheet_id, user_id),
            INDEX idx_challenge_submission_sheet (sheet_id),
            INDEX idx_challenge_submission_score (sheet_id, score_percent, correct_count, submitted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

function normalizeChallengePayload($payload) {
    if (!is_array($payload)) {
        return null;
    }

    $rows = $payload['rows'] ?? null;
    if (!is_array($rows) || count($rows) < 4) {
        return null;
    }

    $normalizedRows = [];
    foreach ($rows as $row) {
        if (!is_array($row)) {
            return null;
        }
        $normalizedRow = array_slice($row, 0, 32);
        while (count($normalizedRow) < 32) {
            $normalizedRow[] = '';
        }
        $normalizedRows[] = array_map(static function ($value) {
            return $value === null ? '' : (string)$value;
        }, $normalizedRow);
    }

    return [
        'version' => 1,
        'updatedAt' => date('c'),
        'rows' => $normalizedRows
    ];
}

function normalizeScoreValue($value) {
    $s = trim((string)$value);
    if ($s === '') {
        return '';
    }
    $s = str_replace(["\xc2\xa0", ' ', '€'], '', $s);
    if (strpos($s, ',') !== false && strpos($s, '.') !== false) {
        $s = str_replace('.', '', $s);
        $s = str_replace(',', '.', $s);
    } elseif (strpos($s, ',') !== false) {
        $s = str_replace(',', '.', $s);
    } elseif (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $s)) {
        $s = str_replace('.', '', $s);
    }
    if (!is_numeric($s)) {
        return $s;
    }
    $number = (float)$s;
    return rtrim(rtrim(number_format($number, 6, '.', ''), '0'), '.');
}

function evaluateChallengeSubmission($solutionPayload, $answerPayload) {
    $solutionRows = is_array($solutionPayload['rows'] ?? null) ? $solutionPayload['rows'] : [];
    $answerRows = is_array($answerPayload['rows'] ?? null) ? $answerPayload['rows'] : [];
    $lastTransactionIndex = max(0, count($solutionRows) - 3);
    $correct = 0;
    $total = 0;

    for ($rowIndex = 1; $rowIndex < $lastTransactionIndex; $rowIndex++) {
        $solutionRow = is_array($solutionRows[$rowIndex] ?? null) ? $solutionRows[$rowIndex] : [];
        $answerRow = is_array($answerRows[$rowIndex] ?? null) ? $answerRows[$rowIndex] : [];
        for ($col = 1; $col <= 31; $col++) {
            $expected = normalizeScoreValue($solutionRow[$col] ?? '');
            if ($expected === '') {
                continue;
            }
            $total++;
            $actual = normalizeScoreValue($answerRow[$col] ?? '');
            if ($actual !== '' && $actual === $expected) {
                $correct++;
            }
        }
    }

    $percent = $total > 0 ? round(($correct / $total) * 100, 2) : 0;
    $stars = 0;
    if ($percent == 100.0) {
        $stars = 3;
    } elseif ($percent > 75.0) {
        $stars = 2;
    } elseif ($percent > 50.0) {
        $stars = 1;
    }

    return [
        'correct_count' => $correct,
        'total_count' => $total,
        'score_percent' => $percent,
        'stars' => $stars
    ];
}

function getChallengeLeaderboard(PDO $pdo, $sheetId, $currentUserId = null) {
    $stmt = $pdo->prepare("
        SELECT
            cs.user_id,
            cs.score_percent,
            cs.correct_count,
            cs.total_count,
            cs.stars,
            cs.submitted_at,
            COALESCE(u.avatar_id, 1) AS avatar_id,
            COALESCE(NULLIF(u.nickname, ''), NULLIF(u.email, ''), CONCAT('User ', cs.user_id)) AS display_name
        FROM challenge_submissions cs
        LEFT JOIN users u ON u.id = cs.user_id
        WHERE cs.sheet_id = :sheet_id
        ORDER BY cs.score_percent DESC, cs.correct_count DESC, cs.submitted_at ASC, cs.id ASC
    ");
    $stmt->execute([':sheet_id' => (int)$sheetId]);
    $rank = 0;
    $items = [];
    $currentRank = null;
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $rank++;
        $item = [
            'rank' => $rank,
            'user_id' => (int)$row['user_id'],
            'name' => (string)$row['display_name'],
            'avatar_id' => (int)$row['avatar_id'],
            'score_percent' => (float)$row['score_percent'],
            'correct_count' => (int)$row['correct_count'],
            'total_count' => (int)$row['total_count'],
            'stars' => (int)$row['stars'],
            'submitted_at' => $row['submitted_at']
        ];
        if ($currentUserId !== null && (int)$row['user_id'] === (int)$currentUserId) {
            $currentRank = $rank;
            $item['is_current_user'] = true;
        }
        $items[] = $item;
    }

    return [
        'items' => $items,
        'current_rank' => $currentRank,
        'total_players' => count($items)
    ];
}

function getAllTimeChallengeLeaderboard(PDO $pdo, $currentUserId = null) {
    $totalStmt = $pdo->query("
        SELECT COUNT(*)
        FROM challenge_sheets
        WHERE is_assessment = 1
    ");
    $totalChallenges = (int)$totalStmt->fetchColumn();

    $stmt = $pdo->query("
        SELECT
            cs.user_id,
            SUM(cs.score_percent) AS total_score,
            AVG(cs.score_percent) AS average_score,
            SUM(cs.correct_count) AS correct_count,
            SUM(cs.total_count) AS total_count,
            SUM(cs.stars) AS stars,
            COUNT(DISTINCT cs.sheet_id) AS completed_count,
            MAX(cs.submitted_at) AS last_submitted_at,
            COALESCE(u.avatar_id, 1) AS avatar_id,
            COALESCE(NULLIF(u.nickname, ''), NULLIF(u.email, ''), CONCAT('User ', cs.user_id)) AS display_name
        FROM challenge_submissions cs
        JOIN challenge_sheets sh ON sh.id = cs.sheet_id AND sh.is_assessment = 1
        LEFT JOIN users u ON u.id = cs.user_id
        GROUP BY cs.user_id, u.nickname, u.email, u.avatar_id
        ORDER BY total_score DESC, completed_count DESC, average_score DESC, correct_count DESC, last_submitted_at ASC, cs.user_id ASC
    ");

    $rank = 0;
    $items = [];
    $currentRank = null;
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $rank++;
        $item = [
            'rank' => $rank,
            'user_id' => (int)$row['user_id'],
            'name' => (string)$row['display_name'],
            'avatar_id' => (int)$row['avatar_id'],
            'total_score' => (float)$row['total_score'],
            'average_score' => (float)$row['average_score'],
            'correct_count' => (int)$row['correct_count'],
            'total_count' => (int)$row['total_count'],
            'stars' => (int)$row['stars'],
            'completed_count' => (int)$row['completed_count'],
            'total_challenges' => $totalChallenges,
            'max_score' => $totalChallenges * 100,
            'last_submitted_at' => $row['last_submitted_at']
        ];
        if ($currentUserId !== null && (int)$row['user_id'] === (int)$currentUserId) {
            $currentRank = $rank;
            $item['is_current_user'] = true;
        }
        $items[] = $item;
    }

    return [
        'items' => $items,
        'current_rank' => $currentRank,
        'total_players' => count($items),
        'total_challenges' => $totalChallenges,
        'max_score' => $totalChallenges * 100
    ];
}

function findChallengeSheetByCode(PDO $pdo, $shareCode) {
    $shareCode = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string)$shareCode));
    if ($shareCode === '') {
        return null;
    }

    $hasShareCodeColumn = challengeShareCodeColumnExists($pdo);
    if ($hasShareCodeColumn) {
        $stmt = $pdo->prepare("
            SELECT id, user_id, name, share_code, payload, is_assessment, assessment_published_at, created_at, updated_at
            FROM challenge_sheets
            WHERE share_code = :share_code
            LIMIT 1
        ");
        $stmt->execute([':share_code' => $shareCode]);
        $sheet = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($sheet) {
            return $sheet;
        }
    }

    $stmt = $pdo->query("SELECT id, user_id, name, share_code, payload, is_assessment, assessment_published_at, created_at, updated_at FROM challenge_sheets");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $candidate) {
        $payload = decodeChallengePayload($candidate['payload'] ?? '');
        $candidateCode = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string)($candidate['share_code'] ?? ''))) ?: payloadChallengeCode($payload);
        if ($candidateCode === $shareCode) {
            $candidate['share_code'] = $candidateCode;
            return $candidate;
        }
    }

    return null;
}

try {
    $pdo = createPdo();
    ensureUsersNicknameColumn($pdo);
    ensureUsersAvatarColumn($pdo);

    switch ($command) {

        /* ---------------------------------------------------------
         * Challenge Sheets – eigene Test-your-knowledge Sheets
         * --------------------------------------------------------- */
        case "getChallengeSheets":
            try {
                ensureChallengeSheetsTable($pdo);
                $stmt = $pdo->prepare("
                    SELECT id, name, share_code, payload, is_assessment, assessment_published_at, created_at, updated_at
                    FROM challenge_sheets
                    WHERE user_id = :uid
                    ORDER BY updated_at DESC, id DESC
                ");
                $stmt->execute([':uid' => $userId]);
                $sheets = array_map(static function ($sheet) {
                    $payload = decodeChallengePayload($sheet['payload'] ?? '');
                    $sheet['share_code'] = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string)($sheet['share_code'] ?? ''))) ?: payloadChallengeCode($payload);
                    $sheet['is_assessment'] = (int)($sheet['is_assessment'] ?? 0);
                    unset($sheet['payload']);
                    return $sheet;
                }, $stmt->fetchAll(PDO::FETCH_ASSOC));
                echo json_encode([
                    'status' => 'success',
                    'sheets' => $sheets
                ]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
            }
            break;

        case "getChallengeSheet":
            try {
                ensureChallengeSheetsTable($pdo);
                $sheetId = (int)($input['sheetId'] ?? 0);
                if ($sheetId <= 0) {
                    echo json_encode(['status' => 'error', 'message' => 'invalid_sheet_id']);
                    break;
                }

                $stmt = $pdo->prepare("
                    SELECT id, name, share_code, payload, is_assessment, assessment_published_at, created_at, updated_at
                    FROM challenge_sheets
                    WHERE id = :id AND user_id = :uid
                    LIMIT 1
                ");
                $stmt->execute([':id' => $sheetId, ':uid' => $userId]);
                $sheet = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$sheet) {
                    echo json_encode(['status' => 'error', 'message' => 'not_found']);
                    break;
                }

                $payload = decodeChallengePayload($sheet['payload']);
                $shareCode = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string)($sheet['share_code'] ?? ''))) ?: payloadChallengeCode($payload);
                if ($shareCode === '') {
                    $shareCode = uniqueChallengeCode($pdo);
                    $payload['shareCode'] = $shareCode;
                    $update = $pdo->prepare("UPDATE challenge_sheets SET share_code = :share_code, payload = :payload, updated_at = NOW() WHERE id = :id AND user_id = :uid");
                    $update->execute([
                        ':share_code' => $shareCode,
                        ':payload' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                        ':id' => $sheetId,
                        ':uid' => $userId
                    ]);
                }
                $sheet['share_code'] = $shareCode;
                $sheet['is_assessment'] = (int)($sheet['is_assessment'] ?? 0);
                unset($sheet['payload']);
                $payload['shareCode'] = $shareCode;
                $sheet['payload'] = $payload ?: ['version' => 1, 'rows' => []];
                echo json_encode(['status' => 'success', 'sheet' => $sheet]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
            }
            break;

        case "getChallengeSheetByCode":
            try {
                ensureChallengeSheetsTable($pdo);
                ensureChallengeSubmissionTable($pdo);
                $shareCode = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string)($input['shareCode'] ?? '')));
                if ($shareCode === '') {
                    echo json_encode(['status' => 'error', 'message' => 'empty_share_code']);
                    break;
                }

                $sheet = findChallengeSheetByCode($pdo, $shareCode);
                if (!$sheet) {
                    echo json_encode(['status' => 'error', 'message' => 'not_found']);
                    break;
                }

                $payload = decodeChallengePayload($sheet['payload']);
                $sheet['share_code'] = $sheet['share_code'] ?: payloadChallengeCode($payload);
                $sheet['is_assessment'] = (int)($sheet['is_assessment'] ?? 0);
                unset($sheet['payload']);
                $payload['shareCode'] = $sheet['share_code'];
                $sheet['payload'] = $payload ?: ['version' => 1, 'rows' => []];

                $submission = null;
                if ($sheet['is_assessment']) {
                    $submittedStmt = $pdo->prepare("
                        SELECT score_percent, correct_count, total_count, stars, submitted_at
                        FROM challenge_submissions
                        WHERE sheet_id = :sheet_id AND user_id = :uid
                        LIMIT 1
                    ");
                    $submittedStmt->execute([':sheet_id' => (int)$sheet['id'], ':uid' => $userId]);
                    $submission = $submittedStmt->fetch(PDO::FETCH_ASSOC) ?: null;
                    if ($submission) {
                        $submission['score_percent'] = (float)$submission['score_percent'];
                        $submission['correct_count'] = (int)$submission['correct_count'];
                        $submission['total_count'] = (int)$submission['total_count'];
                        $submission['stars'] = (int)$submission['stars'];
                    }
                    $sheet['already_submitted'] = (bool)$submission;
                    $sheet['submission'] = $submission;
                    $sheet['leaderboard'] = getChallengeLeaderboard($pdo, (int)$sheet['id'], $userId);
                } else {
                    $sheet['already_submitted'] = false;
                    $sheet['submission'] = null;
                    $sheet['leaderboard'] = ['items' => [], 'current_rank' => null, 'total_players' => 0];
                }
                echo json_encode(['status' => 'success', 'sheet' => $sheet]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
            }
            break;

        case "saveChallengeSheet":
            try {
                ensureChallengeSheetsTable($pdo);
                $hasShareCodeColumn = challengeShareCodeColumnExists($pdo);
                $sheetId = (int)($input['sheetId'] ?? 0);
                $name = trim((string)($input['name'] ?? ''));
                $payload = normalizeChallengePayload($input['payload'] ?? null);

                if ($name === '') {
                    $name = 'Untitled challenge';
                }
                if (function_exists('mb_strlen') && mb_strlen($name) > 120) {
                    $name = mb_substr($name, 0, 120);
                } elseif (!function_exists('mb_strlen') && strlen($name) > 120) {
                    $name = substr($name, 0, 120);
                }
                if (!$payload) {
                    echo json_encode(['status' => 'error', 'message' => 'invalid_payload']);
                    break;
                }

                $shareCode = '';
                $isAssessment = 0;
                if ($sheetId > 0) {
                    $existingStmt = $pdo->prepare("
                        SELECT share_code, payload, is_assessment
                        FROM challenge_sheets
                        WHERE id = :id AND user_id = :uid
                        LIMIT 1
                    ");
                    $existingStmt->execute([':id' => $sheetId, ':uid' => $userId]);
                    $existing = $existingStmt->fetch(PDO::FETCH_ASSOC);
                    if ($existing) {
                        $existingPayload = decodeChallengePayload($existing['payload'] ?? '');
                        $shareCode = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string)($existing['share_code'] ?? ''))) ?: payloadChallengeCode($existingPayload);
                        $isAssessment = (int)($existing['is_assessment'] ?? 0);
                    }
                }
                if ($shareCode === '') {
                    $shareCode = uniqueChallengeCode($pdo);
                }
                $payload['shareCode'] = $shareCode;
                $encodedPayload = json_encode($payload, JSON_UNESCAPED_UNICODE);

                if ($sheetId > 0) {
                    if ($hasShareCodeColumn) {
                        $stmt = $pdo->prepare("
                            UPDATE challenge_sheets
                            SET name = :name, share_code = :share_code, payload = :payload, updated_at = NOW()
                            WHERE id = :id AND user_id = :uid
                        ");
                        $stmt->execute([
                            ':name' => $name,
                            ':share_code' => $shareCode,
                            ':payload' => $encodedPayload,
                            ':id' => $sheetId,
                            ':uid' => $userId
                        ]);
                    } else {
                        $stmt = $pdo->prepare("
                            UPDATE challenge_sheets
                            SET name = :name, payload = :payload, updated_at = NOW()
                            WHERE id = :id AND user_id = :uid
                        ");
                        $stmt->execute([
                            ':name' => $name,
                            ':payload' => $encodedPayload,
                            ':id' => $sheetId,
                            ':uid' => $userId
                        ]);
                    }

                    if ($stmt->rowCount() === 0) {
                        $check = $pdo->prepare("SELECT id FROM challenge_sheets WHERE id = :id AND user_id = :uid");
                        $check->execute([':id' => $sheetId, ':uid' => $userId]);
                        if (!$check->fetchColumn()) {
                            echo json_encode(['status' => 'error', 'message' => 'not_found']);
                            break;
                        }
                    }
                } else {
                    if ($hasShareCodeColumn) {
                        $stmt = $pdo->prepare("
                            INSERT INTO challenge_sheets (user_id, name, share_code, payload, created_at, updated_at)
                            VALUES (:uid, :name, :share_code, :payload, NOW(), NOW())
                        ");
                        $stmt->execute([
                            ':uid' => $userId,
                            ':name' => $name,
                            ':share_code' => $shareCode,
                            ':payload' => $encodedPayload
                        ]);
                    } else {
                        $stmt = $pdo->prepare("
                            INSERT INTO challenge_sheets (user_id, name, payload, created_at, updated_at)
                            VALUES (:uid, :name, :payload, NOW(), NOW())
                        ");
                        $stmt->execute([
                            ':uid' => $userId,
                            ':name' => $name,
                            ':payload' => $encodedPayload
                        ]);
                    }
                    $sheetId = (int)$pdo->lastInsertId();
                }

                echo json_encode([
                    'status' => 'success',
                    'sheet' => [
                        'id' => $sheetId,
                        'name' => $name,
                        'share_code' => $shareCode,
                        'is_assessment' => $isAssessment,
                        'payload' => $payload
                    ]
                ]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
            }
            break;

        case "deleteChallengeSheet":
            try {
                ensureChallengeSheetsTable($pdo);
                ensureChallengeSubmissionTable($pdo);
                $sheetId = (int)($input['sheetId'] ?? 0);
                if ($sheetId <= 0) {
                    echo json_encode(['status' => 'error', 'message' => 'invalid_sheet_id']);
                    break;
                }

                $deleteSubmissions = $pdo->prepare("
                    DELETE cs
                    FROM challenge_submissions cs
                    JOIN challenge_sheets sh ON sh.id = cs.sheet_id
                    WHERE sh.id = :id AND sh.user_id = :uid
                ");
                $deleteSubmissions->execute([':id' => $sheetId, ':uid' => $userId]);

                $stmt = $pdo->prepare("DELETE FROM challenge_sheets WHERE id = :id AND user_id = :uid");
                $stmt->execute([':id' => $sheetId, ':uid' => $userId]);
                echo json_encode(['status' => 'success', 'deleted' => $stmt->rowCount() > 0]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
            }
            break;

        case "setChallengeAssessment":
            try {
                ensureChallengeSheetsTable($pdo);
                ensureChallengeSubmissionTable($pdo);
                if (empty($_SESSION['is_admin'])) {
                    http_response_code(403);
                    echo json_encode(['status' => 'error', 'message' => 'admin_required']);
                    break;
                }

                $sheetId = (int)($input['sheetId'] ?? 0);
                $enabled = !empty($input['enabled']) ? 1 : 0;
                if ($sheetId <= 0) {
                    echo json_encode(['status' => 'error', 'message' => 'invalid_sheet_id']);
                    break;
                }

                $stmt = $pdo->prepare("
                    SELECT id, name, share_code, payload, is_assessment, assessment_published_at, created_at, updated_at
                    FROM challenge_sheets
                    WHERE id = :id AND user_id = :uid
                    LIMIT 1
                ");
                $stmt->execute([':id' => $sheetId, ':uid' => $userId]);
                $sheet = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$sheet) {
                    echo json_encode(['status' => 'error', 'message' => 'not_found']);
                    break;
                }

                $payload = decodeChallengePayload($sheet['payload']);
                $shareCode = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string)($sheet['share_code'] ?? ''))) ?: payloadChallengeCode($payload);
                if ($shareCode === '') {
                    $shareCode = uniqueChallengeCode($pdo);
                    $payload['shareCode'] = $shareCode;
                }
                $payload['shareCode'] = $shareCode;

                $update = $pdo->prepare("
                    UPDATE challenge_sheets
                    SET share_code = :share_code,
                        payload = :payload,
                        is_assessment = :enabled,
                        assessment_published_at = " . ($enabled ? "COALESCE(assessment_published_at, NOW())" : "NULL") . ",
                        updated_at = NOW()
                    WHERE id = :id AND user_id = :uid
                ");
                $update->execute([
                    ':share_code' => $shareCode,
                    ':payload' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                    ':enabled' => $enabled,
                    ':id' => $sheetId,
                    ':uid' => $userId
                ]);

                echo json_encode([
                    'status' => 'success',
                    'sheet' => [
                        'id' => $sheetId,
                        'name' => $sheet['name'],
                        'share_code' => $shareCode,
                        'is_assessment' => $enabled,
                        'assessment_published_at' => $enabled ? ($sheet['assessment_published_at'] ?: date('Y-m-d H:i:s')) : null,
                        'payload' => $payload
                    ]
                ]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
            }
            break;

        case "submitChallengeAssessment":
            try {
                ensureChallengeSheetsTable($pdo);
                ensureChallengeSubmissionTable($pdo);
                $shareCode = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string)($input['shareCode'] ?? '')));
                $answerPayload = normalizeChallengePayload($input['payload'] ?? null);
                if ($shareCode === '') {
                    echo json_encode(['status' => 'error', 'message' => 'empty_share_code']);
                    break;
                }
                if (!$answerPayload) {
                    echo json_encode(['status' => 'error', 'message' => 'invalid_payload']);
                    break;
                }

                $sheet = findChallengeSheetByCode($pdo, $shareCode);
                if (!$sheet || empty($sheet['is_assessment'])) {
                    echo json_encode(['status' => 'error', 'message' => 'assessment_not_found']);
                    break;
                }

                $existingStmt = $pdo->prepare("
                    SELECT score_percent, correct_count, total_count, stars, submitted_at
                    FROM challenge_submissions
                    WHERE sheet_id = :sheet_id AND user_id = :uid
                    LIMIT 1
                ");
                $existingStmt->execute([':sheet_id' => (int)$sheet['id'], ':uid' => $userId]);
                $existing = $existingStmt->fetch(PDO::FETCH_ASSOC);
                if ($existing) {
                    $existing['score_percent'] = (float)$existing['score_percent'];
                    $existing['correct_count'] = (int)$existing['correct_count'];
                    $existing['total_count'] = (int)$existing['total_count'];
                    $existing['stars'] = (int)$existing['stars'];
                    echo json_encode([
                        'status' => 'error',
                        'message' => 'already_submitted',
                        'submission' => $existing,
                        'leaderboard' => getChallengeLeaderboard($pdo, (int)$sheet['id'], $userId),
                        'all_time_leaderboard' => getAllTimeChallengeLeaderboard($pdo, $userId)
                    ]);
                    break;
                }

                $score = evaluateChallengeSubmission(decodeChallengePayload($sheet['payload'] ?? ''), $answerPayload);
                $insert = $pdo->prepare("
                    INSERT INTO challenge_submissions (sheet_id, user_id, score_percent, correct_count, total_count, stars, submitted_at)
                    VALUES (:sheet_id, :uid, :score_percent, :correct_count, :total_count, :stars, NOW())
                ");
                $insert->execute([
                    ':sheet_id' => (int)$sheet['id'],
                    ':uid' => $userId,
                    ':score_percent' => $score['score_percent'],
                    ':correct_count' => $score['correct_count'],
                    ':total_count' => $score['total_count'],
                    ':stars' => $score['stars']
                ]);

                $submission = $score;
                $submission['submitted_at'] = date('Y-m-d H:i:s');
                echo json_encode([
                    'status' => 'success',
                    'submission' => $submission,
                    'leaderboard' => getChallengeLeaderboard($pdo, (int)$sheet['id'], $userId),
                    'all_time_leaderboard' => getAllTimeChallengeLeaderboard($pdo, $userId),
                    'sheet' => [
                        'id' => (int)$sheet['id'],
                        'name' => $sheet['name'],
                        'share_code' => $sheet['share_code'] ?: $shareCode,
                        'is_assessment' => 1
                    ]
                ]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
            }
            break;

        case "getChallengeLeaderboard":
            try {
                ensureChallengeSheetsTable($pdo);
                ensureChallengeSubmissionTable($pdo);
                $shareCode = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string)($input['shareCode'] ?? '')));
                $sheet = findChallengeSheetByCode($pdo, $shareCode);
                if (!$sheet || empty($sheet['is_assessment'])) {
                    echo json_encode(['status' => 'error', 'message' => 'assessment_not_found']);
                    break;
                }
                echo json_encode([
                    'status' => 'success',
                    'sheet' => [
                        'id' => (int)$sheet['id'],
                        'name' => $sheet['name'],
                        'share_code' => $sheet['share_code'] ?: $shareCode,
                        'is_assessment' => 1
                    ],
                    'leaderboard' => getChallengeLeaderboard($pdo, (int)$sheet['id'], $userId),
                    'all_time_leaderboard' => getAllTimeChallengeLeaderboard($pdo, $userId)
                ]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
            }
            break;

        case "getAllTimeChallengeLeaderboard":
            try {
                ensureChallengeSheetsTable($pdo);
                ensureChallengeSubmissionTable($pdo);
                echo json_encode([
                    'status' => 'success',
                    'leaderboard' => getAllTimeChallengeLeaderboard($pdo, $userId)
                ]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
            }
            break;

        /* ---------------------------------------------------------
         * getWorlds – alle Welten, in denen der User Mitglied ist
         * --------------------------------------------------------- */
        case "getWorlds":
            try {
                $worldHasMulti = tableColumnExists($pdo, 'worlds', 'is_multi_user');
                $worldHasInvite = tableColumnExists($pdo, 'worlds', 'invite_token');
                $worldHasCreatedAt = tableColumnExists($pdo, 'worlds', 'created_at');
                $worldUserHasRole = tableColumnExists($pdo, 'world_users', 'role');
                $multiSelect = $worldHasMulti ? "w.is_multi_user" : "0 AS is_multi_user";
                $inviteSelect = $worldHasInvite ? "w.invite_token" : "'' AS invite_token";
                $roleSelect = $worldUserHasRole ? "wu.role" : "'owner' AS role";
                $orderBy = $worldHasCreatedAt ? "w.created_at ASC" : "w.id ASC";

                $stmt = $pdo->prepare("
                    SELECT 
                        w.id,
                        w.name,
                        $multiSelect,
                        " . ($worldHasCreatedAt ? "w.created_at" : "NULL AS created_at") . ",
                        $inviteSelect,
                        $roleSelect
                    FROM worlds w
                    JOIN world_users wu ON wu.world_id = w.id
                    WHERE wu.user_id = :uid
                    ORDER BY $orderBy
                ");
                $stmt->execute([':uid' => $userId]);
                $worlds = $stmt->fetchAll(PDO::FETCH_ASSOC);

                echo json_encode([
                    'status' => 'success',
                    'worlds' => $worlds
                ]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode([
                    'status'  => 'error',
                    'message' => $e->getMessage()
                ]);
            }
            break;


        /* ---------------------------------------------------------
         * createWorld – neue Welt anlegen + User als Owner eintragen
         * mit Invite-Token
         * --------------------------------------------------------- */
        case "createWorld":
            try {
                $name    = trim($input['name'] ?? '');
                $isMulti = !empty($input['isMultiUser']) ? 1 : 0;

                if ($name === '') {
                    $name = 'New World';
                }

                $inviteToken = generateInviteToken(8);

                // 1) Welt anlegen
                $worldColumns = ['name'];
                $worldValues = [':name'];
                $worldParams = [':name' => $name];

                if (tableColumnExists($pdo, 'worlds', 'created_by_user_id')) {
                    $worldColumns[] = 'created_by_user_id';
                    $worldValues[] = ':uid';
                    $worldParams[':uid'] = $userId;
                }
                if (tableColumnExists($pdo, 'worlds', 'user_id')) {
                    $worldColumns[] = 'user_id';
                    $worldValues[] = ':world_user_id';
                    $worldParams[':world_user_id'] = $userId;
                }
                if (tableColumnExists($pdo, 'worlds', 'is_multi_user')) {
                    $worldColumns[] = 'is_multi_user';
                    $worldValues[] = ':multi';
                    $worldParams[':multi'] = $isMulti;
                }
                if (tableColumnExists($pdo, 'worlds', 'invite_token')) {
                    $worldColumns[] = 'invite_token';
                    $worldValues[] = ':token';
                    $worldParams[':token'] = $inviteToken;
                }
                if (tableColumnExists($pdo, 'worlds', 'created_at')) {
                    $worldColumns[] = 'created_at';
                    $worldValues[] = 'NOW()';
                }

                $stmt = $pdo->prepare("
                    INSERT INTO worlds (" . implode(', ', $worldColumns) . ")
                    VALUES (" . implode(', ', $worldValues) . ")
                ");
                $stmt->execute($worldParams);
                $worldId = (int)$pdo->lastInsertId();

                // 2) User als Owner der Welt eintragen
                if (tableColumnExists($pdo, 'world_users', 'role')) {
                    $stmt = $pdo->prepare("
                        INSERT INTO world_users (world_id, user_id, role)
                        VALUES (:wid, :uid, 'owner')
                    ");
                    $stmt->execute([
                        ':wid' => $worldId,
                        ':uid' => $userId
                    ]);
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO world_users (world_id, user_id)
                        VALUES (:wid, :uid)
                    ");
                    $stmt->execute([
                        ':wid' => $worldId,
                        ':uid' => $userId
                    ]);
                }

                echo json_encode([
                    'status'       => 'success',
                    'world_id'     => $worldId,
                    'name'         => $name,
                    'invite_token' => $inviteToken
                ]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode([
                    'status'  => 'error',
                    'message' => $e->getMessage()
                ]);
            }
            break;


        /* ---------------------------------------------------------
         * joinWorld – über Invite-Code einer Multi-User-Welt beitreten
         * --------------------------------------------------------- */
        case "joinWorld":
            try {
                $inviteCode = strtoupper(trim($input['inviteCode'] ?? ''));

                if ($inviteCode === '') {
                    echo json_encode(['status' => 'error', 'message' => 'empty_invite']);
                    break;
                }

                // 1) passende Welt suchen
                $stmt = $pdo->prepare("
                    SELECT id, name, is_multi_user
                    FROM worlds
                    WHERE invite_token = :token
                      AND is_multi_user = 1
                ");
                $stmt->execute([':token' => $inviteCode]);
                $world = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$world) {
                    echo json_encode(['status' => 'error', 'message' => 'invalid_invite']);
                    break;
                }

                $worldId = (int)$world['id'];

                // 2) prüfen, ob User bereits Mitglied ist
                $stmt = $pdo->prepare("
                    SELECT role
                    FROM world_users
                    WHERE world_id = :wid
                      AND user_id  = :uid
                ");
                $stmt->execute([
                    ':wid' => $worldId,
                    ':uid' => $userId
                ]);
                $existing = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($existing) {
                    echo json_encode([
                        'status'   => 'already_member',
                        'world_id' => $worldId,
                        'name'     => $world['name'],
                        'role'     => $existing['role']
                    ]);
                    break;
                }

                // 3) neuen Member eintragen
                $stmt = $pdo->prepare("
                    INSERT INTO world_users (world_id, user_id, role)
                    VALUES (:wid, :uid, 'member')
                ");
                $stmt->execute([
                    ':wid' => $worldId,
                    ':uid' => $userId
                ]);

                echo json_encode([
                    'status'   => 'success',
                    'world_id' => $worldId,
                    'name'     => $world['name'],
                    'role'     => 'member'
                ]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode([
                    'status'  => 'error',
                    'message' => $e->getMessage()
                ]);
            }
            break;


        /* ---------------------------------------------------------
         * deleteWorld – Welt löschen (nur Owner darf)
         * --------------------------------------------------------- */
        case "deleteWorld":
            try {
                $worldId = (int)($input['worldId'] ?? 0);
                if ($worldId <= 0) {
                    echo json_encode(['status' => 'error', 'message' => 'invalid_world_id']);
                    break;
                }

                // prüfen, ob der User Owner dieser Welt ist
                $stmt = $pdo->prepare("
                    SELECT w.id
                    FROM worlds w
                    JOIN world_users wu ON wu.world_id = w.id
                    WHERE w.id = :wid
                      AND wu.user_id = :uid
                      AND wu.role = 'owner'
                ");
                $stmt->execute([
                    ':wid' => $worldId,
                    ':uid' => $userId
                ]);
                $world = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$world) {
                    echo json_encode(['status' => 'error', 'message' => 'not_owner']);
                    break;
                }

                // Löschen triggert dank ON DELETE CASCADE auch Companies, Transaktionen etc.
                $stmt = $pdo->prepare("DELETE FROM worlds WHERE id = :wid");
                $stmt->execute([':wid' => $worldId]);

                echo json_encode(['status' => 'success']);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode([
                    'status'  => 'error',
                    'message' => $e->getMessage()
                ]);
            }
            break;


        /* ---------------------------------------------------------
         * leaveWorld – User verlässt eine Welt (nicht Owner)
         * --------------------------------------------------------- */
        case "leaveWorld":
            try {
                $worldId = (int)($input['worldId'] ?? 0);
                if ($worldId <= 0) {
                    echo json_encode(['status' => 'error', 'message' => 'invalid_world_id']);
                    break;
                }

                // Prüfen, ob User Member (nicht Owner) ist
                $stmt = $pdo->prepare("
                    SELECT wu.role
                    FROM world_users wu
                    WHERE wu.world_id = :wid AND wu.user_id = :uid
                    LIMIT 1
                ");
                $stmt->execute([
                    ':wid' => $worldId,
                    ':uid' => $userId
                ]);
                $membership = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$membership) {
                    echo json_encode(['status' => 'error', 'message' => 'not_member']);
                    break;
                }

                if ($membership['role'] === 'owner') {
                    echo json_encode(['status' => 'error', 'message' => 'owner_cannot_leave']);
                    break;
                }

                // User aus der Welt entfernen (CASCADE löscht zugehörige Companies)
                $stmt = $pdo->prepare("DELETE FROM world_users WHERE world_id = :wid AND user_id = :uid");
                $stmt->execute([':wid' => $worldId, ':uid' => $userId]);

                echo json_encode(['status' => 'success']);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode([
                    'status'  => 'error',
                    'message' => $e->getMessage()
                ]);
            }
            break;


        /* ---------------------------------------------------------
         * getCompaniesForWorld – Companies einer Welt laden
         * --------------------------------------------------------- */
                case "getCompaniesForWorld":
        case "getCompaniesForWorldId":
            try {
                $worldId = (int)($input['worldId'] ?? 0);
                if ($worldId <= 0) {
                    echo json_encode(['status' => 'error', 'message' => 'invalid_world_id']);
                    break;
                }

                // check: gehoert der User zur Welt? und Modus abfragen
                $stmt = $pdo->prepare("
                    SELECT w.is_multi_user
                    FROM worlds w
                    JOIN world_users wu ON wu.world_id = w.id AND wu.user_id = :uid
                    WHERE w.id = :wid
                    LIMIT 1
                ");
                $stmt->execute([
                    ':wid' => $worldId,
                    ':uid' => $userId
                ]);
                $world = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$world) {
                    echo json_encode(['status' => 'error', 'message' => 'no_access']);
                    break;
                }

                $isMulti = (int)$world['is_multi_user'] === 1;

                if ($isMulti) {
                    $stmt = $pdo->prepare("
                        SELECT
                            c.id,
                            c.name,
                            c.mp_owner_user_id,
                            COALESCE(owner_user.avatar_id, 1) AS owner_avatar_id,
                            COALESCE(NULLIF(owner_user.nickname, ''), NULLIF(owner_user.email, ''), 'Company owner') AS owner_display_name,
                            CASE WHEN c.mp_owner_user_id = :uid THEN 1 ELSE 0 END AS is_owner
                        FROM companies c
                        LEFT JOIN users owner_user ON owner_user.id = COALESCE(c.mp_owner_user_id, c.user_id)
                        WHERE c.world_id = :wid
                        ORDER BY c.name ASC
                    ");
                    $stmt->execute([':wid' => $worldId, ':uid' => $userId]);
                } else {
                    $stmt = $pdo->prepare("
                        SELECT
                            c.id,
                            c.name,
                            c.mp_owner_user_id,
                            COALESCE(owner_user.avatar_id, 1) AS owner_avatar_id,
                            COALESCE(NULLIF(owner_user.nickname, ''), NULLIF(owner_user.email, ''), 'Company owner') AS owner_display_name,
                            CASE WHEN c.user_id = :uid THEN 1 ELSE 0 END AS is_owner
                        FROM companies c
                        LEFT JOIN users owner_user ON owner_user.id = COALESCE(c.mp_owner_user_id, c.user_id)
                        WHERE c.world_id = :wid
                          AND c.user_id = :uid
                        ORDER BY c.name ASC
                    ");
                    $stmt->execute([':wid' => $worldId, ':uid' => $userId]);
                }

                $companies = $stmt->fetchAll(PDO::FETCH_ASSOC);

                echo json_encode([
                    'status'    => 'success',
                    'companies' => $companies ?: []
                ]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode([
                    'status'  => 'error',
                    'message' => $e->getMessage()
                ]);
            }
            break;
        /* ---------------------------------------------------------
         * getMyCompanyForWorld – eigene Company in einer Welt holen
         * Multiplayer: exakt 0/1 Company per (world_id, mp_owner_user_id)
         * Singleplayer: erste Company des Users in der Welt oder null
         * --------------------------------------------------------- */
        case "getMyCompanyForWorld":
            try {
                $worldId = (int)($input['worldId'] ?? 0);
                if ($worldId <= 0) {
                    echo json_encode(['status' => 'error', 'message' => 'invalid_world_id']);
                    break;
                }

                // Mitgliedschaft prüfen
                $stmt = $pdo->prepare("
                    SELECT 1
                    FROM world_users
                    WHERE world_id = :wid AND user_id = :uid
                    LIMIT 1
                ");
                $stmt->execute([':wid' => $worldId, ':uid' => $userId]);
                if (!$stmt->fetchColumn()) {
                    echo json_encode(['status' => 'error', 'message' => 'no_access_world']);
                    break;
                }

                // World-Typ holen
                $stmt = $pdo->prepare("
                    SELECT is_multi_user
                    FROM worlds
                    WHERE id = :wid
                    LIMIT 1
                ");
                $stmt->execute([':wid' => $worldId]);
                $isMulti = (int)$stmt->fetchColumn() === 1;

                if ($isMulti) {
                    // Multiplayer: eindeutig per mp_owner_user_id
                    $stmt = $pdo->prepare("
                        SELECT id, world_id, mp_owner_user_id, name
                        FROM companies
                        WHERE world_id = :wid AND mp_owner_user_id = :uid
                        LIMIT 1
                    ");
                    $stmt->execute([':wid' => $worldId, ':uid' => $userId]);
                    $myCompany = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
                } else {
                    // Singleplayer: erste Company des Users in der Welt (mehrere erlaubt)
                    $stmt = $pdo->prepare("
                        SELECT id, world_id, user_id, name
                        FROM companies
                        WHERE world_id = :wid AND user_id = :uid
                        ORDER BY id ASC
                        LIMIT 1
                    ");
                    $stmt->execute([':wid' => $worldId, ':uid' => $userId]);
                    $myCompany = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
                }

                echo json_encode([
                    'status'    => 'success',
                    'is_multi'  => $isMulti ? 1 : 0,
                    'myCompany' => $myCompany
                ]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode([
                    'status'  => 'error',
                    'message' => $e->getMessage()
                ]);
            }
            break;


        /* ---------------------------------------------------------
         * renameCompany – eigene Company umbenennen
         * --------------------------------------------------------- */
        case "renameCompany":
            try {
                $companyId = (int)($input['companyId'] ?? 0);
                $worldId = (int)($input['worldId'] ?? 0);
                $companyName = trim($input['companyName'] ?? '');

                if ($companyId <= 0 || $worldId <= 0 || $companyName === '') {
                    echo json_encode(['status' => 'error', 'message' => 'Missing rename data']);
                    break;
                }

                $stmt = $pdo->prepare("
                    SELECT c.id, c.world_id, c.user_id, c.mp_owner_user_id, w.is_multi_user
                    FROM companies c
                    JOIN worlds w ON w.id = c.world_id
                    JOIN world_users wu ON wu.world_id = c.world_id AND wu.user_id = :uid
                    WHERE c.id = :cid
                      AND c.world_id = :wid
                    LIMIT 1
                ");
                $stmt->execute([
                    ':cid' => $companyId,
                    ':wid' => $worldId,
                    ':uid' => $userId
                ]);
                $company = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$company) {
                    echo json_encode(['status' => 'error', 'message' => 'Company not found']);
                    break;
                }

                $isMulti = (int)$company['is_multi_user'] === 1;
                $isOwner = $isMulti
                    ? ((int)$company['mp_owner_user_id'] === $userId)
                    : ((int)$company['user_id'] === $userId);

                if (!$isOwner) {
                    echo json_encode(['status' => 'error', 'message' => 'You can only rename your own company']);
                    break;
                }

                $stmt = $pdo->prepare("
                    SELECT id
                    FROM companies
                    WHERE world_id = :wid
                      AND LOWER(name) = LOWER(:name)
                      AND id <> :cid
                    LIMIT 1
                ");
                $stmt->execute([
                    ':wid' => $worldId,
                    ':name' => $companyName,
                    ':cid' => $companyId
                ]);
                if ($stmt->fetchColumn()) {
                    echo json_encode(['status' => 'error', 'message' => 'A company with this name already exists in this world']);
                    break;
                }

                $stmt = $pdo->prepare("
                    UPDATE companies
                    SET name = :name
                    WHERE id = :cid
                    LIMIT 1
                ");
                $stmt->execute([
                    ':name' => $companyName,
                    ':cid' => $companyId
                ]);

                echo json_encode([
                    'status' => 'success',
                    'companyId' => $companyId,
                    'companyName' => $companyName
                ]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => $e->getMessage()
                ]);
            }
            break;


        /* ---------------------------------------------------------
         * getAllData – nur Daten des eingeloggten Users laden
         * optional: worldId zum Filtern nach Welt
         * --------------------------------------------------------- */
        case "getAllData":
            try {
                $worldId = isset($input['worldId']) ? (int)$input['worldId'] : 0;

                // optionaler World-Check
                if ($worldId > 0) {
                    // prüfen, ob User Mitglied der Welt ist
                    $stmt = $pdo->prepare("
                        SELECT 1
                        FROM world_users
                        WHERE world_id = :wid AND user_id = :uid
                    ");
                    $stmt->execute([
                        ':wid' => $worldId,
                        ':uid' => $userId
                    ]);
                    if (!$stmt->fetch()) {
                        echo json_encode(['status' => 'error', 'message' => 'no_access_world']);
                        break;
                    }
                }

                // Firmen (Multiplayer: alle der Welt, Singleplayer: nur eigene der Welt)
                if ($worldId > 0) {
                    $stmtType = $pdo->prepare("SELECT is_multi_user FROM worlds WHERE id = :wid");
                    $stmtType->execute([':wid' => $worldId]);
                    $isMulti = (int)$stmtType->fetchColumn() === 1;

                    if ($isMulti) {
                        // Multiplayer: Alle Firmen dieser Welt anzeigen
                        $stmt = $pdo->prepare("
                            SELECT
                                c.*,
                                COALESCE(owner_user.avatar_id, 1) AS owner_avatar_id,
                                COALESCE(NULLIF(owner_user.nickname, ''), NULLIF(owner_user.email, ''), 'Company owner') AS owner_display_name
                            FROM companies c
                            LEFT JOIN users owner_user ON owner_user.id = COALESCE(c.mp_owner_user_id, c.user_id)
                            WHERE c.world_id = :wid
                        ");
                        $stmt->execute([':wid' => $worldId]);
                    } else {
                        // Singleplayer: Nur eigene Firmen dieser Welt
                        $stmt = $pdo->prepare("
                            SELECT
                                c.*,
                                COALESCE(owner_user.avatar_id, 1) AS owner_avatar_id,
                                COALESCE(NULLIF(owner_user.nickname, ''), NULLIF(owner_user.email, ''), 'Company owner') AS owner_display_name
                            FROM companies c
                            LEFT JOIN users owner_user ON owner_user.id = COALESCE(c.mp_owner_user_id, c.user_id)
                            WHERE c.world_id = :wid AND c.user_id = :uid
                        ");
                        $stmt->execute([':wid' => $worldId, ':uid' => $userId]);
                    }
                } else {
                    $stmt = $pdo->prepare("
                        SELECT
                            c.*,
                            COALESCE(owner_user.avatar_id, 1) AS owner_avatar_id,
                            COALESCE(NULLIF(owner_user.nickname, ''), NULLIF(owner_user.email, ''), 'Company owner') AS owner_display_name
                        FROM companies c
                        LEFT JOIN users owner_user ON owner_user.id = COALESCE(c.mp_owner_user_id, c.user_id)
                        WHERE c.user_id = :uid
                    ");
                    $stmt->execute([':uid' => $userId]);
                }
                $companies = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Subgruppen
                if ($worldId > 0) {
                    if ($isMulti) {
                        $stmt = $pdo->prepare("
                            SELECT s.*
                            FROM subgroups s
                            JOIN companies c ON s.company_id = c.id
                            WHERE c.world_id = :wid
                        ");
                        $stmt->execute([':wid' => $worldId]);
                    } else {
                        $stmt = $pdo->prepare("
                            SELECT s.*
                            FROM subgroups s
                            JOIN companies c ON s.company_id = c.id
                            WHERE s.user_id = :uid
                              AND c.world_id = :wid
                        ");
                        $stmt->execute([':uid' => $userId, ':wid' => $worldId]);
                    }
                } else {
                    $stmt = $pdo->prepare("SELECT * FROM subgroups WHERE user_id = :uid");
                    $stmt->execute([':uid' => $userId]);
                }
                $subgroups = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Konten (with scope)
                if ($worldId > 0) {
                    if ($isMulti) {
                        $stmt = $pdo->prepare("
                            SELECT a.id, a.account_name, a.company_id, a.subgroup_id, a.user_id, a.scope
                            FROM accounts a
                            JOIN companies c ON a.company_id = c.id
                            WHERE c.world_id = :wid
                        ");
                        $stmt->execute([':wid' => $worldId]);
                    } else {
                        $stmt = $pdo->prepare("
                            SELECT a.id, a.account_name, a.company_id, a.subgroup_id, a.user_id, a.scope
                            FROM accounts a
                            JOIN companies c ON a.company_id = c.id
                            WHERE a.user_id = :uid
                              AND c.world_id = :wid
                        ");
                        $stmt->execute([':uid' => $userId, ':wid' => $worldId]);
                    }
                } else {
                    $stmt = $pdo->prepare("SELECT id, account_name, company_id, subgroup_id, user_id, scope FROM accounts WHERE user_id = :uid");
                    $stmt->execute([':uid' => $userId]);
                }
                $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Transaktionen
                if ($worldId > 0) {
                    if ($isMulti) {
                        $stmt = $pdo->prepare("
                            SELECT t.*
                            FROM transactions t
                            JOIN companies c ON t.company_id = c.id
                            WHERE c.world_id = :wid
                        ");
                        $stmt->execute([':wid' => $worldId]);
                    } else {
                        $stmt = $pdo->prepare("
                            SELECT t.*
                            FROM transactions t
                            JOIN companies c ON t.company_id = c.id
                            WHERE t.user_id = :uid
                              AND c.world_id = :wid
                        ");
                        $stmt->execute([':uid' => $userId, ':wid' => $worldId]);
                    }
                } else {
                    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE user_id = :uid");
                    $stmt->execute([':uid' => $userId]);
                }
                $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Buchungseinträge inkl. Kontonamen und Scope
                if ($worldId > 0) {
                    if ($isMulti) {
                        $stmt = $pdo->prepare("
                            SELECT
                                te.id,
                                te.transaction_id,
                                te.account_id,
                                te.amount,
                                te.scope,
                                a.account_name,
                                t.company_id
                            FROM transaction_entries te
                            JOIN accounts a     ON te.account_id     = a.id
                            JOIN transactions t ON te.transaction_id = t.id
                            JOIN companies c    ON t.company_id      = c.id
                            WHERE c.world_id = :wid
                        ");
                        $stmt->execute([':wid' => $worldId]);
                    } else {
                        $stmt = $pdo->prepare("
                            SELECT
                                te.id,
                                te.transaction_id,
                                te.account_id,
                                te.amount,
                                te.scope,
                                a.account_name,
                                t.company_id
                            FROM transaction_entries te
                            JOIN accounts a     ON te.account_id     = a.id
                            JOIN transactions t ON te.transaction_id = t.id
                            JOIN companies c    ON t.company_id      = c.id
                            WHERE te.user_id = :uid
                              AND c.world_id = :wid
                        ");
                        $stmt->execute([':uid' => $userId, ':wid' => $worldId]);
                    }
                } else {
                    $stmt = $pdo->prepare("
                        SELECT
                            te.id,
                            te.transaction_id,
                            te.account_id,
                            te.amount,
                            te.scope,
                            a.account_name,
                            t.company_id
                        FROM transaction_entries te
                        JOIN accounts a     ON te.account_id   = a.id
                        JOIN transactions t ON te.transaction_id = t.id
                        WHERE te.user_id = :uid
                    ");
                    $stmt->execute([':uid' => $userId]);
                }
                $entries = $stmt->fetchAll(PDO::FETCH_ASSOC);

                echo json_encode([
                    "status"       => "success",
                    "companies"    => $companies,
                    "subgroups"    => $subgroups,
                    "accounts"     => $accounts,
                    "transactions" => $transactions,
                    "entries"      => $entries
                ]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode([
                    "status"  => "error",
                    "message" => $e->getMessage()
                ]);
            }
            break;


                        /* ---------------------------------------------------------
         * sendLinkedInvoice – Rechnung/Linked-Tx in Inbox ablegen
         *  -> sender_transaction_id ist OPTIONAL (Variante B)
         * --------------------------------------------------------- */
                        // receiver_user_id removed; inbox keyed by receiver_company_id
                        case "sendLinkedInvoice":
            try {
                $worldId           = (int)($input['worldId'] ?? 0);
                $senderCompanyId   = (int)($input['senderCompanyId'] ?? 0);
                $receiverCompanyId = (int)($input['receiverCompanyId'] ?? 0);

                // Kann 0 oder fehlen -> dann als NULL in die DB
                $senderTransactionId = isset($input['senderTransactionId'])
                    ? (int)$input['senderTransactionId']
                    : null;
                if ($senderTransactionId !== null && $senderTransactionId <= 0) {
                    $senderTransactionId = null;
                }

                $description      = trim($input['description'] ?? '');
                $financialPayload = $input['financialPayload'] ?? null; // Array aus JS
                $carbonPayload    = $input['carbonPayload'] ?? null;    // optional Array

                // Wichtige Pflichtfelder prüfen (ABER: senderTransactionId ist optional!)
                if (
                    $worldId <= 0 ||
                    $senderCompanyId <= 0 ||
                    $receiverCompanyId <= 0 ||
                    $description === '' ||
                    empty($financialPayload)
                ) {
                    echo json_encode(['status' => 'error', 'message' => 'missing_or_invalid_data']);
                    break;
                }

                // 1) Prüfen: User ist Mitglied der Welt
                $stmt = $pdo->prepare("
                    SELECT 1
                    FROM world_users
                    WHERE world_id = :wid AND user_id = :uid
                ");
                $stmt->execute([
                    ':wid' => $worldId,
                    ':uid' => $userId
                ]);
                if (!$stmt->fetch()) {
                    echo json_encode(['status' => 'error', 'message' => 'no_access_world']);
                    break;
                }

                // 1b) Welt-Typ holen (MP vs SP)
                $stmt = $pdo->prepare("SELECT is_multi_user FROM worlds WHERE id = :wid");
                $stmt->execute([':wid' => $worldId]);
                $isMultiSend = (int)$stmt->fetchColumn() === 1;

                // 2) Prüfen: Sender-Company gehört diesem User und zur Welt
                if ($isMultiSend) {
                    $stmt = $pdo->prepare("
                        SELECT id
                        FROM companies
                        WHERE id = :cid
                          AND world_id = :wid
                          AND mp_owner_user_id = :uid
                    ");
                } else {
                    $stmt = $pdo->prepare("
                        SELECT id
                        FROM companies
                        WHERE id = :cid
                          AND world_id = :wid
                          AND user_id = :uid
                    ");
                }
                $stmt->execute([
                    ':cid' => $senderCompanyId,
                    ':wid' => $worldId,
                    ':uid' => $userId
                ]);
                if (!$stmt->fetch()) {
                    echo json_encode(['status' => 'error', 'message' => 'no_access_sender_company']);
                    break;
                }

                // 3) Prüfen: Empfänger-Company existiert in derselben Welt (User egal)
                $stmt = $pdo->prepare("
                    SELECT id
                    FROM companies
                    WHERE id = :cid
                      AND world_id = :wid
                ");
                $stmt->execute([
                    ':cid' => $receiverCompanyId,
                    ':wid' => $worldId
                ]);
                if (!$stmt->fetch()) {
                    echo json_encode(['status' => 'error', 'message' => 'invalid_receiver_company']);
                    break;
                }

                // 4) Eintrag in inbox_entries anlegen
                $stmt = $pdo->prepare("
                    INSERT INTO inbox_entries (
                        world_id,
                        sender_company_id,
                        receiver_company_id,
                        sender_user_id,
                        sender_transaction_id,
                        description,
                        financial_payload,
                        carbon_payload,
                        status
                    ) VALUES (
                        :wid,
                        :scid,
                        :rcid,
                        :suid,
                        :txid,
                        :desc,
                        :fpayload,
                        :cpayload,
                        'open'
                    )
                ");

                $stmt->execute([
                    ':wid'      => $worldId,
                    ':scid'     => $senderCompanyId,
                    ':rcid'     => $receiverCompanyId,
                    ':suid'     => $userId,
                    // darf NULL sein
                    ':txid'     => $senderTransactionId,
                    ':desc'     => $description,
                    ':fpayload' => json_encode($financialPayload),
                    ':cpayload' => $carbonPayload ? json_encode($carbonPayload) : null
                ]);

                $inboxId = (int)$pdo->lastInsertId();

                echo json_encode([
                    'status'  => 'success',
                    'inboxId' => $inboxId
                ]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode([
                    'status'  => 'error',
                    'message' => $e->getMessage()
                ]);
            }
            break;



                /* ---------------------------------------------------------
         * getInbox - alle offenen Einträge für Companies des Users
         * optional: worldId-Filter
         * --------------------------------------------------------- */
        // receiver_user_id entfernt; Filter erfolgt über receiver_company_id
        case "getInbox":
            try {
                $worldId = isset($input['worldId']) ? (int)$input['worldId'] : 0;

                if ($worldId <= 0) {
                    echo json_encode(['status' => 'error', 'message' => 'invalid_world']);
                    break;
                }

                // Welt-Typ holen
                $stmt = $pdo->prepare("SELECT is_multi_user FROM worlds WHERE id = :wid");
                $stmt->execute([':wid' => $worldId]);
                $isMultiInbox = (int)$stmt->fetchColumn() === 1;

                // Companies des Users in dieser Welt ermitteln
                if ($isMultiInbox) {
                    $stmt = $pdo->prepare("
                        SELECT id FROM companies
                        WHERE world_id = :wid AND mp_owner_user_id = :uid
                    ");
                } else {
                    $stmt = $pdo->prepare("
                        SELECT id FROM companies
                        WHERE world_id = :wid AND user_id = :uid
                    ");
                }
                $stmt->execute([':wid' => $worldId, ':uid' => $userId]);
                $rows = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
                if (!$rows || count($rows) === 0) {
                    echo json_encode(['status' => 'success', 'inbox' => []]);
                    break;
                }

                // Platzhalter für IN-Klausel bauen
                $placeholders = implode(',', array_fill(0, count($rows), '?'));
                $sql = "
                    SELECT
                        ie.id,
                        ie.world_id,
                        ie.sender_company_id,
                        ie.receiver_company_id,
                        ie.sender_user_id,
                        ie.sender_transaction_id,
                        ie.description,
                        ie.financial_payload,
                        ie.carbon_payload,
                        ie.status,
                        ie.created_at,
                        ie.done_at,
                        sc.name AS sender_company_name,
                        rc.name AS receiver_company_name,
                        w.name  AS world_name
                    FROM inbox_entries ie
                    JOIN companies rc ON ie.receiver_company_id = rc.id
                    JOIN companies sc ON ie.sender_company_id = sc.id
                    JOIN worlds w     ON ie.world_id = w.id
                    WHERE ie.status = 'open'
                      AND ie.world_id = ?
                      AND ie.receiver_company_id IN ($placeholders)
                    ORDER BY ie.created_at DESC
                ";

                $params = array_merge([$worldId], array_map('intval', $rows));
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $entries = $stmt->fetchAll(PDO::FETCH_ASSOC);

                echo json_encode([
                    'status' => 'success',
                    'inbox'  => $entries
                ]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode([
                    'status'  => 'error',
                    'message' => $e->getMessage()
                ]);
            }
            break;




        /* ---------------------------------------------------------
         * completeInboxEntry – Empfänger hakt Rechnung als erledigt ab
         * --------------------------------------------------------- */
        case "completeInboxEntry":
            try {
                $inboxId = (int)($input['inboxId'] ?? 0);

                if ($inboxId <= 0) {
                    echo json_encode(['status' => 'error', 'message' => 'invalid_inbox_id']);
                    break;
                }

                                // prüfen, ob dieser Eintrag zu einer Company gehört (MP: mp_owner_user_id, SP: user_id)
                $stmt = $pdo->prepare("
                    SELECT ie.id
                    FROM inbox_entries ie
                    JOIN companies rc ON ie.receiver_company_id = rc.id
                    JOIN worlds w     ON ie.world_id = w.id
                    WHERE ie.id = :iid
                      AND (
                        (w.is_multi_user = 1 AND rc.mp_owner_user_id = :uid)
                        OR (w.is_multi_user = 0 AND rc.user_id = :uid)
                      )
                ");

                $stmt->execute([
                    ':iid' => $inboxId,
                    ':uid' => $userId
                ]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$row) {
                    echo json_encode(['status' => 'error', 'message' => 'no_access_inbox_entry']);
                    break;
                }

                $stmt = $pdo->prepare("
                    UPDATE inbox_entries
                    SET status = 'done',
                        done_at = NOW()
                    WHERE id = :iid
                ");
                $stmt->execute([':iid' => $inboxId]);

                echo json_encode(['status' => 'success']);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode([
                    'status'  => 'error',
                    'message' => $e->getMessage()
                ]);
            }
            break;


                /* ---------------------------------------------------------
 * addCompanyBatch – Struktur + Daten speichern (WELT-BEZOGEN)
 * Regeln:
 * - Singleplayer: mehrere Companies erlaubt
 * - Multiplayer: exakt 1 Company pro User & Welt
 * --------------------------------------------------------- */
        /* ---------------------------------------------------------
         * addCompanyBatch ? Struktur + Daten speichern (WELT-BEZOGEN)
         * Regeln:
         * - Singleplayer: mehrere Companies erlaubt
         * - Multiplayer: exakt 1 Company pro User & Welt (mp_owner_user_id)
         * --------------------------------------------------------- */
        case "deleteCompany":
            $companyId = (int)($input['companyId'] ?? 0);
            if ($companyId <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid company ID']);
                exit;
            }

            // Verify owner
            $stmt = $pdo->prepare("SELECT user_id, mp_owner_user_id FROM companies WHERE id = ?");
            $stmt->execute([$companyId]);
            $comp = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$comp) {
                echo json_encode(['status' => 'error', 'message' => 'Company not found']);
                exit;
            }

            if ($comp['user_id'] != $userId && $comp['mp_owner_user_id'] != $userId) {
                echo json_encode(['status' => 'error', 'message' => 'Permission denied']);
                exit;
            }

            $pdo->beginTransaction();
            try {
                // Cascading delete is handled by foreign key constraints (ON DELETE CASCADE)
                $pdo->prepare("DELETE FROM companies WHERE id = ?")->execute([$companyId]);
                $pdo->commit();
                echo json_encode(['status' => 'success']);
            } catch (Exception $e) {
                $pdo->rollBack();
                echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
            }
            exit;

        case "addCompanyBatch":

            $companies = $input["companies"] ?? [];
            $worldId   = isset($input["worldId"]) ? (int)$input["worldId"] : 0;

            if (empty($companies)) {
                echo json_encode(["status" => "error", "message" => "No companies given"]);
                exit;
            }

            if ($worldId <= 0) {
                echo json_encode(["status" => "error", "message" => "Invalid worldId"]);
                exit;
            }

            /* -----------------------------------------------------
             * 1) Pr?fen: User geh?rt zur Welt
             * ----------------------------------------------------- */
            $stmt = $pdo->prepare("
                SELECT 1
                FROM world_users
                WHERE world_id = :wid AND user_id = :uid
            ");
            $stmt->execute([
                ':wid' => $worldId,
                ':uid' => $userId
            ]);
            if (!$stmt->fetch()) {
                echo json_encode(["status" => "error", "message" => "no_access_world"]);
                exit;
            }

            /* -----------------------------------------------------
             * 2) World-Typ bestimmen (Single / Multi)
             * ----------------------------------------------------- */
            $stmt = $pdo->prepare("SELECT is_multi_user FROM worlds WHERE id = :wid");
            $stmt->execute([':wid' => $worldId]);
            $isMultiWorld = (int)$stmt->fetchColumn() === 1;

            /* -----------------------------------------------------
             * 3) Bestehende Company im Multiplayer laden (falls vorhanden) via (world_id, mp_owner_user_id)
             * ----------------------------------------------------- */
            $existingCompany = null;
            if ($isMultiWorld) {
                $stmt = $pdo->prepare("
                    SELECT id, name, user_id, mp_owner_user_id
                    FROM companies
                    WHERE world_id = :wid AND mp_owner_user_id = :uid
                    LIMIT 1
                ");
                $stmt->execute([
                    ':wid' => $worldId,
                    ':uid' => $userId
                ]);
                $existingCompany = $stmt->fetch(PDO::FETCH_ASSOC);

                // Payload darf nur 1 Company enthalten
                if (count($companies) > 1) {
                    echo json_encode([
                        "status"  => "error",
                        "message" => "multi_world_one_company_only"
                    ]);
                    exit;
                }
            }

            /* -----------------------------------------------------
             * 4) Vorhandene USER-DATEN der Welt l?schen (Companies bleiben!)
             * ----------------------------------------------------- */

            // Entries
            $pdo->prepare("
                DELETE te
                FROM transaction_entries te
                JOIN transactions t ON te.transaction_id = t.id
                JOIN companies c ON t.company_id = c.id
                WHERE te.user_id = :uid AND c.world_id = :wid
            ")->execute([':uid' => $userId, ':wid' => $worldId]);

            // Transactions
            $pdo->prepare("
                DELETE t
                FROM transactions t
                JOIN companies c ON t.company_id = c.id
                WHERE t.user_id = :uid AND c.world_id = :wid
            ")->execute([':uid' => $userId, ':wid' => $worldId]);

            // Accounts
            $pdo->prepare("
                DELETE a
                FROM accounts a
                JOIN companies c ON a.company_id = c.id
                WHERE a.user_id = :uid AND c.world_id = :wid
            ")->execute([':uid' => $userId, ':wid' => $worldId]);

            // Subgroups
            $pdo->prepare("
                DELETE s
                FROM subgroups s
                JOIN companies c ON s.company_id = c.id
                WHERE s.user_id = :uid AND c.world_id = :wid
            ")->execute([':uid' => $userId, ':wid' => $worldId]);

            /* -----------------------------------------------------
             * 5) Statements vorbereiten
             * ----------------------------------------------------- */
            $stmtFindCompany = $pdo->prepare("
                SELECT id
                FROM companies
                WHERE name = :name AND user_id = :uid AND world_id = :wid AND mp_owner_user_id IS NULL
                LIMIT 1
            ");

            $stmtCompanyInsertSingle = $pdo->prepare("
                INSERT INTO companies (name, user_id, world_id, mp_owner_user_id)
                VALUES (:name, :uid, :wid, NULL)
            ");

            $stmtCompanyInsertMulti = $pdo->prepare("
                INSERT INTO companies (name, world_id, user_id, mp_owner_user_id)
                VALUES (:name, :wid, :uid, :mpuid)
            ");

            $stmtSub = $pdo->prepare("
                INSERT INTO subgroups (name, company_id, user_id)
                VALUES (:name, :cid, :uid)
            ");

            $stmtAcc = $pdo->prepare("
                INSERT INTO accounts (account_name, company_id, subgroup_id, user_id, scope)
                VALUES (:aname, :cid, :sid, :uid, :scope)
            ");

            $stmtTx = $pdo->prepare("
                INSERT INTO transactions (description, company_id, user_id)
                VALUES (:desc, :cid, :uid)
            ");

            $stmtEntry = $pdo->prepare("
                INSERT INTO transaction_entries (transaction_id, account_id, amount, user_id, scope)
                VALUES (:tid, :aid, :amt, :uid, :scope)
            ");

            /* -----------------------------------------------------
             * 6) Companies verarbeiten
             * ----------------------------------------------------- */
            $processedCompanyIds = [];

            foreach ($companies as $company) {

                $companyName = trim($company["companyName"] ?? "");
                $structure   = $company["structure"] ?? [];
                $data        = $company["data"] ?? [];
                $transactionScopes = $company["transactionScopes"] ?? [];

                /* ---- MULTIPLAYER ---- */
                // Multiplayer nutzt mp_owner_user_id als eindeutigen Besitzer je Welt
                if ($isMultiWorld) {

                    if ($existingCompany) {
                        $companyId   = (int)$existingCompany['id'];
                        $companyName = $existingCompany['name'];
                        // Konsistenz: eigene Company sollte user_id == mp_owner_user_id == current user sein
                        if (isset($existingCompany['user_id']) && (int)$existingCompany['user_id'] !== (int)$userId) {
                            $pdo->prepare("UPDATE companies SET user_id = :uid WHERE id = :cid")
                                ->execute([':uid' => $userId, ':cid' => $companyId]);
                        }
                        if (isset($existingCompany['mp_owner_user_id']) && (int)$existingCompany['mp_owner_user_id'] !== (int)$userId) {
                            $pdo->prepare("UPDATE companies SET mp_owner_user_id = :uid WHERE id = :cid")
                                ->execute([':uid' => $userId, ':cid' => $companyId]);
                        }
                    } else {
                        if ($companyName === "") $companyName = "My Company";

                        $stmtCompanyInsertMulti->execute([
                            ':name'  => $companyName,
                            ':wid'   => $worldId,
                            ':uid'   => $userId,
                            ':mpuid' => $userId
                        ]);
                        $companyId = (int)$pdo->lastInsertId();

                        $existingCompany = [
                            'id'   => $companyId,
                            'name' => $companyName
                        ];
                    }
                    $processedCompanyIds[] = $companyId;

                /* ---- SINGLEPLAYER ---- */
                } else {

                    if ($companyName === "") continue;

                    $stmtFindCompany->execute([
                        ':name' => $companyName,
                        ':uid'  => $userId,
                        ':wid'  => $worldId
                    ]);
                    $companyId = (int)$stmtFindCompany->fetchColumn();

                    if ($companyId <= 0) {
                        $stmtCompanyInsertSingle->execute([
                            ':name' => $companyName,
                            ':uid'  => $userId,
                            ':wid'  => $worldId
                        ]);
                        $companyId = (int)$pdo->lastInsertId();
                    }
                    $processedCompanyIds[] = $companyId;
                }

                /* -------------------------------------------------
                 * Struktur + Buchungen (unverändert)
                 * ------------------------------------------------- */
                $accountMap = [];

                foreach ($structure as $group) {
                    foreach ($group["subgroups"] ?? [] as $subgroup) {

                        $subName = trim($subgroup["subgroup"] ?? "");
                        if ($subName === "") continue;

                        $stmtSub->execute([
                            ':name' => $subName,
                            ':cid'  => $companyId,
                            ':uid'  => $userId
                        ]);
                        $subId = (int)$pdo->lastInsertId();

                        foreach ($subgroup["accounts"] ?? [] as $accName) {
                            $accName = trim($accName);
                            if ($accName === "") continue;

                            $stmtAcc->execute([
                                ':aname' => $accName,
                                ':cid'   => $companyId,
                                ':sid'   => $subId,
                                ':uid'   => $userId,
                                ':scope' => null
                            ]);

                            $accountMap[$subName . "|" . $accName] = (int)$pdo->lastInsertId();
                        }
                    }
                }

                foreach ($data as $txIndex => $row) {
                    $desc = trim($row[0] ?? "Transaction");

                    $stmtTx->execute([
                        ':desc' => $desc,
                        ':cid'  => $companyId,
                        ':uid'  => $userId
                    ]);
                    $txId = (int)$pdo->lastInsertId();

                    // Get scope info for this transaction
                    $scopeInfo = $transactionScopes[$txIndex] ?? [];

                    $col = 1;
                    foreach ($structure as $group) {
                        foreach ($group["subgroups"] as $subgroup) {
                            foreach ($subgroup["accounts"] as $accName) {
                                $val = $row[$col] ?? "";
                                $val = str_replace(",", ".", $val);

                                if ($val !== "" && is_numeric($val)) {
                                    $key = $subgroup["subgroup"] . "|" . $accName;
                                    if (!isset($accountMap[$key])) {
                                        $col++;
                                        continue;
                                    }

                                    $scope = null;
                                    if (isset($scopeInfo[$col])) {
                                        $scope = (int)$scopeInfo[$col];
                                    }

                                    $stmtEntry->execute([
                                        ':tid' => $txId,
                                        ':aid' => $accountMap[$key],
                                        ':amt' => $val,
                                        ':uid' => $userId,
                                        ':scope' => $scope
                                    ]);
                                }
                                $col++;
                            }
                        }
                    }
                }
            }

            /* -----------------------------------------------------
             * 7) NEU: Verwaiste Companies löschen (nur Singleplayer)
             * ----------------------------------------------------- */
            if (!$isMultiWorld && !empty($processedCompanyIds)) {
                $placeholders = implode(',', array_fill(0, count($processedCompanyIds), '?'));
                $sqlDeleteOrphans = "
                    DELETE FROM companies
                    WHERE world_id = ?
                      AND user_id = ?
                      AND mp_owner_user_id IS NULL
                      AND id NOT IN ($placeholders)
                ";
                $delParams = array_merge([$worldId, $userId], $processedCompanyIds);
                $pdo->prepare($sqlDeleteOrphans)->execute($delParams);
            }

            echo json_encode(["status" => "success"]);
            break;




        /* ---------------------------------------------------------
         * clearAllData – nur Daten des aktuellen Users löschen
         * (ohne worldId-Filter, wie bisher)
         * --------------------------------------------------------- */
        case "clearAllData":
            try {
                $worldId = isset($input["worldId"]) ? (int)$input["worldId"] : 0;
                if ($worldId <= 0) {
                    echo json_encode(["status" => "error", "message" => "Invalid worldId"]);
                    break;
                }

                // 1) Transaction entries löschen
                $pdo->prepare("
                    DELETE te
                    FROM transaction_entries te
                    JOIN transactions t ON te.transaction_id = t.id
                    JOIN companies c ON t.company_id = c.id
                    WHERE te.user_id = :uid AND c.world_id = :wid
                ")->execute([':uid' => $userId, ':wid' => $worldId]);

                // 2) Transactions löschen
                $pdo->prepare("
                    DELETE t
                    FROM transactions t
                    JOIN companies c ON t.company_id = c.id
                    WHERE t.user_id = :uid AND c.world_id = :wid
                ")->execute([':uid' => $userId, ':wid' => $worldId]);

                // 3) Accounts löschen
                $pdo->prepare("
                    DELETE a
                    FROM accounts a
                    JOIN companies c ON a.company_id = c.id
                    WHERE a.user_id = :uid AND c.world_id = :wid
                ")->execute([':uid' => $userId, ':wid' => $worldId]);

                // 4) Subgroups löschen
                $pdo->prepare("
                    DELETE s
                    FROM subgroups s
                    JOIN companies c ON s.company_id = c.id
                    WHERE s.user_id = :uid AND c.world_id = :wid
                ")->execute([':uid' => $userId, ':wid' => $worldId]);

                // 5) Companies löschen
                $pdo->prepare("
                    DELETE FROM companies 
                    WHERE world_id = :wid 
                      AND (user_id = :uid OR mp_owner_user_id = :uid)
                ")->execute([':wid' => $worldId, ':uid' => $userId]);

                echo json_encode(["status" => "success", "message" => "Data for this world cleared successfully."]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(["status" => "error", "message" => $e->getMessage()]);
            }
            break;


        /* ---------------------------------------------------------
         * saveStructure – Struktur einer Firma für diesen User ändern
         * --------------------------------------------------------- */
        case "saveStructure":
            $name      = trim($input["companyName"] ?? "");
            $structure = $input["structure"] ?? [];

            if (!$name || empty($structure)) {
                echo json_encode(["status" => "error", "message" => "Missing Data"]);
                exit;
            }

            // Firma nur für diesen User suchen
            $stmt = $pdo->prepare("SELECT id FROM companies WHERE name = :name AND user_id = :uid");
            $stmt->execute([
                'name' => $name,
                'uid'  => $userId
            ]);
            $companyId = $stmt->fetchColumn();

            if (!$companyId) {
                echo json_encode(["status" => "error", "message" => "Firm not found"]);
                exit;
            }

            // Bestehende Struktur nur für diesen User löschen
            $pdo->prepare("DELETE FROM accounts  WHERE company_id = ? AND user_id = ?")->execute([$companyId, $userId]);
            $pdo->prepare("DELETE FROM subgroups WHERE company_id = ? AND user_id = ?")->execute([$companyId, $userId]);

            // Neue Struktur speichern
            foreach ($structure as $group) {
                $subgroupName = trim($group["subgroup"] ?? "");
                if ($subgroupName === "") continue;

                // Subgroup
                $stmt = $pdo->prepare(
                    "INSERT INTO subgroups (name, company_id, user_id)
                     VALUES (:name, :companyId, :uid)"
                );
                $stmt->execute([
                    'name'      => $subgroupName,
                    'companyId' => $companyId,
                    'uid'       => $userId
                ]);
                $subgroupId = $pdo->lastInsertId();

                // Accounts
                $accounts = $group["accounts"] ?? [];
                foreach ($accounts as $accName) {
                    $accName = trim($accName);
                    if ($accName === "") continue;

                    $stmt = $pdo->prepare(
                        "INSERT INTO accounts (account_name, company_id, subgroup_id, user_id, scope)
                         VALUES (:aname, :cid, :sid, :uid, :scope)"
                    );
                    $stmt->execute([
                        'aname' => $accName,
                        'cid'   => $companyId,
                        'sid'   => $subgroupId,
                        'uid'   => $userId,
                        'scope' => null
                    ]);
                }
            }

            echo json_encode(["status" => "success", "message" => "Structure saved successfully."]);
            break;


        /* ---------------------------------------------------------
         * Fallback
         * --------------------------------------------------------- */
        default:
            echo json_encode(["error" => "Unknown command"]);
            break;
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Unexpected error: " . $e->getMessage()]);
}
?>










