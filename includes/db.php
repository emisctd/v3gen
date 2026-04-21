<?php
function get_db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('sqlite:' . DB_FILE);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');
        _init_db($pdo);
    }
    return $pdo;
}

function _init_db(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS members (
        id         INTEGER PRIMARY KEY AUTOINCREMENT,
        nama       TEXT    NOT NULL,
        lokasi     TEXT    NOT NULL,
        team       TEXT    NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS payments (
        id              INTEGER PRIMARY KEY AUTOINCREMENT,
        member_id       INTEGER NOT NULL,
        original_amount INTEGER NOT NULL,
        split_amount    INTEGER,
        is_xctd         INTEGER DEFAULT 0,
        notes           TEXT,
        created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY(member_id) REFERENCES members(id) ON DELETE CASCADE
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS weekly_obligations (
        id          INTEGER PRIMARY KEY AUTOINCREMENT,
        member_id   INTEGER NOT NULL,
        week_number INTEGER NOT NULL,
        year        INTEGER NOT NULL,
        amount_due  INTEGER NOT NULL DEFAULT 200000,
        is_paid     INTEGER DEFAULT 0,
        paid_at     DATETIME,
        UNIQUE(member_id, week_number, year),
        FOREIGN KEY(member_id) REFERENCES members(id) ON DELETE CASCADE
    )");
}
