
<?php
$halamanAktif = $halamanAktif ?? "";
?>

<style>
.navbar-utama {
    position: sticky;
    top: 0;
    z-index: 9999;
    width: 100%;
    background: #103B75;
    box-shadow: 0 4px 15px rgba(0,0,0,.18);
}

.navbar-utama .nav-menu {
    max-width: 1200px;
    margin: auto;
    padding: 12px 15px;
    display: flex;
    justify-content: center;
    align-items: center;
    flex-wrap: wrap;
    gap: 9px;
}

.navbar-utama a {
    display: inline-block;
    padding: 12px 18px;
    border-radius: 9px;
    color: white;
    background: #1768BD;
    text-decoration: none;
    font-size: 14px;
    font-weight: bold;
    transition: .2s;
}

.navbar-utama a:hover,
.navbar-utama a.active {
    background: white;
    color: #103B75;
}

@media(max-width: 600px) {
    .navbar-utama .nav-menu {
        gap: 6px;
        padding: 10px 7px;
    }

    .navbar-utama a {
        padding: 10px 11px;
        font-size: 12px;
    }
}
</style>

<nav class="navbar-utama">
    <div class="nav-menu">
        <a href="index.php" class="<?= $halamanAktif === 'beranda' ? 'active' : '' ?>">🏠 Beranda</a>
        <a href="struktur.php" class="<?= $halamanAktif === 'struktur' ? 'active' : '' ?>">👥 Struktur RT</a>
        <a href="jimpitan.php" class="<?= $halamanAktif === 'jimpitan' ? 'active' : '' ?>">💰 Jimpitan</a>
        <a href="galeri.php" class="<?= $halamanAktif === 'galeri' ? 'active' : '' ?>">📸 Galeri</a>
        <a href="cctv.php" class="<?= $halamanAktif === 'cctv' ? 'active' : '' ?>">📹 CCTV</a>
        <a href="lainnya.php" class="<?= $halamanAktif === 'lainnya' ? 'active' : '' ?>">📂 Lainnya</a>
    </div>
</nav>
