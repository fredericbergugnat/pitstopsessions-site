<?php
// Database access (PDO). Tables are created automatically on first use.

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $pdo = new PDO(cfg('db.dsn'), cfg('db.user'), cfg('db.pass'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    try {
        $pdo->query('SELECT name_locked FROM users LIMIT 1');
        $pdo->query('SELECT 1 FROM requests LIMIT 1');
        $pdo->query('SELECT 1 FROM waivers LIMIT 1');
        $pdo->query('SELECT 1 FROM blog_posts LIMIT 1');
    } catch (PDOException $e) {
        migrate($pdo);
    }
    return $pdo;
}

function migrate(PDO $pdo): void
{
    $mysql = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
    $id = $mysql ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $ref = $mysql ? 'INT UNSIGNED' : 'INTEGER';
    $tail = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id $id,
        email VARCHAR(190) NOT NULL UNIQUE,
        name VARCHAR(120) NOT NULL DEFAULT '',
        avatar_url VARCHAR(500) NULL,
        password_hash VARCHAR(255) NULL,
        google_id VARCHAR(64) NULL UNIQUE,
        name_locked SMALLINT NOT NULL DEFAULT 0,
        role VARCHAR(20) NOT NULL DEFAULT 'member',
        email_verified_at DATETIME NULL,
        created_at DATETIME NOT NULL,
        last_login_at DATETIME NULL
    )$tail");

    // Columns added after the first release.
    try {
        $pdo->exec('ALTER TABLE users ADD COLUMN name_locked SMALLINT NOT NULL DEFAULT 0');
    } catch (PDOException $e) {
        // already there
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS user_tokens (
        id $id,
        user_id $ref NOT NULL,
        type VARCHAR(10) NOT NULL,
        token_hash CHAR(64) NOT NULL UNIQUE,
        expires_at DATETIME NOT NULL,
        used_at DATETIME NULL
    )$tail");

    // Messages sent from the public site: custom session, coach, notify me.
    $pdo->exec("CREATE TABLE IF NOT EXISTS requests (
        id $id,
        type VARCHAR(10) NOT NULL,
        name VARCHAR(120) NOT NULL DEFAULT '',
        contact VARCHAR(190) NOT NULL,
        message TEXT NULL,
        details VARCHAR(190) NULL,
        lang VARCHAR(2) NOT NULL DEFAULT 'en',
        ip VARCHAR(45) NOT NULL,
        status VARCHAR(10) NOT NULL DEFAULT 'new',
        created_at DATETIME NOT NULL
    )$tail");

    // Signed participation waivers. A new row each time a member signs again; the latest counts.
    $pdo->exec("CREATE TABLE IF NOT EXISTS waivers (
        id $id,
        user_id $ref NOT NULL,
        version VARCHAR(20) NOT NULL,
        full_name VARCHAR(120) NOT NULL,
        dob DATE NOT NULL,
        phone VARCHAR(40) NOT NULL,
        emergency_name VARCHAR(120) NOT NULL,
        emergency_phone VARCHAR(40) NOT NULL,
        conditions VARCHAR(255) NOT NULL DEFAULT '',
        health_notes TEXT NULL,
        guardian_name VARCHAR(120) NULL,
        photo_consent SMALLINT NOT NULL DEFAULT 0,
        signature VARCHAR(120) NOT NULL,
        lang VARCHAR(2) NOT NULL,
        ip VARCHAR(45) NOT NULL,
        user_agent VARCHAR(255) NOT NULL DEFAULT '',
        signed_at DATETIME NOT NULL
    )$tail");

    $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
        id $id,
        ip VARCHAR(45) NOT NULL,
        email VARCHAR(190) NOT NULL,
        created_at DATETIME NOT NULL
    )$tail");

    blog_migrate($pdo);
}

function now(int $offset = 0): string
{
    return gmdate('Y-m-d H:i:s', time() + $offset);
}

function q(string $sql, array $args = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($args);
    return $st;
}
