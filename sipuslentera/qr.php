<?php
// QR verifikasi untuk satu peminjaman yang sudah dibayar. Isi QR hanya token acak;
// status asli dicek admin ke database saat QR dipindai.
require __DIR__ . '/includes/auth.php';
wajibLogin(['user']);
$judul = 'QR Peminjaman';

$st = $pdo->prepare(
    "SELECT p.*, b.judul, b.lokasi_rak, a.nama, a.kode_anggota FROM peminjaman p
     JOIN buku b ON b.id = p.buku_id JOIN anggota a ON a.id = p.anggota_id
     WHERE p.id = ? AND p.anggota_id = ? AND p.token IS NOT NULL"
);
$st->execute([(int)($_GET['id'] ?? 0), (int)$_SESSION['anggota_id']]);
$p = $st->fetch();
if (!$p) {
    flash('error', 'QR tidak tersedia. QR terbit setelah pembayaran berhasil.');
    redirect('pinjaman_saya.php');
}

$byr = $pdo->prepare("SELECT id FROM pembayaran WHERE peminjaman_id = ? AND jenis = 'sewa' AND status = 'berhasil' LIMIT 1");
$byr->execute([$p['id']]);
$idBayar = $byr->fetchColumn();

require __DIR__ . '/includes/header.php';
?>
<h1>QR Peminjaman</h1>
<div class="grid dua">
    <div class="kartu tengah">
        <h2>Tunjukkan ke petugas</h2>
        <div id="qr" class="qr-kotak"></div>
        <p class="redup">Kode: <?= e(strtoupper(substr($p['token'], 0, 8))) ?></p>
        <?= badgeStatus($p['status']) ?>
        <?php if ($p['status'] !== 'dipinjam'): ?><p class="redup">Buku sudah dikembalikan, QR tidak berlaku lagi.</p><?php endif; ?>
        <script src="<?= e(url('js/qrcode.js')) ?>"></script>
        <script>
            var qr = qrcode(0, 'M');
            qr.addData(<?= json_encode($p['token']) ?>);
            qr.make();
            document.getElementById('qr').innerHTML = qr.createSvgTag({cellSize: 6, margin: 4, scalable: true});
        </script>
    </div>
    <div class="kartu">
        <h2>Detail</h2>
        <table>
            <tr><td>Buku</td><td><b><?= e($p['judul']) ?></b></td></tr>
            <tr><td>Rak</td><td><?= e($p['lokasi_rak']) ?></td></tr>
            <tr><td>Peminjam</td><td><?= e($p['nama']) ?> (<?= e($p['kode_anggota']) ?>)</td></tr>
            <tr><td>Tgl pinjam</td><td><?= e(tglIndo($p['tgl_pinjam'])) ?></td></tr>
            <tr><td>Jatuh tempo</td><td><?= e(tglIndo($p['jatuh_tempo'])) ?></td></tr>
            <tr><td>Biaya sewa</td><td><?= e(rupiah($p['biaya_sewa'])) ?> <?= badgeStatus('berhasil') ?></td></tr>
        </table>
        <p>
            <?php if ($idBayar): ?><a class="tombol abu" target="_blank" href="struk.php?id=<?= (int)$idBayar ?>">Struk</a><?php endif; ?>
            <a class="tombol abu" href="pinjaman_saya.php">Kembali ke riwayat</a>
        </p>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
