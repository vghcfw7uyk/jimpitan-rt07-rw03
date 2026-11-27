
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set("Asia/Jakarta");

// Masukkan link CCTV nanti di sini
$linkCCTV = "";
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CCTV Lingkungan - RT 07 RW 03</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #EEF5FF;
    color: #17365D;
}

/* HEADER */
header {
    background: linear-gradient(135deg, #103B75, #1768BD, #4DA4EE);
    color: white;
    text-align: center;
    padding: 45px 15px;
    position: relative;
    overflow: hidden;
}

header::before {
    content: "";
    position: absolute;
    width: 200px;
    height: 200px;
    border: 30px solid #ffffff15;
    border-radius: 50%;
    top: -100px;
    right: -50px;
}

header h1 {
    position: relative;
    z-index: 1;
    font-size: 30px;
    margin-bottom: 10px;
}

header p {
    position: relative;
    z-index: 1;
    font-size: 14px;
    color: #E3F1FF;
    line-height: 1.7;
}

/* NAVIGASI SERAGAM */
.navbar {
    position: sticky;
    top: 0;
    z-index: 1000;
    width: calc(100% - 36px);
    max-width: 1200px;
    margin: 15px auto 0;
    padding: 12px;
    background: white;
    border-radius: 16px;
    box-shadow: 0 5px 20px #164b8c18;
    display: flex;
    justify-content: center;
    align-items: center;
}

.nav {
    width: 100%;
    display: flex;
    justify-content: center;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.nav a {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    text-decoration: none;
    color: #174b88;
    background: #edf5ff;
    padding: 12px 19px;
    border-radius: 30px;
    font-size: 14px;
    font-weight: bold;
    white-space: nowrap;
    transition: .3s;
}

.nav a:hover {
    background: #1768bd;
    color: white;
    transform: translateY(-2px);
}

.nav a.active {
    background: #1768bd;
    color: white;
}

/* CONTAINER */
.container {
    max-width: 1100px;
    margin: 35px auto;
    padding: 0 18px;
}

/* JUDUL */
.judul {
    text-align: center;
    margin-bottom: 25px;
}

.judul h2 {
    color: #103B75;
    font-size: 27px;
    margin-bottom: 10px;
}

.judul p {
    color: #526B89;
    line-height: 1.6;
}

/* KARTU CCTV */
.cctv-card {
    background: white;
    padding: 20px;
    border-radius: 18px;
    box-shadow: 0 5px 20px rgba(16,59,117,0.10);
}

.status {
    display: flex;
    align-items: center;
    gap: 9px;
    margin-bottom: 15px;
    font-weight: bold;
    color: #1768BD;
}

.titik {
    width: 11px;
    height: 11px;
    background: #F59E0B;
    border-radius: 50%;
}

/* VIDEO */
.video-box {
    width: 100%;
    aspect-ratio: 16 / 9;
    background: #07182D;
    border-radius: 13px;
    overflow: hidden;
    display: flex;
    justify-content: center;
    align-items: center;
    color: white;
    text-align: center;
    padding: 20px;
}

.video-box iframe,
.video-box video {
    width: 100%;
    height: 100%;
    border: none;
    object-fit: contain;
}

.pesan {
    max-width: 500px;
    line-height: 1.7;
}

.pesan .ikon {
    font-size: 45px;
    margin-bottom: 12px;
}

/* INFORMASI */
.info {
    background: #E2EFFF;
    padding: 18px;
    border-radius: 12px;
    margin-top: 20px;
    line-height: 1.7;
    color: #31577F;
    font-size: 14px;
}

/* FOOTER */
footer {
    background: linear-gradient(135deg, #103B75, #1768BD);
    color: white;
    text-align: center;
    padding: 23px 15px;
    margin-top: 50px;
    line-height: 1.8;
    font-size: 13px;
}

/* RESPONSIVE */
@media (max-width: 600px) {
    header {
        padding: 38px 15px;
    }

    header h1 {
        font-size: 23px;
    }

    header p {
        font-size: 13px;
    }

    .navbar {
        width: calc(100% - 24px);
        padding: 10px 6px;
        border-radius: 13px;
    }

    .nav {
        justify-content: center;
        gap: 8px;
    }

    .nav a {
        padding: 10px 12px;
        font-size: 12px;
    }

    .container {
        padding: 0 12px;
        margin-top: 28px;
    }

    .judul h2 {
        font-size: 23px;
    }

    .cctv-card {
        padding: 12px;
    }

    .info {
        padding: 14px;
        font-size: 13px;
    }
}
</style>
</head>

<body>

<!-- HEADER -->
<header>
    <h1>📹 CCTV RT 07 RW 03</h1>
    <p>Guyub Rukun, Kompak, dan Peduli Lingkungan</p>
</header>

<!-- MENU NAVIGASI -->
<div class="navbar">
    <nav class="nav">
        <a href="index.php">🏠 Beranda</a>
        <a href="struktur.php">👥 Struktur RT</a>
        <a href="jimpitan.php">📊 Jimpitan</a>
        <a href="galeri.php">📸 Galeri</a>
        <a href="cctv.php" class="active">📹 CCTV</a>
    </nav>
</div>

<div class="container">

    <div class="judul">
        <h2>📹 Pantauan CCTV Lingkungan</h2>
        <p>
            Pantau kondisi lingkungan RT 07 RW 03 melalui kamera CCTV.
        </p>
    </div>

    <div class="cctv-card">

        <div class="status">
            <span class="titik"></span>
            <span>MENUNGGU KONEKSI CCTV</span>
        </div>

        <div class="video-box">

            <?php if (!empty($linkCCTV)): ?>

                <iframe
                    src="<?= htmlspecialchars($linkCCTV) ?>"
                    allowfullscreen>
                </iframe>

            <?php else: ?>

                <div class="pesan">
                    <div class="ikon">📹</div>
                    <h3>Video CCTV Belum Terhubung</h3>
                    <p>
                        Link CCTV akan dipasang di halaman ini.
                        Silakan kembali lagi setelah kamera CCTV terhubung.
                    </p>
                </div>

            <?php endif; ?>

        </div>

        <div class="info">
            <strong>Informasi CCTV</strong><br>
            Halaman ini digunakan untuk menampilkan pantauan kamera CCTV
            lingkungan RT 07 RW 03. Video akan muncul setelah alamat
            streaming CCTV dipasang.
        </div>

    </div>

</div>

<footer>
    <strong>JIMPITAN RT 07 RW 03</strong><br>
    © by:ridho<br>
    Guyub Rukun, Kompak, dan Peduli Lingkungan
</footer>

</body>
</html>
