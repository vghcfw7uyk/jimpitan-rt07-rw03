<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "koneksi.php";
date_default_timezone_set("Asia/Jakarta");

$media = $pdo->query(
    "SELECT * FROM galeri ORDER BY tanggal DESC, id DESC"
)->fetchAll(PDO::FETCH_ASSOC);

function amanGaleri($teks) {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Galeri Kegiatan RT 07 RW 03</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f7fb;
    color: #263445;
}

/* MENU NAVIGASI */
nav {
    background: #ffffff;
    padding: 14px 20px;
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.07);
    position: sticky;
    top: 0;
    z-index: 100;
}

nav a {
    text-decoration: none;
    color: #245b91;
    font-weight: bold;
    padding: 9px 15px;
    border-radius: 7px;
    transition: 0.2s;
}

nav a:hover,
nav a.aktif {
    background: #e4effb;
}

/* KONTEN */
.container {
    width: 92%;
    max-width: 1150px;
    margin: 30px auto;
}

.judul {
    text-align: center;
    margin-bottom: 25px;
}

.judul h1 {
    color: #245b91;
    font-size: 28px;
    margin-bottom: 8px;
}

.judul p {
    color: #68788a;
    margin: 0;
}

/* PENCARIAN STICKY */
.pencarian {
    position: sticky;
    top: 58px;
    z-index: 90;
    width: 100vw;
    max-width: none;
    margin-left: calc(50% - 50vw);
    margin-bottom: 20px;
    padding: 12px max(4%, calc((100vw - 500px) / 2));
    background: #f4f7fb;
    border-bottom: 1px solid #e1e8f0;
}

.pencarian input {
    display: block;
    width: 100%;
    padding: 13px 16px;
    border: 1px solid #d4deea;
    border-radius: 9px;
    font-size: 15px;
    outline: none;
    background: #ffffff;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.pencarian input:focus {
    border-color: #3984c9;
    box-shadow: 0 0 0 3px rgba(57,132,201,0.12);
}

/* GRID GALERI */
.galeri-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

.gallery-item {
    background: #ffffff;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 3px 12px rgba(0,0,0,0.07);
    transition: transform 0.2s;
}

.gallery-item:hover {
    transform: translateY(-3px);
}

.media-wrapper {
    width: 100%;
    height: 230px;
    background: #e8edf3;
    position: relative;
    overflow: hidden;
}

.media-wrapper img,
.media-wrapper video {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.media-wrapper img {
    cursor: pointer;
}

.media-wrapper video {
    background: #000;
    cursor: pointer;
}

/* INFORMASI GALERI */
.info-galeri {
    padding: 13px 15px;
}

.info-galeri h3 {
    margin: 0 0 7px;
    font-size: 16px;
    color: #245b91;
}

.info-galeri p {
    margin: 0;
    font-size: 13px;
    color: #7b8794;
}

.kosong {
    text-align: center;
    padding: 35px 15px;
    background: #ffffff;
    border-radius: 10px;
    color: #68788a;
    grid-column: 1 / -1;
}

/* LIGHTBOX FOTO DAN VIDEO */
.lightbox {
    display: none;
    position: fixed;
    z-index: 9999;
    inset: 0;
    background: rgba(0,0,0,0.95);
    align-items: center;
    justify-content: center;
    padding: 55px;
}

.lightbox.tampil {
    display: flex;
}

.lightbox img {
    max-width: 100%;
    max-height: 85vh;
    object-fit: contain;
}

.lightbox video {
    width: 100%;
    max-width: 1100px;
    max-height: 85vh;
    object-fit: contain;
    background: #000;
}

.tutup-lightbox {
    position: absolute;
    top: 15px;
    right: 25px;
    color: white;
    font-size: 38px;
    cursor: pointer;
    background: none;
    border: none;
    z-index: 10;
}

.nav-lightbox {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    border: none;
    background: rgba(255,255,255,0.2);
    color: white;
    font-size: 30px;
    width: 45px;
    height: 55px;
    border-radius: 7px;
    cursor: pointer;
}

.nav-lightbox:hover {
    background: rgba(255,255,255,0.35);
}

.sebelumnya {
    left: 12px;
}

.berikutnya {
    right: 12px;
}

/* FOOTER */
footer {
    text-align: center;
    padding: 22px 15px;
    margin-top: 45px;
    color: #7b8794;
    font-size: 13px;
}

/* TAMPILAN HP */
@media (max-width: 768px) {
    nav {
        gap: 5px;
        padding: 10px 6px;
    }

    nav a {
        font-size: 13px;
        padding: 8px 10px;
    }

    .container {
        width: 94%;
        margin-top: 22px;
    }

    .judul h1 {
        font-size: 23px;
    }

    .pencarian {
        top: 50px;
        width: 100vw;
        max-width: none;
        margin-left: calc(50% - 50vw);
        padding: 10px 3%;
        background: #f4f7fb;
    }

    .pencarian input {
        font-size: 14px;
    }

    .galeri-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }

    .media-wrapper {
        height: 165px;
    }

    .info-galeri {
        padding: 10px;
    }

    .info-galeri h3 {
        font-size: 14px;
    }

    .info-galeri p {
        font-size: 12px;
    }

    .lightbox {
        padding: 50px 12px;
    }

    .lightbox video {
        max-height: 75vh;
    }

    .sebelumnya {
        left: 5px;
    }

    .berikutnya {
        right: 5px;
    }
}

