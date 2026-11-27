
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

$pesan = "";
$jenisPesan = "";

// =====================================
// PESAN DARI PROSES UPLOAD
// =====================================
if (!empty($_SESSION["flash_galeri"])) {
    $pesan = $_SESSION["flash_galeri"];

    $jenisPesan = (
        stripos($pesan, "berhasil") !== false
    ) ? "success" : "error";

    unset($_SESSION["flash_galeri"]);
}

// =====================================
// FUNGSI TANGGAL
// =====================================
function tanggalInput($tanggal) {
    if (!$tanggal) {
        return date("Y-m-d");
    }

    return date("Y-m-d", strtotime($tanggal));
}

function tanggalTampil($tanggal) {
    if (!$tanggal) {
        return "-";
    }

    return date("d-m-Y", strtotime($tanggal));
}

// =====================================
// SIMPAN TEKS BERANDA
// =====================================
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["aksi"] ?? "") === "ubah_teks_beranda"
) {
    $token = $_POST["csrf"] ?? "";

    if (!hash_equals($_SESSION["csrf"], $token)) {
        header("Location: admin_galeri.php?status=csrf_gagal");
        exit;
    }

    $teksKecil = trim($_POST["teks_kecil"] ?? "");
    $judulBeranda = trim($_POST["judul_beranda"] ?? "");
    $deskripsiBeranda = trim($_POST["deskripsi_beranda"] ?? "");

    if (
        $teksKecil === "" ||
        $judulBeranda === "" ||
        $deskripsiBeranda === ""
    ) {
        $pesan = "Semua kolom teks beranda harus diisi.";
        $jenisPesan = "error";

    } elseif (
        mb_strlen($teksKecil) > 100 ||
        mb_strlen($judulBeranda) > 200 ||
        mb_strlen($deskripsiBeranda) > 500
    ) {
        $pesan = "Ada teks yang terlalu panjang.";
        $jenisPesan = "error";

    } else {
        $pengaturanTeks = [
            "teks_kecil" => $teksKecil,
            "judul" => $judulBeranda,
            "deskripsi" => $deskripsiBeranda
        ];

        $folderUploads = __DIR__ . "/uploads";

        if (!is_dir($folderUploads)) {
            mkdir($folderUploads, 0755, true);
        }

        $fileTeks = $folderUploads . "/teks_beranda.json";

        $hasilSimpan = file_put_contents(
            $fileTeks,
            json_encode(
                $pengaturanTeks,
                JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
            ),
            LOCK_EX
        );

        if ($hasilSimpan !== false) {
            header("Location: admin_galeri.php?status=teks_berhasil");
            exit;
        } else {
            $pesan = "Gagal menyimpan teks. Periksa izin folder uploads.";
            $jenisPesan = "error";
        }
    }
}

// =====================================
// UBAH TANGGAL KEGIATAN
// =====================================
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["aksi"] ?? "") === "ubah_tanggal"
) {
    $token = $_POST["csrf"] ?? "";

    if (!hash_equals($_SESSION["csrf"], $token)) {
        $pesan = "Permintaan tidak valid.";
        $jenisPesan = "error";

    } else {
        $id = filter_var(
            $_POST["id"] ?? "",
            FILTER_VALIDATE_INT
        );

        $tanggal = $_POST["tanggal"] ?? "";
        $tanggalObj = DateTime::createFromFormat("Y-m-d", $tanggal);

        if (
            !$id ||
            !$tanggalObj ||
            $tanggalObj->format("Y-m-d") !== $tanggal
        ) {
            $pesan = "Tanggal tidak valid.";
            $jenisPesan = "error";

        } else {
            try {
                $stmt = $pdo->prepare(
                    "UPDATE galeri SET tanggal = ? WHERE id = ?"
                );

                $stmt->execute([$tanggal, $id]);

                header("Location: admin_galeri.php?status=berhasil");
                exit;

            } catch (PDOException $e) {
                error_log($e->getMessage());

                $pesan = "Gagal mengubah tanggal.";
                $jenisPesan = "error";
            }
        }
    }
}

// =====================================
// PESAN STATUS
// =====================================
$status = $_GET["status"] ?? "";

