
<?php
require_once "koneksi.php";

date_default_timezone_set("Asia/Jakarta");

$pengurus = $pdo->query(
    "SELECT * FROM struktur_rt ORDER BY urutan ASC, id ASC"
)->fetchAll(PDO::FETCH_ASSOC);

$jumlahPengurus = count($pengurus);

// Pengurus pertama menjadi pimpinan paling atas
$ketua = $jumlahPengurus > 0 ? array_shift($pengurus) : null;
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Struktur RT 07 RW 03</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #EEF5FF;
    color: #19324D;
}

/* CONTAINER */

.container {
    max-width: 1200px;
    margin: auto;
    padding: 20px;
}

/* HEADER */

header {
    background: linear-gradient(135deg, #103B75, #1768BD);
    color: white;
    padding: 30px;
    border-radius: 16px;
    margin-bottom: 0;
}

header h1 {
    margin: 0 0 10px;
}

header p {
    line-height: 1.6;
    color: #E2EFFF;
    margin-bottom: 0;
}

/* =====================================
   MENU NAVIGASI SERAGAM
===================================== */

.navbar {
    position: sticky;
    top: 0;
    z-index: 999;
    width: 100%;
    background: rgba(238, 245, 255, .97);
    padding: 12px;
    margin-bottom: 25px;
    border-radius: 0 0 15px 15px;
    box-shadow: 0 5px 18px rgba(16, 59, 117, .12);
    backdrop-filter: blur(10px);
}

.menu {
    max-width: 1100px;
    margin: auto;
    display: flex;
    justify-content: center;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.menu a {
    display: inline-block;
    text-decoration: none;
    color: #1768BD;
    background: white;
    border: 1px solid #D5E4F7;
    padding: 11px 19px;
    border-radius: 25px;
    font-size: 13px;
    font-weight: bold;
    text-align: center;
    transition: .2s;
}

.menu a:hover {
    background: #1768BD;
    color: white;
    border-color: #1768BD;
    transform: translateY(-2px);
}

.menu a.active {
    background: #103B75;
    color: white;
    border-color: #103B75;
}

/* JUDUL */

.judul {
    text-align: center;
    margin: 35px 0;
}

.judul h2 {
    color: #103B75;
}

.judul p {
    color: #647B96;
    line-height: 1.6;
}

/* BAGAN */

.bagan {
    background: white;
    border-radius: 18px;
    padding: 35px 20px 45px;
    border: 1px solid #DCEBFF;
    box-shadow: 0 5px 20px #103b7510;
    overflow-x: auto;
}

/* KETUA RT */

.pimpinan {
    display: flex;
    justify-content: center;
}

.kartu {
    width: 100%;
    max-width: 240px;
    min-height: 115px;
    background: #E2EFFF;
    border: 2px solid #398DE0;
    border-radius: 13px;
    padding: 20px 12px;
    text-align: center;
    box-shadow: 0 4px 12px #1768bd15;
}

.kartu.ketua {
    background: linear-gradient(135deg, #103B75, #1768BD);
    border-color: #103B75;
    color: white;
}

.kartu .ikon {
    font-size: 27px;
    margin-bottom: 8px;
}

.kartu h3 {
    font-size: 14px;
    margin: 0 0 9px;
    color: #1768BD;
    text-transform: uppercase;
}

.kartu.ketua h3 {
    color: white;
}

.kartu p {
    margin: 0;
    font-size: 15px;
    font-weight: bold;
    color: #294866;
    overflow-wrap: anywhere;
}

.kartu.ketua p {
    color: white;
}

/* GARIS DARI KETUA KE PENGURUS */

.garis-vertikal {
    width: 3px;
    height: 35px;
    background: #398DE0;
    margin: auto;
}

/* GARIS HORIZONTAL */

.garis-horizontal {
    height: 3px;
    background: #398DE0;
    width: calc(100% - 80px);
    max-width: 950px;
    margin: auto;
}

/* GRID PENGURUS */

.cabang {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 0 22px;
    max-width: 1000px;
    margin: 0 auto;
}

.cabang-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    min-width: 0;
}

.garis-atas {
    width: 3px;
    height: 30px;
    background: #398DE0;
}

.cabang-item .kartu {
    max-width: 240px;
}

/* DATA KOSONG */

.kosong {
    text-align: center;
    padding: 35px;
    color: #71839A;
}

/* FOOTER */

footer {
    text-align: center;
    padding: 30px 10px;
    color: #71839A;
    font-size: 13px;
}

/* TABLET */

@media (max-width: 800px) {

    .cabang {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

}

/* HP */

@media (max-width: 500px) {

    .container {
        padding: 12px;
    }

    header {
        padding: 22px;
    }

    .navbar {
        padding: 9px;
        margin-bottom: 20px;
    }

    .menu {
        justify-content: center;
        gap: 7px;
    }

    .menu a {
        padding: 9px 12px;
        font-size: 11px;
    }

    .bagan {
        padding: 25px 10px;
    }

    .cabang {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0 10px;
    }

    .kartu {
        padding: 16px 8px;
        min-height: 105px;
    }

    .kartu h3 {
        font-size: 11px;
    }

    .kartu p {
        font-size: 12px;
    }

}

</style>
</head>

<body>

<div class="container">

    <!-- HEADER -->

    <header>

        <h1>🏛️ Struktur RT 07 RW 03</h1>

        <p>
            Bagan susunan pengurus RT 07 RW 03.
            Bersama membangun lingkungan yang aman,
            nyaman, guyub, dan harmonis.
        </p>

    </header>

    <!-- MENU NAVIGASI -->

    <nav class="navbar">

        <div class="menu">

            <a href="index.php">🏠 Beranda</a>

            <a href="struktur.php" class="active">
                👥 Struktur RT
            </a>

            <a href="jimpitan.php">💰 Jimpitan</a>

            <a href="galeri.php">📸 Galeri</a>

            <a href="cctv.php">📹 CCTV</a>

        </div>

    </nav>

    <!-- JUDUL BAGAN -->

    <div class="judul">
     <h2>STRUKTUR ORGANISASI RT07 RW03</h2>

    </div>

    <!-- BAGAN PENGURUS -->

    <div class="bagan">

        <?php if ($ketua): ?>

            <!-- KETUA RT -->

            <div class="pimpinan">

                <div class="kartu ketua">

                    <div class="ikon">🏛️</div>

                    <h3>
                        <?= htmlspecialchars($ketua["jabatan"], ENT_QUOTES, "UTF-8") ?>
                    </h3>

                    <p>
                        <?= htmlspecialchars($ketua["nama"], ENT_QUOTES, "UTF-8") ?>
                    </p>

                </div>

            </div>

            <?php if (count($pengurus) > 0): ?>

                <div class="garis-vertikal"></div>

                <div class="garis-horizontal"></div>

                <!-- PENGURUS OTOMATIS BERTAMBAH -->

                <div class="cabang">

                    <?php foreach ($pengurus as $row): ?>

                        <div class="cabang-item">

                            <div class="garis-atas"></div>

                            <div class="kartu">

                                <div class="ikon">👤</div>

                                <h3>
                                    <?= htmlspecialchars($row["jabatan"], ENT_QUOTES, "UTF-8") ?>
                                </h3>

                                <p>
                                    <?= htmlspecialchars($row["nama"], ENT_QUOTES, "UTF-8") ?>
                                </p>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        <?php else: ?>

            <div class="kosong">

                <h3>Belum Ada Data Pengurus</h3>

                <p>
                    Silakan tambahkan data pengurus melalui halaman admin.
                </p>

            </div>

        <?php endif; ?>

    </div>

    <footer>
        Website Resmi Jimpitan RT 07 RW 03
    </footer>

</div>

</body>
</html>
