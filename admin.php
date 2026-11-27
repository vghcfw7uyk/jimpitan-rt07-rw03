
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "koneksi.php";
date_default_timezone_set("Asia/Jakarta");

// =====================================
// CEK LOGIN ADMIN
// =====================================
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

// =====================================
// FUNGSI BANTUAN
// =====================================
if (!function_exists("adminJimpitanRupiah")) {
    function adminJimpitanRupiah($angka) {
        return "Rp " . number_format((float)$angka, 0, ",", ".");
    }
}

if (!function_exists("adminJimpitanTanggalValid")) {
    function adminJimpitanTanggalValid($tanggal) {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            return false;
        }

        $bagian = explode("-", $tanggal);

        return checkdate(
            (int)$bagian[1],
            (int)$bagian[2],
            (int)$bagian[0]
        );
    }
}

if (!function_exists("adminJimpitanNamaBulan")) {
    function adminJimpitanNamaBulan($tanggal) {
        $bulan = [
            "01" => "Januari",
            "02" => "Februari",
            "03" => "Maret",
            "04" => "April",
            "05" => "Mei",
            "06" => "Juni",
            "07" => "Juli",
            "08" => "Agustus",
            "09" => "September",
            "10" => "Oktober",
            "11" => "November",
            "12" => "Desember"
        ];

        $angka = substr($tanggal, 5, 2);
        $tahun = substr($tanggal, 0, 4);

        return ($bulan[$angka] ?? $angka) . " " . $tahun;
    }
}

if (!function_exists("adminJimpitanRedirect")) {
    function adminJimpitanRedirect($pesan) {
        $_SESSION["flash"] = $pesan;
        header("Location: admin.php");
        exit;
    }
}

// =====================================
// TOKEN KEAMANAN
// =====================================
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_token"];

// =====================================
// AMBIL SALDO AWAL
// =====================================
try {
    $saldoAwal = (float)$pdo->query(
        "SELECT COALESCE(SUM(nominal), 0) FROM saldo_awal"
    )->fetchColumn();
} catch (PDOException $e) {
    die("Terjadi kesalahan saat mengambil saldo awal.");
}

