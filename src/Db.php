<?php
declare(strict_types=1);

namespace CNeuron;

use PDO;

class Db
{
    private static ?PDO $pdo = null;

    public static function conn(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $dir = __DIR__ . '/../storage';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $dbPath = $dir . '/cneuron.db';
        $pdo = new PDO('sqlite:' . $dbPath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA journal_mode = WAL;');
        $pdo->exec('PRAGMA foreign_keys = ON;');

        self::migrate($pdo);
        self::$pdo = $pdo;
        return self::$pdo;
    }

    private static function migrate(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS settings (
                k TEXT PRIMARY KEY,
                v TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS agents (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                provider TEXT NOT NULL DEFAULT 'openai',
                model TEXT NOT NULL DEFAULT 'gpt-4o-mini',
                api_key TEXT NOT NULL DEFAULT '',
                base_url TEXT NOT NULL DEFAULT '',
                instructions TEXT NOT NULL DEFAULT '',
                temperature REAL NOT NULL DEFAULT 0.4,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS tools (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                description TEXT NOT NULL,
                method TEXT NOT NULL DEFAULT 'POST',
                url TEXT NOT NULL,
                headers_json TEXT NOT NULL DEFAULT '{}',
                require_approval INTEGER NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS rag_docs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL,
                chunk_size INTEGER NOT NULL DEFAULT 600,
                chunk_count INTEGER NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS rag_chunks (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                doc_id INTEGER NOT NULL,
                chunk_index INTEGER NOT NULL,
                content TEXT NOT NULL,
                FOREIGN KEY(doc_id) REFERENCES rag_docs(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS traces (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                agent_id INTEGER,
                agent_name TEXT NOT NULL,
                provider TEXT NOT NULL,
                model TEXT NOT NULL,
                user_prompt TEXT NOT NULL,
                assistant_reply TEXT NOT NULL,
                input_tokens INTEGER NOT NULL DEFAULT 0,
                output_tokens INTEGER NOT NULL DEFAULT 0,
                cost_usd REAL NOT NULL DEFAULT 0.0,
                latency_ms INTEGER NOT NULL DEFAULT 0,
                tools_called_json TEXT NOT NULL DEFAULT '[]',
                status TEXT NOT NULL DEFAULT 'ok',
                error_msg TEXT NOT NULL DEFAULT '',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS approvals (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                agent_name TEXT NOT NULL,
                tool_name TEXT NOT NULL,
                method TEXT NOT NULL,
                url TEXT NOT NULL,
                headers_json TEXT NOT NULL DEFAULT '{}',
                payload_json TEXT NOT NULL DEFAULT '{}',
                reason TEXT NOT NULL DEFAULT '',
                status TEXT NOT NULL DEFAULT 'pending',
                exec_status_code INTEGER,
                exec_response TEXT NOT NULL DEFAULT '',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                decided_at DATETIME
            );
        ");

        $hasPw = $pdo->query("SELECT v FROM settings WHERE k='admin_pw_hash'")->fetchColumn();
        if (!$hasPw) {
            $stmt = $pdo->prepare("INSERT OR IGNORE INTO settings (k, v) VALUES (?, ?)");
            $stmt->execute(['admin_pw_hash', password_hash('admin1234', PASSWORD_BCRYPT)]);
            $stmt->execute(['widget_api_key', 'cn_' . bin2hex(random_bytes(16))]);
        }

        $agentCount = (int)$pdo->query("SELECT COUNT(*) FROM agents")->fetchColumn();
        if ($agentCount === 0) {
            $stmt = $pdo->prepare("
                INSERT INTO agents (name, provider, model, api_key, base_url, instructions, temperature)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                'Support & Ops Assistant',
                'openai',
                'gpt-4o-mini',
                '',
                '',
                'You are a helpful AI assistant connected to CNeuron. Use attached RAG knowledge when available, and call registered tools accurately. Keep answers concise.',
                0.4
            ]);
        }
    }

    public static function getSetting(string $key, string $default = ''): string
    {
        $stmt = self::conn()->prepare("SELECT v FROM settings WHERE k = ?");
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        return $val !== false ? (string)$val : $default;
    }

    public static function setSetting(string $key, string $value): void
    {
        $stmt = self::conn()->prepare("INSERT INTO settings (k, v) VALUES (?, ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v");
        $stmt->execute([$key, $value]);
    }
}
