<?php
session_start();
require_once 'config/koneksi.php';

if (isset($_SESSION['id_log'])) {
    $stmt = $pdo->prepare("UPDATE riwayat_login SET waktu_logout = NOW() WHERE id_log = ?");
    $stmt->execute([$_SESSION['id_log']]);
}

session_unset();
session_destroy();

header("Location: login.php?pesan=logout");
exit;