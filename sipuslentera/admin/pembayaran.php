<?php
// Laporan pembayaran (sewa dan denda). Pembayaran bersifat simulasi dan langsung berhasil.
require __DIR__ . '/../includes/auth.php';
wajibLogin(['admin']);
$judul = 'Pembayaran';

$status = $_GET['status'] ?? 'semua';
$jenis  = $_GET['jenis'] ?? 'semua';
$sql = "SELECT pb.*, a.nama, a.kode_anggota, b.judul
        FROM pembayaran pb
        JOIN anggota a ON a.id = pb.anggota_id
        JOIN peminjaman pm ON pm.id = pb.peminjaman_id
        JOIN buku b ON b.id = pm.buku_id WHERE 1=1";
$par = [];
if (in_array($status, ['belum_bayar', 'berhasil'], true)) { $sql .= ' AND pb.status = ?'; $par[] = $status; }
if (in_array($jenis, ['sewa', 'denda'], true))            { $sql .= ' AND pb.jenis = ?';  $par[] = $jenis; }
$sql .= ' ORDER BY pb.id DESC';
$st = $pdo->prepare($sql);
$st->execute($par);
$rows = $st->fetchAll();
$total = 0;
foreach ($rows as $r) { if ($r['status'] === 'berhasil') $total += (float)$r['jumlah']; }

require __DIR__ . '/../includes/header.php';
?>
<h1>Pembayaran</h1>
<form method="get" class="filter">
    <select name="jenis">
        <?php foreach (['semua' => 'Semua jenis', 'sewa' => 'Sewa', 'denda' => 'Denda'] as $k => $v): ?>
            <option value="<?= e($k) ?>" <?= $jenis === $k ? 'selected' : '' ?>><?= e($v) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="status">
        <?php foreach (['semua' => 'Semua status', 'berhasil' => 'Berhasil', 'belum_bayar' => 'Belum dibayar'] as $k => $v): ?>
            <option value="<?= e($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($v) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="tombol" type="submit">Filter</button>
</form>
<p>Total pembayaran berhasil (sesuai filter): <b><?= e(rupiah($total)) ?></b></p>
<div class="tabel-bungkus">
<table>
    <thead><tr><th>Kode</th><th>Anggota</th><th>Keterangan</th><th>Metode</th><th>Jumlah</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="7" class="tengah redup">Tidak ada data.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td><?= e($r['kode_bayar']) ?><br><small class="redup"><?= e(tglIndo(substr($r['dibuat_pada'], 0, 10))) ?></small></td>
            <td><?= e($r['nama']) ?><br><small class="redup"><?= e($r['kode_anggota']) ?></small></td>
            <td><?= $r['jenis'] === 'sewa' ? 'Sewa: ' : 'Denda: ' ?><?= e($r['judul']) ?></td>
            <td><?= e($r['metode'] ?? '-') ?></td>
            <td><?= e(rupiah($r['jumlah'])) ?></td>
            <td><?= badgeStatus($r['status']) ?></td>
            <td><?php if ($r['status'] === 'berhasil'): ?><a class="tombol kecil abu" href="../struk.php?id=<?= (int)$r['id'] ?>" target="_blank">Struk</a><?php else: ?>-<?php endif; ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
