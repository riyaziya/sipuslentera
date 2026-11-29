<?php
// File proses: user dan admin boleh mengubah kondisi buku.
require __DIR__ . '/includes/auth.php';
wajibLogin(['user', 'admin']);
wajibPost();

$bukuId  = (int)($_POST['buku_id'] ?? 0);
$kondisi = $_POST['kondisi'] ?? '';

if (!in_array($kondisi, ['baik', 'rusak ringan', 'rusak berat'], true)) {
    flash('error', 'Kondisi tidak valid.');
    redirect('katalog.php');
}

$st = $pdo->prepare('UPDATE buku SET kondisi = ? WHERE id = ?');
$st->execute([$kondisi, $bukuId]);
flash('sukses', 'Kondisi buku diperbarui menjadi "' . $kondisi . '".');
redirect('katalog.php');
