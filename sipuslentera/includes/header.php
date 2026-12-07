<?php
// Pembuka HTML + navbar. Set $judul sebelum me-require file ini.
$judul = $judul ?? 'Lentera Pustaka';
$role  = roleSekarang();
$skrip = $_SERVER['SCRIPT_NAME'] ?? '';
function menu(string $href, string $teks, string $skrip): string {
    $aktif = substr($skrip, -strlen($href)) === $href ? ' class="aktif"' : '';
    return '<a' . $aktif . ' href="' . e(url($href)) . '">' . e($teks) . '</a>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> - Lentera Pustaka</title>
    <link rel="stylesheet" href="<?= e(url('css/style.css')) ?>?v=<?= (int)@filemtime(__DIR__ . '/../css/style.css') ?>">
</head>
<body>
<header class="topbar">
    <div class="wrap bar">
        <a class="logo" href="<?= e(url('index.php')) ?>">&#128214; Lentera Pustaka</a>
        <nav>
            <?= menu('index.php', 'Beranda', $skrip) ?>
            <?= menu('katalog.php', 'Katalog', $skrip) ?>
            <?php if ($role === 'user'): ?>
                <?= menu('pinjaman_saya.php', 'Riwayat Pinjam & QR', $skrip) ?>
                <?= menu('riwayat_bayar.php', 'Pembayaran', $skrip) ?>
            <?php elseif ($role === 'admin'): ?>
                <?= menu('admin/buku.php', 'Kelola Buku', $skrip) ?>
                <?= menu('admin/peminjaman.php', 'Peminjaman', $skrip) ?>
                <?= menu('admin/pembayaran.php', 'Pembayaran', $skrip) ?>
                <?= menu('admin/verifikasi.php', 'Verifikasi QR', $skrip) ?>
            <?php endif; ?>
        </nav>
        <div class="akun">
            <?php if (sudahLogin()): ?>
                <span><?= e($_SESSION['nama']) ?> <small>(<?= e($role) ?>)</small></span>
                <a class="tombol kecil abu" href="<?= e(url('logout.php')) ?>">Keluar</a>
            <?php else: ?>
                <a class="tombol kecil" href="<?= e(url('login.php')) ?>">Masuk</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main class="wrap">
<?php foreach (ambilFlash() as $f): ?>
    <div class="alert <?= e($f['tipe']) ?>"><?= e($f['pesan']) ?></div>
<?php endforeach; ?>
