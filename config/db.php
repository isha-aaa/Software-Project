<?php
/**
 * Database Configuration (PDO)
 * Default XAMPP credentials: host=127.0.0.1, user=root, password=""
 */

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'urbancart');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    die('
        <div style="font-family:Segoe UI,sans-serif;max-width:600px;margin:60px auto;padding:24px;border:1px solid #fecaca;background:#fef2f2;border-radius:10px;color:#991b1b;">
            <h2 style="margin-top:0;">Database Connection Error</h2>
            <p>Could not connect to the <strong>urbancart</strong> MySQL database.</p>
            <p style="font-size:14px;">Please make sure Apache and MySQL are running in XAMPP and that you imported <code>database/urbancart.sql</code> in phpMyAdmin.</p>
        </div>
    ');
}
