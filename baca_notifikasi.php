<?php
require_once 'includes/auth_check.php';

$aksi = $_GET['aksi'] ?? 'baca_satu';
$id_notif = (int) ($_GET['id'] ?? 0);

// Ambil nama halaman asal agar aman saat redirect kembali
$referer = $_SERVER['HTTP_REFERER'] ?? 'index.php';
$halaman_asal = basename(parse_url($referer, PHP_URL_PATH) ?: 'index.php');
if ($halaman_asal === '' || $halaman_asal === 'baca_notifikasi.php') {
    $halaman_asal = 'index.php';
}

if ($aksi === 'baca_semua') {
    $stmt = $pdo->prepare("UPDATE notifikasi SET is_read = 1 WHERE id_pengguna = ? AND is_read = 0");
    $stmt->execute([$id_user_login]);

    header("Location: " . $halaman_asal);
    exit;
}

if ($id_notif > 0) {
    // Pastikan notifikasi milik pengguna yang sedang login
    $stmtCek = $pdo->prepare("SELECT kategori_notif FROM notifikasi WHERE id_notifikasi = ? AND id_pengguna = ? LIMIT 1");
    $stmtCek->execute([$id_notif, $id_user_login]);
    $notif = $stmtCek->fetch();

    if ($notif) {
        $stmtUpd = $pdo->prepare("UPDATE notifikasi SET is_read = 1 WHERE id_notifikasi = ? AND id_pengguna = ?");
        $stmtUpd->execute([$id_notif, $id_user_login]);

        // Jika diklik dari halaman daftar notifikasi, tetap kembali ke notifikasi.php
        if (isset($_GET['stay']) && $_GET['stay'] === '1') {
            header("Location: notifikasi.php");
            exit;
        }

        // Arahkan ke halaman modul sesuai kategori notifikasi
        $tujuan = match ($notif['kategori_notif']) {
            'Peminjaman' => 'peminjaman.php',
            'Pengaduan' => 'pengaduan.php',
            'Kerusakan' => isAdmin() ? 'kerusakan.php' : 'pengaduan.php',
            'Sanksi' => isAdmin() ? 'sanksi.php' : 'index.php',
            default => 'index.php',
        };

        header("Location: " . $tujuan);
        exit;
    }
}

header("Location: " . $halaman_asal);
exit;