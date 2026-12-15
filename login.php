<?php
session_start();

// Otomatis menyesuaikan lokasi file koneksi (config/koneksi.php atau koneksi.php)
if (file_exists(__DIR__ . '/config/koneksi.php')) {
    require_once __DIR__ . '/config/koneksi.php';
} else {
    require_once __DIR__ . '/koneksi.php';
}

if (isset($_SESSION['id_pengguna'])) {
    header("Location: index.php");
    exit;
}

$error = '';
$info = '';

if (isset($_GET['pesan'])) {
    if ($_GET['pesan'] === 'logout') {
        $info = 'Anda berhasil keluar dari sistem SPARK.';
    } elseif ($_GET['pesan'] === 'register_sukses' || $_GET['pesan'] === 'daftar_sukses') {
        $info = 'Pendaftaran akun berhasil! Silakan masuk menggunakan NIM/NIP dan kata sandi Anda.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_input = trim($_POST['username'] ?? '');
    $password_input = $_POST['password'] ?? '';
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $user_agent = substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 250);

    // Cari pengguna berdasarkan NIM/NIP, username, atau email kampus
    $stmt = $pdo->prepare("
        SELECT p.*, r.id_role, r.nama_role, r.level_akses
        FROM pengguna p
        JOIN pengguna_role pr ON p.id_pengguna = pr.id_pengguna
        JOIN role r ON pr.id_role = r.id_role
        WHERE p.nim_nip = ? OR p.username = ? OR p.email_kampus = ?
        ORDER BY r.id_role ASC
        LIMIT 1
    ");
    $stmt->execute([$username_input, $username_input, $username_input]);
    $user = $stmt->fetch();

    if ($user) {
        if (password_verify($password_input, $user['password_hash'])) {
            if ($user['status_akun'] !== 'Aktif') {
                $error = "Akun Anda berstatus <strong>" . htmlspecialchars($user['status_akun']) . "</strong>. Silakan hubungi Admin Prodi.";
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
            $error = "NIM/NIP, username, atau kata sandi salah.";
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
    <title>Masuk — SPARK Portal Sarpras</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #8f0909;
        }

        /* Pola gelombang latar merah marun */
        .bg-wave-crimson {
            background: radial-gradient(circle at 18% 22%, #a80d0d 0%, #8b0808 48%, #730505 100%);
        }
    </style>
</head>

<body class="min-h-screen bg-wave-crimson text-white flex flex-col justify-between relative overflow-x-hidden">

    <!-- Lapisan Gelombang SVG Halus di Latar Belakang -->
    <div class="fixed inset-0 pointer-events-none overflow-hidden z-0">
        <svg class="w-full h-full object-cover opacity-35" viewBox="0 0 1440 900" fill="none"
            preserveAspectRatio="none">
            <path d="M-120 220C180 120 420 340 760 250C1100 160 1280 -20 1560 80V920H-120V220Z" fill="#a80e0e" />
            <path d="M-80 560C260 440 520 690 880 570C1180 470 1340 310 1540 390V920H-80V560Z" fill="#6b0404" />
        </svg>
    </div>

    <!-- KONTEN UTAMA (TENGAH) -->
    <main class="relative z-10 flex-1 flex items-center justify-center px-5 sm:px-10 py-8 sm:py-10">
        <div
            class="w-full max-w-5xl flex flex-col lg:flex-row items-center justify-center lg:justify-between gap-10 lg:gap-16">

            <!-- SISI KIRI: HEADLINE & DESKRIPSI (Dihapus/Disembunyikan pada tampilan mobile) -->
            <div class="hidden lg:block lg:w-1/2 text-left">
                <h1 class="text-5xl xl:text-[52px] font-extrabold tracking-tight leading-[1.12] mb-6">
                    <span class="text-[#FBBF24] block">Satu portal prodi.</span>
                    <span class="text-white block mt-1">Untuk semua</span>
                    <span class="text-white block">layanan sarpras.</span>
                </h1>

                <p class="text-base text-white/90 leading-relaxed max-w-md font-normal">
                    <strong class="font-semibold text-white">SPARK</strong> membantu mahasiswa, dosen, dan pengelola
                    laboratorium mengakses layanan peminjaman ruangan, inventaris barang, serta pengaduan fasilitas
                    dalam satu sistem terpadu.
                </p>
            </div>

            <!-- SISI KANAN: KARTU PUTIH LOGIN -->
            <div
                class="w-full max-w-[400px] bg-white text-slate-800 rounded-[28px] shadow-[0_24px_60px_rgba(0,0,0,0.42)] px-6 py-7 sm:px-8 sm:py-9">

                <!-- LOGO MERAH KHAS DI BAGIAN ATAS KARTU -->
                <div class="flex justify-center mb-7">
                    <div
                        class="bg-[#DC0808] text-white px-9 py-3.5 rounded-tl-[22px] rounded-br-[22px] rounded-tr-[6px] rounded-bl-[6px] shadow-md shadow-red-600/25 select-none">
                        <span class="text-3xl font-extrabold tracking-wider block leading-none">SPARK</span>
                    </div>
                </div>

                <!-- Notifikasi Error / Info -->
                <?php if ($error): ?>
                    <div
                        class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs leading-relaxed">
                        <?= $error ?>
                    </div>
                <?php endif; ?>

                <?php if ($info): ?>
                    <div
                        class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs leading-relaxed">
                        <?= htmlspecialchars($info) ?>
                    </div>
                <?php endif; ?>

                <!-- FORM MASUK -->
                <form method="POST" class="space-y-4">
                    <div>
                        <label for="username" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Akun SPARK (NIM / NIP / Username)
                        </label>
                        <input type="text" id="username" name="username" required autofocus
                            value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                            placeholder="Contoh: 230101001 atau admin_prodi"
                            class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 bg-[#EEF4FF]/60 focus:bg-white text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-[#DC0808] focus:ring-2 focus:ring-red-600/15 transition">
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Kata sandi
                        </label>
                        <div
                            class="flex items-stretch rounded-lg border border-slate-300 bg-[#EEF4FF]/60 focus-within:bg-white focus-within:border-[#DC0808] focus-within:ring-2 focus-within:ring-red-600/15 overflow-hidden transition">
                            <input type="password" id="password" name="password" required placeholder="••••••••"
                                class="w-full px-3.5 py-2.5 bg-transparent text-sm text-slate-900 placeholder-slate-400 focus:outline-none">
                            <button type="button" id="togglePassword" aria-label="Tampilkan kata sandi"
                                class="px-3.5 flex items-center justify-center border-l border-slate-200 bg-white text-slate-500 hover:text-slate-800 transition">
                                <svg id="iconEye" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit"
                            class="w-full py-2.5 px-5 rounded-full bg-[#DC0808] hover:bg-[#B80606] active:bg-[#990505] text-white font-bold text-sm transition shadow-md shadow-red-600/20">
                            Masuk
                        </button>
                    </div>
                </form>

                <!-- PEMBATAS & TOMBOL DAFTAR AKUN -->
                <div class="my-5 border-t border-slate-200"></div>

                <div class="text-center">
                    <p class="text-[11px] text-slate-500 mb-2.5">Mahasiswa atau Dosen belum memiliki akun?</p>
                    <a href="register.php"
                        class="w-full py-2.5 px-4 rounded-full border border-slate-300 hover:border-[#DC0808] hover:bg-red-50/40 text-[#DC0808] font-bold text-xs transition flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                        </svg>
                        <span>Daftar Akun Baru</span>
                    </a>
                </div>

                <!-- KOTAK PERINGATAN KEAMANAN BAWAH -->
                <div
                    class="mt-4 py-2.5 px-3 rounded-xl bg-slate-100 text-slate-600 text-[11px] flex items-center justify-center gap-2">
                    <svg class="w-4 h-4 text-[#DC0808] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    <span>Jangan bagikan kata sandi atau akun SPARK Anda.</span>
                </div>

                <!-- Laci Kredensial Demo (Opsional untuk pengujian) -->
                <details class="mt-3 text-[11px] text-slate-400 text-center">
                    <summary class="cursor-pointer hover:text-slate-600 transition">Lihat akun uji coba</summary>
                    <div
                        class="mt-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-left text-slate-600 grid grid-cols-2 gap-2">
                        <div>
                            <span class="font-bold text-[#DC0808] block">Admin Prodi</span>
                            <span>User: <code>admin_prodi</code></span><br>
                            <span>Sandi: <code>19001</code></span>
                        </div>
                        <div>
                            <span class="font-bold text-slate-800 block">Mahasiswa</span>
                            <span>User: <code>mhs_andi</code></span><br>
                            <span>Sandi: <code>23001</code></span>
                        </div>
                    </div>
                </details>
            </div>

        </div>
    </main>

    <!-- FOOTER BAWAH -->
    <footer class="relative z-10 max-w-5xl w-full mx-auto px-6 pb-5">
        <div class="border-t border-white/15 pt-4 text-center text-[11px] text-white/75">
            &copy; <?= date('Y') ?> SPARK — Smart Portal for Asset Reservation &amp; Keeping
        </div>
    </footer>

    <script>
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');

        if (togglePassword && passwordInput) {
            togglePassword.addEventListener('click', () => {
                const isPassword = passwordInput.getAttribute('type') === 'password';
                passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                togglePassword.classList.toggle('text-[#DC0808]', isPassword);
            });
        }
    </script>
</body>

</html>