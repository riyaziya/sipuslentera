<?php
// Satu file untuk tambah (tanpa ?id) dan edit (?id=...)
require __DIR__ . '/../includes/auth.php';
wajibLogin(['admin']);

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$edit = $id > 0;
$d = ['kategori_id' => '', 'judul' => '', 'penulis' => '', 'penerbit' => '', 'tahun' => '',
      'stok_total' => 1, 'lokasi_rak' => '', 'kondisi' => 'baik', 'harga_sewa' => 5000,
      'gambar' => null];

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
    } elseif (($errGambar = cekGambarBuku($_FILES['gambar'] ?? null)) !== null) {
        $error = $errGambar;
    } else {
        // true bila admin memilih file gambar yang valid
        $adaUnggahan = isset($_FILES['gambar']) && ($_FILES['gambar']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;
        $baru = null; // nama file gambar yang baru disimpan (dibersihkan bila database gagal)

        try {
            if ($edit) {
                // stok_tersedia = stok_total - jumlah yang sedang dipinjam
                $c = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE buku_id = ? AND status IN ('menunggu_bayar','dipinjam')");
                $c->execute([$id]);
                $dipinjam = (int)$c->fetchColumn();
                if ($stok < $dipinjam) {
                    $error = "Stok total tidak boleh kurang dari jumlah yang sedang dipinjam ($dipinjam).";
                } else {
                    // gambar akhir: unggahan baru > centang hapus > tetap
                    $gambarLama = $row['gambar'] ?? null;
                    $gambarAkhir = $gambarLama;
                    if ($adaUnggahan) {
                        $baru = simpanGambarBuku($_FILES['gambar']);
                        $gambarAkhir = $baru;
                    } elseif (!empty($_POST['hapus_gambar'])) {
                        $gambarAkhir = null;
                    }

                    $pdo->prepare('UPDATE buku SET kategori_id=?, judul=?, penulis=?, penerbit=?, tahun=?, stok_total=?, stok_tersedia=?, lokasi_rak=?, kondisi=?, harga_sewa=?, gambar=? WHERE id=?')
                        ->execute([(int)$d['kategori_id'], $d['judul'], $d['penulis'], $d['penerbit'] ?: null, $tahun, $stok, $stok - $dipinjam, $d['lokasi_rak'] ?: null, $d['kondisi'], $d['harga_sewa'], $gambarAkhir, $id]);

                    // hapus file lama HANYA setelah UPDATE berhasil
                    if ($gambarAkhir !== $gambarLama) hapusGambarBuku($gambarLama);

                    flash('sukses', 'Buku diperbarui.');
                    redirect('admin/buku.php');
                }
            } else {
                if ($adaUnggahan) $baru = simpanGambarBuku($_FILES['gambar']);
                $pdo->prepare('INSERT INTO buku (kategori_id, judul, penulis, penerbit, tahun, stok_total, stok_tersedia, lokasi_rak, kondisi, harga_sewa, gambar) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute([(int)$d['kategori_id'], $d['judul'], $d['penulis'], $d['penerbit'] ?: null, $tahun, $stok, $stok, $d['lokasi_rak'] ?: null, $d['kondisi'], $d['harga_sewa'], $baru]);
                flash('sukses', 'Buku ditambahkan.');
                redirect('admin/buku.php');
            }
        } catch (RuntimeException $ex) { // [BARU] menangkap PDOException dan gagal simpan gambar
            hapusGambarBuku($baru);      // [BARU] buang file baru agar tidak jadi sampah
            $error = 'Buku gagal disimpan. Coba lagi.';
        }
    }
}

$judul = $edit ? 'Edit Buku' : 'Tambah Buku';
$urlGambar = gambarBukuUrl($d['gambar'] ?? null); // [BARU]
require __DIR__ . '/../includes/header.php';
?>

<!-- [BARU] seluruh form di bawah ini -->
<div class="kartu">
    <h2><?= e($judul) ?></h2>

    <?php if ($error !== ''): ?>
        <div class="alert error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
        <?= csrfField() ?>
        <?php if ($edit): ?>
            <input type="hidden" name="id" value="<?= (int)$id ?>">
        <?php endif; ?>

        <label for="judul">Judul</label>
        <input type="text" id="judul" name="judul" value="<?= e((string)$d['judul']) ?>" required>

        <label for="penulis">Penulis</label>
        <input type="text" id="penulis" name="penulis" value="<?= e((string)$d['penulis']) ?>" required>

        <label for="penerbit">Penerbit</label>
        <input type="text" id="penerbit" name="penerbit" value="<?= e((string)$d['penerbit']) ?>">

        <label for="kategori_id">Kategori</label>
        <select id="kategori_id" name="kategori_id" required>
            <option value="">-- Pilih kategori --</option>
            <?php foreach ($kategori as $k): ?>
                <option value="<?= (int)$k['id'] ?>" <?= (int)$d['kategori_id'] === (int)$k['id'] ? 'selected' : '' ?>>
                    <?= e($k['nama']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="tahun">Tahun terbit</label>
        <input type="number" id="tahun" name="tahun" value="<?= e((string)$d['tahun']) ?>">

        <label for="stok_total">Stok total</label>
        <input type="number" id="stok_total" name="stok_total" min="0" value="<?= e((string)$d['stok_total']) ?>" required>

        <label for="lokasi_rak">Lokasi rak</label>
        <input type="text" id="lokasi_rak" name="lokasi_rak" value="<?= e((string)$d['lokasi_rak']) ?>">

        <label for="kondisi">Kondisi</label>
        <select id="kondisi" name="kondisi">
            <?php foreach (['baik', 'rusak ringan', 'rusak berat'] as $kd): ?>
                <option value="<?= e($kd) ?>" <?= $d['kondisi'] === $kd ? 'selected' : '' ?>><?= e($kd) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="harga_sewa">Harga sewa (Rp)</label>
        <input type="number" id="harga_sewa" name="harga_sewa" min="0" step="500" value="<?= e((string)$d['harga_sewa']) ?>" required>

        <label for="gambar">Gambar sampul (JPG/PNG/WEBP, maks 2 MB)</label>
        <?php if ($urlGambar): ?>
            <p><img src="<?= e($urlGambar) ?>" alt="Sampul saat ini" style="width:90px;border-radius:6px"></p>
        <?php endif; ?>
        <input type="file" id="gambar" name="gambar" accept="image/jpeg,image/png,image/webp">

        <?php if ($urlGambar): ?>
            <label>
                <input type="checkbox" name="hapus_gambar" value="1"> Hapus gambar saat ini
            </label>
        <?php endif; ?>

        <p>
            <button type="submit" class="tombol"><?= $edit ? 'Simpan perubahan' : 'Tambah buku' ?></button>
            <a href="<?= e(url('admin/buku.php')) ?>" class="tombol abu">Batal</a>
        </p>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>