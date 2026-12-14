<?php
session_start();
if (isset($_SESSION['id_pengguna'])) {
    header('Location: index.php');
    exit;
}

require_once 'config/koneksi.php';

$pesan_sukses = '';
$pesan_error = '';

// Ambil daftar role khusus level 'User' (Mahasiswa / Dosen)
$role_user_list = $pdo->query("
    SELECT id_role, nama_role, deskripsi
    FROM role
    WHERE level_akses = 'User'
    ORDER BY id_role ASC
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nim_nip = trim($_POST['nim_nip'] ?? '');
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $email_kampus = trim($_POST['email_kampus'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $username = strtolower(trim($_POST['username'] ?? ''));
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';
    $id_role = (int) ($_POST['id_role'] ?? 0);

    // Validasi input dasar
    if ($nim_nip === '' || $nama_lengkap === '' || $email_kampus === '' || $username === '' || $password === '') {
        $pesan_error = 'Semua kolom wajib bertanda (*) harus diisi.';
    } elseif (!filter_var($email_kampus, FILTER_VALIDATE_EMAIL)) {
        $pesan_error = 'Format email kampus tidak valid.';
    } elseif (strlen($password) < 6) {
        $pesan_error = 'Kata sandi minimal terdiri dari 6 karakter.';
    } elseif ($password !== $konfirmasi) {
        $pesan_error = 'Konfirmasi kata sandi tidak cocok.';
    } else {
        // Pastikan id_role benar-benar ber-level 'User' (anti manipulasi form)
        $stmtRole = $pdo->prepare("SELECT id_role FROM role WHERE id_role = ? AND level_akses = 'User'");
        $stmtRole->execute([$id_role]);
        if (!$stmtRole->fetch()) {
            $pesan_error = 'Pilihan peran pengguna tidak valid.';
        } else {
            try {
                // Cek duplikasi NIM/NIP, Email, atau Username
                $stmtCek = $pdo->prepare("
                    SELECT id_pengguna FROM pengguna
                    WHERE nim_nip = ? OR email_kampus = ? OR username = ?
                    LIMIT 1
                ");
                $stmtCek->execute([$nim_nip, $email_kampus, $username]);

                if ($stmtCek->fetch()) {
                    $pesan_error = 'NIM/NIP, Email Kampus, atau Username sudah terdaftar di sistem.';
                } else {
                    $pdo->beginTransaction();

                    // 1. Simpan ke tabel induk pengguna
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmtIns = $pdo->prepare("
                        INSERT INTO pengguna (nim_nip, nama_lengkap, email_kampus, username, password_hash, no_hp, status_akun)
                        VALUES (?, ?, ?, ?, ?, ?, 'Aktif')
                    ");
                    $stmtIns->execute([
                        $nim_nip,
                        $nama_lengkap,
                        $email_kampus,
                        $username,
                        $hash,
                        $no_hp !== '' ? $no_hp : null
                    ]);
                    $id_pengguna_baru = (int) $pdo->lastInsertId();

                    // 2. Hubungkan akun dengan role pada tabel pengguna_role
                    // 2. Hubungkan akun dengan role pada tabel pengguna_role
                    $stmtInsRole = $pdo->prepare("
                        INSERT INTO pengguna_role (id_pengguna, id_role, tanggal_ditetapkan)
                        VALUES (?, ?, CURDATE())
                    ");
                    $stmtInsRole->execute([$id_pengguna_baru, $id_role]);

                    $pdo->commit();
                    $pesan_sukses = 'Pendaftaran berhasil! Silakan masuk menggunakan username dan kata sandi Anda.';
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $pesan_error = 'Gagal mendaftarkan akun: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun — SPARK Sarpras</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-lg bg-white rounded-2xl shadow-lg border border-slate-200 p-8">
        <div class="text-center mb-6">
            <span
                class="inline-block px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 text-xs font-bold tracking-wide uppercase mb-2">
                SPARK Portal
            </span>
            <h1 class="text-2xl font-extrabold text-slate-800">Registrasi Akun Baru</h1>
            <p class="text-xs text-slate-500 mt-1">Pendaftaran mandiri khusus Mahasiswa &amp; Dosen Program Studi</p>
        </div>

        <?php if ($pesan_sukses): ?>
            <div
                class="mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs leading-relaxed">
                <?= htmlspecialchars($pesan_sukses) ?>
                <div class="mt-2">
                    <a href="login.php"
                        class="inline-block px-3 py-1.5 bg-emerald-600 text-white font-semibold rounded-lg hover:bg-emerald-700">
                        Ke Halaman Login &rarr;
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($pesan_error): ?>
            <div class="mb-5 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs">
                <?= htmlspecialchars($pesan_error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4 text-xs">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Peran Civitas *</label>
                    <select name="id_role" required
                        class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 bg-white focus:outline-none focus:border-indigo-500">
                        <?php foreach ($role_user_list as $r): ?>
                            <option value="<?= $r['id_role'] ?>" <?= (isset($_POST['id_role']) && (int) $_POST['id_role'] === (int) $r['id_role']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($r['nama_role']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">NIM / NIP *</label>
                    <input type="text" name="nim_nip" required placeholder="Contoh: 2401001"
                        value="<?= htmlspecialchars($_POST['nim_nip'] ?? '') ?>"
                        class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:border-indigo-500">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                <input type="text" name="nama_lengkap" required placeholder="Nama lengkap sesuai KTM / kartu pegawai"
                    value="<?= htmlspecialchars($_POST['nama_lengkap'] ?? '') ?>"
                    class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:border-indigo-500">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Email Kampus *</label>
                    <input type="email" name="email_kampus" required placeholder="nama@kampus.ac.id"
                        value="<?= htmlspecialchars($_POST['email_kampus'] ?? '') ?>"
                        class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:border-indigo-500">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">No. HP / WhatsApp</label>
                    <input type="text" name="no_hp" placeholder="0812xxxxxxxx"
                        value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>"
                        class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:border-indigo-500">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Username Login *</label>
                <input type="text" name="username" required placeholder="Huruf kecil tanpa spasi, misal: mhs_budi"
                    value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                    class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:border-indigo-500">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kata Sandi (Min. 6 Karakter) *</label>
                    <input type="password" name="password" required minlength="6" placeholder="••••••••"
                        class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:border-indigo-500">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Ulangi Kata Sandi *</label>
                    <input type="password" name="konfirmasi_password" required minlength="6" placeholder="••••••••"
                        class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:border-indigo-500">
                </div>
            </div>

            <button type="submit"
                class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg shadow-sm transition">
                Daftar Sekarang
            </button>
        </form>

        <div class="mt-6 pt-4 border-t border-slate-100 text-center text-xs text-slate-500">
            Sudah memiliki akun SPARK?
            <a href="login.php" class="text-indigo-600 font-semibold hover:underline">Masuk di sini</a>
        </div>
    </div>

</body>

</html>