@media (max-width: 380px) {
    .galeri-grid {
        grid-template-columns: 1fr;
    }

    .media-wrapper {
        height: 220px;
    }
}
</style>
</head>

<body>

<!-- MENU NAVIGASI -->
<nav>
    <a href="index.php">Beranda</a>
    <a href="struktur.php">Struktur RT</a>
    <a href="cctv.php">CCTV</a>
    <a href="galeri.php" class="aktif">Galeri</a>
    <a href="jimpitan.php">Laporan Keuangan</a>
</nav>

<div class="container">

    <div class="judul">
        <h1>Galeri Kegiatan RT 07 RW 03</h1>
        <p>Dokumentasi foto dan video kegiatan lingkungan</p>
    </div>

    <!-- PENCARIAN -->
    <div class="pencarian">
        <input
            type="text"
            id="cariGaleri"
            placeholder="Cari nama kegiatan..."
            autocomplete="off"
        >
    </div>

    <!-- DAFTAR GALERI -->
    <div class="galeri-grid" id="galeriGrid">

        <?php if (count($media) > 0): ?>

            <?php foreach ($media as $item): ?>

                <?php
                $namaFile = basename((string)$item["nama_foto"]);
                $alamatFile = "uploads/" . rawurlencode($namaFile);

                $namaKegiatan = $item["nama_kegiatan"] ?? "Kegiatan RT";
                $tanggal = $item["tanggal"] ?? "";
                $tipe = strtolower($item["tipe_media"] ?? "foto");

                $namaCari = strtolower($namaKegiatan . " " . $tanggal);
                ?>

                <div
                    class="gallery-item"
                    data-nama="<?= amanGaleri($namaCari) ?>"
                >

                    <div class="media-wrapper">

                        <?php if ($tipe === "video"): ?>

                            <video
                                class="video-galeri"
                                autoplay
                                muted
                                loop
                                controls
                                playsinline
                                preload="auto"
                            >
                                <source src="<?= amanGaleri($alamatFile) ?>">
                                Browser kamu tidak mendukung video.
                            </video>

                        <?php else: ?>

                            <img
                                src="<?= amanGaleri($alamatFile) ?>"
                                alt="<?= amanGaleri($namaKegiatan) ?>"
                                class="foto-galeri"
                                loading="lazy"
                            >

                        <?php endif; ?>

                    </div>

                    <div class="info-galeri">
                        <h3><?= amanGaleri($namaKegiatan) ?></h3>
                        <p>
                            <?= $tanggal ? date("d-m-Y", strtotime($tanggal)) : "" ?>
                        </p>
                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="kosong">
                Belum ada foto atau video kegiatan.
            </div>

        <?php endif; ?>

    </div>

</div>

<footer>
    © <?= date("Y") ?> RT 07 RW 03
</footer>

<!-- LIGHTBOX FOTO -->
<div class="lightbox" id="lightboxFoto">

    <button class="tutup-lightbox" id="tutupFoto">&times;</button>

    <button class="nav-lightbox sebelumnya" id="fotoSebelumnya">❮</button>

    <img src="" id="fotoBesar" alt="Foto Galeri">

    <button class="nav-lightbox berikutnya" id="fotoBerikutnya">❯</button>

</div>

<!-- LIGHTBOX VIDEO -->
<div class="lightbox" id="lightboxVideo">

    <button class="tutup-lightbox" id="tutupVideo">&times;</button>

    <video
        id="videoBesar"
        controls
        autoplay
        loop
        playsinline
    ></video>

</div>

<script>
// =====================================
// PENCARIAN GALERI
// =====================================
const cariGaleri = document.getElementById("cariGaleri");
const itemGaleri = document.querySelectorAll(".gallery-item");

