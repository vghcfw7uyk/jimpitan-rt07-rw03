
<?php
require_once "koneksi.php";

date_default_timezone_set("Asia/Jakarta");

// =====================================
// DATA SALDO
// =====================================

$saldoAwal = $pdo->query(
    "SELECT COALESCE(SUM(nominal), 0) FROM saldo_awal"
)->fetchColumn();

$totalMasuk = $pdo->query(
    "SELECT COALESCE(SUM(nominal), 0) FROM laporan"
)->fetchColumn();

$totalKeluar = $pdo->query(
    "SELECT COALESCE(SUM(nominal), 0) FROM pengeluaran"
)->fetchColumn();

$saldo = (float)$saldoAwal + (float)$totalMasuk - (float)$totalKeluar;

// =====================================
// DATA TRANSAKSI
// =====================================

$dataMasuk = $pdo->query(
    "SELECT tanggal, nominal, keterangan FROM laporan ORDER BY tanggal DESC"
)->fetchAll(PDO::FETCH_ASSOC);

$dataKeluar = $pdo->query(
    "SELECT tanggal, nominal, keterangan FROM pengeluaran ORDER BY tanggal DESC"
)->fetchAll(PDO::FETCH_ASSOC);

$transaksi = [];

foreach ($dataMasuk as $data) {
    $data['jenis'] = 'Pemasukan';
    $transaksi[] = $data;
}

foreach ($dataKeluar as $data) {
    $data['jenis'] = 'Pengeluaran';
    $transaksi[] = $data;
}

usort($transaksi, function ($a, $b) {
    return strtotime($b['tanggal']) <=> strtotime($a['tanggal']);
});

// =====================================
// KELOMPOK TRANSAKSI PER BULAN
// =====================================

$kelompokBulan = [];

foreach ($transaksi as $data) {
    $bulan = date('Y-m', strtotime($data['tanggal']));

    if (!isset($kelompokBulan[$bulan])) {
        $kelompokBulan[$bulan] = [];
    }

    $kelompokBulan[$bulan][] = $data;
}

$bulanSekarang = date('Y-m');

if (!isset($kelompokBulan[$bulanSekarang])) {
    $kelompokBulan[$bulanSekarang] = [];
}

if (!isset($kelompokBulan['2026-09'])) {
    $kelompokBulan['2026-09'] = [];
}

krsort($kelompokBulan);

// =====================================
// DAFTAR NAMA BULAN
// =====================================

$namaBulan = [
    '01' => 'Januari',
    '02' => 'Februari',
    '03' => 'Maret',
    '04' => 'April',
    '05' => 'Mei',
    '06' => 'Juni',
    '07' => 'Juli',
    '08' => 'Agustus',
    '09' => 'September',
    '10' => 'Oktober',
    '11' => 'November',
    '12' => 'Desember'
];

// =====================================
// BULAN TERPILIH
// =====================================

$bulanTerpilih = $_GET['bulan'] ?? $bulanSekarang;

if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulanTerpilih)) {
    $bulanTerpilih = $bulanSekarang;
}

if (!isset($kelompokBulan[$bulanTerpilih])) {
    $bulanTerpilih = $bulanSekarang;
}

$tahun = substr($bulanTerpilih, 0, 4);
$nomorBulan = substr($bulanTerpilih, 5, 2);

$namaBulanTerpilih = $namaBulan[$nomorBulan] . " " . $tahun;

// =====================================
// HITUNG PENGELUARAN BULAN TERPILIH
// =====================================

$tanggalMulai = $bulanTerpilih . "-01";

$tanggalSelesai = date(
    'Y-m-d',
    strtotime($tanggalMulai . ' +1 month')
);

