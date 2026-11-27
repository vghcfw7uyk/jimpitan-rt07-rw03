
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "koneksi.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

date_default_timezone_set("Asia/Jakarta");

if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}

function kembali($pesan) {
    $_SESSION["flash_struktur"] = $pesan;
    header("Location: admin_struktur.php");
    exit;
}

// =====================================
// PROSES TAMBAH, EDIT, HAPUS
// =====================================
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !hash_equals(
            $_SESSION["csrf"],
            $_POST["csrf"] ?? ""
        )
    ) {
        exit("Permintaan tidak valid. Silakan refresh halaman.");
    }

    $aksi = $_POST["aksi"] ?? "";

    try {

        if ($aksi === "tambah") {

            $jabatan = trim($_POST["jabatan"] ?? "");
            $nama = trim($_POST["nama"] ?? "");
            $urutan = filter_var(
                $_POST["urutan"] ?? 0,
                FILTER_VALIDATE_INT
            );

            if ($jabatan === "" || $nama === "" || $urutan === false || $urutan < 0) {
                kembali("Mohon isi jabatan, nama, dan urutan dengan benar.");
            }

            $stmt = $pdo->prepare(
                "INSERT INTO struktur_rt (jabatan, nama, urutan)
                 VALUES (?, ?, ?)"
            );

            $stmt->execute([$jabatan, $nama, $urutan]);

            kembali("Pengurus RT berhasil ditambahkan.");

        } elseif ($aksi === "edit") {

            $id = filter_var(
                $_POST["id"] ?? "",
                FILTER_VALIDATE_INT
            );

            $jabatan = trim($_POST["jabatan"] ?? "");
            $nama = trim($_POST["nama"] ?? "");
            $urutan = filter_var(
                $_POST["urutan"] ?? 0,
                FILTER_VALIDATE_INT
            );

            if (
                !$id ||
                $id < 1 ||
                $jabatan === "" ||
                $nama === "" ||
                $urutan === false ||
                $urutan < 0
            ) {
                kembali("Data pengurus tidak valid.");
            }

            $stmt = $pdo->prepare(
                "UPDATE struktur_rt
                 SET jabatan = ?, nama = ?, urutan = ?
                 WHERE id = ?"
            );

            $stmt->execute([
                $jabatan,
                $nama,
                $urutan,
                $id
            ]);

            kembali("Data pengurus berhasil diperbarui.");

        } elseif ($aksi === "hapus") {

            $id = filter_var(
                $_POST["id"] ?? "",
                FILTER_VALIDATE_INT
            );

            if (!$id || $id < 1) {
                kembali("ID pengurus tidak valid.");
            }

            $stmt = $pdo->prepare(
                "DELETE FROM struktur_rt WHERE id = ?"
            );

            $stmt->execute([$id]);

            kembali("Pengurus berhasil dihapus.");

        } else {
            kembali("Aksi tidak dikenal.");
        }

    } catch (Throwable $e) {
        error_log($e->getMessage());
        kembali("Terjadi kesalahan. Silakan periksa kembali data.");
    }
}

// =====================================
// AMBIL DATA
// =====================================
$pengurus = $pdo->query(
    "SELECT * FROM struktur_rt
     ORDER BY urutan ASC, id ASC"
)->fetchAll(PDO::FETCH_ASSOC);

$jumlahPengurus = count($pengurus);

$pesan = $_SESSION["flash_struktur"] ?? "";
unset($_SESSION["flash_struktur"]);

// =====================================
// DATA EDIT
// =====================================
$dataEdit = null;

