# Lentera Pustaka (SIPUSLENTERA)

Sistem perpustakaan komersial: **HTML + CSS + PHP (PDO) + MySQL**.
Model bisnis: daftar/login gratis, **setiap peminjaman buku berbayar** (biaya sewa per buku).
Setelah bayar, peminjaman tercatat di riwayat dan terbit **QR verifikasi**. Denda keterlambatan jadi tagihan tambahan.

## Cara menjalankan (XAMPP)

1. Salin folder `sipuslentera` ke `C:\xampp\htdocs\`.
2. Start **Apache** dan **MySQL** di XAMPP Control Panel.
3. phpMyAdmin (`http://localhost/phpmyadmin`) -> tab **Import** -> pilih `database.sql` -> **Import**
   (otomatis membuat database `sipuslentera` + data contoh; aman diimpor ulang, tabel lama dihapus).
4. Buka `http://localhost/sipuslentera/`.

Kalau MySQL memakai password, ubah `config/db.php`.

## Akun demo (password semua: `admin123`)

| Role  | Email               | Keterangan |
|-------|---------------------|------------|
| admin | admin@lentera.test  | CRUD buku, terima pengembalian, laporan pembayaran, verifikasi QR |
| user  | user@lentera.test   | Punya 1 pinjaman aktif (sudah bayar, ada QR) |
| user  | siti@lentera.test   | Punya denda belum dibayar (tidak bisa pinjam sebelum bayar) |

Pendaftaran lewat halaman Daftar selalu menghasilkan role `user`.

## Hak akses

| Fitur | Tamu | User | Admin |
|-------|:---:|:---:|:---:|
| Lihat katalog, cari, filter | v | v | v |
| Pinjam & bayar buku | - | v | - |
| Ubah kondisi buku | - | v | v |
| Tambah/edit/hapus buku | - | - | v |
| Riwayat pinjam + QR, riwayat bayar, struk | - | v | - |
| Terima pengembalian, laporan pembayaran, verifikasi QR | - | - | v |

## Alur utama

1. User daftar, login, lalu klik **Pinjam & Bayar** di katalog -> stok **ditahan**, status `menunggu bayar` (batas 60 menit).
2. User bayar di `bayar.php` (simulasi, langsung berhasil) -> status `dipinjam`, jatuh tempo +7 hari, **QR terbit** (`qr.php`).
   Tidak dibayar dalam batas waktu / dibatalkan -> stok dikembalikan otomatis.
3. User menunjukkan QR; admin scan di **Verifikasi QR** (valid hanya jika sudah dibayar dan masih dipinjam).
4. Buku dikembalikan -> admin **Terima kembali** -> denda (Rp1.000/hari) dibuat sebagai tagihan.
5. User membayar denda di **Pembayaran**; selama denda belum dibayar user tidak bisa meminjam lagi.

Aturan bisnis (lama pinjam, tarif denda, kuota, batas bayar) ada di bagian atas `config/db.php`.
Harga sewa diatur per buku oleh admin (kolom `harga_sewa`).

## Struktur

```
config/db.php            koneksi PDO + konstanta aturan bisnis
includes/                auth (session, CSRF, flash), fungsi, header, footer
login/register/logout    akses akun
index.php                dashboard per role
katalog.php              katalog (terbuka untuk tamu)
pinjam.php               [proses] reservasi buku (transaksi + FOR UPDATE)
bayar.php                bayar sewa / denda
pinjaman_saya.php        riwayat pinjam + tombol QR
qr.php                   QR per peminjaman
batal.php                [proses] batalkan reservasi
riwayat_bayar.php, struk.php, kondisi_update.php
admin/                   buku, buku_form, buku_hapus, peminjaman, kembali, pembayaran, verifikasi
js/                      qrcode.js (pembuat QR), html5-qrcode.min.js (pemindai)
```

### Keamanan

Prepared statement (anti SQL injection), `htmlspecialchars` lewat `e()` (anti XSS), `password_hash`,
token CSRF di semua form POST, hak akses dicek di server, biaya/denda dihitung di server,
QR hanya berisi token acak 32 karakter.

## Catatan

- Pembayaran adalah **simulasi** (tanpa payment gateway).
- Scan kamera butuh izin browser dan hanya jalan di `localhost`/HTTPS; bisa juga ketik token manual.
- Untuk online gunakan hosting PHP + MySQL (bukan Vercel).
