<?php
// File proses: hapus buku (hanya admin).
require __DIR__ . '/../includes/auth.php';
wajibLogin(['admin']);
wajibPost();

$id = (int)($_POST['id'] ?? 0);
try {
    $st = $pdo->prepare('DELETE FROM buku WHERE id = ?');
    $st->execute([$id]);
    flash($st->rowCount() ? 'sukses' : 'error', $st->rowCount() ? 'Buku dihapus.' : 'Buku tidak ditemukan.');
} catch (PDOException $e) {
    // 23000 = pelanggaran foreign key: buku masih punya riwayat peminjaman
    if ($e->getCode() === '23000') {
        flash('error', 'Buku tidak bisa dihapus karena sudah punya riwayat peminjaman.');
    } else {
        flash('error', 'Gagal menghapus buku.');
    }
}
redirect('admin/buku.php');
