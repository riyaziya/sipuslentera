<?php
require __DIR__ . '/includes/auth.php';
wajibLogin(['user']);
$judul = 'Riwayat Pembayaran';

$st = $pdo->prepare(
    "SELECT pb.*, b.judul FROM pembayaran pb
     JOIN peminjaman pm ON pm.id = pb.peminjaman_id
     JOIN buku b ON b.id = pm.buku_id
     WHERE pb.anggota_id = ? ORDER BY pb.id DESC"
);
$st->execute([(int)$_SESSION['anggota_id']]);
$rows = $st->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<h1>Riwayat Pembayaran</h1>
<div class="tabel-bungkus">
<table>
    <thead><tr><th>Kode</th><th>Keterangan</th><th>Metode</th><th>Jumlah</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="6" class="tengah redup">Belum ada pembayaran.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td><?= e($r['kode_bayar']) ?><br><small class="redup"><?= e(tglIndo(substr($r['dibuat_pada'], 0, 10))) ?></small></td>
            <td><?= $r['jenis'] === 'sewa' ? 'Sewa: ' : 'Denda: ' ?><?= e($r['judul']) ?></td>
            <td><?= e($r['metode'] ?? '-') ?></td>
            <td><?= e(rupiah($r['jumlah'])) ?></td>
            <td><?= badgeStatus($r['status']) ?></td>
            <td>
                <?php if ($r['status'] === 'belum_bayar'): ?>
                    <a class="tombol kecil" href="bayar.php?denda=<?= (int)$r['id'] ?>">Bayar</a>
                <?php else: ?>
                    <a class="tombol kecil abu" href="struk.php?id=<?= (int)$r['id'] ?>" target="_blank">Struk</a>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
