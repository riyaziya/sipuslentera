<?php
// File proses: admin menerima pengembalian, menghitung denda, mengembalikan stok.
require __DIR__ . '/../includes/auth.php';
wajibLogin(['admin']);
wajibPost();

$id      = (int)($_POST['id'] ?? 0);
$kondisi = $_POST['kondisi'] ?? '';

try {
    $pdo->beginTransaction();

    $st = $pdo->prepare("SELECT * FROM peminjaman WHERE id = ? AND status = 'dipinjam' FOR UPDATE");
    $st->execute([$id]);
    $p = $st->fetch();
    if (!$p) {
        throw new RuntimeException('Peminjaman tidak ditemukan atau sudah dikembalikan.');
    }

    $kembali = hariIni();
    $denda   = hitungDenda($p['jatuh_tempo'], $kembali);

    $pdo->prepare("UPDATE peminjaman SET tgl_kembali = ?, denda = ?, status = 'selesai', petugas_id = ? WHERE id = ?")
        ->execute([$kembali, $denda, (int)$_SESSION['user_id'], $id]);
    $pdo->prepare('UPDATE buku SET stok_tersedia = stok_tersedia + 1 WHERE id = ?')->execute([$p['buku_id']]);

    if (in_array($kondisi, ['baik', 'rusak ringan', 'rusak berat'], true)) {
        $pdo->prepare('UPDATE buku SET kondisi = ? WHERE id = ?')->execute([$kondisi, $p['buku_id']]);
    }

    // Denda -> tagihan baru (metode kosong sampai pengguna membayar)
    if ($denda > 0) {
        $pdo->prepare("INSERT INTO pembayaran (kode_bayar, anggota_id, jenis, peminjaman_id, jumlah, status)
                       VALUES (?, ?, 'denda', ?, ?, 'belum_bayar')")
            ->execute([kodeBayar(), $p['anggota_id'], $id, $denda]);
    }

    $pdo->commit();
    flash('sukses', $denda > 0
        ? 'Buku dikembalikan. Terlambat, denda ' . rupiah($denda) . ' ditagihkan ke anggota.'
        : 'Buku dikembalikan tepat waktu.');
} catch (RuntimeException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('error', $ex instanceof PDOException ? 'Terjadi kesalahan database, coba lagi.' : $ex->getMessage());
}
redirect('admin/peminjaman.php');