// =====================================
// PROSES FORM
// =====================================
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        adminJimpitanRedirect("Permintaan tidak valid. Silakan coba lagi.");
    }

    $aksi = $_POST["aksi"] ?? "";

    // =================================
    // TAMBAH PEMASUKAN
    // =================================
    if ($aksi === "tambah_masuk") {

        $tanggal = trim($_POST["tanggal"] ?? "");
        $nominal = preg_replace('/\D/', '', $_POST["nominal"] ?? "");
        $keterangan = trim($_POST["keterangan"] ?? "");

        if (!adminJimpitanTanggalValid($tanggal)) {
            adminJimpitanRedirect("Tanggal pemasukan tidak valid.");
        }

        if ($nominal === "" || (float)$nominal <= 0) {
            adminJimpitanRedirect("Nominal pemasukan harus lebih dari nol.");
        }

        $stmt = $pdo->prepare("
            INSERT INTO laporan
            (tanggal, nama_warga, nominal, keterangan)
            VALUES (?, ?, ?, ?)
        ");

        $stmt->execute([
            $tanggal,
            "Warga",
            (float)$nominal,
            $keterangan
        ]);

        adminJimpitanRedirect("Pemasukan berhasil ditambahkan.");
    }

    // =================================
    // TAMBAH PENGELUARAN
    // =================================
    if ($aksi === "tambah_keluar") {

        $tanggal = trim($_POST["tanggal"] ?? "");
        $nominal = preg_replace('/\D/', '', $_POST["nominal"] ?? "");
        $keterangan = trim($_POST["keterangan"] ?? "");

        if (!adminJimpitanTanggalValid($tanggal)) {
            adminJimpitanRedirect("Tanggal pengeluaran tidak valid.");
        }

        if ($nominal === "" || (float)$nominal <= 0) {
            adminJimpitanRedirect("Nominal pengeluaran harus lebih dari nol.");
        }

        if ($keterangan === "") {
            adminJimpitanRedirect("Keterangan pengeluaran wajib diisi.");
        }

        try {
            $pdo->beginTransaction();

            $totalMasuk = (float)$pdo->query(
                "SELECT COALESCE(SUM(nominal),0) FROM laporan"
            )->fetchColumn();

            $totalKeluar = (float)$pdo->query(
                "SELECT COALESCE(SUM(nominal),0) FROM pengeluaran"
            )->fetchColumn();

            $saldoSekarang = $saldoAwal + $totalMasuk - $totalKeluar;

            if ($saldoSekarang <= 0) {
                $pdo->rollBack();
                adminJimpitanRedirect("Saldo kas kosong. Pengeluaran tidak dapat ditambahkan.");
            }

            if ((float)$nominal > $saldoSekarang) {
                $pdo->rollBack();
                adminJimpitanRedirect("Pengeluaran melebihi saldo kas yang tersedia.");
            }

            $stmt = $pdo->prepare("
                INSERT INTO pengeluaran
                (tanggal, nominal, keterangan)
                VALUES (?, ?, ?)
            ");

            $stmt->execute([
                $tanggal,
                (float)$nominal,
                $keterangan
            ]);

            $pdo->commit();

            adminJimpitanRedirect("Pengeluaran berhasil ditambahkan.");

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            adminJimpitanRedirect("Gagal menambahkan pengeluaran.");
        }
    }

    // =================================
    // EDIT PEMASUKAN
    // =================================
    if ($aksi === "edit_masuk") {

        $id = (int)($_POST["id"] ?? 0);
        $tanggal = trim($_POST["tanggal"] ?? "");
        $nominal = preg_replace('/\D/', '', $_POST["nominal"] ?? "");
        $keterangan = trim($_POST["keterangan"] ?? "");

        if ($id <= 0 || !adminJimpitanTanggalValid($tanggal)) {
            adminJimpitanRedirect("Data pemasukan tidak valid.");
        }

        if ($nominal === "" || (float)$nominal <= 0) {
            adminJimpitanRedirect("Nominal pemasukan harus lebih dari nol.");
        }

        $stmt = $pdo->prepare("SELECT * FROM laporan WHERE id = ?");
        $stmt->execute([$id]);
        $dataLama = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$dataLama) {
            adminJimpitanRedirect("Data pemasukan tidak ditemukan.");
        }

        $totalMasuk = (float)$pdo->query(
            "SELECT COALESCE(SUM(nominal),0) FROM laporan"
        )->fetchColumn();

        $totalKeluar = (float)$pdo->query(
            "SELECT COALESCE(SUM(nominal),0) FROM pengeluaran"
        )->fetchColumn();

        $saldoSetelahEdit =
            $saldoAwal +
            $totalMasuk -
            (float)$dataLama["nominal"] +
            (float)$nominal -
            $totalKeluar;

        if ($saldoSetelahEdit < 0) {
            adminJimpitanRedirect("Pemasukan tidak dapat diubah karena saldo akan menjadi minus.");
        }

        $stmt = $pdo->prepare("
            UPDATE laporan
            SET tanggal = ?, nominal = ?, keterangan = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $tanggal,
            (float)$nominal,
            $keterangan,
            $id
        ]);

        adminJimpitanRedirect("Pemasukan berhasil diperbarui.");
    }

    // =================================
    // EDIT PENGELUARAN
    // =================================
    if ($aksi === "edit_keluar") {

        $id = (int)($_POST["id"] ?? 0);
        $tanggal = trim($_POST["tanggal"] ?? "");
        $nominal = preg_replace('/\D/', '', $_POST["nominal"] ?? "");
        $keterangan = trim($_POST["keterangan"] ?? "");

        if ($id <= 0 || !adminJimpitanTanggalValid($tanggal)) {
            adminJimpitanRedirect("Data pengeluaran tidak valid.");
        }

        if ($nominal === "" || (float)$nominal <= 0) {
            adminJimpitanRedirect("Nominal pengeluaran harus lebih dari nol.");
        }

        if ($keterangan === "") {
            adminJimpitanRedirect("Keterangan pengeluaran wajib diisi.");
        }

        $stmt = $pdo->prepare("SELECT * FROM pengeluaran WHERE id = ?");
        $stmt->execute([$id]);
        $dataLama = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$dataLama) {
            adminJimpitanRedirect("Data pengeluaran tidak ditemukan.");
        }

        $totalMasuk = (float)$pdo->query(
            "SELECT COALESCE(SUM(nominal),0) FROM laporan"
        )->fetchColumn();

        $totalKeluar = (float)$pdo->query(
            "SELECT COALESCE(SUM(nominal),0) FROM pengeluaran"
        )->fetchColumn();

        $saldoTersedia =
            $saldoAwal +
            $totalMasuk -
            ($totalKeluar - (float)$dataLama["nominal"]);

        if ((float)$nominal > $saldoTersedia) {
            adminJimpitanRedirect("Nominal pengeluaran melebihi saldo yang tersedia.");
        }

        $stmt = $pdo->prepare("
            UPDATE pengeluaran
            SET tanggal = ?, nominal = ?, keterangan = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $tanggal,
            (float)$nominal,
            $keterangan,
            $id
        ]);

        adminJimpitanRedirect("Pengeluaran berhasil diperbarui.");
    }

    // =================================
    // HAPUS PEMASUKAN
    // =================================
    if ($aksi === "hapus_masuk") {

        $id = (int)($_POST["id"] ?? 0);

        $stmt = $pdo->prepare("SELECT nominal FROM laporan WHERE id = ?");
        $stmt->execute([$id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$data) {
            adminJimpitanRedirect("Data pemasukan tidak ditemukan.");
        }

        $totalMasuk = (float)$pdo->query(
            "SELECT COALESCE(SUM(nominal),0) FROM laporan"
        )->fetchColumn();

        $totalKeluar = (float)$pdo->query(
            "SELECT COALESCE(SUM(nominal),0) FROM pengeluaran"
        )->fetchColumn();

        $saldoSetelahHapus =
            $saldoAwal +
            $totalMasuk -
            (float)$data["nominal"] -
            $totalKeluar;

        if ($saldoSetelahHapus < 0) {
            adminJimpitanRedirect("Pemasukan tidak dapat dihapus karena saldo akan menjadi minus.");
        }

        $stmt = $pdo->prepare("DELETE FROM laporan WHERE id = ?");
        $stmt->execute([$id]);

        adminJimpitanRedirect("Pemasukan berhasil dihapus.");
    }

    // =================================
    // HAPUS PENGELUARAN
    // =================================
    if ($aksi === "hapus_keluar") {

        $id = (int)($_POST["id"] ?? 0);

        $stmt = $pdo->prepare("DELETE FROM pengeluaran WHERE id = ?");
        $stmt->execute([$id]);

        adminJimpitanRedirect("Pengeluaran berhasil dihapus.");
    }
}

