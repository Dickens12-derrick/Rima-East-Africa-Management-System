<?php
declare(strict_types=1);
session_start();

define("APP_NAME", "RIMA Management System");
define("BASE_URL", "");
define("DB_HOST", getenv("RIMA_DB_HOST") ?: "localhost");
define("DB_NAME", getenv("RIMA_DB_NAME") ?: "rima_management");
define("DB_USER", getenv("RIMA_DB_USER") ?: "rima_app");
define("DB_PASS", getenv("RIMA_DB_PASS") ?: "");

date_default_timezone_set("Africa/Kampala");

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ],
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit(
        "Database connection failed. Check config/config.php and import database/schema.sql."
    );
}
