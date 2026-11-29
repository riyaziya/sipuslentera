<?php
require __DIR__ . '/../includes/auth.php';
wajibLogin(['admin']);
$judul = 'Peminjaman';
bersihkanKedaluwarsa($pdo);

$status = $_GET['status'] ?? 'semua';
$q      = trim($_GET['q'] ?? '');

$sql = "SELECT p.*, b.judul, b.kondisi, a.nama, a.kode_anggota FROM peminjaman p
        JOIN buku b ON b.id = p.buku_id JOIN anggota a ON a.id = p.anggota_id
        WHERE (a.nama LIKE ? OR a.kode_anggota LIKE ? OR b.judul LIKE ?)";
$par = ["%$q%", "%$q%", "%$q%"];
if ($status === 'menunggu_bayar') {
    $sql .= " AND p.status = 'menunggu_bayar'";
} elseif ($status === 'dipinjam') {
    $sql .= " AND p.status = 'dipinjam'";
} elseif ($status === 'terlambat') {
    $sql .= " AND p.status = 'dipinjam' AND p.jatuh_tempo < ?";
    $par[] = hariIni();
} elseif ($status === 'selesai') {
    $sql .= " AND p.status = 'selesai'";
}
$sql .= " ORDER BY FIELD(p.status, 'dipinjam', 'menunggu_bayar', 'selesai', 'batal'), p.jatuh_tempo ASC, p.id DESC";
$st = $pdo->prepare($sql);
$st->execute($par);
$rows = $st->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<h1>Peminjaman</h1>
<form method="get" class="filter">
    <input type="text" name="q" placeholder="Cari anggota / kode / judul..." value="<?= e($q) ?>">
    <select name="status">
        <?php foreach (['semua' => 'Semua', 'menunggu_bayar' => 'Menunggu bayar', 'dipinjam' => 'Sedang dipinjam', 'terlambat' => 'Terlambat', 'selesai' => 'Selesai'] as $k => $v): ?>
            <option value="<?= e($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($v) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="tombol" type="submit">Filter</button>
</form>
<div class="tabel-bungkus">
<table>
    <thead><tr><th>Anggota</th><th>Buku</th><th>Pinjam</th><th>Jatuh tempo</th><th>Status</th><th>Denda</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="7" class="tengah redup">Tidak ada data.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r):
        $aktif = $r['status'] === 'dipinjam';
        $telat = $aktif && $r['jatuh_tempo'] < hariIni();
        $denda = $aktif ? hitungDenda($r['jatuh_tempo']) : (int)$r['denda'];
    ?>
        <tr>
            <td><b><?= e($r['nama']) ?></b><br><small class="redup"><?= e($r['kode_anggota']) ?></small></td>
            <td><?= e($r['judul']) ?></td>
            <td><?= e(tglIndo($r['tgl_pinjam'])) ?></td>
            <td><?= e(tglIndo($r['jatuh_tempo'])) ?><?= $r['tgl_kembali'] ? '<br><small class="redup">kembali ' . e(tglIndo($r['tgl_kembali'])) . '</small>' : '' ?></td>
            <td><?= badgeStatus($telat ? 'terlambat' : $r['status']) ?></td>
            <td><?= $denda > 0 ? e(rupiah($denda)) : '-' ?></td>
            <td>
                <?php if ($aktif): ?>
                <form method="post" action="kembali.php" class="inline" onsubmit="return confirm('Terima pengembalian buku ini?')">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                    <select name="kondisi" title="Kondisi buku saat dikembalikan">
                        <option value="">kondisi: tetap</option>
                        <?php foreach (['baik', 'rusak ringan', 'rusak berat'] as $kd): ?><option><?= e($kd) ?></option><?php endforeach; ?>
                    </select>
                    <button class="tombol kecil" type="submit">Terima kembali</button>
                </form>
                <?php else: ?>-<?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
