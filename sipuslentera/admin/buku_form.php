<?php
// Satu file untuk tambah (tanpa ?id) dan edit (?id=...)
require __DIR__ . '/../includes/auth.php';
wajibLogin(['admin']);

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$edit = $id > 0;
$d = ['kategori_id' => '', 'judul' => '', 'penulis' => '', 'penerbit' => '', 'tahun' => '',
      'stok_total' => 1, 'lokasi_rak' => '', 'kondisi' => 'baik', 'harga_sewa' => 5000];

if ($edit) {
    $st = $pdo->prepare('SELECT * FROM buku WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        flash('error', 'Buku tidak ditemukan.');
        redirect('admin/buku.php');
    }
    $d = array_merge($d, $row);
}
$kategori = $pdo->query('SELECT * FROM kategori ORDER BY nama')->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCek();
    foreach (['kategori_id', 'judul', 'penulis', 'penerbit', 'tahun', 'stok_total', 'lokasi_rak', 'kondisi', 'harga_sewa'] as $k) {
        $d[$k] = trim($_POST[$k] ?? '');
    }
    $tahun = $d['tahun'] === '' ? null : (int)$d['tahun'];
    $stok  = (int)$d['stok_total'];

    if ($d['judul'] === '' || $d['penulis'] === '') {
        $error = 'Judul dan penulis wajib diisi.';
    } elseif (!in_array((int)$d['kategori_id'], array_map('intval', array_column($kategori, 'id')), true)) {
        $error = 'Pilih kategori.';
    } elseif (!is_numeric($d['harga_sewa']) || (float)$d['harga_sewa'] < 0) {
        $error = 'Harga sewa tidak valid.';
    } elseif ($stok < 0) {
        $error = 'Stok tidak boleh negatif.';
    } elseif ($tahun !== null && ($tahun < 1000 || $tahun > (int)date('Y') + 1)) {
        $error = 'Tahun tidak valid.';
    } elseif (!in_array($d['kondisi'], ['baik', 'rusak ringan', 'rusak berat'], true)) {
        $error = 'Kondisi tidak valid.';
    } else {
        if ($edit) {
            // stok_tersedia = stok_total - jumlah yang sedang dipinjam
            $c = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE buku_id = ? AND status IN ('menunggu_bayar','dipinjam')");
            $c->execute([$id]);
            $dipinjam = (int)$c->fetchColumn();
            if ($stok < $dipinjam) {
                $error = "Stok total tidak boleh kurang dari jumlah yang sedang dipinjam ($dipinjam).";
            } else {
                $pdo->prepare('UPDATE buku SET kategori_id=?, judul=?, penulis=?, penerbit=?, tahun=?, stok_total=?, stok_tersedia=?, lokasi_rak=?, kondisi=?, harga_sewa=? WHERE id=?')
                    ->execute([(int)$d['kategori_id'], $d['judul'], $d['penulis'], $d['penerbit'] ?: null, $tahun, $stok, $stok - $dipinjam, $d['lokasi_rak'] ?: null, $d['kondisi'], $d['harga_sewa'], $id]);
                flash('sukses', 'Buku diperbarui.');
                redirect('admin/buku.php');
            }
        } else {
            $pdo->prepare('INSERT INTO buku (kategori_id, judul, penulis, penerbit, tahun, stok_total, stok_tersedia, lokasi_rak, kondisi, harga_sewa) VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute([(int)$d['kategori_id'], $d['judul'], $d['penulis'], $d['penerbit'] ?: null, $tahun, $stok, $stok, $d['lokasi_rak'] ?: null, $d['kondisi'], $d['harga_sewa']]);
            flash('sukses', 'Buku ditambahkan.');
            redirect('admin/buku.php');
        }
    }
}

$judul = $edit ? 'Edit Buku' : 'Tambah Buku';
require __DIR__ . '/../includes/header.php';
?>
<h1><?= e($judul) ?></h1>
<form method="post" class="kartu form-kecil">
    <?php if ($error): ?><p class="alert error"><?= e($error) ?></p><?php endif; ?>
    <?= csrfField() ?>
    <?php if ($edit): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>
    <label>Judul *</label>
    <input type="text" name="judul" required value="<?= e((string)$d['judul']) ?>">
    <label>Penulis *</label>
    <input type="text" name="penulis" required value="<?= e((string)$d['penulis']) ?>">
    <label>Penerbit</label>
    <input type="text" name="penerbit" value="<?= e((string)$d['penerbit']) ?>">
    <label>Kategori *</label>
    <select name="kategori_id" required>
        <option value="">-- pilih --</option>
        <?php foreach ($kategori as $k): ?>
            <option value="<?= (int)$k['id'] ?>" <?= (int)$d['kategori_id'] === (int)$k['id'] ? 'selected' : '' ?>><?= e($k['nama']) ?></option>
        <?php endforeach; ?>
    </select>
    <div class="dua-kolom">
        <div><label>Tahun</label><input type="number" name="tahun" value="<?= e((string)$d['tahun']) ?>"></div>
        <div><label>Stok total</label><input type="number" name="stok_total" min="0" value="<?= e((string)$d['stok_total']) ?>"></div>
    </div>
    <label>Harga sewa per peminjaman (Rp)</label>
    <input type="number" name="harga_sewa" min="0" step="500" required value="<?= e((string)$d['harga_sewa']) ?>">
    <label>Lokasi rak</label>
    <input type="text" name="lokasi_rak" value="<?= e((string)$d['lokasi_rak']) ?>">
    <label>Kondisi</label>
    <select name="kondisi">
        <?php foreach (['baik', 'rusak ringan', 'rusak berat'] as $kd): ?>
            <option <?= $d['kondisi'] === $kd ? 'selected' : '' ?>><?= e($kd) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="tombol blok" type="submit">Simpan</button>
    <a class="tombol abu blok" href="buku.php">Batal</a>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
