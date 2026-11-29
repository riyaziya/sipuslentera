<?php
require __DIR__ . '/includes/auth.php';
$judul = 'Beranda';
$role  = roleSekarang();
bersihkanKedaluwarsa($pdo);

if ($role === 'admin') {
    $stat = [
        'Judul buku'      => (int)$pdo->query('SELECT COUNT(*) FROM buku')->fetchColumn(),
        'Anggota'         => (int)$pdo->query('SELECT COUNT(*) FROM anggota')->fetchColumn(),
        'Sedang dipinjam' => (int)$pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status='dipinjam'")->fetchColumn(),
        'Menunggu bayar'  => (int)$pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status='menunggu_bayar'")->fetchColumn(),
    ];
    $q = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE status='dipinjam' AND jatuh_tempo < ?");
    $q->execute([hariIni()]);
    $terlambat = (int)$q->fetchColumn();

    $q = $pdo->prepare("SELECT COALESCE(SUM(jumlah),0) FROM pembayaran WHERE status='berhasil' AND dibayar_pada >= ?");
    $q->execute([date('Y-m-01')]);
    $pemasukan = (float)$q->fetchColumn();

    $populer = $pdo->query(
        "SELECT b.judul, COUNT(p.id) AS total FROM peminjaman p
         JOIN buku b ON b.id = p.buku_id WHERE p.status IN ('dipinjam','selesai')
         GROUP BY b.id, b.judul ORDER BY total DESC LIMIT 5"
    )->fetchAll();
} elseif ($role === 'user') {
    $r = ringkasanUser($pdo, (int)$_SESSION['anggota_id']);
}

require __DIR__ . '/includes/header.php';
?>
<?php if ($role === 'admin'): ?>
    <h1>Dashboard Admin</h1>
    <div class="grid stat">
        <?php foreach ($stat as $label => $nilai): ?>
            <div class="kartu"><div class="angka"><?= $nilai ?></div><div><?= e($label) ?></div></div>
        <?php endforeach; ?>
        <div class="kartu"><div class="angka <?= $terlambat ? 'merah-teks' : '' ?>"><?= $terlambat ?></div><div>Peminjaman terlambat</div></div>
        <div class="kartu"><div class="angka"><?= e(rupiah($pemasukan)) ?></div><div>Pemasukan bulan ini</div></div>
    </div>
    <div class="kartu">
        <h2>Buku terpopuler</h2>
        <?php if (!$populer): ?><p class="redup">Belum ada data peminjaman.</p><?php else: ?>
        <table><thead><tr><th>Judul</th><th>Dipinjam (kali)</th></tr></thead><tbody>
        <?php foreach ($populer as $p): ?><tr><td><?= e($p['judul']) ?></td><td><?= (int)$p['total'] ?></td></tr><?php endforeach; ?>
        </tbody></table><?php endif; ?>
    </div>
<?php elseif ($role === 'user'): ?>
    <h1>Halo, <?= e($_SESSION['nama']) ?></h1>
    <div class="grid stat">
        <div class="kartu"><div class="redup">Pinjaman aktif</div><div class="angka"><?= $r['aktif'] ?> / <?= $r['maks'] ?></div><a href="pinjaman_saya.php">Lihat riwayat &amp; QR &raquo;</a></div>
        <div class="kartu"><div class="redup">Denda belum dibayar</div><div class="angka <?= $r['tagihan'] ? 'merah-teks' : '' ?>"><?= $r['tagihan'] ?></div>
            <?php if ($r['tagihan']): ?><a href="riwayat_bayar.php">Bayar sekarang &raquo;</a><?php endif; ?></div>
    </div>
    <p><a class="tombol" href="katalog.php">Cari &amp; pinjam buku</a></p>
<?php else: ?>
    <div class="hero kartu">
        <h1>Selamat datang di Lentera Pustaka</h1>
        <p>Daftar gratis, pilih buku, bayar biaya sewa, lalu tunjukkan QR ke petugas untuk mengambil buku.</p>
        <p><a class="tombol" href="katalog.php">Lihat katalog</a> <a class="tombol abu" href="register.php">Daftar</a> <a class="tombol abu" href="login.php">Masuk</a></p>
    </div>
    <div class="kartu">
        <h2>Cara meminjam</h2>
        <ol>
            <li>Daftar akun lalu masuk.</li>
            <li>Pilih buku di katalog, klik <b>Pinjam &amp; Bayar</b>.</li>
            <li>Bayar biaya sewa (batas <?= BATAS_BAYAR_MENIT ?> menit); stok buku ditahan untuk Anda.</li>
            <li>Setelah bayar, buka <b>Riwayat Pinjam &amp; QR</b>, tunjukkan QR ke petugas.</li>
            <li>Kembalikan dalam <?= LAMA_PINJAM_HARI ?> hari; terlambat dikenai denda <?= e(rupiah(TARIF_DENDA_HARI)) ?>/hari.</li>
        </ol>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
