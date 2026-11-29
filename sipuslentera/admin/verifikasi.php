<?php
// Admin memverifikasi QR peminjaman: scan kamera atau ketik token. Status selalu dicek ke database.
require __DIR__ . '/../includes/auth.php';
wajibLogin(['admin']);
$judul = 'Verifikasi QR';

$token = trim($_POST['token'] ?? $_GET['token'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCek();
}

$p = null;
$pesan = '';
if ($token !== '') {
    if (!preg_match('/^[a-f0-9]{32}$/i', $token)) {
        $pesan = 'Format QR tidak dikenali.';
    } else {
        $st = $pdo->prepare(
            "SELECT p.*, b.judul, b.lokasi_rak, a.nama, a.kode_anggota,
                    (SELECT status FROM pembayaran WHERE peminjaman_id = p.id AND jenis = 'sewa' ORDER BY id DESC LIMIT 1) AS status_bayar
             FROM peminjaman p JOIN buku b ON b.id = p.buku_id JOIN anggota a ON a.id = p.anggota_id
             WHERE p.token = ?"
        );
        $st->execute([strtolower($token)]);
        $p = $st->fetch();
        if (!$p) $pesan = 'QR tidak ditemukan.';
    }
}
$valid = $p && $p['status'] === 'dipinjam' && $p['status_bayar'] === 'berhasil';

require __DIR__ . '/../includes/header.php';
?>
<h1>Verifikasi QR Peminjaman</h1>
<div class="grid dua">
    <div class="kartu">
        <h2>Scan dengan kamera</h2>
        <div id="pembaca" style="width:100%"></div>
        <p class="redup" id="ket">Arahkan QR anggota ke kamera (butuh izin kamera; berjalan di localhost/HTTPS).</p>

        <h2>Atau ketik token</h2>
        <form method="post" id="form-token">
            <?= csrfField() ?>
            <input type="text" name="token" id="token" placeholder="32 karakter token" value="<?= e($token) ?>">
            <button class="tombol blok" type="submit">Verifikasi</button>
        </form>
    </div>
    <div class="kartu">
        <h2>Hasil</h2>
        <?php if ($pesan): ?>
            <p class="alert error"><?= e($pesan) ?></p>
        <?php elseif ($p): ?>
            <p class="alert <?= $valid ? 'sukses' : 'error' ?>">
                <?= $valid ? 'VALID: sudah dibayar, boleh diserahkan' : 'TIDAK VALID: ' . e(str_replace('_', ' ', $p['status'])) ?>
            </p>
            <table>
                <tr><td>Peminjam</td><td><b><?= e($p['nama']) ?></b> (<?= e($p['kode_anggota']) ?>)</td></tr>
                <tr><td>Buku</td><td><b><?= e($p['judul']) ?></b> (rak <?= e($p['lokasi_rak']) ?>)</td></tr>
                <tr><td>Pembayaran</td><td><?= $p['status_bayar'] ? badgeStatus($p['status_bayar']) : '-' ?> <?= e(rupiah($p['biaya_sewa'])) ?></td></tr>
                <tr><td>Status</td><td><?= badgeStatus($p['status']) ?></td></tr>
                <tr><td>Tgl pinjam</td><td><?= e(tglIndo($p['tgl_pinjam'])) ?></td></tr>
                <tr><td>Jatuh tempo</td><td><?= e(tglIndo($p['jatuh_tempo'])) ?></td></tr>
            </table>
        <?php else: ?>
            <p class="redup">Belum ada QR yang diverifikasi.</p>
        <?php endif; ?>
    </div>
</div>
<script src="<?= e(url('js/html5-qrcode.min.js')) ?>"></script>
<script>
    (function () {
        if (typeof Html5Qrcode === 'undefined') return;
        var sudah = false;
        var scanner = new Html5Qrcode('pembaca');
        scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: 220 }, function (teks) {
            if (sudah) return;
            sudah = true;
            document.getElementById('token').value = teks.trim();
            scanner.stop().finally(function () { document.getElementById('form-token').submit(); });
        }).catch(function () {
            document.getElementById('ket').textContent = 'Kamera tidak tersedia. Gunakan input token di bawah.';
        });
    })();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
