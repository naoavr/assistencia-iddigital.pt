<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $pdo = new PDO('sqlite:' . DB_FILE, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('PRAGMA busy_timeout = 5000');

    $versao = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
    if ($versao < 1) {
        $pdo->exec(<<<SQL
CREATE TABLE IF NOT EXISTS clientes (
    id        INTEGER PRIMARY KEY AUTOINCREMENT,
    nome      TEXT NOT NULL,
    nif       TEXT NOT NULL DEFAULT '',
    email     TEXT NOT NULL DEFAULT '',
    telefone  TEXT NOT NULL DEFAULT '',
    notas     TEXT NOT NULL DEFAULT '',
    criado_em TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS dispositivos (
    node_id       TEXT PRIMARY KEY,
    cliente_id    INTEGER REFERENCES clientes(id) ON DELETE SET NULL,
    nome          TEXT NOT NULL DEFAULT '',
    atualizado_em TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS sessoes (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    cliente_id  INTEGER NOT NULL REFERENCES clientes(id) ON DELETE RESTRICT,
    node_id     TEXT NOT NULL,
    dispositivo TEXT NOT NULL DEFAULT '',
    utilizador  TEXT NOT NULL DEFAULT '',
    inicio      TEXT NOT NULL,
    fim         TEXT,
    notas       TEXT NOT NULL DEFAULT ''
);
CREATE INDEX IF NOT EXISTS idx_sessoes_cliente ON sessoes(cliente_id);
CREATE INDEX IF NOT EXISTS idx_sessoes_inicio  ON sessoes(inicio);
CREATE INDEX IF NOT EXISTS idx_sessoes_aberta  ON sessoes(node_id, fim);

CREATE TABLE IF NOT EXISTS login_tentativas (
    id     INTEGER PRIMARY KEY AUTOINCREMENT,
    ip     TEXT NOT NULL,
    quando INTEGER NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_login_ip ON login_tentativas(ip, quando);

PRAGMA user_version = 1;
SQL);
    }

    return $pdo;
}