if (isset($_GET["edit"])) {

    $idEdit = filter_var(
        $_GET["edit"],
        FILTER_VALIDATE_INT
    );

    if ($idEdit && $idEdit > 0) {

        $stmt = $pdo->prepare(
            "SELECT * FROM struktur_rt WHERE id = ?"
        );

        $stmt->execute([$idEdit]);
        $dataEdit = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Kelola Struktur RT | Admin</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 20px;
    font-family: Arial, sans-serif;
    background: #EEF5FF;
    color: #19324D;
}

.container {
    max-width: 1150px;
    margin: auto;
}

/* HEADER */
header {
    background: linear-gradient(135deg, #103B75, #1768BD);
    color: white;
    padding: 27px;
    border-radius: 17px;
    margin-bottom: 23px;
    box-shadow: 0 5px 18px #103b7525;
}

.header-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

header h1 {
    margin: 0 0 10px;
    font-size: 27px;
}

header p {
    margin: 0;
    color: #E2EFFF;
    line-height: 1.6;
}

.header-icon {
    width: 60px;
    height: 60px;
    border-radius: 15px;
    background: #ffffff25;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 30px;
}

/* MENU ADMIN SERAGAM */
.menu {
    position: sticky;
    top: 0;
    z-index: 100;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 9px;
    margin-top: 23px;
    padding: 10px;
    background: #FFFFFF;
    border-radius: 12px;
    box-shadow: 0 3px 12px #00000015;
}

.menu a {
    display: inline-block;
    padding: 11px 16px;
    border-radius: 8px;
    text-decoration: none;
    color: #075985;
    background: #E0F2FE;
    font-weight: bold;
    font-size: 14px;
    white-space: nowrap;
    transition: 0.2s;
}

.menu a:hover:not(.active) {
    background: #BAE6FD;
    color: #075985;
}

.menu a.active {
    background: #075985;
    color: white;
}

.menu a.logout {
    background: #FEE2E2;
    color: #B91C1C;
}

.menu a.logout:hover {
    background: #FECACA;
}

/* RINGKASAN */
.summary {
    background: white;
    border: 1px solid #DCEBFF;
    border-radius: 14px;
    padding: 21px;
    margin-bottom: 22px;
    display: flex;
    align-items: center;
    gap: 17px;
    box-shadow: 0 3px 12px #103b7510;
}

.summary-icon {
    width: 55px;
    height: 55px;
    border-radius: 13px;
    background: #E2EFFF;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 27px;
}

.summary h3 {
    margin: 0 0 7px;
    font-size: 14px;
    color: #647B96;
}

.summary h2 {
    margin: 0;
    color: #1768BD;
    font-size: 25px;
}

/* CARD */
.card {
    background: white;
    padding: 24px;
    border-radius: 15px;
    margin-bottom: 22px;
    border: 1px solid #DCEBFF;
    box-shadow: 0 3px 12px #103b7510;
}

.card-title {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 21px;
    flex-wrap: wrap;
}

.card-title h2 {
    color: #103B75;
    margin: 0;
    font-size: 20px;
}

.card-title p {
    color: #71839A;
    font-size: 13px;
    margin: 7px 0 0;
}

/* FORM */
label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
    color: #294866;
    font-size: 14px;
}

input {
    width: 100%;
    padding: 13px;
    margin-bottom: 18px;
    border: 1px solid #C8D9EB;
    border-radius: 8px;
    font-size: 15px;
    background: #FBFDFF;
    color: #19324D;
}

input:focus {
    outline: none;
    border-color: #398DE0;
    box-shadow: 0 0 0 3px #398DE020;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

.form-grid .full {
    grid-column: 1 / -1;
}

.btn {
    display: inline-block;
    border: none;
    padding: 12px 18px;
    border-radius: 8px;
    color: white;
    background: #1768BD;
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
    text-decoration: none;
    text-align: center;
    transition: 0.2s;
}

.btn:hover {
    filter: brightness(1.08);
    transform: translateY(-1px);
}

.btn-save {
    width: 100%;
}

.btn-cancel {
    display: block;
    margin-top: 10px;
    background: #647B96;
    width: 100%;
}

.btn-edit {
    background: #E99B26;
    padding: 9px 12px;
    font-size: 12px;
}

.btn-delete {
    background: #DC4545;
    padding: 9px 12px;
    font-size: 12px;
}

/* PESAN */
.message {
    padding: 15px;
    background: #DDF5E9;
    color: #126A46;
    border: 1px solid #B9E8D0;
    border-radius: 9px;
    margin-bottom: 20px;
    line-height: 1.5;
}

/* TABEL */
.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th, td {
    padding: 15px 13px;
    text-align: left;
    border-bottom: 1px solid #E2EAF3;
}

th {
    background: #1768BD;
    color: white;
    font-size: 13px;
    white-space: nowrap;
}

td {
    font-size: 14px;
}

tr:nth-child(even) {
    background: #F5F9FF;
}

tr:hover {
    background: #EAF3FF;
}

.number {
    color: #1768BD;
    font-weight: bold;
}

.jabatan {
    font-weight: bold;
    color: #103B75;
}

.nama {
    font-weight: bold;
    color: #294866;
}

.action {
    display: flex;
    gap: 7px;
    align-items: center;
}

.action form {
    margin: 0;
}

.empty {
    text-align: center;
    color: #71839A;
    padding: 30px;
}

.info {
    color: #71839A;
    font-size: 13px;
    line-height: 1.6;
    margin-top: 13px;
}

/* RESPONSIVE */
@media(max-width: 700px) {

    body {
        padding: 10px;
    }

    header {
        padding: 19px;
    }

    header h1 {
        font-size: 22px;
    }

    .header-icon {
        width: 48px;
        height: 48px;
        font-size: 24px;
    }

    .menu {
        flex-wrap: nowrap;
        overflow-x: auto;
        justify-content: flex-start;
        padding: 10px;
        gap: 7px;
        scrollbar-width: thin;
    }

    .menu a {
        flex: 0 0 auto;
        font-size: 12px;
        padding: 10px 13px;
    }

    .card {
        padding: 17px;
    }

    .card-title h2 {
        font-size: 18px;
    }

    .form-grid {
        grid-template-columns: 1fr;
        gap: 0;
    }

    .form-grid .full {
        grid-column: auto;
    }

    .summary h2 {
        font-size: 22px;
    }
}
</style>

</head>

<body>

<div class="container">

<header>

    <div class="header-top">

        <div>
            <h1>🏛️ Kelola Struktur RT</h1>

            <p>
                Pengaturan data pengurus RT 07 RW 03.
                Tambahkan, ubah, dan atur susunan pengurus di sini.
            </p>
        </div>

        <div class="header-icon">🏘️</div>

    </div>

    <!-- MENU ADMIN -->
    <nav class="menu">


        <a href="admin.php">💰 Keuangan</a>

        <a href="admin_struktur.php" class="active" aria-current="page">
            🏛️ Struktur RT
        </a>

        <a href="admin_galeri.php">📸 Galeri</a>

        <a href="logout.php" class="logout">🚪 Keluar</a>

    </nav>

</header>

<?php if ($pesan !== ""): ?>

    <div class="message">
        <?= htmlspecialchars($pesan) ?>
    </div>

<?php endif; ?>

<div class="summary">

    <div class="summary-icon">👥</div>

    <div>
        <h3>Jumlah Pengurus RT</h3>
        <h2><?= $jumlahPengurus ?> Orang</h2>
    </div>

</div>

<div class="card">

    <div class="card-title">

        <div>
            <h2>
                <?= $dataEdit ? "✏️ Edit Data Pengurus" : "➕ Tambah Pengurus Baru" ?>
            </h2>

            <p>
                Lengkapi informasi jabatan, nama, dan urutan pengurus.
            </p>
        </div>

    </div>

    <form method="POST">

        <input
            type="hidden"
            name="csrf"
            value="<?= htmlspecialchars($_SESSION["csrf"]) ?>"
        >

        <input
            type="hidden"
            name="aksi"
            value="<?= $dataEdit ? "edit" : "tambah" ?>"
        >

        <?php if ($dataEdit): ?>

            <input
                type="hidden"
                name="id"
                value="<?= (int)$dataEdit["id"] ?>"
            >

        <?php endif; ?>

        <div class="form-grid">

            <div>
                <label>Jabatan Pengurus</label>

                <input
                    type="text"
                    name="jabatan"
                    placeholder="Contoh: Ketua RT"
                    value="<?= htmlspecialchars($dataEdit["jabatan"] ?? "") ?>"
                    maxlength="100"
                    required
                >
            </div>

            <div>
                <label>Nama Lengkap</label>

                <input
                    type="text"
                    name="nama"
                    placeholder="Masukkan nama pengurus"
                    value="<?= htmlspecialchars($dataEdit["nama"] ?? "") ?>"
                    maxlength="150"
                    required
                >
            </div>

            <div class="full">
                <label>Nomor Urutan</label>

                <input
                    type="number"
                    name="urutan"
                    min="0"
                    placeholder="Contoh: 1"
                    value="<?= htmlspecialchars((string)($dataEdit["urutan"] ?? ($jumlahPengurus + 1))) ?>"
                    required
                >
            </div>

        </div>

        <button type="submit" class="btn btn-save">
            <?= $dataEdit ? "💾 SIMPAN PERUBAHAN" : "➕ TAMBAHKAN PENGURUS" ?>
        </button>

        <?php if ($dataEdit): ?>

            <a href="admin_struktur.php" class="btn btn-cancel">
                BATAL EDIT
            </a>

        <?php endif; ?>

    </form>

    <div class="info">
        Nomor urutan digunakan untuk menentukan posisi pengurus
        pada halaman Struktur RT. Nomor lebih kecil akan ditampilkan lebih dahulu.
    </div>

</div>

<div class="card">

    <div class="card-title">

        <div>
            <h2>📋 Daftar Pengurus RT 07 RW 03</h2>

            <p>
                Data pengurus yang akan ditampilkan pada halaman publik.
            </p>
        </div>

    </div>

    <div class="table-wrap">

        <table>

            <thead>
                <tr>
                    <th>No.</th>
                    <th>Jabatan</th>
                    <th>Nama Pengurus</th>
                    <th>Urutan</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($pengurus) > 0): ?>

                <?php foreach ($pengurus as $index => $row): ?>

                    <tr>

                        <td class="number">
                            <?= $index + 1 ?>
                        </td>

                        <td class="jabatan">
                            <?= htmlspecialchars($row["jabatan"]) ?>
                        </td>

                        <td class="nama">
                            <?= htmlspecialchars($row["nama"]) ?>
                        </td>

                        <td>
                            <?= (int)$row["urutan"] ?>
                        </td>

                        <td>

                            <div class="action">

                                <a
                                    href="admin_struktur.php?edit=<?= (int)$row["id"] ?>"
                                    class="btn btn-edit"
                                >
                                    ✏️ EDIT
                                </a>

                                <form
                                    method="POST"
                                    onsubmit="return confirm('Yakin ingin menghapus pengurus ini?')"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf"
                                        value="<?= htmlspecialchars($_SESSION["csrf"]) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="aksi"
                                        value="hapus"
                                    >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int)$row["id"] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="btn btn-delete"
                                    >
                                        🗑️ HAPUS
                                    </button>

                                </form>

                            </div>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="5" class="empty">
                        Belum ada data pengurus RT.
                        Silakan tambahkan pengurus melalui formulir di atas.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</div>

</body>
</html>