$stmtPengeluaran = $pdo->prepare("
    SELECT COALESCE(SUM(nominal), 0)
    FROM pengeluaran
    WHERE tanggal >= ?
    AND tanggal < ?
");

$stmtPengeluaran->execute([
    $tanggalMulai,
    $tanggalSelesai
]);

$totalBulanTerpilih = (float)$stmtPengeluaran->fetchColumn();

// =====================================
// LAPORAN KEUANGAN HARIAN
// =====================================

$tanggalHariIni = date('Y-m-d');

$stmtMasukHariIni = $pdo->prepare("
    SELECT COALESCE(SUM(nominal), 0)
    FROM laporan
    WHERE tanggal = ?
");
$stmtMasukHariIni->execute([$tanggalHariIni]);
$masukHariIni = (float)$stmtMasukHariIni->fetchColumn();

$stmtKeluarHariIni = $pdo->prepare("
    SELECT COALESCE(SUM(nominal), 0)
    FROM pengeluaran
    WHERE tanggal = ?
");
$stmtKeluarHariIni->execute([$tanggalHariIni]);
$keluarHariIni = (float)$stmtKeluarHariIni->fetchColumn();

$selisihHariIni = $masukHariIni - $keluarHariIni;

// =====================================
// FORMAT RUPIAH
// =====================================

function rupiah($angka) {
    return "Rp " . number_format((float)$angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Jimpitan RT 07 RW 03</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #EEF5FF;
    color: #183153;
}

/* HEADER */

header {
    background: linear-gradient(120deg, #103B75, #1768BD, #398DE0);
    color: white;
    text-align: center;
    padding: 28px 15px;
}

header h1 {
    margin: 0;
    font-size: 27px;
}

header p {
    margin-bottom: 0;
    color: #DCEBFF;
}

/* MENU NAVIGASI SERAGAM */

.navbar {
    position: sticky;
    top: 0;
    z-index: 999;
    width: 100%;
    background: rgba(238, 245, 255, .97);
    padding: 12px;
    box-shadow: 0 5px 18px rgba(16, 59, 117, .12);
    backdrop-filter: blur(10px);
}

.nav-menu {
    max-width: 1100px;
    margin: auto;
    display: flex;
    justify-content: center;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.nav-menu a {
    flex-shrink: 0;
    text-decoration: none;
    color: #1768BD;
    padding: 11px 19px;
    border-radius: 25px;
    background: white;
    border: 1px solid #D5E4F7;
    font-size: 13px;
    font-weight: bold;
    text-align: center;
    transition: .2s;
}

.nav-menu a:hover {
    background: #1768BD;
    color: white;
    border-color: #1768BD;
    transform: translateY(-2px);
}

.nav-menu a.aktif {
    background: #103B75;
    color: white;
    border-color: #103B75;
}

/* CONTAINER */

.container {
    max-width: 1100px;
    width: 92%;
    margin: 30px auto;
}

.judul {
    color: #1768BD;
    text-align: center;
    margin-bottom: 10px;
}

.deskripsi {
    text-align: center;
    color: #647A98;
    margin-bottom: 30px;
    line-height: 1.6;
}

/* LAPORAN HARIAN */

.laporan-harian {
    background: white;
    padding: 23px;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(23,104,189,.08);
    border-left: 5px solid #1768BD;
    margin-bottom: 30px;
}

.laporan-harian h2 {
    color: #1768BD;
    margin: 0 0 18px;
    font-size: 21px;
}

.tanggal-laporan {
    color: #647A98;
    margin-bottom: 18px;
}

.harian-item {
    padding: 13px 0;
    border-bottom: 1px solid #E2EBF7;
    display: flex;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
}

.harian-item:last-child {
    border-bottom: none;
}

.harian-item span {
    color: #647A98;
}

.harian-item strong {
    color: #218A5B;
}

.harian-item.pengeluaran strong {
    color: #D77A30;
}

.harian-item.selisih strong {
    color: #1768BD;
    font-size: 19px;
}

/* RINGKASAN DUA KARTU */

.ringkasan {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
    margin-bottom: 35px;
    align-items: stretch;
}

.kartu {
    background: white;
    padding: 23px;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(23,104,189,.08);
    border-left: 5px solid #27A36B;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.kartu h3 {
    font-size: 15px;
    color: #647A98;
    margin: 0 0 12px;
}

.kartu strong {
    font-size: 25px;
    color: #218A5B;
    overflow-wrap: anywhere;
}

/* KARTU PENGELUARAN */

.kartu.pengeluaran {
    border-left-color: #E58B48;
}

.kartu.pengeluaran strong {
    color: #D77A30;
}

.nama-bulan {
    font-size: 17px;
    color: #1768BD;
    font-weight: bold;
    margin-bottom: 9px;
}

.pilih-bulan {
    width: 100%;
    padding: 11px;
    margin-top: 15px;
    border: 1px solid #C9DDF5;
    border-radius: 9px;
    background: #F3F8FF;
    color: #1768BD;
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
}

/* RIWAYAT */

.bagian {
    background: white;
    padding: 23px;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(23,104,189,.08);
    margin-bottom: 25px;
}

.bagian h2 {
    color: #1768BD;
    margin-top: 0;
    font-size: 21px;
}

.keterangan-riwayat {
    color: #647A98;
    font-size: 14px;
    line-height: 1.6;
    margin-bottom: 20px;
}

/* KOTAK BULAN RIWAYAT */

.bulan-item {
    border: 1px solid #D5E4F7;
    border-radius: 12px;
    margin-bottom: 15px;
    overflow: hidden;
}

.bulan-item summary {
    list-style: none;
    cursor: pointer;
    padding: 17px;
    background: #EAF3FF;
    color: #1768BD;
    font-weight: bold;
    display: flex;
    align-items: center;
    gap: 12px;
}

.bulan-item summary::-webkit-details-marker {
    display: none;
}

.bulan-item summary:hover {
    background: #DCEBFF;
}

.bulan-icon {
    width: 38px;
    height: 38px;
    border-radius: 9px;
    background: #1768BD;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
}

.bulan-info {
    flex: 1;
}

.bulan-info strong {
    display: block;
    font-size: 16px;
}

.bulan-info small {
    display: block;
    margin-top: 5px;
    font-weight: normal;
    color: #647A98;
}

.tombol-buka {
    background: #1768BD;
    color: white;
    padding: 9px 13px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: bold;
    white-space: nowrap;
}

.tombol-tutup {
    display: none;
}

.bulan-item[open] .tombol-buka {
    display: none;
}

.bulan-item[open] .tombol-tutup {
    display: inline-block;
    background: #103B75;
}

.isi-bulan {
    padding: 15px;
    background: white;
}

/* TABEL */

.tabel-bungkus {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 550px;
}

th {
    background: #1768BD;
    color: white;
    padding: 13px;
    text-align: left;
}

td {
    padding: 13px;
    border-bottom: 1px solid #E2EBF7;
}

tr:hover td {
    background: #F3F8FF;
}

/* LABEL JENIS */

.label-jenis {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.label-masuk {
    background: #E0F7EA;
    color: #218A5B;
}

.label-keluar {
    background: #FFF0DF;
    color: #D77A30;
}

.teks-masuk {
    color: #218A5B;
    font-weight: bold;
    white-space: nowrap;
}

.teks-keluar {
    color: #D77A30;
    font-weight: bold;
    white-space: nowrap;
}

/* TOMBOL LIHAT SEMUA */

.tombol-semua {
    display: block;
    width: 100%;
    border: 2px solid #1768BD;
    background: #EAF3FF;
    color: #1768BD;
    padding: 13px;
    border-radius: 9px;
    margin-top: 15px;
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
}

.tombol-semua:hover {
    background: #DCEBFF;
}

.sembunyi {
    display: none;
}

.kosong {
    text-align: center;
    color: #788BA5;
    padding: 22px;
}

/* FOOTER */

footer {
    background: #103B75;
    color: white;
    text-align: center;
    padding: 20px;
    margin-top: 45px;
    line-height: 1.8;
}

/* RESPONSIVE */

@media(max-width:700px) {

    header h1 {
        font-size: 23px;
    }

    .nav-menu {
        justify-content: center;
        gap: 7px;
    }

    .nav-menu a {
        padding: 9px 12px;
        font-size: 11px;
    }

    .ringkasan {
        grid-template-columns: 1fr;
    }

    .kartu {
        padding: 20px;
    }

    .bagian {
        padding: 16px;
    }

    .laporan-harian {
        padding: 17px;
    }

    .bulan-item summary {
        padding: 12px;
    }

    .bulan-info strong {
        font-size: 14px;
    }

    .tombol-buka {
        font-size: 11px;
        padding: 8px;
    }
}

</style>
</head>

<body>

<header>
    <h1>Jimpitan RT 07 RW 03</h1>
    <p>Informasi Keuangan dan Kas Lingkungan</p>
</header>

<nav class="navbar">
    <div class="nav-menu">
        <a href="index.php">🏠 Beranda</a>
        <a href="struktur.php">👥 Struktur RT</a>
        <a href="jimpitan.php" class="aktif">💰 Jimpitan</a>
        <a href="galeri.php">📸 Galeri</a>
        <a href="cctv.php">📹 CCTV</a>
    </div>
</nav>

<main class="container">

    <h2 class="judul">Informasi Kas Jimpitan</h2>

    <p class="deskripsi">
        Informasi pemasukan, pengeluaran, dan saldo kas
        Jimpitan RT 07 RW 03.
    </p>

    <!-- RINGKASAN SALDO DAN PENGELUARAN BULANAN -->

    <section class="ringkasan">

        <div class="kartu">
            <h3>💰 Saldo Saat Ini</h3>
            <strong><?= rupiah($saldo) ?></strong>
        </div>

        <div class="kartu pengeluaran">

            <h3>📅 Pengeluaran Bulanan</h3>

            <div class="nama-bulan">
                <?= htmlspecialchars($namaBulanTerpilih) ?>
            </div>

            <strong><?= rupiah($totalBulanTerpilih) ?></strong>

            <form method="GET" action="jimpitan.php">

                <select
                    class="pilih-bulan"
                    name="bulan"
                    onchange="this.form.submit()"
                >

                    <?php foreach ($kelompokBulan as $bulan => $daftar): ?>

                        <?php
                        $tahunPilihan = substr($bulan, 0, 4);
                        $nomorBulanPilihan = substr($bulan, 5, 2);
                        $namaPilihan = $namaBulan[$nomorBulanPilihan] . " " . $tahunPilihan;
                        ?>

                        <option
                            value="<?= htmlspecialchars($bulan) ?>"
                            <?= $bulan === $bulanTerpilih ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($namaPilihan) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </form>

        </div>

    </section>

    <!-- LAPORAN KEUANGAN HARIAN -->

    <section class="laporan-harian">

        <h2>📅 Laporan Hari Ini</h2>

        <p class="tanggal-laporan">
            Tanggal:
            <strong><?= date('d-m-Y') ?></strong>
        </p>

        <div class="harian-item">
            <span>Pemasukan:</span>
            <strong><?= rupiah($masukHariIni) ?></strong>
        </div>

        <div class="harian-item pengeluaran">
            <span>Pengeluaran:</span>
            <strong><?= rupiah($keluarHariIni) ?></strong>
        </div>

        <div class="harian-item selisih">
            <span>Selisih Hari Ini:</span>
            <strong><?= rupiah($selisihHariIni) ?></strong>
        </div>

    </section>

    <!-- RIWAYAT TRANSAKSI -->

    <section class="bagian">

        <h2>Riwayat Transaksi Jimpitan</h2>

        <p class="keterangan-riwayat">
            Setiap bulan menampilkan 3 transaksi terbaru.
            Tekan tombol Lihat semua transaksi untuk melihat sisanya.
            Bulan juga bisa dibuka dan disembunyikan.
        </p>

        <?php if (count($kelompokBulan) > 0): ?>

            <?php foreach ($kelompokBulan as $bulan => $daftar): ?>

                <?php
                $tahunRiwayat = substr($bulan, 0, 4);
                $nomorBulanRiwayat = substr($bulan, 5, 2);
                $namaBulanTampil = $namaBulan[$nomorBulanRiwayat] . " " . $tahunRiwayat;
                $jumlah = count($daftar);
                $idBulan = 'bulan_' . str_replace('-', '_', $bulan);
                ?>

                <details class="bulan-item" <?= $bulan === $bulanTerpilih ? 'open' : '' ?>>

                    <summary>

                        <span class="bulan-icon">▦</span>

                        <span class="bulan-info">
                            <strong><?= htmlspecialchars($namaBulanTampil) ?></strong>
                            <small><?= $jumlah ?> transaksi tercatat</small>
                        </span>

                        <span class="tombol-buka">
                            ▼ Buka
                        </span>

                        <span class="tombol-buka tombol-tutup">
                            ▲ Sembunyikan
                        </span>

                    </summary>

                    <div class="isi-bulan">

                        <?php if ($jumlah > 0): ?>

                            <div class="tabel-bungkus">

                                <table>

                                    <thead>
                                        <tr>
                                            <th>No.</th>
                                            <th>Tanggal</th>
                                            <th>Jenis</th>
                                            <th>Nominal</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>

                                    <tbody>

                                        <?php foreach ($daftar as $i => $data): ?>

                                            <tr class="<?= $i >= 3 ? 'baris-tambahan ' . $idBulan : '' ?>">

                                                <td><?= $i + 1 ?></td>

                                                <td>
                                                    <?= htmlspecialchars(
                                                        date('d-m-Y', strtotime($data['tanggal']))
                                                    ) ?>
                                                </td>

                                                <td>

                                                    <?php if ($data['jenis'] === 'Pemasukan'): ?>

                                                        <span class="label-jenis label-masuk">
                                                            Pemasukan
                                                        </span>

                                                    <?php else: ?>

                                                        <span class="label-jenis label-keluar">
                                                            Pengeluaran
                                                        </span>

                                                    <?php endif; ?>

                                                </td>

                                                <td class="<?= $data['jenis'] === 'Pemasukan' ? 'teks-masuk' : 'teks-keluar' ?>">

                                                    <?= rupiah($data['nominal']) ?>

                                                </td>

                                                <td>
                                                    <?= htmlspecialchars(
                                                        $data['keterangan'] ?? '-',
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ) ?>
                                                </td>

                                            </tr>

                                        <?php endforeach; ?>

                                    </tbody>

                                </table>

                            </div>

                            <?php if ($jumlah > 3): ?>

                                <button
                                    type="button"
                                    class="tombol-semua"
                                    onclick="toggleTransaksi(this, '<?= $idBulan ?>')">

                                    ▼ Lihat semua <?= $jumlah ?> transaksi

                                </button>

                            <?php endif; ?>

                        <?php else: ?>

                            <p class="kosong">
                                Belum ada transaksi pada bulan ini.
                            </p>

                        <?php endif; ?>

                    </div>

                </details>

            <?php endforeach; ?>

        <?php else: ?>

            <p class="kosong">
                Belum ada riwayat transaksi.
            </p>

        <?php endif; ?>

    </section>

</main>

<footer>
    Website Lingkungan RT 07 RW 03
    <br>
    Guyub Rukun, Kompak, dan Peduli Lingkungan
</footer>

<script>

function toggleTransaksi(tombol, idBulan) {

    const baris = document.querySelectorAll('.' + idBulan);

    const sedangTampil = baris.length > 0 &&
        !baris[0].classList.contains('sembunyi');

    baris.forEach(function(item) {

        if (sedangTampil) {
            item.classList.add('sembunyi');
        } else {
            item.classList.remove('sembunyi');
        }

    });

    if (sedangTampil) {
        tombol.innerHTML = '▼ Lihat semua transaksi';
    } else {
        tombol.innerHTML = '▲ Sembunyikan transaksi tambahan';
    }

}

</script>

</body>
</html>
