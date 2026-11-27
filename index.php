
<?php
date_default_timezone_set("Asia/Jakarta");

// =====================================
// FOTO UTAMA BERANDA
// =====================================
$filePengaturan = __DIR__ . "/uploads/foto_beranda.txt";
$fotoUtama = "uploads/foto_6af8519f84cbe3.45960750.jpg";

if (file_exists($filePengaturan)) {
    $namaFoto = trim(file_get_contents($filePengaturan));

    if (
        $namaFoto !== "" &&
        basename($namaFoto) === $namaFoto &&
        strpos($namaFoto, "beranda_") === 0 &&
        is_file(__DIR__ . "/uploads/" . $namaFoto)
    ) {
        $fotoUtama = "uploads/" . $namaFoto;
    }
}

// =====================================
// TEKS BERANDA
// =====================================
$fileTeks = __DIR__ . "/uploads/teks_beranda.json";

$teksBeranda = [
    "teks_kecil" => "WEBSITE RESMI LINGKUNGAN",
    "judul" => "Selamat Datang di Website  RT 07 RW 03",
    "deskripsi" => "Guyub rukun, kompak, dan peduli lingkungan. Bersama membangun lingkungan yang nyaman, aman, harmonis, dan sejahtera."
];

if (is_file($fileTeks)) {
    $isiTeks = json_decode(file_get_contents($fileTeks), true);

    if (is_array($isiTeks)) {
        $teksBeranda = array_merge($teksBeranda, $isiTeks);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Beranda - Jimpitan RT 07 RW 03</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #EEF5FF;
    color: #183153;
    overflow-x: hidden;
}

/* =====================================
   HEADER
===================================== */
header {
    background: linear-gradient(120deg, #103B75, #1768BD, #398DE0);
    color: white;
    padding: 25px 5%;
    box-shadow: 0 5px 20px rgba(23, 104, 189, .2);
}

.header-inner {
    max-width: 1150px;
    margin: auto;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.header-text {
    min-width: 0;
}

header h1 {
    font-size: 27px;
    margin-bottom: 7px;
    line-height: 1.4;
}

header p {
    color: #DCEBFF;
    font-size: 14px;
    line-height: 1.5;
}

/* =====================================
   MENU TITIK TIGA ADMIN
===================================== */
.admin-menu {
    position: relative;
    flex-shrink: 0;
}

.admin-menu summary {
    list-style: none;
    cursor: pointer;
    font-size: 30px;
    font-weight: bold;
    line-height: 1;
    padding: 8px 13px;
    border-radius: 10px;
    color: white;
}

.admin-menu summary::-webkit-details-marker {
    display: none;
}

.admin-menu summary:hover {
    background: rgba(255,255,255,.18);
}

.admin-dropdown {
    position: absolute;
    right: 0;
    top: 48px;
    width: 180px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 6px 20px rgba(0,0,0,.2);
    overflow: hidden;
    z-index: 1000;
}

.admin-dropdown a {
    display: block;
    padding: 15px;
    text-decoration: none;
    color: #1768BD;
    font-weight: bold;
    font-size: 14px;
}

.admin-dropdown a:hover {
    background: #E2EFFF;
}

/* =====================================
   KONTEN
===================================== */
.container {
    width: 92%;
    max-width: 1150px;
    margin: 28px auto;
}

/* =====================================
   FOTO UTAMA
===================================== */
.hero {
    position: relative;
    width: 100%;
    height: 430px;
    overflow: hidden;
    border-radius: 23px;
    background: linear-gradient(135deg, #103B75, #398DE0);
    box-shadow: 0 10px 28px rgba(23, 104, 189, .2);
}

.hero img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
    display: block;
}

.hero-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(
        to top,
        rgba(8, 30, 62, .88),
        rgba(8, 30, 62, .03)
    );
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    padding: 35px;
    color: white;
}

.hero-overlay .tag {
    background: #398DE0;
    padding: 8px 14px;
    border-radius: 20px;
    width: fit-content;
    max-width: 100%;
    font-size: 11px;
    font-weight: bold;
    margin-bottom: 14px;
}

.hero-overlay h2 {
    font-size: 32px;
    margin-bottom: 12px;
    line-height: 1.3;
    overflow-wrap: anywhere;
}

.hero-overlay p {
    font-size: 14px;
    line-height: 1.7;
    max-width: 650px;
    color: #E5F1FF;
}

/* =====================================
   MENU BOX
===================================== */
.menu-section {
    margin-top: 30px;
}

.section-title {
    color: #1768BD;
    font-size: 22px;
    margin-bottom: 17px;
}

.menu-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 17px;
}

.menu-box {
    display: block;
    background: white;
    border: 1px solid #D5E4F7;
    border-radius: 19px;
    padding: 24px 12px;
    text-align: center;
    text-decoration: none;
    color: #1768BD;
    box-shadow: 0 5px 18px rgba(23, 104, 189, .08);
    transition: .25s;
    min-width: 0;
}

.menu-box:hover {
    transform: translateY(-5px);
    background: #F3F8FF;
    border-color: #398DE0;
    box-shadow: 0 9px 23px rgba(23, 104, 189, .18);
}

.menu-icon {
    width: 65px;
    height: 65px;
    margin: 0 auto 13px;
    background: #E2EFFF;
    border-radius: 18px;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 30px;
}

.menu-box h3 {
    font-size: 15px;
    margin-bottom: 7px;
}

.menu-box p {
    font-size: 12px;
    color: #788BA5;
    line-height: 1.5;
}

/* =====================================
   FOOTER
===================================== */
footer {
    text-align: center;
    padding: 30px 15px;
    margin-top: 35px;
    background: #103B75;
    color: #E5F1FF;
    font-size: 13px;
    line-height: 1.8;
}

/* =====================================
   TABLET
===================================== */
@media (max-width: 900px) {
    .container {
        width: 94%;
    }

    .hero {
        height: 380px;
    }

    .menu-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

/* =====================================
   HP
===================================== */
@media (max-width: 600px) {
    header {
        padding: 18px 15px;
    }

    .header-inner {
        gap: 8px;
        align-items: center;
    }

    header h1 {
        font-size: 18px;
        line-height: 1.4;
        margin-bottom: 5px;
    }

    header p {
        font-size: 11px;
        line-height: 1.5;
    }

    .admin-menu summary {
        font-size: 27px;
        padding: 7px 10px;
    }

    .admin-dropdown {
        width: 165px;
    }

    .container {
        width: calc(100% - 24px);
        margin: 15px auto 24px;
    }

    .hero {
        height: 340px;
        border-radius: 16px;
    }

    .hero-overlay {
        padding: 18px;
        background: linear-gradient(
            to top,
            rgba(8, 30, 62, .92),
            rgba(8, 30, 62, .02)
        );
    }

    .hero-overlay .tag {
        font-size: 9px;
        padding: 7px 11px;
        margin-bottom: 10px;
    }

    .hero-overlay h2 {
        font-size: clamp(19px, 5vw, 23px);
        line-height: 1.35;
        margin-bottom: 8px;
    }

    .hero-overlay p {
        font-size: 11px;
        line-height: 1.6;
    }

    /* MENU BOX HP */
    .menu-section {
        margin-top: 23px;
    }

    .section-title {
        font-size: 19px;
        margin-bottom: 13px;
    }

    .menu-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 11px;
    }

    .menu-box {
        padding: 18px 8px;
        border-radius: 15px;
    }

    .menu-box:hover {
        transform: none;
    }

    .menu-icon {
        width: 49px;
        height: 49px;
        border-radius: 14px;
        font-size: 24px;
        margin-bottom: 10px;
    }

    .menu-box h3 {
        font-size: 13px;
        margin-bottom: 5px;
    }

    .menu-box p {
        font-size: 10px;
        line-height: 1.5;
    }

    footer {
        margin-top: 25px;
        padding: 23px 12px;
        font-size: 11px;
    }
}

/* =====================================
   HP KECIL
===================================== */
@media (max-width: 360px) {
    header h1 {
        font-size: 16px;
    }

    .hero {
        height: 300px;
    }

    .hero-overlay {
        padding: 15px;
    }

    .hero-overlay h2 {
        font-size: 19px;
    }

    .hero-overlay p {
        font-size: 10px;
    }

    .menu-box h3 {
        font-size: 12px;
    }

    .menu-box p {
        font-size: 9px;
    }
}
</style>
</head>

<body>

<!-- HEADER -->
<header>
    <div class="header-inner">

        <div class="header-text">
            <h1>Selamat Datang di Website RT 07 RW 03</h1>
            <p>Guyub Rukun, Kompak, dan Peduli Lingkungan</p>
        </div>

        <details class="admin-menu">
            <summary title="Menu lainnya">⋮</summary>

            <div class="admin-dropdown">
                <a href="login.php">🔐 Akun Admin</a>
            </div>
        </details>

    </div>
</header>

<div class="container">

    <!-- FOTO UTAMA -->
    <section class="hero">

        <img
            src="<?= htmlspecialchars($fotoUtama, ENT_QUOTES, 'UTF-8') ?>"
            alt="Foto utama lingkungan"
        >

        <div class="hero-overlay">

            <span class="tag">
                <?= htmlspecialchars($teksBeranda["teks_kecil"], ENT_QUOTES, "UTF-8") ?>
            </span>

            <h2>
                <?= htmlspecialchars($teksBeranda["judul"], ENT_QUOTES, "UTF-8") ?>
            </h2>

            <p>
                <?= nl2br(htmlspecialchars($teksBeranda["deskripsi"], ENT_QUOTES, "UTF-8")) ?>
            </p>

        </div>

    </section>

    <!-- MENU KARTU WEBSITE -->
    <section class="menu-section">

        <h2 class="section-title">Menu Website</h2>

        <div class="menu-grid">
            </a>

            <a href="struktur.php" class="menu-box">
                <div class="menu-icon">👥</div>
                <h3>Struktur RT</h3>
                <p>Susunan pengurus RT 07 RW 03</p>
            </a>

            <a href="jimpitan.php" class="menu-box">
                <div class="menu-icon">💰</div>
                <h3>Jimpitan</h3>
                <p>Laporan pemasukan dan pengeluaran kas</p>
            </a>

            <a href="galeri.php" class="menu-box">
                <div class="menu-icon">📸</div>
                <h3>Galeri</h3>
                <p>Foto dan dokumentasi kegiatan warga</p>
            </a>

            <a href="cctv.php" class="menu-box">
                <div class="menu-icon">📹</div>
                <h3>CCTV</h3>
                <p>Pantauan keamanan lingkungan</p>
            </a>
        </div>

    </section>

</div>

<!-- FOOTER -->
<footer>
    <strong>Website  RT 07 RW 03</strong>
    <br>
    19/11/2026
    <br>
   © <?= "RIDHO" ?>
</footer>

</body>
</html>
