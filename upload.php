
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "koneksi.php";

function gagalUpload($pesan) {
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
    gagalUpload("Permintaan tidak valid. Silakan refresh halaman.");
}

$namaKegiatan = trim($_POST["nama_kegiatan"] ?? "");

if ($namaKegiatan === "" || mb_strlen($namaKegiatan) > 150) {
    gagalUpload("Nama kegiatan tidak valid.");
}

if (!isset($_FILES["media"])) {
    gagalUpload("Silakan pilih foto atau video.");
}

$file = $_FILES["media"];

if ($file["error"] !== UPLOAD_ERR_OK) {
    gagalUpload("Upload gagal. Periksa ukuran file atau koneksi.");
}

$batasUkuran = 100 * 1024 * 1024;

if ($file["size"] <= 0 || $file["size"] > $batasUkuran) {
    gagalUpload("Ukuran file maksimal adalah 100 MB.");
}

if (!is_uploaded_file($file["tmp_name"])) {
    gagalUpload("File upload tidak valid.");
}

// PERIKSA JENIS FILE BERDASARKAN MIME
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file["tmp_name"]);

$jenisFile = [
    "image/jpeg" => ["jpg", "foto"],
    "image/png"  => ["png", "foto"],
    "image/webp" => ["webp", "foto"],
    "image/gif"  => ["gif", "foto"],

    "video/mp4"  => ["mp4", "video"],
    "video/webm" => ["webm", "video"],
    "video/ogg"  => ["ogv", "video"]
];

if (!isset($jenisFile[$mime])) {
    gagalUpload("Format file tidak didukung.");
}

$ekstensi = $jenisFile[$mime][0];
$tipeMedia = $jenisFile[$mime][1];

// PASTIKAN FOLDER UPLOAD TERSEDIA
$folder = __DIR__ . "/uploads/";

if (!is_dir($folder)) {
    if (!mkdir($folder, 0755, true)) {
        gagalUpload("Folder uploads tidak dapat dibuat.");
    }
}

if (!is_writable($folder)) {
    gagalUpload("Folder uploads tidak memiliki izin menulis.");
}

// NAMA FILE ACAK
$namaFile = bin2hex(random_bytes(16)) . "." . $ekstensi;

$tujuan = $folder . $namaFile;

if (!move_uploaded_file($file["tmp_name"], $tujuan)) {
    gagalUpload("Gagal menyimpan file ke folder uploads.");
}

try {

    $stmt = $pdo->prepare(
        "INSERT INTO galeri
        (nama_foto, nama_kegiatan, tanggal, tipe_media)
        VALUES (?, ?, ?, ?)"
    );

    $stmt->execute([
        $namaFile,
        $namaKegiatan,
        date("Y-m-d H:i:s"),
        $tipeMedia
    ]);

    $_SESSION["flash_galeri"] =
        ucfirst($tipeMedia) . " kegiatan berhasil diupload!";

    header("Location: admin_galeri.php");
    exit;

} catch (Throwable $e) {

    if (is_file($tujuan)) {
        unlink($tujuan);
    }

    error_log($e->getMessage());

    gagalUpload("Gagal menyimpan data ke database.");
}
