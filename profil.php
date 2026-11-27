<?php
require_once "koneksi.php";
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Profil RT 07 RW 03</title>

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, sans-serif;
    background: #F7F3FC;
    color: #39245E;
    padding-bottom: 100px;
}

header {
    background: linear-gradient(135deg, #39245E, #7651A8);
    color: white;
    padding: 35px 20px;
    text-align: center;
    border-radius: 0 0 25px 25px;
}

header h1 {
    font-size: 25px;
    margin-bottom: 10px;
}

header p {
    font-size: 14px;
    opacity: .9;
}

.container {
    width: 92%;
    max-width: 700px;
    margin: 20px auto;
}

.card {
    background: white;
    padding: 22px;
    border-radius: 18px;
    margin-bottom: 18px;
    box-shadow: 0 4px 15px rgba(57,36,94,.08);
}

.card h2 {
    color: #7651A8;
    font-size: 19px;
    margin-bottom: 12px;
}

.card p {
    font-size: 14px;
    line-height: 1.8;
    color: #51465F;
}

.icon {
    font-size: 35px;
    margin-bottom: 12px;
}

nav {
    position: fixed;
    bottom: 0;
    left: 0;
    width: 100%;
    background: white;
    display: flex;
    justify-content: space-around;
    padding: 10px 3px;
    box-shadow: 0 -3px 15px rgba(0,0,0,.10);
    z-index: 100;
}

nav a {
    text-decoration: none;
    color: #888;
    font-size: 11px;
    text-align: center;
    flex: 1;
}

nav a span {
    display: block;
    font-size: 22px;
    margin-bottom: 5px;
}

nav a.active {
    color: #7651A8;
    font-weight: bold;
}
</style>
</head>

<body>

<header>
    <h1>Profil RT 07 RW 03</h1>
    <p>Mengenal lingkungan dan kegiatan masyarakat</p>
</header>

<div class="container">

    <div class="card">
        <div class="icon">🏘️</div>
        <h2>Tentang Kami</h2>
        <p>
            Selamat datang di website Jimpitan Lingkungan RT 07 RW 03.
            Website ini dibuat sebagai media informasi, transparansi
            keuangan jimpitan, dokumentasi kegiatan, dan komunikasi
            warga di lingkungan RT 07 RW 03.
        </p>
    </div>

    <div class="card">
        <div class="icon">🤝</div>
        <h2>Tujuan Website</h2>
        <p>
            Website ini bertujuan membantu warga memperoleh informasi
            mengenai kegiatan lingkungan, melihat laporan pemasukan
            dan pengeluaran kas, serta mengetahui dokumentasi kegiatan
            masyarakat secara lebih mudah.
        </p>
    </div>

    <div class="card">
        <div class="icon">🌱</div>
        <h2>Visi</h2>
        <p>
            Mewujudkan lingkungan RT yang kompak, transparan,
            aman, nyaman, dan saling peduli antarwarga.
        </p>
    </div>

    <div class="card">
        <div class="icon">🎯</div>
        <h2>Misi</h2>
        <p>
            1. Meningkatkan kebersamaan dan gotong royong warga.<br>
            2. Mengelola dana jimpitan secara transparan.<br>
            3. Mendokumentasikan kegiatan lingkungan.<br>
            4. Mempermudah penyampaian informasi kepada warga.
        </p>
    </div>

</div>

<nav>
    <a href="index.php">
        <span>🏠</span>Beranda
    </a>

    <a href="profil.php" class="active">
        <span>👥</span>Profil
    </a>

    <a href="jimpitan.php">
        <span>💰</span>Jimpitan
    </a>

    <a href="galeri.php">
        <span>🖼️</span>Galeri
    </a>

    <a href="lainnya.php">
        <span>☰</span>Lainnya
    </a>
</nav>

</body>
</html>