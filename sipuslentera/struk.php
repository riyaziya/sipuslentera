<?php
// Struk cetak. User hanya bisa melihat struk miliknya; admin boleh semuanya.
require __DIR__ . '/includes/auth.php';
wajibLogin(['user', 'admin']);

$sql = "SELECT pb.*, a.nama, a.kode_anggota, b.judul
        FROM pembayaran pb
        JOIN anggota a ON a.id = pb.anggota_id
        JOIN peminjaman pm ON pm.id = pb.peminjaman_id
        JOIN buku b ON b.id = pm.buku_id
        WHERE pb.id = ? AND pb.status = 'berhasil'";
$par = [(int)($_GET['id'] ?? 0)];
if (roleSekarang() === 'user') {
    $sql .= ' AND pb.anggota_id = ?';
    $par[] = (int)$_SESSION['anggota_id'];
}
$st = $pdo->prepare($sql);
$st->execute($par);
$r = $st->fetch();
if (!$r) {
    http_response_code(404);
    die('Struk tidak ditemukan.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk <?= e($r['kode_bayar']) ?></title>
    <link rel="stylesheet" href="<?= e(url('css/style.css')) ?>">
</head>
<body class="struk-body">
<div class="struk">
    <h2>Lentera Pustaka</h2>
    <p class="tengah redup">Jl. Diponegoro, Salatiga</p>
    <hr>
    <table>
        <tr><td>Kode</td><td><?= e($r['kode_bayar']) ?></td></tr>
        <tr><td>Tanggal</td><td><?= e(tglIndo(substr((string)($r['dibayar_pada'] ?? $r['dibuat_pada']), 0, 10))) ?></td></tr>
        <tr><td>Anggota</td><td><?= e($r['nama']) ?> (<?= e($r['kode_anggota']) ?>)</td></tr>
        <tr><td>Keterangan</td><td><?= $r['jenis'] === 'sewa' ? 'Sewa buku: ' : 'Denda: ' ?><?= e($r['judul']) ?></td></tr>
        <tr><td>Metode</td><td><?= e($r['metode'] ?? '-') ?></td></tr>
        <tr><td><b>Total</b></td><td><b><?= e(rupiah($r['jumlah'])) ?></b></td></tr>
    </table>
    <hr>
    <p class="tengah">LUNAS &mdash; terima kasih</p>
    <p class="tengah no-print"><button class="tombol" onclick="window.print()">Cetak</button></p>
</div>
</body>
</html>