$daftarPesan = [
    "berhasil" => ["Tanggal berhasil diperbarui.", "success"],
    "teks_berhasil" => ["Teks beranda berhasil diperbarui.", "success"],
    "beranda_berhasil" => ["Foto utama beranda berhasil diperbarui.", "success"],
    "upload_gagal" => ["Upload gagal. Silakan coba lagi.", "error"],
    "ukuran_gagal" => ["Ukuran foto terlalu besar.", "error"],
    "format_gagal" => ["Format file tidak didukung.", "error"],
    "folder_gagal" => ["Folder uploads tidak dapat dibuat.", "error"],
    "simpan_gagal" => ["Gagal menyimpan pengaturan foto beranda.", "error"],
    "csrf_gagal" => ["Permintaan tidak valid. Silakan coba lagi.", "error"]
];

if (isset($daftarPesan[$status])) {
    $pesan = $daftarPesan[$status][0];
    $jenisPesan = $daftarPesan[$status][1];
}

// =====================================
// AMBIL TEKS BERANDA
// =====================================
$fileTeks = __DIR__ . "/uploads/teks_beranda.json";

$teksBeranda = [
    "teks_kecil" => "WEBSITE RESMI LINGKUNGAN",
    "judul" => "Selamat Datang di Website Jimpitan RT 07 RW 03",
    "deskripsi" => "Guyub rukun, kompak, dan peduli lingkungan. Bersama membangun lingkungan yang nyaman, aman, harmonis, dan sejahtera."
];

if (is_file($fileTeks)) {
    $isiTeks = json_decode(file_get_contents($fileTeks), true);

    if (is_array($isiTeks)) {
        $teksBeranda = array_merge($teksBeranda, $isiTeks);
    }
}

// =====================================
// AMBIL FOTO UTAMA BERANDA
// =====================================
$filePengaturan = __DIR__ . "/uploads/foto_beranda.txt";

$namaFotoBeranda = "";
$fotoBerandaTersedia = false;

if (file_exists($filePengaturan)) {
    $namaFotoBeranda = trim(file_get_contents($filePengaturan));

    if (
        $namaFotoBeranda !== "" &&
        basename($namaFotoBeranda) === $namaFotoBeranda &&
        strpos($namaFotoBeranda, "beranda_") === 0 &&
        is_file(__DIR__ . "/uploads/" . $namaFotoBeranda)
    ) {
        $fotoBerandaTersedia = true;
    }
}

// =====================================
// AMBIL DATA GALERI
// =====================================
$stmt = $pdo->query(
    "SELECT * FROM galeri ORDER BY tanggal DESC, id DESC"
);

$galeri = $stmt->fetchAll(PDO::FETCH_ASSOC);

$jumlahFoto = 0;
$jumlahVideo = 0;

