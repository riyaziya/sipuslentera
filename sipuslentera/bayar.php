<?php
// Pembayaran (simulasi, langsung berhasil):
//   ?pinjam=ID  -> bayar biaya sewa; setelah bayar peminjaman aktif dan QR terbit
//   ?denda=ID   -> bayar denda (ID = pembayaran jenis denda)
require __DIR__ . '/includes/auth.php';
wajibLogin(['user']);
$judul = 'Pembayaran';
$anggotaId = (int)$_SESSION['anggota_id'];
$metodeOk  = ['tunai' => 'Tunai', 'transfer' => 'Transfer bank', 'ewallet' => 'E-wallet'];
bersihkanKedaluwarsa($pdo);

$in = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$sewa = null;
$denda = null;

if (isset($in['pinjam'])) {
    $st = $pdo->prepare(
        "SELECT p.*, b.judul FROM peminjaman p JOIN buku b ON b.id = p.buku_id
         WHERE p.id = ? AND p.anggota_id = ? AND p.status = 'menunggu_bayar'"
    );
    $st->execute([(int)$in['pinjam'], $anggotaId]);
    $sewa = $st->fetch();
    if (!$sewa) {
        flash('error', 'Tagihan tidak ditemukan, sudah dibayar, atau sudah kedaluwarsa.');
        redirect('pinjaman_saya.php');
    }
} elseif (isset($in['denda'])) {
    $st = $pdo->prepare(
        "SELECT pb.*, b.judul FROM pembayaran pb
         JOIN peminjaman pm ON pm.id = pb.peminjaman_id JOIN buku b ON b.id = pm.buku_id
         WHERE pb.id = ? AND pb.anggota_id = ? AND pb.jenis = 'denda' AND pb.status = 'belum_bayar'"
    );
    $st->execute([(int)$in['denda'], $anggotaId]);
    $denda = $st->fetch();
    if (!$denda) {
        flash('error', 'Tagihan denda tidak ditemukan atau sudah dibayar.');
        redirect('riwayat_bayar.php');
    }
} else {
    redirect('pinjaman_saya.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCek();
    $metode = $_POST['metode'] ?? '';
    if (!isset($metodeOk[$metode])) {
        flash('error', 'Pilih metode pembayaran.');
        redirect($sewa ? 'bayar.php?pinjam=' . $sewa['id'] : 'bayar.php?denda=' . $denda['id']);
    }

    try {
        $pdo->beginTransaction();
        if ($sewa) {
            $st = $pdo->prepare("SELECT * FROM peminjaman WHERE id = ? AND anggota_id = ? AND status = 'menunggu_bayar' AND batas_bayar >= NOW() FOR UPDATE");
            $st->execute([$sewa['id'], $anggotaId]);
            $p = $st->fetch();
            if (!$p) {
                throw new RuntimeException('Batas waktu pembayaran sudah lewat atau tagihan sudah diproses.');
            }
            $pinjam = hariIni();
            $tempo  = date('Y-m-d', strtotime('+' . LAMA_PINJAM_HARI . ' days'));
            $token  = bin2hex(random_bytes(16));

            $pdo->prepare("INSERT INTO pembayaran (kode_bayar, anggota_id, peminjaman_id, jenis, metode, jumlah, status, dibayar_pada)
                           VALUES (?, ?, ?, 'sewa', ?, ?, 'berhasil', NOW())")
                ->execute([kodeBayar(), $anggotaId, $p['id'], $metode, $p['biaya_sewa']]);
            $pdo->prepare("UPDATE peminjaman SET status='dipinjam', tgl_pinjam=?, jatuh_tempo=?, token=?, batas_bayar=NULL WHERE id=?")
                ->execute([$pinjam, $tempo, $token, $p['id']]);
            $pdo->commit();
            flash('sukses', 'Pembayaran berhasil. Tunjukkan QR di bawah ini ke petugas untuk mengambil buku.');
            redirect('qr.php?id=' . $p['id']);
        }

        $upd = $pdo->prepare("UPDATE pembayaran SET metode=?, status='berhasil', dibayar_pada=NOW()
                              WHERE id=? AND anggota_id=? AND status='belum_bayar'");
        $upd->execute([$metode, $denda['id'], $anggotaId]);
        if ($upd->rowCount() !== 1) {
            throw new RuntimeException('Tagihan sudah dibayar.');
        }
        $pdo->commit();
        flash('sukses', 'Denda berhasil dibayar.');
        redirect('riwayat_bayar.php');
    } catch (RuntimeException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('error', $ex instanceof PDOException ? 'Terjadi kesalahan database, coba lagi.' : $ex->getMessage());
        redirect('pinjaman_saya.php');
    }
}

require __DIR__ . '/includes/header.php';
?>
<h1>Pembayaran</h1>
<div class="kartu form-kecil">
    <h2>Ringkasan tagihan</h2>
    <table>
    <?php if ($sewa): ?>
        <tr><td>Jenis</td><td>Biaya sewa buku (<?= LAMA_PINJAM_HARI ?> hari)</td></tr>
        <tr><td>Buku</td><td><b><?= e($sewa['judul']) ?></b></td></tr>
        <tr><td>Bayar sebelum</td><td><?= e(date('H:i', strtotime($sewa['batas_bayar']))) ?> (stok ditahan sampai saat itu)</td></tr>
        <tr><td>Total</td><td><b><?= e(rupiah($sewa['biaya_sewa'])) ?></b></td></tr>
    <?php else: ?>
        <tr><td>Jenis</td><td>Denda keterlambatan</td></tr>
        <tr><td>Kode</td><td><?= e($denda['kode_bayar']) ?></td></tr>
        <tr><td>Buku</td><td><?= e($denda['judul']) ?></td></tr>
        <tr><td>Total</td><td><b><?= e(rupiah($denda['jumlah'])) ?></b></td></tr>
    <?php endif; ?>
    </table>

    <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="<?= $sewa ? 'pinjam' : 'denda' ?>" value="<?= (int)($sewa['id'] ?? $denda['id']) ?>">
        <label>Metode pembayaran</label>
        <select name="metode" required>
            <option value="">-- pilih --</option>
            <?php foreach ($metodeOk as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?>
        </select>
        <p class="redup">Pembayaran bersifat simulasi (tanpa payment gateway). Setelah menekan Bayar, status langsung berhasil.</p>
        <button class="tombol blok" type="submit">Bayar sekarang</button>
        <a class="tombol abu blok" href="<?= $sewa ? 'pinjaman_saya.php' : 'riwayat_bayar.php' ?>">Nanti saja</a>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
