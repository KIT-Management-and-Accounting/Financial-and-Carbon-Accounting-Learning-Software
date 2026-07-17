<?php

function appConfig(): array
{
    $localConfigPath = __DIR__ . '/config.local.php';
    $localConfig = file_exists($localConfigPath) ? require $localConfigPath : [];

    return [
        'db' => [
            'host' => $localConfig['db']['host'] ?? getenv('DB_HOST') ?: 'localhost',
            'name' => $localConfig['db']['name'] ?? getenv('DB_NAME') ?: '',
            'user' => $localConfig['db']['user'] ?? getenv('DB_USER') ?: '',
            'pass' => $localConfig['db']['pass'] ?? getenv('DB_PASS') ?: '',
            'charset' => $localConfig['db']['charset'] ?? getenv('DB_CHARSET') ?: 'utf8mb4',
        ],
        'mail' => [
            'host' => $localConfig['mail']['host'] ?? getenv('SMTP_HOST') ?: '',
            'username' => $localConfig['mail']['username'] ?? getenv('SMTP_USER') ?: '',
            'password' => $localConfig['mail']['password'] ?? getenv('SMTP_PASS') ?: '',
            'from' => $localConfig['mail']['from'] ?? getenv('SMTP_FROM') ?: '',
            'from_name' => $localConfig['mail']['from_name'] ?? getenv('SMTP_FROM_NAME') ?: 'Corporate Carbon Tool',
            'port' => (int)($localConfig['mail']['port'] ?? getenv('SMTP_PORT') ?: 587),
        ],
        'admin' => [
            'reset_pin' => $localConfig['admin']['reset_pin'] ?? getenv('ADMIN_RESET_PIN') ?: '',
        ],
    ];
}

function createPdo(): PDO
{
    $db = appConfig()['db'];

    if (!$db['host'] || !$db['name'] || !$db['user']) {
        throw new RuntimeException('Database configuration is missing. Create config.local.php or set DB_* environment variables.');
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        $db['host'],
        $db['name'],
        $db['charset']
    );

    return new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
}

function appTableColumnExists(PDO $pdo, string $table, string $column): bool
{
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $column = preg_replace('/[^a-zA-Z0-9_]/', '', $column);
    if ($table === '' || $column === '') {
        return false;
    }

    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `$table` LIKE " . $pdo->quote($column));
        return (bool)$stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return false;
    }
}

function ensureUsersNicknameColumn(PDO $pdo): void
{
    if (!appTableColumnExists($pdo, 'users', 'nickname')) {
        $pdo->exec("ALTER TABLE users ADD COLUMN nickname VARCHAR(80) DEFAULT NULL AFTER email");
    }
}

function ensureUsersDeactivatedColumn(PDO $pdo): void
{
    if (!appTableColumnExists($pdo, 'users', 'deactivated_at')) {
        $pdo->exec("ALTER TABLE users ADD COLUMN deactivated_at DATETIME DEFAULT NULL");
    }
}

function ensureUsersAvatarColumn(PDO $pdo): void
{
    if (!appTableColumnExists($pdo, 'users', 'avatar_id')) {
        $pdo->exec("ALTER TABLE users ADD COLUMN avatar_id TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER nickname");
    }
}

function appUserIsDeactivated(PDO $pdo, int $userId): bool
{
    ensureUsersDeactivatedColumn($pdo);

    $stmt = $pdo->prepare("SELECT deactivated_at FROM users WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $userId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return !$row || !empty($row['deactivated_at']);
}
