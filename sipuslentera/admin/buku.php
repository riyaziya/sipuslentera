<?php
require __DIR__ . '/../includes/auth.php';
wajibLogin(['admin']);
$judul = 'Kelola Buku';

$q = trim($_GET['q'] ?? '');
$st = $pdo->prepare(
    "SELECT b.*, k.nama AS kategori FROM buku b JOIN kategori k ON k.id = b.kategori_id
     WHERE b.judul LIKE ? OR b.penulis LIKE ? ORDER BY b.id DESC"
);
$st->execute(["%$q%", "%$q%"]);
$rows = $st->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<div class="baris-judul"><h1>Kelola Buku</h1><a class="tombol" href="buku_form.php">+ Tambah buku</a></div>
<form method="get" class="filter">
    <input type="text" name="q" placeholder="Cari judul atau penulis..." value="<?= e($q) ?>">
    <button class="tombol" type="submit">Cari</button>
</form>
<div class="tabel-bungkus">
<table>
    <thead><tr><th>#</th><th>Judul</th><th>Penulis</th><th>Kategori</th><th>Rak</th><th>Stok</th><th>Sewa</th><th>Kondisi</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="9" class="tengah redup">Tidak ada data.</td></tr><?php endif; ?>
    <?php foreach ($rows as $b): ?>
        <tr>
            <td><?= (int)$b['id'] ?></td>
            <td><b><?= e($b['judul']) ?></b><br><small class="redup"><?= e($b['penerbit']) ?> <?= e((string)$b['tahun']) ?></small></td>
            <td><?= e($b['penulis']) ?></td>
            <td><?= e($b['kategori']) ?></td>
            <td><?= e($b['lokasi_rak']) ?></td>
            <td><?= (int)$b['stok_tersedia'] ?> / <?= (int)$b['stok_total'] ?></td>
            <td><?= e(rupiah($b['harga_sewa'])) ?></td>
            <td><?= badgeKondisi($b['kondisi']) ?></td>
            <td class="aksi">
                <a class="tombol kecil abu" href="buku_form.php?id=<?= (int)$b['id'] ?>">Edit</a>
                <form method="post" action="buku_hapus.php" class="inline" onsubmit="return confirm('Hapus buku ini?')">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                    <button class="tombol kecil merah" type="submit">Hapus</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
