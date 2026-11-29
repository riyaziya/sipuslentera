<?php
require __DIR__ . '/includes/auth.php';

if (sudahLogin()) {
    redirect('index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCek();
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $st = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $st->execute([$email]);
    $u = $st->fetch();

    if ($u && password_verify($password, $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']    = (int)$u['id'];
        $_SESSION['role']       = $u['role'];
        $_SESSION['nama']       = $u['nama'];
        $_SESSION['anggota_id'] = $u['anggota_id'] ? (int)$u['anggota_id'] : null;
        redirect('index.php');
    }
    $error = 'Email atau password salah.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - Lentera Pustaka</title>
    <link rel="stylesheet" href="<?= e(url('css/style.css')) ?>">
</head>
<body class="auth">
    <form method="post" class="kartu auth-kartu">
        <h1>&#128214; Masuk</h1>
        <?php foreach (ambilFlash() as $f): ?><p class="alert <?= e($f['tipe']) ?>"><?= e($f['pesan']) ?></p><?php endforeach; ?>
        <?php if ($error): ?><p class="alert error"><?= e($error) ?></p><?php endif; ?>
        <?= csrfField() ?>
        <label>Email</label>
        <input type="email" name="email" required autofocus value="<?= e($_POST['email'] ?? '') ?>">
        <label>Password</label>
        <input type="password" name="password" required>
        <button type="submit" class="tombol blok">Masuk</button>
        <p class="tengah">Belum punya akun? <a href="register.php">Daftar</a> &middot; <a href="katalog.php">Lihat katalog</a></p>
        <p class="kecil-teks">Demo: admin@lentera.test / user@lentera.test (password <b>admin123</b>)</p>
    </form>
</body>
</html>