foreach ($galeri as $item) {
    if (($item["tipe_media"] ?? "foto") === "video") {
        $jumlahVideo++;
    } else {
        $jumlahFoto++;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Galeri Jimpitan</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #EEF5FF;
    color: #26364a;
}

/* HEADER */
.header {
    max-width: 1150px;
    margin: 20px auto 0;
    padding: 27px;
    border-radius: 17px;
    background: linear-gradient(135deg, #103B75, #1768BD);
    color: white;
    box-shadow: 0 5px 18px #103b7525;
}

.header h1 {
    margin: 0 0 8px;
    font-size: 27px;
}

.header p {
    margin: 0;
    color: #DCEAFF;
    font-size: 14px;
    line-height: 1.6;
}

/* MENU ADMIN */
.nav {
    max-width: 1150px;
    margin: 15px auto 0;
    padding: 10px;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 9px;
    background: white;
    border-radius: 12px;
    position: sticky;
    top: 0;
    z-index: 100;
    box-shadow: 0 3px 12px #00000015;
}

.nav a {
    display: inline-block;
    text-decoration: none;
    color: #075985;
    background: #E0F2FE;
    font-size: 14px;
    font-weight: bold;
    padding: 11px 16px;
    border-radius: 8px;
    white-space: nowrap;
    transition: .2s;
}

.nav a:hover:not(.active) {
    background: #BAE6FD;
}

.nav a.active {
    background: #075985;
    color: white;
}

.nav a.logout {
    background: #FEE2E2;
    color: #B91C1C;
}

.nav a.logout:hover {
    background: #FECACA;
}

/* CONTAINER */
.container {
    max-width: 1150px;
    margin: 25px auto;
    padding: 0 10px;
}

/* PANEL */
.panel {
    background: white;
    padding: 23px;
    border-radius: 14px;
    margin-bottom: 24px;
    border: 1px solid #DCEBFF;
    box-shadow: 0 4px 15px #17385c0c;
}

.panel h2 {
    margin: 0 0 18px;
    color: #153D70;
    font-size: 19px;
}

/* RINGKASAN */
.summary {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
}

.summary-item {
    padding: 16px;
    border-radius: 11px;
    background: #F1F7FF;
}

.summary-item span {
    display: block;
    font-size: 13px;
    color: #61738b;
    margin-bottom: 8px;
}

.summary-item strong {
    color: #1768BD;
    font-size: 25px;
}

/* FORM */
.upload-form {
    display: grid;
    gap: 13px;
}

label {
    font-size: 13px;
    font-weight: bold;
    color: #45566d;
}

input, textarea {
    width: 100%;
    padding: 11px;
    border: 1px solid #d6dfeb;
    border-radius: 8px;
    font-size: 14px;
    background: white;
    font-family: Arial, sans-serif;
}

textarea {
    resize: vertical;
    min-height: 90px;
    line-height: 1.5;
}

input:focus, textarea:focus {
    outline: none;
    border-color: #398de0;
    box-shadow: 0 0 0 3px #398de020;
}

input[type="file"] {
    background: #F8FAFC;
}

button {
    border: none;
    cursor: pointer;
    border-radius: 8px;
    padding: 11px 15px;
    font-size: 13px;
    font-weight: bold;
}

button:disabled {
    opacity: .6;
    cursor: wait;
}

.btn-primary {
    background: #1768bd;
    color: white;
}

.btn-primary:hover {
    background: #103b75;
}

.btn-save {
    background: #e7f5ed;
    color: #16834b;
    white-space: nowrap;
}

.btn-danger {
    background: #fff0f0;
    color: #d12e37;
    width: 100%;
}

/* PESAN */
.alert {
    padding: 13px 16px;
    border-radius: 9px;
    margin-bottom: 20px;
    font-size: 14px;
}

.alert.success {
    background: #e7f7ed;
    color: #167344;
}

.alert.error {
    background: #fff0f0;
    color: #b4232c;
}

.help-text {
    font-size: 12px;
    color: #77869a;
    line-height: 1.7;
}

/* FOTO BERANDA */
.hero-preview {
    width: 100%;
    max-width: 600px;
    height: 260px;
    object-fit: cover;
    border-radius: 12px;
    display: block;
    margin-top: 12px;
    background: #edf2f7;
}

.no-hero {
    width: 100%;
    max-width: 600px;
    padding: 35px 15px;
    margin-top: 12px;
    background: #f3f6fb;
    border: 1px dashed #b7c8dc;
    border-radius: 12px;
    text-align: center;
    color: #718096;
}

/* EDITOR FOTO */
.editor-frame {
    position: relative;
    width: 100%;
    max-width: 700px;
    aspect-ratio: 16 / 9;
    overflow: hidden;
    border-radius: 12px;
    background: #172b45;
    touch-action: none;
    cursor: grab;
    margin-top: 12px;
}

.editor-frame:active {
    cursor: grabbing;
}

#canvasFoto {
    display: block;
    width: 100%;
    height: 100%;
}

.grid-panduan {
    position: absolute;
    inset: 0;
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    grid-template-rows: repeat(3, 1fr);
    pointer-events: none;
}

.grid-panduan span {
    border-right: 1px solid rgba(255,255,255,.7);
    border-bottom: 1px solid rgba(255,255,255,.7);
}

.grid-panduan span:nth-child(3n) {
    border-right: none;
}

.grid-panduan span:nth-child(n+7) {
    border-bottom: none;
}

.editor-controls {
    display: grid;
    gap: 12px;
    margin-top: 15px;
    max-width: 700px;
}

.btn-flip {
    background: #e7f1ff;
    color: #1768bd;
    border: 1px solid #c9def8;
    width: 100%;
    padding: 13px;
    font-size: 14px;
}

.btn-flip:hover {
    background: #d6e8ff;
}

#zoomFoto {
    accent-color: #1768bd;
    padding: 0;
}

/* GALERI */
.gallery-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
}

.photo-card {
    border: 1px solid #e5eaf1;
    border-radius: 13px;
    overflow: hidden;
    background: white;
}

