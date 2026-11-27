
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "koneksi.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: admin_galeri.php");
    exit;
}

// Periksa token keamanan
if (
    !isset($_POST["csrf"]) ||
    !isset($_SESSION["csrf"]) ||
    !hash_equals($_SESSION["csrf"], $_POST["csrf"])
) {
    header("Location: admin_galeri.php?status=csrf_gagal");
    exit;
}

// Periksa file
if (!isset($_FILES["foto_beranda"]) || $_FILES["foto_beranda"]["error"] !== UPLOAD_ERR_OK) {
    header("Location: admin_galeri.php?status=upload_gagal");
    exit;
}

$file = $_FILES["foto_beranda"];

// Maksimal 5 MB
if ($file["size"] > 5 * 1024 * 1024) {
    header("Location: admin_galeri.php?status=ukuran_gagal");
    exit;
}

// Periksa jenis file berdasarkan MIME
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $file["tmp_name"]);
finfo_close($finfo);

$jenisDiizinkan = [
    "image/jpeg" => "jpg",
    "image/png"  => "png",
    "image/webp" => "webp"
];

if (!isset($jenisDiizinkan[$mime])) {
    header("Location: admin_galeri.php?status=format_gagal");
    exit;
}

// Folder penyimpanan
$folder = __DIR__ . "/uploads/";

if (!is_dir($folder)) {
    if (!mkdir($folder, 0755, true)) {
        header("Location: admin_galeri.php?status=folder_gagal");
        exit;
    }
}

// Buat nama file baru
$ekstensi = $jenisDiizinkan[$mime];
$namaFile = "beranda_" . bin2hex(random_bytes(10)) . "." . $ekstensi;
$tujuan = $folder . $namaFile;

// Pindahkan foto ke folder uploads
if (!move_uploaded_file($file["tmp_name"], $tujuan)) {
    header("Location: admin_galeri.php?status=upload_gagal");
    exit;
}

// Simpan nama foto utama di file khusus
$filePengaturan = $folder . "foto_beranda.txt";
$fotoLama = "";

if (file_exists($filePengaturan)) {
    $fotoLama = trim(file_get_contents($filePengaturan));
}

if (file_put_contents($filePengaturan, $namaFile, LOCK_EX) === false) {
    unlink($tujuan);
    header("Location: admin_galeri.php?status=simpan_gagal");
    exit;
}

// Hapus hanya foto beranda lama, bukan foto galeri
if (
    $fotoLama !== "" &&
    basename($fotoLama) === $fotoLama &&
    strpos($fotoLama, "beranda_") === 0 &&
    is_file($folder . $fotoLama)
) {
    unlink($folder . $fotoLama);
}

header("Location: admin_galeri.php?status=beranda_berhasil");
exit;
