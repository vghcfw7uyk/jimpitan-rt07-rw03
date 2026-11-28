
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// =====================================
// KONFIGURASI DATABASE
// =====================================

$host = getenv("DB_HOST") ?: "localhost";
$dbname = getenv("DB_NAME") ?: "jimpitan";
$username = getenv("DB_USER") ?: "root";
$password = getenv("DB_PASS") ?: "";

// =====================================
// KONEKSI DATABASE
// =====================================

try {

    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $pdo->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

} catch (PDOException $e) {

    error_log("Koneksi database gagal: " . $e->getMessage());

    die("Koneksi database gagal. Silakan hubungi administrator.");

}
