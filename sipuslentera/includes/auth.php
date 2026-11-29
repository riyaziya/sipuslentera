<?php
// Session, penjaga akses, flash message, dan CSRF. Cukup require file ini di setiap halaman.
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/fungsi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e(?string $s): string {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string {
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): void {
    header('Location: ' . url($path));
    exit;
}

function sudahLogin(): bool {
    return isset($_SESSION['user_id']);
}

function roleSekarang(): ?string {
    return $_SESSION['role'] ?? null;
}

// Wajib login. Kalau $roles diisi, role harus termasuk di dalamnya.
function wajibLogin(array $roles = []): void {
    if (!sudahLogin()) {
        flash('error', 'Silakan login terlebih dahulu.');
        redirect('login.php');
    }
    if ($roles && !in_array($_SESSION['role'], $roles, true)) {
        http_response_code(403);
        die('Anda tidak punya akses ke halaman ini. <a href="' . e(url('index.php')) . '">Kembali</a>');
    }
}

function wajibPost(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        die('Metode tidak diizinkan.');
    }
    csrfCek();
}

// ---- Flash message ----
function flash(string $tipe, string $pesan): void {
    $_SESSION['flash'][] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function ambilFlash(): array {
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// ---- CSRF ----
function csrfToken(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrfField(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}

function csrfCek(): void {
    $kirim = $_POST['csrf'] ?? '';
    if (!is_string($kirim) || !hash_equals($_SESSION['csrf'] ?? '', $kirim)) {
        http_response_code(419);
        die('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}
