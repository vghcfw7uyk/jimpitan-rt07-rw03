
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "koneksi.php";

function kembaliGaleri($pesan) {
    $_SESSION["flash_galeri"] = $pesan;
    header("Location: admin_galeri.php");
    exit;
}

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: admin_galeri.php");
    exit;
}

if (
    empty($_SESSION["csrf"]) ||
    !hash_equals($_SESSION["csrf"], $_POST["csrf"] ?? "")
) {
    kembaliGaleri("Permintaan tidak valid. Silakan coba lagi.");
}

$id = filter_var(
    $_POST["id"] ?? "",
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {
    kembaliGaleri("ID media tidak valid.");
}

try {

    $stmt = $pdo->prepare(
        "SELECT nama_foto FROM galeri WHERE id = ?"
    );

    $stmt->execute([$id]);

    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$data) {
        kembaliGaleri("Foto atau video tidak ditemukan.");
    }

    $namaFile = basename($data["nama_foto"]);

    $stmt = $pdo->prepare(
        "DELETE FROM galeri WHERE id = ?"
    );

    $stmt->execute([$id]);

    $lokasiFile = __DIR__ . "/uploads/" . $namaFile;

    if (is_file($lokasiFile)) {
        unlink($lokasiFile);
    }

    kembaliGaleri("Foto atau video berhasil dihapus.");

} catch (Throwable $e) {

    error_log($e->getMessage());

    kembaliGaleri("Gagal menghapus media.");
}
