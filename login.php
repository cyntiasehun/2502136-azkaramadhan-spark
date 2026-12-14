<?php
session_start();
require_once 'config/koneksi.php';

if (isset($_SESSION['id_pengguna'])) {
    header("Location: index.php");
    exit;
}

$error = '';
$info = isset($_GET['pesan']) && $_GET['pesan'] === 'logout' ? 'Anda berhasil keluar dari sistem.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_input = trim($_POST['username'] ?? '');
    $password_input = $_POST['password'] ?? '';
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $user_agent = substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 250);

    // Cari pengguna beserta role utamanya
    $stmt = $pdo->prepare("
        SELECT p.*, r.id_role, r.nama_role, r.level_akses
        FROM pengguna p
        JOIN pengguna_role pr ON p.id_pengguna = pr.id_pengguna
        JOIN role r ON pr.id_role = r.id_role
        WHERE p.username = ? OR p.email_kampus = ?
        LIMIT 1
    ");
    $stmt->execute([$username_input, $username_input]);
    $user = $stmt->fetch();

    if ($user) {
        if (password_verify($password_input, $user['password_hash'])) {
            if ($user['status_akun'] !== 'Aktif') {
                $error = "Akun Anda berstatus <strong>{$user['status_akun']}</strong>. Hubungi Admin Prodi.";
            } else {
                // 1. Catat riwayat_login Berhasil
                $stmtLog = $pdo->prepare("
                    INSERT INTO riwayat_login (id_pengguna, waktu_login, ip_address, user_agent, status_login)
                    VALUES (?, NOW(), ?, ?, 'Berhasil')
                ");
                $stmtLog->execute([$user['id_pengguna'], $ip_address, $user_agent]);
                $id_log = $pdo->lastInsertId();

                // 2. Perbarui terakhir_login pada tabel pengguna
                $stmtUpd = $pdo->prepare("UPDATE pengguna SET terakhir_login = NOW() WHERE id_pengguna = ?");
                $stmtUpd->execute([$user['id_pengguna']]);

                // 3. Simpan sesi RBAC
                $_SESSION['id_pengguna'] = $user['id_pengguna'];
                $_SESSION['id_log'] = $id_log;
                $_SESSION['nim_nip'] = $user['nim_nip'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama_role'] = $user['nama_role'];
                $_SESSION['level_akses'] = $user['level_akses'];

                header("Location: index.php");
                exit;
            }
        } else {
            // Catat percobaan login Gagal
            $stmtLog = $pdo->prepare("
                INSERT INTO riwayat_login (id_pengguna, waktu_login, ip_address, user_agent, status_login)
                VALUES (?, NOW(), ?, ?, 'Gagal')
            ");
            $stmtLog->execute([$user['id_pengguna'], $ip_address, $user_agent]);
            $error = "Username atau kata sandi salah.";
        }
    } else {
        $error = "Akun tidak ditemukan dalam sistem SPARK.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — SPARK</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
        <div class="bg-slate-900 px-8 py-6 text-white">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-600 flex items-center justify-center font-bold text-lg">
                    S
                </div>
                <div>
                    <h1 class="text-xl font-bold tracking-tight">SPARK</h1>
                    <p class="text-xs text-slate-400">Smart Portal for Asset Reservation &amp; Keeping</p>
                </div>
            </div>
        </div>

        <div class="p-8">
            <?php if ($error): ?>
                <div class="mb-4 p-3.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-sm">
                    <?= $error ?>
                </div>
            <?php endif; ?>

            <?php if ($info): ?>
                <div class="mb-4 p-3.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm">
                    <?= htmlspecialchars($info) ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-5">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Username atau Email Kampus</label>
                    <input type="text" name="username" required placeholder="Contoh: admin_prodi atau mhs_andi"
                        class="w-full px-4 py-2.5 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Kata Sandi</label>
                    <input type="password" name="password" required placeholder="Masukkan kata sandi"
                        class="w-full px-4 py-2.5 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <button type="submit"
                    class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-lg text-sm transition shadow-sm">
                    Masuk ke Portal
                </button>
            </form>

            <div class="mt-5 pt-4 border-t border-slate-100 text-center text-xs text-slate-500">
                Mahasiswa atau Dosen belum punya akun?
                <a href="register.php" class="text-indigo-600 font-semibold hover:underline">Daftar Akun Baru</a>
            </div>

            <!-- Panduan cepat akun demo -->
            <div class="mt-6 pt-5 border-t border-slate-200 text-xs text-slate-500 space-y-1.5">
                <p class="font-semibold text-slate-700">Akun Demo (Password: <code
                        class="bg-slate-100 px-1.5 py-0.5 rounded text-indigo-600">password</code>)</p>
                <div class="grid grid-cols-2 gap-2 pt-1">
                    <div class="p-2 rounded bg-slate-50 border border-slate-200">
                        <span class="font-semibold text-slate-700 block">Admin Prodi / Lab</span>
                        <span><code>admin_prodi</code> / <code>laboran_rpl</code></span>
                    </div>
                    <div class="p-2 rounded bg-slate-50 border border-slate-200">
                        <span class="font-semibold text-slate-700 block">Mahasiswa / Dosen</span>
                        <span><code>mhs_andi</code> / <code>dosen_budi</code></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>