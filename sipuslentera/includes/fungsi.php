<?php
// Fungsi pembantu: format, denda, ringkasan pengguna, pembersihan reservasi.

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
