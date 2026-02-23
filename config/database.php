<?php
// =============================================
// App Config & Database Connection
// =============================================
define('APP_NAME', 'Kasir Restoran');
// Gunakan opsi sesuai cara menjalankan:
if (!defined('BASE_URL')) {
    define('BASE_URL', '/sistem_kasir_restoran'); // ← php -S localhost:8000 dari /Users/josjaya
    // define('BASE_URL', '');                    // ← Herd atau XAMPP (folder ini sebagai root)
}

define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_resto');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die('<div style="font-family:Inter,sans-serif;padding:2rem;color:#dc2626;max-width:600px;margin:2rem auto;border:1px solid #fee2e2;border-radius:8px;background:#fff">
                <h3 style="margin:0 0 1rem">&#9888; Koneksi Database Gagal</h3>
                <p>' . htmlspecialchars($e->getMessage()) . '</p>
                <p style="color:#64748b;font-size:.875rem">Periksa konfigurasi di <code>config/database.php</code></p>
            </div>');
        }
    }
    return $pdo;
}