// =====================================
// AMBIL DATA EDIT
// =====================================
$editJenis = $_GET["edit"] ?? "";
$editId = (int)($_GET["id"] ?? 0);
$dataEdit = null;

if ($editId > 0 && in_array($editJenis, ["masuk", "keluar"], true)) {

    if ($editJenis === "masuk") {
        $stmt = $pdo->prepare("SELECT * FROM laporan WHERE id = ?");
    } else {
        $stmt = $pdo->prepare("SELECT * FROM pengeluaran WHERE id = ?");
    }

    $stmt->execute([$editId]);
    $dataEdit = $stmt->fetch(PDO::FETCH_ASSOC);
}

// =====================================
// TOTAL KEUANGAN
// =====================================
$totalMasuk = (float)$pdo->query(
    "SELECT COALESCE(SUM(nominal),0) FROM laporan"
)->fetchColumn();

$totalKeluar = (float)$pdo->query(
    "SELECT COALESCE(SUM(nominal),0) FROM pengeluaran"
)->fetchColumn();

$saldo = $saldoAwal + $totalMasuk - $totalKeluar;

// =====================================
// PENGELUARAN BULAN INI
// =====================================
$bulanSekarang = date("Y-m");

$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(nominal), 0)
    FROM pengeluaran
    WHERE DATE_FORMAT(tanggal, '%Y-%m') = ?
");
$stmt->execute([$bulanSekarang]);

$pengeluaranBulanIni = (float)$stmt->fetchColumn();

// =====================================
// PEMASUKAN HARI INI
// =====================================
$hariIni = date("Y-m-d");

$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(nominal),0)
    FROM laporan
    WHERE tanggal = ?
");
$stmt->execute([$hariIni]);

