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
$sukses_detail = null;

// Ambil daftar peran khusus level 'User' (Mahasiswa & Dosen)
$role_user_list = $pdo->query("
    SELECT id_role, nama_role
    FROM role
    WHERE level_akses = 'User'
    ORDER BY id_role DESC
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_role = (int) ($_POST['id_role'] ?? 0);
    $nim_nip = trim($_POST['nim_nip'] ?? '');
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $email_kampus = trim($_POST['email_kampus'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $username = strtolower(trim($_POST['username'] ?? ''));
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';

    // Validasi input dasar
    if ($nim_nip === '' || $nama_lengkap === '' || $email_kampus === '' || $username === '' || $password === '') {
        $error = 'Semua kolom wajib bertanda (*) harus diisi.';
    } elseif (strlen($nim_nip) < 5) {
        $error = 'NIM / NIP minimal terdiri dari 5 digit.';
    } elseif (!filter_var($email_kampus, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email kampus tidak valid.';
    } elseif (!preg_match('/^[a-z0-9._-]+$/', $username)) {
        $error = 'Username hanya boleh berisi huruf kecil, angka, titik, garis bawah (_), atau tanda hubung (-).';
    } elseif (strlen($password) < 5) {
        $error = 'Kata sandi minimal terdiri dari 5 karakter.';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi kata sandi tidak cocok.';
    } else {
        // Pastikan peran yang dipilih benar-benar ber-level 'User'
        $stmtRole = $pdo->prepare("SELECT id_role, nama_role FROM role WHERE id_role = ? AND level_akses = 'User' LIMIT 1");
        $stmtRole->execute([$id_role]);
        $role_valid = $stmtRole->fetch();

        if (!$role_valid) {
            $error = 'Pilihan peran civitas tidak valid.';
        } else {
            try {
                // Cek duplikasi spesifik pada NIM/NIP, Email, atau Username
                $stmtCek = $pdo->prepare("
                    SELECT nim_nip, email_kampus, username
                    FROM pengguna
                    WHERE nim_nip = ? OR email_kampus = ? OR username = ?
                    LIMIT 1
                ");
                $stmtCek->execute([$nim_nip, $email_kampus, $username]);
                $duplikat = $stmtCek->fetch();

                if ($duplikat) {
                    if ($duplikat['nim_nip'] === $nim_nip) {
                        $error = 'NIM / NIP tersebut sudah terdaftar di sistem SPARK.';
                    } elseif (strtolower($duplikat['email_kampus']) === strtolower($email_kampus)) {
                        $error = 'Email kampus tersebut sudah digunakan oleh akun lain.';
                    } else {
                        $error = 'Username tersebut sudah dipakai, silakan pilih username lain.';
                    }
                } else {
                    $pdo->beginTransaction();

                    // 1. Simpan data akun ke tabel pengguna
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

                    // 2. Tetapkan peran pada tabel pengguna_role
                    $stmtInsRole = $pdo->prepare("
                        INSERT INTO pengguna_role (id_pengguna, id_role, tanggal_ditetapkan)
                        VALUES (?, ?, CURDATE())
                    ");
                    $stmtInsRole->execute([$id_pengguna_baru, $id_role]);

                    $pdo->commit();

                    $sukses_detail = [
                        'nama_lengkap' => $nama_lengkap,
                        'nim_nip' => $nim_nip,
                        'username' => $username,
                        'nama_role' => $role_valid['nama_role'],
                    ];
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = 'Pendaftaran gagal diproses: ' . $e->getMessage();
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
    <title>Daftar Akun — SPARK Portal Sarpras</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #8f0909;
        }
        .bg-wave-crimson {
            background: radial-gradient(circle at 18% 22%, #a80d0d 0%, #8b0808 48%, #730505 100%);
        }
    </style>
</head>
<body class="min-h-screen bg-wave-crimson text-white flex flex-col justify-between relative overflow-x-hidden">

    <!-- Lapisan Gelombang SVG Halus di Latar Belakang -->
    <div class="fixed inset-0 pointer-events-none overflow-hidden z-0">
        <svg class="w-full h-full object-cover opacity-35" viewBox="0 0 1440 900" fill="none" preserveAspectRatio="none">
            <path d="M-120 220C180 120 420 340 760 250C1100 160 1280 -20 1560 80V920H-120V220Z" fill="#a80e0e"/>
            <path d="M-80 560C260 440 520 690 880 570C1180 470 1340 310 1540 390V920H-80V560Z" fill="#6b0404"/>
        </svg>
    </div>

    <!-- KONTEN UTAMA -->
    <main class="relative z-10 flex-1 flex items-center justify-center px-5 sm:px-10 py-8">
        <div class="w-full max-w-5xl flex flex-col lg:flex-row items-center justify-between gap-10 lg:gap-14">

            <!-- SISI KIRI: HEADLINE & INFORMASI PORTAL (Tampil di Desktop) -->
            <div class="hidden lg:block w-full lg:w-5/12 text-left">
                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/20 text-xs font-bold text-[#FBBF24] mb-5">
                    <span class="w-2 h-2 rounded-full bg-[#FBBF24]"></span>
                    Registrasi Civitas Akademika
                </span>

                <h1 class="text-4xl xl:text-[46px] font-extrabold tracking-tight leading-[1.14] mb-5">
                    <span class="text-[#FBBF24] block">Buat akun SPARK.</span>
                    <span class="text-white block mt-1">Akses layanan</span>
                    <span class="text-white block">sarpras lebih cepat.</span>
                </h1>

                <p class="text-sm text-white/85 leading-relaxed mb-7">
                    Daftarkan identitas Mahasiswa atau Dosen Anda untuk memeriksa ketersediaan ruangan, mengajukan peminjaman inventaris barang, serta memantau status pengaduan fasilitas prodi.
                </p>

                <div class="space-y-3 text-xs text-white/90">
                    <div class="flex items-center gap-3">
                        <span class="w-7 h-7 rounded-full bg-white/12 border border-white/20 flex items-center justify-center text-[#FBBF24] font-bold flex-shrink-0">1</span>
                        <span>Cek jadwal ruangan kelas &amp; laboratorium secara real-time</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="w-7 h-7 rounded-full bg-white/12 border border-white/20 flex items-center justify-center text-[#FBBF24] font-bold flex-shrink-0">2</span>
                        <span>Ajukan peminjaman barang &amp; pantau persetujuan berjenjang</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="w-7 h-7 rounded-full bg-white/12 border border-white/20 flex items-center justify-center text-[#FBBF24] font-bold flex-shrink-0">3</span>
                        <span>Laporkan kendala fasilitas langsung ke tim helpdesk sarpras</span>
                    </div>
                </div>
            </div>

            <!-- SISI KANAN: KARTU PUTIH REGISTRASI -->
            <div class="w-full max-w-[470px] bg-white text-slate-800 rounded-[28px] shadow-[0_24px_60px_rgba(0,0,0,0.42)] px-6 py-7 sm:px-8 sm:py-8">

                <!-- LOGO MERAH KHAS DI BAGIAN ATAS KARTU -->
                <div class="flex flex-col items-center mb-6">
                    <div class="bg-[#DC0808] text-white px-8 py-3 rounded-tl-[20px] rounded-br-[20px] rounded-tr-[6px] rounded-bl-[6px] shadow-md shadow-red-600/25 select-none">
                        <span class="text-2xl sm:text-3xl font-extrabold tracking-wider block leading-none">SPARK</span>
                    </div>
                    <h2 class="text-base font-extrabold text-slate-800 mt-3.5">Pendaftaran Akun Baru</h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">Khusus Mahasiswa &amp; Dosen Program Studi</p>
                </div>

                <!-- Notifikasi Error -->
                <?php if ($error): ?>
                        <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs leading-relaxed">
                            <?= htmlspecialchars($error) ?>
                        </div>
                <?php endif; ?>

                <?php if ($sukses_detail): ?>
                        <!-- TAMPILAN BERHASIL DAFTAR -->
                        <div class="p-5 rounded-2xl bg-emerald-50/90 border border-emerald-200 text-emerald-950 space-y-3.5">
                            <div class="flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-full bg-emerald-600 text-white flex items-center justify-center flex-shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </span>
                                <div>
                                    <p class="font-extrabold text-sm text-emerald-900">Akun Berhasil Didaftarkan!</p>
                                    <p class="text-[11px] text-emerald-700">Status akun Anda langsung aktif dan siap digunakan.</p>
                                </div>
                            </div>

                            <div class="p-3.5 rounded-xl bg-white border border-emerald-200/80 text-xs space-y-1.5">
                                <div class="flex justify-between gap-2">
                                    <span class="text-slate-500">Nama Lengkap</span>
                                    <span class="font-bold text-slate-800 text-right"><?= htmlspecialchars($sukses_detail['nama_lengkap']) ?></span>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <span class="text-slate-500">Peran Civitas</span>
                                    <span class="font-bold text-[#DC0808]"><?= htmlspecialchars($sukses_detail['nama_role']) ?></span>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <span class="text-slate-500">NIM / NIP</span>
                                    <span class="font-mono font-bold text-slate-800"><?= htmlspecialchars($sukses_detail['nim_nip']) ?></span>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <span class="text-slate-500">Username</span>
                                    <span class="font-mono font-bold text-slate-800"><?= htmlspecialchars($sukses_detail['username']) ?></span>
                                </div>
                            </div>

                            <a href="login.php"
                               class="w-full py-2.5 px-5 rounded-full bg-[#DC0808] hover:bg-[#B80606] text-white font-bold text-sm transition shadow-md shadow-red-600/20 flex items-center justify-center gap-2">
                                <span>Masuk ke Portal SPARK</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                <?php else: ?>
                        <!-- FORM REGISTRASI -->
                        <form method="POST" class="space-y-3.5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="id_role" class="block text-xs font-bold text-slate-700 mb-1">
                                        Peran Civitas <span class="text-[#DC0808]">*</span>
                                    </label>
                                    <select id="id_role" name="id_role" required
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 bg-[#EEF4FF]/60 focus:bg-white text-sm text-slate-900 focus:outline-none focus:border-[#DC0808] focus:ring-2 focus:ring-red-600/15 transition">
                                        <?php foreach ($role_user_list as $rl): ?>
                                                <option value="<?= $rl['id_role'] ?>" <?= (isset($_POST['id_role']) && (int) $_POST['id_role'] === (int) $rl['id_role']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($rl['nama_role']) ?>
                                                </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div>
                                    <label for="nim_nip" class="block text-xs font-bold text-slate-700 mb-1">
                                        NIM / NIP <span class="text-[#DC0808]">*</span>
                                    </label>
                                    <input type="text" id="nim_nip" name="nim_nip" required minlength="5"
                                           value="<?= htmlspecialchars($_POST['nim_nip'] ?? '') ?>"
                                           placeholder="Contoh: 230101015"
                                           class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 bg-[#EEF4FF]/60 focus:bg-white text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-[#DC0808] focus:ring-2 focus:ring-red-600/15 transition">
                                </div>
                            </div>

                            <div>
                                <label for="nama_lengkap" class="block text-xs font-bold text-slate-700 mb-1">
                                    Nama Lengkap <span class="text-[#DC0808]">*</span>
                                </label>
                                <input type="text" id="nama_lengkap" name="nama_lengkap" required
                                       value="<?= htmlspecialchars($_POST['nama_lengkap'] ?? '') ?>"
                                       placeholder="Nama lengkap sesuai identitas kampus"
                                       class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 bg-[#EEF4FF]/60 focus:bg-white text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-[#DC0808] focus:ring-2 focus:ring-red-600/15 transition">
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="email_kampus" class="block text-xs font-bold text-slate-700 mb-1">
                                        Email Kampus <span class="text-[#DC0808]">*</span>
                                    </label>
                                    <input type="email" id="email_kampus" name="email_kampus" required
                                           value="<?= htmlspecialchars($_POST['email_kampus'] ?? '') ?>"
                                           placeholder="nama@kampus.ac.id"
                                           class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 bg-[#EEF4FF]/60 focus:bg-white text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-[#DC0808] focus:ring-2 focus:ring-red-600/15 transition">
                                </div>

                                <div>
                                    <label for="no_hp" class="block text-xs font-bold text-slate-700 mb-1">
                                        No. HP / WhatsApp
                                    </label>
                                    <input type="text" id="no_hp" name="no_hp"
                                           value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>"
                                           placeholder="0812xxxxxxxx"
                                           class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 bg-[#EEF4FF]/60 focus:bg-white text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-[#DC0808] focus:ring-2 focus:ring-red-600/15 transition">
                                </div>
                            </div>

                            <div>
                                <label for="username" class="block text-xs font-bold text-slate-700 mb-1">
                                    Username Login <span class="text-[#DC0808]">*</span>
                                </label>
                                <input type="text" id="username" name="username" required
                                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                                       placeholder="Huruf kecil tanpa spasi, misal: mhs_rizky"
                                       class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 bg-[#EEF4FF]/60 focus:bg-white text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-[#DC0808] focus:ring-2 focus:ring-red-600/15 transition">
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="password" class="block text-xs font-bold text-slate-700 mb-1">
                                        Kata Sandi <span class="text-[#DC0808]">*</span>
                                    </label>
                                    <div class="flex items-stretch rounded-lg border border-slate-300 bg-[#EEF4FF]/60 focus-within:bg-white focus-within:border-[#DC0808] focus-within:ring-2 focus-within:ring-red-600/15 overflow-hidden transition">
                                        <input type="password" id="password" name="password" required minlength="5"
                                               placeholder="Min. 5 karakter"
                                               class="w-full px-3 py-2.5 bg-transparent text-sm text-slate-900 placeholder-slate-400 focus:outline-none">
                                        <button type="button" data-toggle-target="password" aria-label="Tampilkan kata sandi"
                                                class="btn-toggle-pass px-3 flex items-center justify-center border-l border-slate-200 bg-white text-slate-500 hover:text-slate-800 transition">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </button>
                                    </div>
                                </div>

                                <div>
                                    <label for="konfirmasi_password" class="block text-xs font-bold text-slate-700 mb-1">
                                        Ulangi Sandi <span class="text-[#DC0808]">*</span>
                                    </label>
                                    <div class="flex items-stretch rounded-lg border border-slate-300 bg-[#EEF4FF]/60 focus-within:bg-white focus-within:border-[#DC0808] focus-within:ring-2 focus-within:ring-red-600/15 overflow-hidden transition">
                                        <input type="password" id="konfirmasi_password" name="konfirmasi_password" required minlength="5"
                                               placeholder="Ketik ulang"
                                               class="w-full px-3 py-2.5 bg-transparent text-sm text-slate-900 placeholder-slate-400 focus:outline-none">
                                        <button type="button" data-toggle-target="konfirmasi_password" aria-label="Tampilkan konfirmasi kata sandi"
                                                class="btn-toggle-pass px-3 flex items-center justify-center border-l border-slate-200 bg-white text-slate-500 hover:text-slate-800 transition">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Indikator Validasi Kata Sandi Real-Time -->
                            <p id="passFeedback" class="text-[11px] text-slate-500 min-h-[16px]">
                                Gunakan minimal 5 karakter untuk kata sandi akun Anda.
                            </p>

                            <div class="pt-1">
                                <button type="submit"
                                        class="w-full py-2.5 px-5 rounded-full bg-[#DC0808] hover:bg-[#B80606] active:bg-[#990505] text-white font-bold text-sm transition shadow-md shadow-red-600/20">
                                    Daftar Sekarang
                                </button>
                            </div>
                        </form>

                        <!-- PEMBATAS & TOMBOL KEMBALI KE LOGIN -->
                        <div class="my-4 border-t border-slate-200"></div>

                        <div class="text-center">
                            <p class="text-[11px] text-slate-500 mb-2">Sudah memiliki akun SPARK?</p>
                            <a href="login.php"
                               class="w-full py-2.5 px-4 rounded-full border border-slate-300 hover:border-[#DC0808] hover:bg-red-50/40 text-[#DC0808] font-bold text-xs transition flex items-center justify-center gap-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                                </svg>
                                <span>Masuk ke Akun yang Ada</span>
                            </a>
                        </div>
                <?php endif; ?>

                <!-- KOTAK PERINGATAN KEAMANAN BAWAH -->
                <div class="mt-4 py-2.5 px-3 rounded-xl bg-slate-100 text-slate-600 text-[11px] flex items-center justify-center gap-2">
                    <svg class="w-4 h-4 text-[#DC0808] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                    <span>Gunakan NIM/NIP dan email kampus resmi yang aktif.</span>
                </div>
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
        // Toggle lihat / sembunyikan kata sandi pada kedua kolom
        document.querySelectorAll('.btn-toggle-pass').forEach((btn) => {
            btn.addEventListener('click', () => {
                const targetId = btn.getAttribute('data-toggle-target');
                const input = document.getElementById(targetId);
                if (!input) return;

                const isPassword = input.getAttribute('type') === 'password';
                input.setAttribute('type', isPassword ? 'text' : 'password');
                btn.classList.toggle('text-[#DC0808]', isPassword);
            });
        });

        // Indikator validasi panjang & kecocokan kata sandi secara langsung
        const passInput = document.getElementById('password');
        const confInput = document.getElementById('konfirmasi_password');
        const feedback  = document.getElementById('passFeedback');

        function cekKecocokanSandi() {
            if (!passInput || !confInput || !feedback) return;
            const p1 = passInput.value;
            const p2 = confInput.value;

            if (p1.length === 0 && p2.length === 0) {
                feedback.textContent = 'Gunakan minimal 5 karakter untuk kata sandi akun Anda.';
                feedback.className = 'text-[11px] text-slate-500 min-h-[16px]';
            } else if (p1.length < 5) {
                feedback.textContent = 'Kata sandi masih kurang dari 5 karakter (' + p1.length + '/5).';
                feedback.className = 'text-[11px] font-semibold text-amber-600 min-h-[16px]';
            } else if (p2.length > 0 && p1 !== p2) {
                feedback.textContent = 'Konfirmasi kata sandi belum cocok.';
                feedback.className = 'text-[11px] font-semibold text-[#DC0808] min-h-[16px]';
            } else if (p2.length > 0 && p1 === p2) {
                feedback.textContent = 'Kata sandi valid dan cocok.';
                feedback.className = 'text-[11px] font-semibold text-emerald-600 min-h-[16px]';
            } else {
                feedback.textContent = 'Panjang kata sandi memenuhi syarat. Silakan ulangi sandi di sebelah kanan.';
                feedback.className = 'text-[11px] font-medium text-slate-600 min-h-[16px]';
            }
        }

        if (passInput && confInput) {
            passInput.addEventListener('input', cekKecocokanSandi);
            confInput.addEventListener('input', cekKecocokanSandi);
        }
    </script>
</body>
</html>