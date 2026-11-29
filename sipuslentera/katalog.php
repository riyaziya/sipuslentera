<?php
// Katalog terbuka untuk tamu. Tombol/aksi menyesuaikan status pengunjung.
require __DIR__ . '/includes/auth.php';
$judul = 'Katalog Buku';
$role  = roleSekarang();
bersihkanKedaluwarsa($pdo);

$q   = trim($_GET['q'] ?? '');
$kat = (int)($_GET['kategori'] ?? 0);

$sql = "SELECT b.*, k.nama AS kategori FROM buku b
        JOIN kategori k ON k.id = b.kategori_id
        WHERE (b.judul LIKE :q1 OR b.penulis LIKE :q2)";
$par = [':q1' => "%$q%", ':q2' => "%$q%"];
if ($kat > 0) {
    $sql .= ' AND b.kategori_id = :kat';
    $par[':kat'] = $kat;
}
$sql .= ' ORDER BY b.judul';
$st = $pdo->prepare($sql);
$st->execute($par);
$buku = $st->fetchAll();
$daftarKat = $pdo->query('SELECT * FROM kategori ORDER BY nama')->fetchAll();

$r = null;
$aktifBuku = [];
if ($role === 'user') {
    $r = ringkasanUser($pdo, (int)$_SESSION['anggota_id']);
    $s = $pdo->prepare("SELECT buku_id FROM peminjaman WHERE anggota_id = ? AND status IN ('menunggu_bayar','dipinjam')");
    $s->execute([(int)$_SESSION['anggota_id']]);
    $aktifBuku = array_map('intval', array_column($s->fetchAll(), 'buku_id'));
}

require __DIR__ . '/includes/header.php';
?>
<h1>Katalog Buku</h1>

<?php if ($r): ?>
    <div class="alert <?= $r['tagihan'] ? 'error' : 'info' ?>">
    <?php if ($r['tagihan']): ?>
        Anda punya denda yang belum dibayar. <a href="riwayat_bayar.php">Bayar dulu</a> sebelum meminjam lagi.
    <?php else: ?>
        Pinjaman aktif Anda: <?= $r['aktif'] ?> dari <?= $r['maks'] ?> buku. Setiap peminjaman dikenai biaya sewa (<?= LAMA_PINJAM_HARI ?> hari).
    <?php endif; ?>
    </div>
<?php elseif (!sudahLogin()): ?>
    <div class="alert info">Daftar gratis untuk mulai meminjam. Biaya sewa dibayar per buku.</div>
<?php endif; ?>

<form method="get" class="filter">
    <input type="text" name="q" placeholder="Cari judul atau penulis..." value="<?= e($q) ?>">
    <select name="kategori">
        <option value="0">Semua kategori</option>
        <?php foreach ($daftarKat as $k): ?>
            <option value="<?= (int)$k['id'] ?>" <?= $kat === (int)$k['id'] ? 'selected' : '' ?>><?= e($k['nama']) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="tombol" type="submit">Cari</button>
</form>

<div class="tabel-bungkus">
<table>
    <thead><tr><th>Judul</th><th>Penulis</th><th>Kategori</th><th>Rak</th><th>Stok</th><th>Sewa</th><th>Kondisi</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php if (!$buku): ?><tr><td colspan="8" class="tengah redup">Buku tidak ditemukan.</td></tr><?php endif; ?>
    <?php foreach ($buku as $b): ?>
        <tr>
            <td><b><?= e($b['judul']) ?></b><br><small class="redup"><?= e($b['penerbit']) ?> <?= e((string)$b['tahun']) ?></small></td>
            <td><?= e($b['penulis']) ?></td>
            <td><?= e($b['kategori']) ?></td>
            <td><?= e($b['lokasi_rak']) ?></td>
            <td><?= (int)$b['stok_tersedia'] ?> / <?= (int)$b['stok_total'] ?></td>
            <td><?= e(rupiah($b['harga_sewa'])) ?></td>
            <td>
                <?= badgeKondisi($b['kondisi']) ?>
                <?php if ($role === 'user' || $role === 'admin'): ?>
                    <form method="post" action="kondisi_update.php" class="inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="buku_id" value="<?= (int)$b['id'] ?>">
                        <select name="kondisi" onchange="this.form.submit()" title="Ubah kondisi buku">
                            <?php foreach (['baik', 'rusak ringan', 'rusak berat'] as $kd): ?>
                                <option <?= $b['kondisi'] === $kd ? 'selected' : '' ?>><?= e($kd) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                <?php endif; ?>
            </td>
            <td>
            <?php if (!sudahLogin()): ?>
                <a class="tombol kecil" href="login.php">Login untuk pinjam</a>
            <?php elseif ($role === 'user'): ?>
                <?php if (in_array((int)$b['id'], $aktifBuku, true)): ?>
                    <a class="redup" href="pinjaman_saya.php">Sudah Anda pinjam</a>
                <?php elseif ($r['tagihan'] > 0): ?>
                    <span class="redup">Bayar denda dulu</span>
                <?php elseif ($r['aktif'] >= $r['maks']): ?>
                    <span class="redup">Kuota penuh</span>
                <?php elseif ((int)$b['stok_tersedia'] < 1): ?>
                    <span class="redup">Stok habis</span>
                <?php elseif ($b['kondisi'] === 'rusak berat'): ?>
                    <span class="redup">Tidak layak pinjam</span>
                <?php else: ?>
                    <form method="post" action="pinjam.php" class="inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="buku_id" value="<?= (int)$b['id'] ?>">
                        <button class="tombol kecil" type="submit">Pinjam &amp; Bayar</button>
                    </form>
                <?php endif; ?>
            <?php else: ?>
                <a class="tombol kecil abu" href="admin/buku_form.php?id=<?= (int)$b['id'] ?>">Edit</a>
            <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
