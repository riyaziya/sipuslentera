<?php
// Konfigurasi koneksi database (default XAMPP: user root, password kosong)
date_default_timezone_set('Asia/Jakarta');

$DB_HOST = 'localhost';
$DB_NAME = 'sipuslentera';
$DB_USER = 'root';
$DB_PASS = '';

// Aturan bisnis (ubah di sini)
const LAMA_PINJAM_HARI  = 7;     // jatuh tempo = tanggal bayar + 7 hari
const TARIF_DENDA_HARI  = 1000;  // Rp per hari keterlambatan
const MAKS_PINJAM       = 3;     // maksimal buku aktif (termasuk yang menunggu bayar) per anggota
const BATAS_BAYAR_MENIT = 60;    // reservasi yang tidak dibayar dibatalkan otomatis
const GAMBAR_MAKS_KB    = 2048;  // [BARU] ukuran maksimal gambar sampul buku (KB)
const GAMBAR_DIR        = __DIR__ . '/../uploads/buku/'; // [BARU] folder penyimpanan gambar sampul

// BASE_URL otomatis, misalnya "/sipuslentera" saat berada di htdocs/sipuslentera
(function () {
    $root = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    $dir  = str_replace('\\', '/', dirname(__DIR__));
    if ($root !== '' && stripos($dir, $root) === 0) {
        define('BASE_URL', rtrim(substr($dir, strlen($root)), '/'));
    } else {
        define('BASE_URL', '/sipuslentera');
    }
})();

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
    $pdo->exec("SET time_zone = '+07:00'"); // samakan dengan Asia/Jakarta (batas bayar memakai NOW())
} catch (PDOException $e) {
    http_response_code(500);
    die('Koneksi database gagal: ' . htmlspecialchars($e->getMessage()) .
        '<br>Pastikan MySQL di XAMPP menyala dan database "sipuslentera" sudah diimpor.');
}