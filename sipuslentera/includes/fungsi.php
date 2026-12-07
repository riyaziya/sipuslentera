<?php
// Fungsi pembantu: format, denda, ringkasan pengguna, pembersihan reservasi, gambar sampul.

function rupiah($angka): string {
    return 'Rp' . number_format((float)$angka, 0, ',', '.');
}

function tglIndo(?string $tgl): string {
    if (!$tgl) return '-';
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($tgl);
    return date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
}

function hariIni(): string {
    return date('Y-m-d');
}

// Selisih hari (positif kalau $b setelah $a)
function selisihHari(string $a, string $b): int {
    return (int)round((strtotime($b) - strtotime($a)) / 86400);
}

// Denda = hari terlambat x tarif. $tglKembali kosong -> dihitung sampai hari ini.
function hitungDenda(string $jatuhTempo, ?string $tglKembali = null): int {
    $telat = selisihHari($jatuhTempo, $tglKembali ?: hariIni());
    return $telat > 0 ? $telat * TARIF_DENDA_HARI : 0;
}

function kodeBayar(): string {
    return 'PAY' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
}

// Ringkasan seorang anggota: jumlah pinjaman aktif (termasuk menunggu bayar) dan denda belum dibayar.
function ringkasanUser(PDO $pdo, int $anggotaId): array {
    $d = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE anggota_id = ? AND status IN ('menunggu_bayar','dipinjam')");
    $d->execute([$anggotaId]);
    $t = $pdo->prepare("SELECT COUNT(*) FROM pembayaran WHERE anggota_id = ? AND jenis = 'denda' AND status = 'belum_bayar'");
    $t->execute([$anggotaId]);
    return ['aktif' => (int)$d->fetchColumn(), 'tagihan' => (int)$t->fetchColumn(), 'maks' => MAKS_PINJAM];
}

// Batalkan reservasi yang melewati batas bayar dan kembalikan stoknya.
function bersihkanKedaluwarsa(PDO $pdo): void {
    try {
        $pdo->beginTransaction();
        $rows = $pdo->query("SELECT id, buku_id FROM peminjaman WHERE status = 'menunggu_bayar' AND batas_bayar < NOW() FOR UPDATE")->fetchAll();
        foreach ($rows as $r) {
            $pdo->prepare("UPDATE peminjaman SET status = 'batal' WHERE id = ?")->execute([$r['id']]);
            $pdo->prepare('UPDATE buku SET stok_tersedia = stok_tersedia + 1 WHERE id = ?')->execute([$r['buku_id']]);
        }
        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
    }
}

function badgeKondisi(string $k): string {
    $kelas = ['baik' => 'hijau', 'rusak ringan' => 'kuning', 'rusak berat' => 'merah'][$k] ?? 'abu';
    return '<span class="badge ' . $kelas . '">' . e($k) . '</span>';
}

function badgeStatus(string $s): string {
    $kelas = [
        'berhasil' => 'hijau', 'selesai' => 'hijau',
        'menunggu_bayar' => 'kuning', 'belum_bayar' => 'merah', 'dipinjam' => 'biru',
        'terlambat' => 'merah', 'batal' => 'abu',
    ][$s] ?? 'abu';
    return '<span class="badge ' . $kelas . '">' . e(str_replace('_', ' ', $s)) . '</span>';
}

// ===== [BARU] Gambar sampul buku =====

// [BARU] Nama file -> URL untuk <img>. Hanya menerima nama buatan simpanGambarBuku(); selain itu null.
function gambarBukuUrl(?string $nama): ?string {
    if (!$nama || !preg_match('/^[a-f0-9]{16}\.(jpg|png|webp)$/', $nama)) return null;
    return BASE_URL . '/uploads/buku/' . $nama;
}

// [BARU] Jenis asli gambar dari ISI file (bukan dari nama). Hasil: 'jpg', 'png', 'webp', atau null.
function gambarEkstensi(string $path): ?string {
    $info = @getimagesize($path);
    if (!$info) return null;
    return [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2]] ?? null;
}

// [BARU] Validasi unggahan $_FILES['gambar']. null = tidak ada unggahan atau valid; teks = pesan masalah.
function cekGambarBuku(?array $f): ?string {
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    $maks = GAMBAR_MAKS_KB / 1024;
    if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        return 'Ukuran gambar terlalu besar (maksimal ' . $maks . ' MB).';
    }
    if ($f['error'] !== UPLOAD_ERR_OK) return 'Gambar gagal diunggah. Coba lagi.';
    if ($f['size'] > GAMBAR_MAKS_KB * 1024) return 'Ukuran gambar maksimal ' . $maks . ' MB.';
    if (!is_uploaded_file($f['tmp_name']) || gambarEkstensi($f['tmp_name']) === null) {
        return 'File harus berupa gambar JPG, PNG, atau WEBP.';
    }
    return null;
}

// [BARU] Simpan gambar dengan nama acak. Mengembalikan nama file; melempar RuntimeException bila gagal.
function simpanGambarBuku(array $f): string {
    $ext = gambarEkstensi($f['tmp_name']);
    if ($ext === null) throw new RuntimeException('Format gambar tidak dikenali.');
    if (!is_dir(GAMBAR_DIR) && !mkdir(GAMBAR_DIR, 0755, true) && !is_dir(GAMBAR_DIR)) {
        throw new RuntimeException('Folder gambar tidak bisa dibuat.');
    }
    $nama = bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], GAMBAR_DIR . $nama)) {
        throw new RuntimeException('Gambar gagal disimpan.');
    }
    return $nama;
}

// [BARU] Hapus file gambar lama dari server. Aman: nama tidak valid diabaikan.
function hapusGambarBuku(?string $nama): void {
    if (!$nama || !preg_match('/^[a-f0-9]{16}\.(jpg|png|webp)$/', $nama)) return;
    $path = GAMBAR_DIR . $nama;
    if (is_file($path)) @unlink($path);
}

// [BARU] Huruf pertama judul, untuk sampul pengganti bila buku belum punya gambar.
function inisialJudul(string $judul): string {
    $judul = trim($judul);
    return $judul === '' ? '?' : mb_strtoupper(mb_substr($judul, 0, 1, 'UTF-8'), 'UTF-8');
}