cariGaleri.addEventListener("input", function() {
    const kata = this.value.toLowerCase().trim();

    itemGaleri.forEach(function(item) {
        const nama = item.dataset.nama || "";
        item.style.display = nama.includes(kata) ? "" : "none";
    });
});

// =====================================
// AUTOPLAY VIDEO BERULANG
// =====================================
const semuaVideo = document.querySelectorAll(".video-galeri");

semuaVideo.forEach(function(video) {
    video.muted = true;
    video.loop = true;
    video.autoplay = true;

    video.play().catch(function() {
        // Browser mungkin membatasi autoplay.
    });

    // Klik video untuk membuka ukuran besar
    video.addEventListener("click", function() {
        bukaVideoBesar(video);
    });
});

// =====================================
// LIGHTBOX VIDEO
// =====================================
const lightboxVideo = document.getElementById("lightboxVideo");
const videoBesar = document.getElementById("videoBesar");
const tutupVideo = document.getElementById("tutupVideo");

function bukaVideoBesar(videoAsli) {
    const sumber = videoAsli.querySelector("source");

    if (!sumber) return;

    videoBesar.src = sumber.src;
    videoBesar.muted = true;
    videoBesar.loop = true;

    lightboxVideo.classList.add("tampil");
    document.body.style.overflow = "hidden";

    videoBesar.play().catch(function() {
        // Pengunjung bisa menekan tombol play.
    });
}

function tutupVideoBesar() {
    videoBesar.pause();
    videoBesar.removeAttribute("src");
    videoBesar.load();

    lightboxVideo.classList.remove("tampil");
    document.body.style.overflow = "";
}

tutupVideo.addEventListener("click", tutupVideoBesar);

lightboxVideo.addEventListener("click", function(event) {
    if (event.target === lightboxVideo) {
        tutupVideoBesar();
    }
});

// =====================================
// LIGHTBOX FOTO
// =====================================
const fotoGaleri = Array.from(
    document.querySelectorAll(".foto-galeri")
);

const lightboxFoto = document.getElementById("lightboxFoto");
const fotoBesar = document.getElementById("fotoBesar");

const tutupFoto = document.getElementById("tutupFoto");
const fotoSebelumnya = document.getElementById("fotoSebelumnya");
const fotoBerikutnya = document.getElementById("fotoBerikutnya");

let indeksFoto = 0;

function tampilkanFoto(indeks) {
    if (fotoGaleri.length === 0) return;

    indeksFoto = (indeks + fotoGaleri.length) % fotoGaleri.length;

    fotoBesar.src = fotoGaleri[indeksFoto].src;

    lightboxFoto.classList.add("tampil");
    document.body.style.overflow = "hidden";
}

fotoGaleri.forEach(function(foto, indeks) {
    foto.addEventListener("click", function() {
        tampilkanFoto(indeks);
    });
});

function tutupFotoBesar() {
    lightboxFoto.classList.remove("tampil");
    fotoBesar.src = "";
    document.body.style.overflow = "";
}

tutupFoto.addEventListener("click", tutupFotoBesar);

fotoSebelumnya.addEventListener("click", function() {
    tampilkanFoto(indeksFoto - 1);
});

fotoBerikutnya.addEventListener("click", function() {
    tampilkanFoto(indeksFoto + 1);
});

lightboxFoto.addEventListener("click", function(event) {
    if (event.target === lightboxFoto) {
        tutupFotoBesar();
    }
});

// =====================================
// KEYBOARD
// =====================================
document.addEventListener("keydown", function(event) {
    if (lightboxFoto.classList.contains("tampil")) {
        if (event.key === "Escape") {
            tutupFotoBesar();
        }

        if (event.key === "ArrowLeft") {
            tampilkanFoto(indeksFoto - 1);
        }

        if (event.key === "ArrowRight") {
            tampilkanFoto(indeksFoto + 1);
        }
    }

    if (
        event.key === "Escape" &&
        lightboxVideo.classList.contains("tampil")
    ) {
        tutupVideoBesar();
    }
});

// =====================================
// GESER FOTO DI HP
// =====================================
let sentuhanAwal = 0;

lightboxFoto.addEventListener("touchstart", function(event) {
    sentuhanAwal = event.changedTouches[0].screenX;
}, { passive: true });

lightboxFoto.addEventListener("touchend", function(event) {
    const sentuhanAkhir = event.changedTouches[0].screenX;
    const jarak = sentuhanAkhir - sentuhanAwal;

    if (Math.abs(jarak) < 50) return;

    if (jarak > 0) {
        tampilkanFoto(indeksFoto - 1);
    } else {
        tampilkanFoto(indeksFoto + 1);
    }
}, { passive: true });

</script>

</body>
</html>