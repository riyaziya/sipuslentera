<?php
require __DIR__ . '/includes/auth.php';

if (sudahLogin()) {
    redirect('index.php');
}

$error = '';
$f = ['nama' => '', 'email' => '', 'telepon' => '', 'alamat' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCek();
    foreach ($f as $k => $_) {
        $f[$k] = trim($_POST[$k] ?? '');
    }
    $password = $_POST['password'] ?? '';

    if ($f['nama'] === '' || $f['email'] === '' || $password === '') {
        $error = 'Nama, email, dan password wajib diisi.';
    } elseif (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } else {
        $cek = $pdo->prepare('SELECT 1 FROM users WHERE email = ?');
        $cek->execute([$f['email']]);
        if ($cek->fetch()) {
            $error = 'Email sudah terdaftar.';
        } else {
            try {
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO anggota (nama, telepon, alamat) VALUES (?, ?, ?)')
                    ->execute([$f['nama'], $f['telepon'] ?: null, $f['alamat'] ?: null]);
                $aid = (int)$pdo->lastInsertId();
                $pdo->prepare('UPDATE anggota SET kode_anggota = ? WHERE id = ?')
                    ->execute([sprintf('LA-%04d', $aid), $aid]);
                // Role selalu 'user': tidak ada jalur mendaftar sebagai admin
                $pdo->prepare("INSERT INTO users (nama, email, password, role, anggota_id) VALUES (?, ?, ?, 'user', ?)")
                    ->execute([$f['nama'], $f['email'], password_hash($password, PASSWORD_DEFAULT), $aid]);
                $pdo->commit();
                flash('sukses', 'Pendaftaran berhasil. Silakan masuk, lalu pilih buku di katalog.');
                redirect('login.php');
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = 'Pendaftaran gagal, coba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar - Lentera Pustaka</title>
    <link rel="stylesheet" href="<?= e(url('css/style.css')) ?>">
</head>
<body class="auth">
    <form method="post" class="kartu auth-kartu">
        <h1>Daftar Akun</h1>
        <?php if ($error): ?><p class="alert error"><?= e($error) ?></p><?php endif; ?>
        <?= csrfField() ?>
        <label>Nama lengkap</label>
        <input type="text" name="nama" required value="<?= e($f['nama']) ?>">
        <label>Email</label>
        <input type="email" name="email" required value="<?= e($f['email']) ?>">
        <label>No. HP</label>
        <input type="text" name="telepon" value="<?= e($f['telepon']) ?>">
        <label>Alamat</label>
        <textarea name="alamat" rows="2"><?= e($f['alamat']) ?></textarea>
        <label>Password (min. 6 karakter)</label>
        <input type="password" name="password" required>
        <button type="submit" class="tombol blok">Daftar</button>
        <p class="tengah">Sudah punya akun? <a href="login.php">Masuk</a></p>
    </form>
</body>
</html>
