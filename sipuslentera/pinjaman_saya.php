<?php
// Riwayat peminjaman user. Peminjaman yang sudah dibayar punya QR untuk verifikasi.
require __DIR__ . '/includes/auth.php';
wajibLogin(['user']);
$judul = 'Riwayat Pinjam';
bersihkanKedaluwarsa($pdo);

$st = $pdo->prepare(
    "SELECT p.*, b.judul, b.penulis FROM peminjaman p
     JOIN buku b ON b.id = p.buku_id
     WHERE p.anggota_id = ?
     ORDER BY FIELD(p.status, 'menunggu_bayar', 'dipinjam', 'selesai', 'batal'), p.id DESC"
);
$st->execute([(int)$_SESSION['anggota_id']]);
$rows = $st->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<h1>Riwayat Pinjam &amp; QR</h1>
<p class="redup">Setelah membayar, QR muncul di sini. Tunjukkan QR ke petugas untuk mengambil buku. Pengembalian diproses petugas; denda <?= e(rupiah(TARIF_DENDA_HARI)) ?> per hari keterlambatan.</p>
<div class="tabel-bungkus">
<table>
    <thead><tr><th>Buku</th><th>Biaya</th><th>Tgl pinjam</th><th>Jatuh tempo</th><th>Status</th><th>Denda</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="7" class="tengah redup">Belum ada peminjaman. <a href="katalog.php">Cari buku</a>.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r):
        $aktif = $r['status'] === 'dipinjam';
        $telat = $aktif && $r['jatuh_tempo'] < hariIni();
        $sisa  = $r['jatuh_tempo'] ? selisihHari(hariIni(), $r['jatuh_tempo']) : 0;
        $denda = $aktif ? hitungDenda($r['jatuh_tempo']) : (int)$r['denda'];
    ?>
        <tr>
            <td><b><?= e($r['judul']) ?></b><br><small class="redup"><?= e($r['penulis']) ?></small></td>
            <td><?= e(rupiah($r['biaya_sewa'])) ?></td>
            <td><?= e(tglIndo($r['tgl_pinjam'])) ?></td>
            <td><?= e(tglIndo($r['jatuh_tempo'])) ?>
                <?php if ($aktif): ?><br><small class="<?= $telat ? 'merah-teks' : 'redup' ?>"><?= $telat ? 'terlambat ' . abs($sisa) . ' hari' : 'sisa ' . $sisa . ' hari' ?></small><?php endif; ?>
                <?= $r['tgl_kembali'] ? '<br><small class="redup">kembali ' . e(tglIndo($r['tgl_kembali'])) . '</small>' : '' ?></td>
            <td><?= badgeStatus($telat ? 'terlambat' : $r['status']) ?>
                <?php if ($r['status'] === 'menunggu_bayar'): ?><br><small class="redup">bayar sebelum <?= e(date('H:i', strtotime($r['batas_bayar']))) ?></small><?php endif; ?></td>
            <td><?= $denda > 0 ? '<span class="merah-teks">' . e(rupiah($denda)) . '</span>' . ($aktif ? '<br><small class="redup">berjalan</small>' : '') : '-' ?></td>
            <td class="aksi">
            <?php if ($aktif): ?>
                <a class="tombol kecil" href="qr.php?id=<?= (int)$r['id'] ?>">Lihat QR</a>
            <?php elseif ($r['status'] === 'menunggu_bayar'): ?>
                <a class="tombol kecil" href="bayar.php?pinjam=<?= (int)$r['id'] ?>">Bayar</a>
                <form method="post" action="batal.php" class="inline" onsubmit="return confirm('Batalkan peminjaman ini?')">
                    <?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                    <button class="tombol kecil merah" type="submit">Batal</button>
                </form>
            <?php else: ?>-<?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
