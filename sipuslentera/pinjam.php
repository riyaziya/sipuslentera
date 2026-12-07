<?php
// File proses: user memilih buku -> reservasi (stok ditahan) -> diarahkan ke pembayaran.
require __DIR__ . '/includes/auth.php';
wajibLogin(['user']);
wajibPost();
bersihkanKedaluwarsa($pdo);

$anggotaId = (int)$_SESSION['anggota_id'];
$bukuId    = (int)($_POST['buku_id'] ?? 0);

try {
    $pdo->beginTransaction();

    // Kunci baris anggota supaya dua klik bersamaan tidak melewati batas kuota
    $pdo->prepare('SELECT id FROM anggota WHERE id = ? FOR UPDATE')->execute([$anggotaId]);

    $r = ringkasanUser($pdo, $anggotaId);
    if ($r['tagihan'] > 0) {
        throw new RuntimeException('Selesaikan pembayaran denda sebelum meminjam lagi.');
    }
    if ($r['aktif'] >= MAKS_PINJAM) {
        throw new RuntimeException('Kuota pinjam penuh (' . MAKS_PINJAM . ' buku).');
    }

    $st = $pdo->prepare('SELECT judul, stok_tersedia, kondisi, harga_sewa, aktif FROM buku WHERE id = ? FOR UPDATE'); // [BARU] ambil kolom aktif
    $st->execute([$bukuId]);
    $b = $st->fetch();
    if (!$b) {
        throw new RuntimeException('Buku tidak ditemukan.');
    }
    // [BARU] Tolak buku yang sudah diarsipkan
    if ((int)$b['aktif'] !== 1) {
        throw new RuntimeException('Buku ini sudah tidak tersedia di katalog.');
    }
    if ((int)$b['stok_tersedia'] < 1) {
        throw new RuntimeException('Stok buku habis.');
    }
    if ($b['kondisi'] === 'rusak berat') {
        throw new RuntimeException('Buku dalam kondisi rusak berat dan tidak bisa dipinjam.');
    }

    $dup = $pdo->prepare("SELECT 1 FROM peminjaman WHERE anggota_id = ? AND buku_id = ? AND status IN ('menunggu_bayar','dipinjam')");
    $dup->execute([$anggotaId, $bukuId]);
    if ($dup->fetch()) {
        throw new RuntimeException('Anda sudah meminjam atau menunggu pembayaran untuk buku ini.');
    }

    // Biaya diambil dari database, bukan dari form
    $pdo->prepare("INSERT INTO peminjaman (anggota_id, buku_id, biaya_sewa, status, batas_bayar)
                   VALUES (?, ?, ?, 'menunggu_bayar', DATE_ADD(NOW(), INTERVAL ? MINUTE))")
        ->execute([$anggotaId, $bukuId, $b['harga_sewa'], BATAS_BAYAR_MENIT]);
    $pid = (int)$pdo->lastInsertId();
    $pdo->prepare('UPDATE buku SET stok_tersedia = stok_tersedia - 1 WHERE id = ?')->execute([$bukuId]);

    $pdo->commit();
    redirect('bayar.php?pinjam=' . $pid);
} catch (RuntimeException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('error', $ex instanceof PDOException ? 'Terjadi kesalahan database, coba lagi.' : $ex->getMessage());
    redirect('katalog.php');
}