.photo-card img,
.photo-card video {
    width: 100%;
    height: 210px;
    display: block;
    background: #172b45;
}

.photo-card img {
    object-fit: cover;
}

.photo-card video {
    object-fit: contain;
}

.photo-content {
    padding: 16px;
}

.photo-content h3 {
    margin: 0 0 8px;
    color: #173e70;
    font-size: 16px;
    overflow-wrap: anywhere;
}

.badge-media {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
    margin-bottom: 10px;
}

.badge-foto {
    background: #DBEAFE;
    color: #1D4ED8;
}

.badge-video {
    background: #FCE7F3;
    color: #BE185D;
}

.photo-date {
    color: #77869a;
    font-size: 12px;
    margin-bottom: 12px;
}

.date-form {
    display: flex;
    gap: 7px;
    align-items: center;
    margin-bottom: 10px;
}

.date-form input {
    min-width: 0;
    flex: 1;
    padding: 10px 7px;
}

.delete-form {
    margin-top: 10px;
}

.empty {
    text-align: center;
    padding: 40px 15px;
    color: #718096;
    background: #f8fafc;
    border-radius: 12px;
    grid-column: 1 / -1;
}

/* RESPONSIVE */
@media (max-width: 850px) {
    .gallery-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 700px) {
    .header {
        margin: 10px 10px 0;
        padding: 19px;
    }

    .header h1 {
        font-size: 22px;
    }

    .nav {
        margin: 10px 10px 0;
        flex-wrap: nowrap;
        overflow-x: auto;
        justify-content: flex-start;
        gap: 7px;
        padding: 10px;
        scrollbar-width: thin;
    }

    .nav a {
        flex: 0 0 auto;
        padding: 10px 13px;
        font-size: 12px;
    }

    .container {
        padding: 0 10px;
        margin-top: 20px;
    }

    .panel {
        padding: 16px;
    }
}

@media (max-width: 550px) {
    .gallery-grid {
        grid-template-columns: 1fr;
    }

    .summary {
        grid-template-columns: 1fr;
    }

    .hero-preview {
        height: 200px;
    }
}
</style>
</head>

<body>

<div class="header">
    <h1>📸 Kelola Galeri Kegiatan</h1>
    <p>Admin Website Jimpitan RT 07 RW 03</p>
</div>

<!-- MENU ADMIN -->
<nav class="nav">
    <a href="admin.php">💰 Keuangan</a>
    <a href="admin_struktur.php">🏛️ Struktur RT</a>
    <a href="admin_galeri.php" class="active" aria-current="page">
        📸 Galeri
    </a>
    <a href="logout.php" class="logout">🚪 Keluar</a>
</nav>

