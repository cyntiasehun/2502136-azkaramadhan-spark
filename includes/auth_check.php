<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['id_pengguna'])) {
    header("Location: login.php");
    exit;
}

$id_user_login = (int) $_SESSION['id_pengguna'];

// Sinkronkan daftar kode_permission jika sesi lama belum memilikinya
if (!isset($_SESSION['permissions']) || !is_array($_SESSION['permissions'])) {
    $stmtSyncPerm = $pdo->prepare("
        SELECT DISTINCT pm.kode_permission
        FROM pengguna_role pr
        JOIN role_permission rp ON pr.id_role = rp.id_role
        JOIN permission pm ON rp.id_permission = pm.id_permission
        WHERE pr.id_pengguna = ?
    ");
    $stmtSyncPerm->execute([$id_user_login]);
    $_SESSION['permissions'] = $stmtSyncPerm->fetchAll(PDO::FETCH_COLUMN);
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

function isAdminProdi(): bool
{
    if (isset($_SESSION['daftar_role']) && is_array($_SESSION['daftar_role'])) {
        return in_array('Admin Prodi', $_SESSION['daftar_role'], true);
    }
    return isset($_SESSION['nama_role']) && $_SESSION['nama_role'] === 'Admin Prodi';
}

function wajibAdminProdi(): void
{
    if (!isAdminProdi()) {
        header("Location: index.php?error=akses_ditolak");
        exit;
    }
}

/**
 * Mengecek apakah pengguna memiliki satu kode_permission spesifik dari tabel role_permission.
 */
function hasPermission(string $kode_permission): bool
{
    return isset($_SESSION['permissions'])
        && is_array($_SESSION['permissions'])
        && in_array($kode_permission, $_SESSION['permissions'], true);
}

/**
 * Mengecek apakah pengguna memiliki minimal satu dari daftar kode_permission.
 */
function hasAnyPermission(array $kode_permissions): bool
{
    foreach ($kode_permissions as $kode) {
        if (hasPermission($kode)) {
            return true;
        }
    }
    return false;
}

/**
 * Menghentikan akses halaman jika pengguna tidak memiliki kode_permission yang diwajibkan.
 */
function wajibPermission(string $kode_permission): void
{
    if (!hasPermission($kode_permission)) {
        header("Location: index.php?error=akses_ditolak");
        exit;
    }
}

// Ambil jumlah notifikasi belum dibaca & 5 notifikasi terbaru untuk navbar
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