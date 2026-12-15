<?php
session_start();
require_once 'config/koneksi.php';

if (isset($_SESSION['id_pengguna'])) {
    header("Location: index.php");
    exit;
}

$error = '';
$sukses_detail = null;

// Ambil daftar role khusus level User (Mahasiswa / Dosen)
$role_user_list = $pdo->query("SELECT id_role, nama_role FROM role WHERE level_akses = 'User' ORDER BY id_role ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nim_nip = trim($_POST['nim_nip'] ?? '');
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $email_kampus = trim($_POST['email_kampus'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $username = strtolower(trim($_POST['username'] ?? ''));
    $id_role = (int) ($_POST['id_role'] ?? 0);

    // Pastikan role yang dipilih memang ber-level User
    $stmtCekRole = $pdo->prepare("SELECT id_role FROM role WHERE id_role = ? AND level_akses = 'User'");
    $stmtCekRole->execute([$id_role]);

    if (strlen($nim_nip) < 5) {
        $error = 'NIM/NIP minimal terdiri dari 5 digit.';
    } elseif ($nama_lengkap === '' || $email_kampus === '' || $username === '') {
        $error = 'Semua kolom bertanda * wajib diisi.';
    } elseif (!$stmtCekRole->fetch()) {
        $error = 'Pilihan peran tidak valid.';
    } else {
        // Bentuk kata sandi default: 2 digit awal + 3 digit akhir NIM/NIP
        $sandi_default = substr($nim_nip, 0, 2) . substr($nim_nip, -3);
        $hash = password_hash($sandi_default, PASSWORD_DEFAULT);

        try {
            $pdo->beginTransaction();

            // 1. Simpan data pengguna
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
            $stmtInsRole = $pdo->prepare("
                INSERT INTO pengguna_role (id_pengguna, id_role, tanggal_ditetapkan)
                VALUES (?, ?, CURDATE())
            ");
            $stmtInsRole->execute([$id_pengguna_baru, $id_role]);

            $pdo->commit();

            $sukses_detail = [
                'nim_nip' => $nim_nip,
                'username' => $username,
                'password' => $sandi_default,
            ];
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Pendaftaran gagal (NIM/NIP, Email, atau Username sudah terdaftar): ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun — SPARK Sarpras Prodi</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4">
    <div class="w-full max-w-lg bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
        <div class="bg-slate-900 px-8 py-6 text-white">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-600 flex items-center justify-center font-bold text-lg">
                    S
                </div>
                <div>
                    <h1 class="text-xl font-bold tracking-tight">Registrasi Akun SPARK</h1>
                    <p class="text-xs text-slate-400">Pendaftaran Mandiri Mahasiswa &amp; Dosen</p>
                </div>
            </div>
        </div>

        <div class="p-8">
            <?php if ($error): ?>
                <div class="mb-5 p-3.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-sm">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($sukses_detail): ?>
                <div class="p-5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm space-y-3">
                    <p class="font-bold text-base text-emerald-800">Akun Berhasil Didaftarkan!</p>
                    <p class="text-xs text-emerald-700">Gunakan kredensial berikut untuk masuk ke portal SPARK (Anda dapat
                        mengubah kata sandi setelah login):</p>
                    <div class="p-3 rounded-lg bg-white border border-emerald-200 text-xs space-y-1">
                        <p>NIM / NIP: <strong class="font-mono"><?= htmlspecialchars($sukses_detail['nim_nip']) ?></strong>
                        </p>
                        <p>Username: <strong class="font-mono"><?= htmlspecialchars($sukses_detail['username']) ?></strong>
                        </p>
                        <p>Kata Sandi Awal: <strong
                                class="font-mono text-indigo-600"><?= htmlspecialchars($sukses_detail['password']) ?></strong>
                        </p>
                    </div>
                    <a href="login.php"
                        class="block w-full text-center py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-lg text-sm transition">
                        Lanjut ke Halaman Login &rarr;
                    </a>
                </div>
            <?php else: ?>
                <form method="POST" class="space-y-4 text-sm">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Peran Pengguna *</label>
                            <select name="id_role" required
                                class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <?php foreach ($role_user_list as $rl): ?>
                                    <option value="<?= $rl['id_role'] ?>"><?= htmlspecialchars($rl['nama_role']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">NIM / NIP *</label>
                            <input type="text" id="inputNimNip" name="nim_nip" required minlength="5"
                                placeholder="Contoh: 230101015"
                                class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Nama Lengkap *</label>
                        <input type="text" name="nama_lengkap" required placeholder="Nama lengkap sesuai identitas kampus"
                            class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Email Kampus *</label>
                            <input type="email" name="email_kampus" required placeholder="nama@kampus.ac.id"
                                class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">No. HP / WhatsApp</label>
                            <input type="text" name="no_hp" placeholder="0812xxxxxxxx"
                                class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Username *</label>
                        <input type="text" name="username" required placeholder="Contoh: mhs_rizky"
                            class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div class="p-3 rounded-lg bg-indigo-50 border border-indigo-100 text-xs text-indigo-800">
                        Kata sandi awal dibuat otomatis dari <strong>2 digit awal + 3 digit akhir NIM/NIP</strong>:
                        <span id="previewSandi" class="font-mono font-bold text-indigo-700 ml-1">-</span>
                    </div>

                    <button type="submit"
                        class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-lg transition shadow-sm">
                        Daftar Sekarang
                    </button>
                </form>

                <div class="mt-5 pt-4 border-t border-slate-100 text-center text-xs text-slate-500">
                    Sudah memiliki akun?
                    <a href="login.php" class="text-indigo-600 font-semibold hover:underline">Masuk di sini</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        const inputNim = document.getElementById('inputNimNip');
        const previewSandi = document.getElementById('previewSandi');
        if (inputNim && previewSandi) {
            inputNim.addEventListener('input', () => {
                const val = inputNim.value.trim();
                previewSandi.textContent = val.length >= 5 ? (val.slice(0, 2) + val.slice(-3)) : '-';
            });
        }
    </script>
</body>

</html>