$masukHariIni = (float)$stmt->fetchColumn();

// =====================================
// FILTER RIWAYAT TRANSAKSI
// =====================================
$cari = trim($_GET["cari"] ?? "");
$jenisFilter = $_GET["jenis"] ?? "semua";
$bulanFilter = $_GET["bulan"] ?? "semua";

if (!in_array($jenisFilter, ["semua", "masuk", "keluar"], true)) {
    $jenisFilter = "semua";
}

if (
    $bulanFilter !== "semua" &&
    !preg_match('/^\d{4}-\d{2}$/', $bulanFilter)
) {
    $bulanFilter = "semua";
}

// =====================================
// DAFTAR BULAN YANG MEMILIKI TRANSAKSI
// =====================================
$daftarBulan = $pdo->query("
    SELECT bulan FROM (
        SELECT DISTINCT DATE_FORMAT(tanggal, '%Y-%m') AS bulan
        FROM laporan

        UNION

        SELECT DISTINCT DATE_FORMAT(tanggal, '%Y-%m') AS bulan
        FROM pengeluaran
    ) AS daftar
    ORDER BY bulan DESC
")->fetchAll(PDO::FETCH_COLUMN);

// =====================================
// QUERY GABUNGAN PEMASUKAN DAN PENGELUARAN
// =====================================
$sql = "
    SELECT *
    FROM (
        SELECT
            id,
            tanggal,
            nominal,
            keterangan,
            'masuk' AS jenis
        FROM laporan

        UNION ALL

        SELECT
            id,
            tanggal,
            nominal,
            keterangan,
            'keluar' AS jenis
        FROM pengeluaran
    ) AS transaksi
    WHERE 1=1
";

$params = [];

if ($jenisFilter !== "semua") {
    $sql .= " AND jenis = ?";
    $params[] = $jenisFilter;
}

if ($bulanFilter !== "semua") {
    $sql .= " AND DATE_FORMAT(tanggal, '%Y-%m') = ?";
    $params[] = $bulanFilter;
}

if ($cari !== "") {
    $cariNominal = preg_replace('/\D/', '', $cari);

    $sql .= "
        AND (
            keterangan LIKE ?
            OR CAST(nominal AS CHAR) LIKE ?
            OR DATE_FORMAT(tanggal, '%d-%m-%Y') LIKE ?
        )
    ";

    $params[] = "%" . $cari . "%";
    $params[] = "%" . $cariNominal . "%";
    $params[] = "%" . $cari . "%";
}

$sql .= " ORDER BY tanggal DESC, id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$riwayatTransaksi = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =====================================
// TOTAL SESUAI HASIL FILTER
// =====================================
$totalMasukFilter = 0;
$totalKeluarFilter = 0;

foreach ($riwayatTransaksi as $item) {
    if ($item["jenis"] === "masuk") {
        $totalMasukFilter += (float)$item["nominal"];
    } else {
        $totalKeluarFilter += (float)$item["nominal"];
    }
}

// =====================================
// PESAN NOTIFIKASI
// =====================================
$flash = $_SESSION["flash"] ?? "";
unset($_SESSION["flash"]);

?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Jimpitan RT 07 RW 03</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    color: #1e293b;
}

