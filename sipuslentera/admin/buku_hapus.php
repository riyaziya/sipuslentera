<?php
// File proses: hapus buku (hanya admin).
// Buku tanpa riwayat dihapus sungguhan; buku yang punya riwayat diarsipkan (aktif = 0).
require __DIR__ . '/../includes/auth.php';
wajibLogin(['admin']);
wajibPost();

$id = (int)($_POST['id'] ?? 0);

try {
    $g = $pdo->prepare('SELECT gambar FROM buku WHERE id = ?');
    $g->execute([$id]);
    $buku = $g->fetch();
    if (!$buku) {
        flash('error', 'Buku tidak ditemukan.');
        redirect('admin/buku.php');
    }

    // [BARU] buku yang masih dipinjam / menunggu bayar tidak boleh dihapus atau diarsipkan
    $c = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE buku_id = ? AND status IN ('menunggu_bayar','dipinjam')");
    $c->execute([$id]);
    if ((int)$c->fetchColumn() > 0) {
        flash('error', 'Buku masih dipinjam atau menunggu pembayaran. Selesaikan dulu pengembaliannya.');
        redirect('admin/buku.php');
    }

    try {
        $pdo->prepare('DELETE FROM buku WHERE id = ?')->execute([$id]);
        hapusGambarBuku($buku['gambar']); // file dihapus hanya bila baris buku benar-benar terhapus
        flash('sukses', 'Buku dihapus.');
    } catch (PDOException $e) {
        // 23000 = pelanggaran foreign key: buku punya riwayat peminjaman
        if ($e->getCode() !== '23000') throw $e;
        // [BARU] diarsipkan: disembunyikan, riwayat dan gambar tetap ada
        $pdo->prepare('UPDATE buku SET aktif = 0 WHERE id = ?')->execute([$id]);
        flash('sukses', 'Buku dihapus dari katalog. Riwayat peminjamannya tetap tersimpan.');
    }
} catch (PDOException $e) {
    flash('error', 'Gagal menghapus buku. Pastikan kolom aktif sudah ada di tabel buku.');
}
redirect('admin/buku.php');