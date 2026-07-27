<?php
/**
 * Database Class (PDO OOP Wrapper)
 * Sigma OTP System
 */

class Database {
    private static ?PDO $instance = null;
    private static string $driver = 'mysql';

    private function __construct() {}
    private function __clone() {}

    /**
     * Get PDO Database Connection
     */
    public static function getInstance(): PDO {
        if (self::$instance === null) {
            $config = require __DIR__ . '/../config/database.php';
            self::$driver = $config['driver'] ?? 'mysql';

            try {
                if (self::$driver === 'sqlite') {
                    $sqlitePath = $config['database'] ?? __DIR__ . '/../database/sigma_otp.sqlite';
                    self::$instance = new PDO("sqlite:" . $sqlitePath, null, null, $config['options']);
                    self::ensureSqliteTablesExist(self::$instance);
                } else {
                    // Try connecting to MySQL
                    $dsn = sprintf(
                        "mysql:host=%s;port=%s;dbname=%s;charset=%s",
                        $config['host'],
                        $config['port'],
                        $config['database'],
                        $config['charset']
                    );
                    self::$instance = new PDO($dsn, $config['username'], $config['password'], $config['options']);
                }
            } catch (PDOException $e) {
                // Fallback to SQLite if MySQL fails (e.g. in dev server environment without running MySQL daemon)
                try {
                    $sqlitePath = __DIR__ . '/../database/sigma_otp.sqlite';
                    self::$driver = 'sqlite';
                    self::$instance = new PDO("sqlite:" . $sqlitePath, null, null, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                    ]);
                    self::ensureSqliteTablesExist(self::$instance);
                } catch (PDOException $ex) {
                    throw new Exception("Database Connection Error: " . $e->getMessage());
                }
            }
        }
        return self::$instance;
    }

    /**
     * Helper to auto-create SQLite schema if MySQL is offline
     */
    private static function ensureSqliteTablesExist(PDO $pdo): void {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                fullname TEXT NOT NULL,
                email TEXT UNIQUE NOT NULL,
                password TEXT NOT NULL,
                is_verified INTEGER DEFAULT 0,
                status TEXT DEFAULT 'active',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS otp_codes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                otp_hash TEXT NOT NULL,
                expired_at DATETIME NOT NULL,
                attempts INTEGER DEFAULT 0,
                is_used INTEGER DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS login_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NULL,
                ip_address TEXT NOT NULL,
                browser TEXT NOT NULL,
                login_time DATETIME DEFAULT CURRENT_TIMESTAMP,
                status TEXT NOT NULL,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
            );

            CREATE TABLE IF NOT EXISTS password_resets (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                token TEXT UNIQUE NOT NULL,
                expired_at DATETIME NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            );
        ");
    }

    /**
     * Get active driver
     */
    public static function getDriver(): string {
        return self::$driver;
    }
}