<div class="container">

    <?php if ($pesan !== ""): ?>
        <div class="alert <?= htmlspecialchars($jenisPesan) ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <!-- RINGKASAN GALERI -->
    <div class="panel summary">
        <div class="summary-item">
            <span>Jumlah Seluruh Media</span>
            <strong><?= count($galeri) ?></strong>
        </div>

        <div class="summary-item">
            <span>Jumlah Foto</span>
            <strong><?= $jumlahFoto ?></strong>
        </div>

        <div class="summary-item">
            <span>Jumlah Video</span>
            <strong><?= $jumlahVideo ?></strong>
        </div>
    </div>

    <!-- EDIT TEKS BERANDA -->
    <div class="panel">
        <h2>✏️ Edit Teks Beranda</h2>

        <p class="help-text">
            Ubah tulisan yang tampil di depan foto utama halaman beranda.
            Setelah disimpan, perubahan akan ditampilkan di website.
        </p>

        <form method="POST"
              action="admin_galeri.php"
              class="upload-form">

            <input type="hidden"
                   name="aksi"
                   value="ubah_teks_beranda">

            <input type="hidden"
                   name="csrf"
                   value="<?= htmlspecialchars($_SESSION["csrf"], ENT_QUOTES, "UTF-8") ?>">

            <label>Teks Kecil di Atas Judul</label>
            <input type="text"
                   name="teks_kecil"
                   maxlength="100"
                   value="<?= htmlspecialchars($teksBeranda["teks_kecil"], ENT_QUOTES, "UTF-8") ?>"
                   required>

            <label>Judul Besar di Depan Foto</label>
            <input type="text"
                   name="judul_beranda"
                   maxlength="200"
                   value="<?= htmlspecialchars($teksBeranda["judul"], ENT_QUOTES, "UTF-8") ?>"
                   required>

            <label>Deskripsi di Bawah Judul</label>
            <textarea name="deskripsi_beranda"
                      maxlength="500"
                      required><?= htmlspecialchars($teksBeranda["deskripsi"], ENT_QUOTES, "UTF-8") ?></textarea>

            <button type="submit" class="btn-primary">
                Simpan Teks Beranda
            </button>
        </form>
    </div>

    <!-- FOTO UTAMA BERANDA -->
    <div class="panel">
        <h2>🖼️ Foto Utama Beranda</h2>

        <p class="help-text">
            Pilih foto, atur posisi menggunakan petak panduan,
            lalu simpan hasilnya untuk ditampilkan di halaman beranda.
        </p>

        <form id="formFotoBeranda"
              action="upload_foto_beranda.php"
              method="POST"
              enctype="multipart/form-data"
              class="upload-form">

            <input type="hidden"
                   name="csrf"
                   value="<?= htmlspecialchars($_SESSION["csrf"], ENT_QUOTES, "UTF-8") ?>">

            <label>Pilih Foto dari Komputer atau HP</label>

            <input type="file"
                   id="pilihFotoBeranda"
                   name="foto_beranda"
                   accept="image/jpeg,image/png,image/webp"
                   required>

            <div id="editorFoto" style="display:none; margin-top:12px;">

                <label>Atur Posisi Foto</label>

                <div class="editor-frame">
                    <canvas id="canvasFoto" width="900" height="506"></canvas>

                    <div class="grid-panduan">
                        <span></span><span></span><span></span>
                        <span></span><span></span><span></span>
                        <span></span><span></span><span></span>
                    </div>
                </div>

                <p class="help-text">
                    Geser foto dengan mouse atau jari untuk memilih bagian
                    foto yang ingin ditampilkan.
                </p>

                <div class="editor-controls">
                    <label for="zoomFoto">Perbesar / Perkecil Foto</label>

                    <input type="range"
                           id="zoomFoto"
                           min="100"
                           max="300"
                           value="100"
                           step="1">

                    <button type="button"
                            id="balikFoto"
                            class="btn-flip">
                        ↔ Balik Foto
                    </button>
                </div>
            </div>

            <button type="submit"
                    id="simpanFotoBeranda"
                    class="btn-primary">
                Simpan Hasil Foto
            </button>
        </form>

        <div style="margin-top:22px;">
            <strong>Foto utama yang sedang digunakan:</strong>

            <?php if ($fotoBerandaTersedia): ?>
                <img
                    src="uploads/<?= htmlspecialchars($namaFotoBeranda, ENT_QUOTES, "UTF-8") ?>"
                    alt="Foto utama beranda"
                    class="hero-preview"
                >
            <?php else: ?>
                <div class="no-hero">
                    Belum ada foto utama. Silakan pilih foto di atas.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- UPLOAD FOTO DAN VIDEO -->
    <div class="panel">
        <h2>➕ Tambah Foto atau Video Kegiatan</h2>

        <p class="help-text">
            Unggah foto maupun video kegiatan warga.
            <br>
            Format foto: JPG, PNG, WEBP, GIF.
            <br>
            Format video: MP4, WebM, OGG.
            <br>
            Ukuran maksimal sesuai pengaturan upload adalah 100 MB.
        </p>

        <form action="upload.php"
              method="POST"
              enctype="multipart/form-data"
              class="upload-form">

            <input type="hidden"
                   name="csrf"
                   value="<?= htmlspecialchars($_SESSION["csrf"], ENT_QUOTES, "UTF-8") ?>">

            <label>Nama Kegiatan</label>
            <input type="text"
                   name="nama_kegiatan"
                   placeholder="Contoh: Kerja Bakti Lingkungan"
                   maxlength="150"
                   required>

            <label>Pilih Foto atau Video</label>
            <input type="file"
                   name="media"
                   accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/ogg"
                   required>

            <button type="submit" class="btn-primary">
                Upload Foto / Video
            </button>
        </form>
    </div>

    <!-- DAFTAR FOTO DAN VIDEO -->
    <div class="panel">
        <h2>📋 Daftar Foto dan Video Kegiatan</h2>

        <div class="gallery-grid">

        <?php if (count($galeri) > 0): ?>

            <?php foreach ($galeri as $foto): ?>

                <?php
                $namaMedia = basename($foto["nama_foto"]);
                $tipeMedia = $foto["tipe_media"] ?? "foto";
                $ekstensi = strtolower(
                    pathinfo($namaMedia, PATHINFO_EXTENSION)
                );
                ?>

                <div class="photo-card">

                    <?php if ($tipeMedia === "video"): ?>

                        <video controls playsinline preload="metadata">
                            <source
                                src="uploads/<?= htmlspecialchars($namaMedia, ENT_QUOTES, "UTF-8") ?>"
                                type="<?php
                                    echo $ekstensi === "webm"
                                        ? "video/webm"
                                        : (
                                            in_array($ekstensi, ["ogv", "ogg"])
                                            ? "video/ogg"
                                            : "video/mp4"
                                        );
                                ?>"
                            >

                            Browser kamu tidak mendukung pemutaran video.
                        </video>

                    <?php else: ?>

                        <img
                            src="uploads/<?= htmlspecialchars($namaMedia, ENT_QUOTES, "UTF-8") ?>"
                            alt="<?= htmlspecialchars($foto["nama_kegiatan"] ?? "Foto kegiatan", ENT_QUOTES, "UTF-8") ?>"
                            loading="lazy"
                        >

                    <?php endif; ?>

                    <div class="photo-content">

                        <?php if ($tipeMedia === "video"): ?>
                            <span class="badge-media badge-video">
                                🎬 VIDEO
                            </span>
                        <?php else: ?>
                            <span class="badge-media badge-foto">
                                🖼️ FOTO
                            </span>
                        <?php endif; ?>

                        <h3>
                            <?= htmlspecialchars(
                                $foto["nama_kegiatan"] ?? "Kegiatan Warga",
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </h3>

                        <div class="photo-date">
                            Tanggal kegiatan:
                            <?= htmlspecialchars(tanggalTampil($foto["tanggal"])) ?>
                        </div>

                        <!-- UBAH TANGGAL -->
                        <form method="POST"
                              action="admin_galeri.php"
                              class="date-form">

                            <input type="hidden"
                                   name="aksi"
                                   value="ubah_tanggal">

                            <input type="hidden"
                                   name="id"
                                   value="<?= (int)$foto["id"] ?>">

                            <input type="hidden"
                                   name="csrf"
                                   value="<?= htmlspecialchars($_SESSION["csrf"], ENT_QUOTES, "UTF-8") ?>">

                            <input type="date"
                                   name="tanggal"
                                   value="<?= htmlspecialchars(tanggalInput($foto["tanggal"])) ?>"
                                   required>

                            <button type="submit" class="btn-save">
                                Simpan
                            </button>
                        </form>

                        <!-- HAPUS MEDIA -->
                        <form method="POST"
                              action="hapus_foto.php"
                              class="delete-form"
                              onsubmit="return confirm('Yakin ingin menghapus media kegiatan ini?')">

                            <input type="hidden"
                                   name="id"
                                   value="<?= (int)$foto["id"] ?>">

                            <input type="hidden"
                                   name="csrf"
                                   value="<?= htmlspecialchars($_SESSION["csrf"], ENT_QUOTES, "UTF-8") ?>">

                            <button type="submit" class="btn-danger">
                                Hapus <?= $tipeMedia === "video" ? "Video" : "Foto" ?>
                            </button>
                        </form>

                    </div>
                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty">
                <h3>Belum Ada Foto atau Video Kegiatan</h3>
                <p>Silakan unggah foto atau video melalui formulir di atas.</p>
            </div>

        <?php endif; ?>

        </div>
    </div>

</div>

<script>
// =====================================
// EDITOR FOTO UTAMA BERANDA
// =====================================
const inputFoto = document.getElementById("pilihFotoBeranda");
const editorFoto = document.getElementById("editorFoto");
const canvas = document.getElementById("canvasFoto");
const ctx = canvas.getContext("2d");
const zoomInput = document.getElementById("zoomFoto");
const tombolBalik = document.getElementById("balikFoto");
const formFoto = document.getElementById("formFotoBeranda");
const tombolSimpan = document.getElementById("simpanFotoBeranda");

let gambar = new Image();
let gambarSiap = false;
let zoom = 1;
let posisiX = 0;
let posisiY = 0;
let balik = false;
let sedangGeser = false;
let awalX = 0;
let awalY = 0;

const lebarCanvas = canvas.width;
const tinggiCanvas = canvas.height;

function gambarUlang() {
    if (!gambarSiap) return;

    ctx.clearRect(0, 0, lebarCanvas, tinggiCanvas);

    const skalaDasar = Math.max(
        lebarCanvas / gambar.width,
        tinggiCanvas / gambar.height
    );

    const skala = skalaDasar * zoom;
    const lebar = gambar.width * skala;
    const tinggi = gambar.height * skala;

    ctx.save();

    ctx.translate(
        lebarCanvas / 2 + posisiX,
        tinggiCanvas / 2 + posisiY
    );

    ctx.scale(balik ? -1 : 1, 1);

    ctx.drawImage(
        gambar,
        -lebar / 2,
        -tinggi / 2,
        lebar,
        tinggi
    );

    ctx.restore();
}

inputFoto.addEventListener("change", function() {
    const file = this.files[0];

    if (!file) return;

    if (!["image/jpeg", "image/png", "image/webp"].includes(file.type)) {
        alert("Gunakan foto JPG, PNG, atau WEBP.");
        this.value = "";
        return;
    }

    if (file.size > 5 * 1024 * 1024) {
        alert("Ukuran foto maksimal 5 MB.");
        this.value = "";
        return;
    }

    const url = URL.createObjectURL(file);
    gambar = new Image();

    gambar.onload = function() {
        gambarSiap = true;
        zoom = 1;
        posisiX = 0;
        posisiY = 0;
        balik = false;

        zoomInput.value = 100;
        tombolBalik.textContent = "↔ Balik Foto";
        editorFoto.style.display = "block";

        gambarUlang();
        URL.revokeObjectURL(url);
    };

    gambar.onerror = function() {
        alert("Foto tidak dapat dibuka.");
        inputFoto.value = "";
        URL.revokeObjectURL(url);
    };

    gambar.src = url;
});

zoomInput.addEventListener("input", function() {
    zoom = Number(this.value) / 100;
    gambarUlang();
});

tombolBalik.addEventListener("click", function() {
    balik = !balik;

    this.textContent = balik
        ? "↔ Kembalikan Foto"
        : "↔ Balik Foto";

    gambarUlang();
});

canvas.addEventListener("pointerdown", function(e) {
    if (!gambarSiap) return;

    sedangGeser = true;
    awalX = e.clientX;
    awalY = e.clientY;

    canvas.setPointerCapture(e.pointerId);
});

canvas.addEventListener("pointermove", function(e) {
    if (!sedangGeser || !gambarSiap) return;

    const rect = canvas.getBoundingClientRect();

    const skalaX = canvas.width / rect.width;
    const skalaY = canvas.height / rect.height;

    posisiX += (e.clientX - awalX) * skalaX;
    posisiY += (e.clientY - awalY) * skalaY;

    awalX = e.clientX;
    awalY = e.clientY;

    gambarUlang();
});

canvas.addEventListener("pointerup", function() {
    sedangGeser = false;
});

canvas.addEventListener("pointercancel", function() {
    sedangGeser = false;
});

// =====================================
// SIMPAN FOTO UTAMA
// =====================================
formFoto.addEventListener("submit", function(e) {
    if (!gambarSiap) {
        e.preventDefault();
        alert("Silakan pilih foto terlebih dahulu.");
        return;
    }

    e.preventDefault();

    tombolSimpan.disabled = true;
    tombolSimpan.textContent = "Sedang menyimpan...";

    canvas.toBlob(function(blob) {
        if (!blob) {
            alert("Gagal memproses foto.");

            tombolSimpan.disabled = false;
            tombolSimpan.textContent = "Simpan Hasil Foto";
            return;
        }

        const fileHasil = new File(
            [blob],
            "foto-beranda.jpg",
            { type: "image/jpeg" }
        );

        const dataTransfer = new DataTransfer();
        dataTransfer.items.add(fileHasil);

        inputFoto.files = dataTransfer.files;

        formFoto.submit();

    }, "image/jpeg", 0.92);
});
</script>

</body>
</html>
