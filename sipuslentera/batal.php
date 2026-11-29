<?php
// File proses: user membatalkan reservasi yang belum dibayar; stok dikembalikan.
require __DIR__ . '/includes/auth.php';
wajibLogin(['user']);
wajibPost();

$id = (int)($_POST['id'] ?? 0);
try {
    $pdo->beginTransaction();
    $st = $pdo->prepare("SELECT buku_id FROM peminjaman WHERE id = ? AND anggota_id = ? AND status = 'menunggu_bayar' FOR UPDATE");
    $st->execute([$id, (int)$_SESSION['anggota_id']]);
    $p = $st->fetch();
    if (!$p) {
        throw new RuntimeException('Peminjaman tidak ditemukan atau sudah dibayar.');
    }
    $pdo->prepare("UPDATE peminjaman SET status = 'batal' WHERE id = ?")->execute([$id]);
    $pdo->prepare('UPDATE buku SET stok_tersedia = stok_tersedia + 1 WHERE id = ?')->execute([$p['buku_id']]);
    $pdo->commit();
    flash('sukses', 'Peminjaman dibatalkan.');
} catch (RuntimeException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('error', $ex instanceof PDOException ? 'Terjadi kesalahan database, coba lagi.' : $ex->getMessage());
}
redirect('pinjaman_saya.php');
