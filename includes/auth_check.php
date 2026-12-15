<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['id_pengguna'])) {
    header("Location: login.php");
    exit;
}

function isAdmin(): bool
{
    return isset($_SESSION['level_akses']) && $_SESSION['level_akses'] === 'Admin';
}

function wajibAdmin(): void
{
    if (!isAdmin()) {
        header("Location: index.php?error=akses_ditolak");
        exit;
    }
}

// Ambil jumlah notifikasi belum dibaca & 5 notifikasi terbaru untuk navbar
$id_user_login = $_SESSION['id_pengguna'];

$stmtCountNotif = $pdo->prepare("SELECT COUNT(*) FROM notifikasi WHERE id_pengguna = ? AND is_read = 0");
$stmtCountNotif->execute([$id_user_login]);
$jumlah_notif_baru = (int) $stmtCountNotif->fetchColumn();

$stmtListNotif = $pdo->prepare("
    SELECT id_notifikasi, judul, pesan, kategori_notif, is_read, created_at
    FROM notifikasi
    WHERE id_pengguna = ?
    ORDER BY is_read ASC, created_at DESC
    LIMIT 5
");
$stmtListNotif->execute([$id_user_login]);
$daftar_notif = $stmtListNotif->fetchAll();