header {
    background: linear-gradient(135deg, #075985, #2563eb);
    color: white;
    padding: 25px 18px;
    text-align: center;
}

header h1 {
    margin: 0 0 8px;
    font-size: 25px;
}

header p {
    margin: 0;
    opacity: .9;
}

nav {
    position: sticky;
    top: 0;
    z-index: 100;
    background: white;
    padding: 12px;
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 9px;
    box-shadow: 0 3px 12px #00000012;
}

nav a {
    text-decoration: none;
    color: #075985;
    background: #e0f2fe;
    padding: 10px 16px;
    border-radius: 30px;
    font-size: 14px;
    font-weight: bold;
}

nav a:hover {
    background: #0284c7;
    color: white;
}

.container {
    max-width: 1200px;
    width: 94%;
    margin: 25px auto;
}

.card {
    background: white;
    padding: 22px;
    border-radius: 15px;
    margin-bottom: 22px;
    box-shadow: 0 4px 15px #0000000c;
}

.card h2 {
    margin-top: 0;
    color: #075985;
    font-size: 21px;
}

.card h3 {
    color: #334155;
}

.notif {
    padding: 14px 17px;
    background: #dcfce7;
    color: #166534;
    border-radius: 10px;
    margin-bottom: 20px;
    font-weight: bold;
}

/* RINGKASAN */
.summary {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 22px;
}

.summary-box {
    padding: 22px;
    border-radius: 15px;
    color: white;
    box-shadow: 0 4px 12px #00000012;
    min-width: 0;
}

.summary-box small {
    display: block;
    margin-bottom: 10px;
    font-size: 15px;
}

.summary-box strong {
    font-size: 25px;
    overflow-wrap: anywhere;
}

.bg-purple {
    background: linear-gradient(135deg, #7c3aed, #a855f7);
}

.bg-red {
    background: linear-gradient(135deg, #dc2626, #f97316);
}

/* FORM */
.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 7px;
}

input,
textarea,
select {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 9px;
    font-size: 15px;
    margin-bottom: 14px;
    font-family: inherit;
}

textarea {
    min-height: 85px;
    resize: vertical;
}

button,
.btn {
    border: none;
    border-radius: 9px;
    padding: 11px 16px;
    font-weight: bold;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    font-size: 14px;
}

.btn-green {
    background: #059669;
    color: white;
}

.btn-red {
    background: #dc2626;
    color: white;
}

.btn-blue {
    background: #2563eb;
    color: white;
}

.btn-gray {
    background: #64748b;
    color: white;
}

button:disabled {
    opacity: .5;
    cursor: not-allowed;
}

.btn:hover {
    opacity: .85;
}

/* LAPORAN HARIAN */
.daily-report {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}

.daily-item {
    padding: 16px;
    border-radius: 11px;
    background: #f1f5f9;
    min-width: 0;
}

.daily-item span {
    display: block;
    color: #64748b;
    margin-bottom: 8px;
    font-size: 13px;
}

.daily-item strong {
    font-size: 19px;
    overflow-wrap: anywhere;
}

/* TABEL TRANSAKSI */
.table-wrap {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

table {
    border-collapse: collapse;
    width: 100%;
    min-width: 650px;
}

th,
td {
    padding: 12px;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
    vertical-align: middle;
}

th {
    background: #e0f2fe;
    color: #075985;
}

tr:hover td {
    background: #f8fafc;
}

.action-area {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
    align-items: center;
}

.action-area form {
    margin: 0;
}

.action-area button {
    white-space: nowrap;
}

.badge-jenis {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    white-space: nowrap;
}

.badge-masuk {
    background: #dcfce7;
    color: #047857;
}

.badge-keluar {
    background: #fee2e2;
    color: #b91c1c;
}

/* FILTER */
.filter-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 16px;
    margin: 15px 0;
}

.filter-grid {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr auto;
    gap: 10px;
    align-items: end;
}

.filter-grid input,
.filter-grid select {
    margin-bottom: 0;
}

.filter-grid label {
    font-size: 13px;
}

.filter-buttons {
    display: flex;
    gap: 7px;
}

.filter-buttons .btn {
    white-space: nowrap;
}

.total-filter {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
    margin: 15px 0;
}

.total-filter-box {
    padding: 15px;
    border-radius: 11px;
    background: #f1f5f9;
}

.total-filter-box span {
    display: block;
    color: #64748b;
    font-size: 13px;
    margin-bottom: 7px;
}

.total-filter-box strong {
    font-size: 18px;
    overflow-wrap: anywhere;
}

.empty-data {
    padding: 25px 15px;
    text-align: center;
    color: #64748b;
    background: #f8fafc;
    border-radius: 10px;
}

/* EDIT */
.edit-card {
    border: 2px solid #93c5fd;
    background: #eff6ff;
}

.edit-card h2 {
    color: #1d4ed8;
}

.info-text {
    color: #64748b;
    font-size: 13px;
}

footer {
    text-align: center;
    padding: 25px;
    color: #64748b;
}

/* TABLET */
@media (max-width: 900px) {
    .container {
        width: 95%;
    }

    .filter-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .summary-box strong {
        font-size: 21px;
    }
}

/* HP */
@media (max-width: 600px) {
    body {
        font-size: 14px;
    }

    header {
        padding: 20px 12px;
    }

    header h1 {
        font-size: 19px;
        line-height: 1.4;
    }

    header p {
        font-size: 12px;
    }

    nav {
        justify-content: flex-start;
        flex-wrap: nowrap;
        overflow-x: auto;
        white-space: nowrap;
        padding: 10px;
        gap: 7px;
    }

    nav a {
        flex-shrink: 0;
        font-size: 12px;
        padding: 10px 13px;
    }

    .container {
        width: 94%;
        margin: 14px auto;
    }

    .card {
        padding: 15px;
        border-radius: 12px;
        margin-bottom: 15px;
    }

    .card h2 {
        font-size: 18px;
    }

    .summary {
        gap: 9px;
    }

    .summary-box {
        padding: 13px 10px;
        border-radius: 11px;
    }

    .summary-box small {
        font-size: 11px;
        line-height: 1.4;
    }

    .summary-box strong {
        font-size: clamp(13px, 3.8vw, 18px);
    }

    .form-grid {
        grid-template-columns: 1fr;
        gap: 0;
    }

    input,
    textarea,
    select {
        font-size: 16px;
        padding: 12px;
    }

    button,
    .btn {
        padding: 10px 12px;
        font-size: 12px;
    }

    .daily-report {
        grid-template-columns: 1fr;
        gap: 9px;
    }

    .daily-item {
        padding: 13px;
    }

    .daily-item strong {
        font-size: 17px;
    }

    .filter-grid {
        grid-template-columns: 1fr;
    }

    .filter-buttons {
        display: grid;
        grid-template-columns: 1fr 1fr;
    }

    .total-filter {
        gap: 8px;
    }

    .total-filter-box {
        padding: 12px 10px;
    }

    .total-filter-box strong {
        font-size: 14px;
    }

    table {
        min-width: 650px;
    }

    th,
    td {
        padding: 10px;
        font-size: 12px;
    }

    .action-area {
        flex-wrap: nowrap;
    }

    footer {
        font-size: 12px;
        padding: 20px 10px;
    }
}

@media (max-width: 360px) {
    .summary-box {
        padding: 11px 8px;
    }

    .summary-box strong {
        font-size: 12px;
    }

    .summary-box small {
        font-size: 10px;
    }

    header h1 {
        font-size: 17px;
    }
}
</style>
</head>

<body>

<header>
    <h1>🏡 ADMIN JIMPITAN RT 07 RW 03</h1>
    <p>Pengelolaan Keuangan dan Kegiatan Lingkungan</p>
</header>

<nav>
    <a href="admin.php">Keuangan</a>
    <a href="admin_struktur.php">Struktur RT</a>
    <a href="admin_galeri.php">Galeri</a>
    <a href="logout.php">Keluar</a>
</nav>

<div class="container">

    <?php if ($flash): ?>
        <div class="notif">
            <?= htmlspecialchars($flash) ?>
        </div>
    <?php endif; ?>

    <!-- RINGKASAN SALDO -->
    <div class="summary">

        <div class="summary-box bg-purple">
            <small>💰 Saldo Saat Ini</small>
            <strong><?= adminJimpitanRupiah($saldo) ?></strong>
        </div>

        <div class="summary-box bg-red">
            <small>📊 Pengeluaran Bulan Ini</small>
            <strong><?= adminJimpitanRupiah($pengeluaranBulanIni) ?></strong>
        </div>

    </div>

    <!-- LAPORAN HARIAN -->
    <section class="card">
        <h2>📅 Laporan Keuangan Hari Ini</h2>

        <div class="daily-report">

            <div class="daily-item">
                <span>📅 Tanggal</span>
                <strong><?= date("d-m-Y") ?></strong>
            </div>

            <div class="daily-item">
                <span>💰 Pemasukan Hari Ini</span>
                <strong style="color:#059669">
                    <?= adminJimpitanRupiah($masukHariIni) ?>
                </strong>
            </div>

        </div>
    </section>

    <!-- FORM EDIT -->
    <?php if ($dataEdit): ?>

        <section class="card edit-card" id="form-edit">
            <h2>✏️ Edit <?= $editJenis === "masuk" ? "Pemasukan" : "Pengeluaran" ?></h2>

            <form method="POST" action="admin.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="aksi" value="<?= $editJenis === "masuk" ? "edit_masuk" : "edit_keluar" ?>">
                <input type="hidden" name="id" value="<?= (int)$dataEdit["id"] ?>">

                <label>Tanggal</label>
                <input
                    type="date"
                    name="tanggal"
                    required
                    value="<?= htmlspecialchars($dataEdit["tanggal"]) ?>"
                >

                <label>Nominal</label>
                <input
                    type="text"
                    name="nominal"
                    class="nominal-input"
                    inputmode="numeric"
                    required
                    value="<?= number_format((float)$dataEdit["nominal"], 0, ",", ".") ?>"
                >

                <label>Keterangan</label>
                <textarea
                    name="keterangan"
                    <?= $editJenis === "keluar" ? "required" : "" ?>
                ><?= htmlspecialchars($dataEdit["keterangan"] ?? "") ?></textarea>

                <button type="submit" class="btn btn-blue">
                    💾 Simpan Perubahan
                </button>

                <a href="admin.php" class="btn btn-gray">Batal</a>
            </form>
        </section>

    <?php elseif (isset($_GET["edit"])): ?>

        <section class="card">
            <p>Data yang ingin diedit tidak ditemukan.</p>
            <a href="admin.php" class="btn btn-gray">Kembali</a>
        </section>

    <?php endif; ?>

    <!-- FORM TAMBAH TRANSAKSI -->
    <div class="form-grid">

        <section class="card">
            <h2>➕ Tambah Pemasukan</h2>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="aksi" value="tambah_masuk">

                <label>Tanggal</label>
                <input type="date" name="tanggal" value="<?= date("Y-m-d") ?>" required>

                <label>Nominal Pemasukan</label>
                <input
                    type="text"
                    name="nominal"
                    class="nominal-input"
                    inputmode="numeric"
                    placeholder="Contoh: 50.000"
                    required
                >

                <label>Keterangan</label>
                <textarea name="keterangan" placeholder="Keterangan pemasukan"></textarea>

                <button type="submit" class="btn btn-green">
                    Simpan Pemasukan
                </button>
            </form>
        </section>

        <section class="card">
            <h2>➖ Tambah Pengeluaran</h2>

            <p>
                Saldo tersedia:
                <strong><?= adminJimpitanRupiah($saldo) ?></strong>
            </p>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="aksi" value="tambah_keluar">

                <label>Tanggal</label>
                <input type="date" name="tanggal" value="<?= date("Y-m-d") ?>" required>

                <label>Nominal Pengeluaran</label>
                <input
                    type="text"
                    name="nominal"
                    class="nominal-input"
                    inputmode="numeric"
                    placeholder="Contoh: 25.000"
                    required
                >

                <label>Keterangan</label>
                <textarea name="keterangan" placeholder="Contoh: Pembelian perlengkapan" required></textarea>

                <button
                    type="submit"
                    class="btn btn-red"
                    <?= $saldo <= 0 ? "disabled" : "" ?>
                >
                    Simpan Pengeluaran
                </button>

                <?php if ($saldo <= 0): ?>
                    <p style="color:#dc2626;font-weight:bold">
                        Saldo kosong. Pengeluaran belum dapat ditambahkan.
                    </p>
                <?php endif; ?>
            </form>
        </section>

    </div>

    <!-- RIWAYAT TRANSAKSI GABUNGAN -->
    <section class="card" id="riwayat">

        <h2>📋 Riwayat Transaksi</h2>

        <p class="info-text">
            Semua pemasukan dan pengeluaran ditampilkan dalam satu daftar.
            Gunakan pencarian atau filter untuk menemukan transaksi.
        </p>

        <!-- FILTER DAN PENCARIAN -->
        <div class="filter-box">

            <form method="GET" action="admin.php">

                <div class="filter-grid">

                    <div>
                        <label>🔍 Cari Transaksi</label>
                        <input
                            type="search"
                            name="cari"
                            placeholder="Cari keterangan atau nominal..."
                            value="<?= htmlspecialchars($cari) ?>"
                        >
                    </div>

                    <div>
                        <label>Jenis Transaksi</label>
                        <select name="jenis">
                            <option value="semua" <?= $jenisFilter === "semua" ? "selected" : "" ?>>
                                Semua Transaksi
                            </option>
                            <option value="masuk" <?= $jenisFilter === "masuk" ? "selected" : "" ?>>
                                Pemasukan
                            </option>
                            <option value="keluar" <?= $jenisFilter === "keluar" ? "selected" : "" ?>>
                                Pengeluaran
                            </option>
                        </select>
                    </div>

                    <div>
                        <label>Pilih Bulan</label>
                        <select name="bulan">
                            <option value="semua" <?= $bulanFilter === "semua" ? "selected" : "" ?>>
                                Semua Bulan
                            </option>

                            <?php foreach ($daftarBulan as $bulan): ?>
                                <option
                                    value="<?= htmlspecialchars($bulan) ?>"
                                    <?= $bulanFilter === $bulan ? "selected" : "" ?>
                                >
                                    <?= htmlspecialchars(adminJimpitanNamaBulan($bulan . "-01")) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-buttons">
                        <button type="submit" class="btn btn-blue">
                            Cari
                        </button>

                        <a href="admin.php#riwayat" class="btn btn-gray">
                            Reset
                        </a>
                    </div>

                </div>

            </form>

        </div>

        <!-- TOTAL SESUAI FILTER -->
        <div class="total-filter">

            <div class="total-filter-box">
                <span>📥 Total Pemasukan</span>
                <strong style="color:#059669">
                    <?= adminJimpitanRupiah($totalMasukFilter) ?>
                </strong>
            </div>

            <div class="total-filter-box">
                <span>📤 Total Pengeluaran</span>
                <strong style="color:#dc2626">
                    <?= adminJimpitanRupiah($totalKeluarFilter) ?>
                </strong>
            </div>

        </div>

        <p class="info-text">
            Ditemukan <strong><?= count($riwayatTransaksi) ?></strong> transaksi.
        </p>

        <?php if (empty($riwayatTransaksi)): ?>

            <div class="empty-data">
                <strong>Belum ada transaksi yang ditemukan.</strong>
                <p>Coba ubah kata pencarian atau filter bulan.</p>
            </div>

        <?php else: ?>

            <div class="table-wrap">
                <table>

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Tanggal</th>
                            <th>Jenis</th>
                            <th>Keterangan</th>
                            <th>Nominal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($riwayatTransaksi as $nomor => $item): ?>

                        <tr>

                            <td><?= $nomor + 1 ?></td>

                            <td>
                                <?= date("d-m-Y", strtotime($item["tanggal"])) ?>
                            </td>

                            <td>
                                <?php if ($item["jenis"] === "masuk"): ?>
                                    <span class="badge-jenis badge-masuk">
                                        PEMASUKAN
                                    </span>
                                <?php else: ?>
                                    <span class="badge-jenis badge-keluar">
                                        PENGELUARAN
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($item["keterangan"] ?: "-") ?>
                            </td>

                            <td style="
                                font-weight:bold;
                                color:<?= $item["jenis"] === "masuk" ? "#059669" : "#dc2626" ?>
                            ">
                                <?= adminJimpitanRupiah($item["nominal"]) ?>
                            </td>

                            <td>
                                <div class="action-area">

                                    <a
                                        class="btn btn-blue"
                                        href="admin.php?edit=<?= $item["jenis"] ?>&id=<?= (int)$item["id"] ?>#form-edit"
                                    >
                                        EDIT
                                    </a>

                                    <form
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus transaksi ini?')"
                                    >
                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars($csrfToken) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="aksi"
                                            value="<?= $item["jenis"] === "masuk" ? "hapus_masuk" : "hapus_keluar" ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$item["id"] ?>"
                                        >

                                        <button type="submit" class="btn btn-red">
                                            HAPUS
                                        </button>
                                    </form>

                                </div>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>
                </table>
            </div>

        <?php endif; ?>

    </section>

</div>

<footer>
    Jimpitan Lingkungan RT 07 RW 03
</footer>

<script>
// =====================================
// FORMAT NOMINAL OTOMATIS
// Contoh: 100000 menjadi 100.000
// =====================================
document.querySelectorAll(".nominal-input").forEach(function(input) {

    input.addEventListener("input", function() {

        let angka = this.value.replace(/\D/g, "");

        if (angka !== "") {
            this.value = angka.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
        } else {
            this.value = "";
        }

    });

});
</script>

</body>
</html>
