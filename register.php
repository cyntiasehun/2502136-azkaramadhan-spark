<?php
session_start();
if (isset($_SESSION['id_pengguna'])) {
    header('Location: index.php');
    exit;
}

date_default_timezone_set('Asia/Jakarta');

$file_koneksi = file_exists(__DIR__ . '/config/koneksi.php')
    ? __DIR__ . '/config/koneksi.php'
    : __DIR__ . '/config/database.php';
require_once $file_koneksi;

$pdo->exec("SET time_zone = '+07:00'");

$pesan_sukses = '';
$pesan_error = '';

// Ambil daftar role khusus level 'User' (Mahasiswa & Dosen)
$role_user_list = $pdo->query("
    SELECT id_role, nama_role, deskripsi
    FROM role
    WHERE level_akses = 'User'
    ORDER BY id_role DESC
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

    if ($nim_nip === '' || $nama_lengkap === '' || $email_kampus === '' || $no_hp === '' || $username === '' || $password === '') {
        $pesan_error = 'Semua kolom wajib bertanda (*) harus diisi dengan lengkap.';
    } elseif (strlen($nim_nip) < 5) {
        $pesan_error = 'NIM / NIP minimal terdiri dari 5 karakter.';
    } elseif (!preg_match('/^[a-z0-9._-]+$/', $username)) {
        $pesan_error = 'Username hanya boleh berisi huruf kecil, angka, titik (.), garis bawah (_), atau tanda hubung (-) tanpa spasi.';
    } elseif (!filter_var($email_kampus, FILTER_VALIDATE_EMAIL)) {
        $pesan_error = 'Format email kampus tidak valid.';
    } elseif (strlen($password) < 5) {
        $pesan_error = 'Kata sandi minimal terdiri dari 5 karakter.';
    } elseif ($password !== $konfirmasi) {
        $pesan_error = 'Konfirmasi kata sandi tidak cocok.';
    } else {
        // Pastikan id_role benar-benar ber-level 'User' (anti manipulasi form)
        $stmtRole = $pdo->prepare("SELECT id_role, nama_role FROM role WHERE id_role = ? AND level_akses = 'User' LIMIT 1");
        $stmtRole->execute([$id_role]);
        $role_valid = $stmtRole->fetch();

        if (!$role_valid) {
            $pesan_error = 'Pilihan peran civitas tidak valid.';
        } else {
            try {
                // Cek duplikasi NIM/NIP, Email, atau Username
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
                        $pesan_error = 'NIM / NIP tersebut sudah terdaftar di sistem SPARK.';
                    } elseif (strtolower($duplikat['email_kampus']) === strtolower($email_kampus)) {
                        $pesan_error = 'Email kampus tersebut sudah digunakan oleh akun lain.';
                    } else {
                        $pesan_error = 'Username tersebut sudah digunakan. Silakan pilih username lain.';
                    }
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
                        $no_hp
                    ]);
                    $id_pengguna_baru = (int) $pdo->lastInsertId();

                    // 2. Hubungkan akun dengan role pada tabel pengguna_role
                    $stmtInsRole = $pdo->prepare("
                        INSERT INTO pengguna_role (id_pengguna, id_role, tanggal_ditetapkan)
                        VALUES (?, ?, CURDATE())
                    ");
                    $stmtInsRole->execute([$id_pengguna_baru, $id_role]);

                    $pdo->commit();
                    $pesan_sukses = 'Akun ' . $role_valid['nama_role'] . ' atas nama ' . $nama_lengkap . ' (@' . $username . ') berhasil dibuat!';
                    $_POST = [];
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $pesan_error = 'Terjadi kesalahan saat menyimpan data pendaftaran: ' . $e->getMessage();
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
    <title>Registrasi Akun Baru — SPARK Sarpras</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
    </style>
</head>

<body
    class="min-h-screen bg-gradient-to-br from-[#570303] via-[#8f0909] to-[#b80b0b] text-white relative overflow-x-hidden flex flex-col justify-between">

    <!-- Lapisan Dekorasi Kurva Gelombang Halus -->
    <div class="pointer-events-none fixed inset-0 overflow-hidden z-0">
        <div class="absolute -top-24 -left-24 w-96 h-96 rounded-full bg-[#DC0808]/30 blur-3xl"></div>
        <div class="absolute bottom-0 right-0 w-[34rem] h-[34rem] rounded-full bg-black/25 blur-3xl"></div>
        <svg class="absolute bottom-0 left-0 w-full h-56 text-black/15" viewBox="0 0 1440 320"
            preserveAspectRatio="none">
            <path fill="currentColor"
                d="M0,224L60,213.3C120,203,240,181,360,186.7C480,192,600,224,720,229.3C840,235,960,213,1080,192C1200,171,1320,149,1380,138.7L1440,128L1440,320L1380,320C1320,320,1200,320,1080,320C960,320,840,320,720,320C600,320,480,320,360,320C240,320,120,320,60,320L0,320Z">
            </path>
        </svg>
    </div>

    <!-- Kontainer Utama Split-Screen -->
    <main class="relative z-10 flex-1 flex items-center justify-center px-4 py-8 sm:px-6 lg:px-10">
        <div class="w-full max-w-6xl grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">

            <!-- SISI KIRI: IDENTITAS & INFORMASI SPARK -->
            <div class="lg:col-span-5 space-y-6 text-left">
                <div>
                    <span
                        class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-black/25 border border-white/15 text-[11px] font-bold uppercase tracking-wider text-[#FBBF24] mb-4">
                        <span class="w-2 h-2 rounded-full bg-[#FBBF24]"></span>
                        Pendaftaran Civitas Prodi
                    </span>

                    <h1 class="text-3xl sm:text-4xl lg:text-[2.6rem] font-extrabold leading-tight tracking-tight">
                        <span class="text-[#FBBF24] block">Buat Akun Baru</span>
                        <span class="text-white block mt-1">Portal Sarpras</span>
                        <span class="text-white block">Program Studi</span>
                    </h1>

                    <p class="text-xs sm:text-sm text-white/80 leading-relaxed mt-4 max-w-md">
                        Daftarkan identitas Anda sebagai <strong class="text-white">Mahasiswa</strong> atau <strong
                            class="text-white">Dosen</strong> untuk mengakses layanan reservasi ruangan, peminjaman
                        inventaris barang, serta pelaporan fasilitas kampus secara terpadu.
                    </p>
                </div>

                <!-- 3 Kartu Ringkasan Manfaat -->
                <div class="space-y-3 pt-1">
                    <div
                        class="p-4 rounded-2xl bg-black/20 border border-white/15 backdrop-blur-xs flex items-start gap-3.5">
                        <div
                            class="w-9 h-9 rounded-xl bg-[#FBBF24]/15 border border-[#FBBF24]/30 text-[#FBBF24] flex items-center justify-center flex-shrink-0 mt-0.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-extrabold text-white">Cek Jadwal &amp; Booking Cepat</h3>
                            <p class="text-[11px] text-white/75 mt-0.5 leading-relaxed">
                                Pantau ketersediaan ruang kelas, laboratorium, dan peralatan secara langsung tanpa
                                bentrok jadwal.
                            </p>
                        </div>
                    </div>

                    <div
                        class="p-4 rounded-2xl bg-black/20 border border-white/15 backdrop-blur-xs flex items-start gap-3.5">
                        <div
                            class="w-9 h-9 rounded-xl bg-[#FBBF24]/15 border border-[#FBBF24]/30 text-[#FBBF24] flex items-center justify-center flex-shrink-0 mt-0.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-extrabold text-white">Persetujuan &amp; Notifikasi Real-Time</h3>
                            <p class="text-[11px] text-white/75 mt-0.5 leading-relaxed">
                                Lacak status verifikasi berkas oleh Laboran hingga persetujuan akhir Kepala Lab dalam
                                satu dasbor.
                            </p>
                        </div>
                    </div>

                    <div
                        class="p-4 rounded-2xl bg-black/20 border border-white/15 backdrop-blur-xs flex items-start gap-3.5">
                        <div
                            class="w-9 h-9 rounded-xl bg-[#FBBF24]/15 border border-[#FBBF24]/30 text-[#FBBF24] flex items-center justify-center flex-shrink-0 mt-0.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-extrabold text-white">Helpdesk &amp; Pengaduan Sarpras</h3>
                            <p class="text-[11px] text-white/75 mt-0.5 leading-relaxed">
                                Kirim tiket laporan kendala ruangan maupun kelengkapan alat lengkap dengan lampiran
                                bukti foto.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SISI KANAN: KARTU FORM REGISTRASI -->
            <div class="lg:col-span-7">
                <div class="bg-white text-slate-800 rounded-3xl shadow-2xl border border-white/20 p-6 sm:p-8 lg:p-9">
                    <!-- Lencana Logo SPARK di Tengah Atas -->
                    <div class="text-center mb-6">
                        <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900">Registrasi Akun Baru</h2>
                        <p class="text-xs text-slate-500 mt-1">
                            Pendaftaran mandiri khusus <strong class="text-slate-700">Mahasiswa</strong> &amp; <strong
                                class="text-slate-700">Dosen</strong> Program Studi
                        </p>
                    </div>

                    <!-- Alert Sukses -->
                    <?php if ($pesan_sukses): ?>
                        <div
                            class="mb-5 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs leading-relaxed">
                            <div class="flex items-start gap-2.5">
                                <svg class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor"
                                    stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <div class="flex-1">
                                    <p class="font-extrabold text-emerald-900">Pendaftaran Berhasil!</p>
                                    <p class="mt-0.5"><?= htmlspecialchars($pesan_sukses) ?></p>
                                    <a href="login.php"
                                        class="mt-3 inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold transition shadow-xs">
                                        <span>Masuk ke Halaman Login</span>
                                        <span>&rarr;</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Alert Error -->
                    <?php if ($pesan_error): ?>
                        <div
                            class="mb-5 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-start gap-2.5">
                            <svg class="w-5 h-5 text-[#DC0808] flex-shrink-0 mt-0.5" fill="none" stroke="currentColor"
                                stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <div>
                                <p class="font-extrabold text-rose-900">Pendaftaran Gagal</p>
                                <p class="mt-0.5"><?= htmlspecialchars($pesan_error) ?></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Form Pendaftaran -->
                    <form method="POST" class="space-y-4 text-xs">
                        <!-- Baris 1: Peran Civitas & NIM/NIP -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label for="id_role" class="block font-bold text-slate-700 mb-1.5">
                                    Peran Civitas <span class="text-[#DC0808]">*</span>
                                </label>
                                <div class="relative">
                                    <span
                                        class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                    </span>
                                    <select id="id_role" name="id_role" required
                                        class="w-full pl-10 pr-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-800 font-semibold focus:outline-none focus:ring-2 focus:ring-[#DC0808]/20 focus:border-[#DC0808] transition">
                                        <?php foreach ($role_user_list as $r): ?>
                                            <option value="<?= $r['id_role'] ?>" <?= (isset($_POST['id_role']) && (int) $_POST['id_role'] === (int) $r['id_role']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($r['nama_role']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label for="nim_nip" class="block font-bold text-slate-700 mb-1.5">
                                    NIM / NIP <span class="text-[#DC0808]">*</span>
                                </label>
                                <div class="relative">
                                    <span
                                        class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />
                                        </svg>
                                    </span>
                                    <input type="text" id="nim_nip" name="nim_nip" required minlength="5"
                                        placeholder="Contoh: 230101099"
                                        value="<?= htmlspecialchars($_POST['nim_nip'] ?? '') ?>"
                                        class="w-full pl-10 pr-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#DC0808]/20 focus:border-[#DC0808] transition">
                                </div>
                            </div>
                        </div>

                        <!-- Baris 2: Nama Lengkap -->
                        <div>
                            <label for="nama_lengkap" class="block font-bold text-slate-700 mb-1.5">
                                Nama Lengkap <span class="text-[#DC0808]">*</span>
                            </label>
                            <div class="relative">
                                <span
                                    class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                </span>
                                <input type="text" id="nama_lengkap" name="nama_lengkap" required
                                    placeholder="Nama lengkap sesuai KTM / kartu pegawai"
                                    value="<?= htmlspecialchars($_POST['nama_lengkap'] ?? '') ?>"
                                    class="w-full pl-10 pr-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#DC0808]/20 focus:border-[#DC0808] transition">
                            </div>
                        </div>

                        <!-- Baris 3: Email Kampus & No. HP -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label for="email_kampus" class="block font-bold text-slate-700 mb-1.5">
                                    Email Kampus <span class="text-[#DC0808]">*</span>
                                </label>
                                <div class="relative">
                                    <span
                                        class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                        </svg>
                                    </span>
                                    <input type="email" id="email_kampus" name="email_kampus" required
                                        placeholder="nama@kampus.ac.id"
                                        value="<?= htmlspecialchars($_POST['email_kampus'] ?? '') ?>"
                                        class="w-full pl-10 pr-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#DC0808]/20 focus:border-[#DC0808] transition">
                                </div>
                            </div>

                            <div>
                                <label for="no_hp" class="block font-bold text-slate-700 mb-1.5">
                                    No. HP / WhatsApp <span class="text-[#DC0808]">*</span>
                                </label>
                                <div class="relative">
                                    <span
                                        class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                        </svg>
                                    </span>
                                    <input type="text" id="no_hp" name="no_hp" required placeholder="0812xxxxxxxx"
                                        value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>"
                                        class="w-full pl-10 pr-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#DC0808]/20 focus:border-[#DC0808] transition">
                                </div>
                            </div>
                        </div>

                        <!-- Baris 4: Username Login -->
                        <div>
                            <label for="username" class="block font-bold text-slate-700 mb-1.5">
                                Username Login <span class="text-[#DC0808]">*</span>
                            </label>
                            <div class="relative">
                                <span
                                    class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 font-bold text-sm pointer-events-none">@</span>
                                <input type="text" id="username" name="username" required
                                    placeholder="Huruf kecil tanpa spasi, misal: mhs_budi"
                                    value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                                    class="w-full pl-9 pr-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#DC0808]/20 focus:border-[#DC0808] transition">
                            </div>
                        </div>

                        <!-- Baris 5: Kata Sandi & Konfirmasi (Dengan Pemisah Vertikal Ikon Mata) -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label for="password" class="block font-bold text-slate-700 mb-1.5">
                                    Kata Sandi <span class="text-[#DC0808]">*</span>
                                </label>
                                <div class="relative flex items-center">
                                    <span class="absolute left-3.5 text-slate-400 pointer-events-none">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                        </svg>
                                    </span>
                                    <input type="password" id="password" name="password" required minlength="5"
                                        oninput="cekValidasiRegister()" placeholder="Min. 5 karakter"
                                        class="w-full pl-10 pr-11 py-2.5 rounded-xl border border-slate-300 text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#DC0808]/20 focus:border-[#DC0808] transition">
                                    <button type="button" onclick="toggleSandiRegister('password', this)"
                                        title="Lihat / Sembunyikan Kata Sandi"
                                        class="absolute right-0 h-full px-3 border-l border-slate-200 text-slate-400 hover:text-[#8f0909] flex items-center justify-center cursor-pointer transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <div>
                                <label for="konfirmasi_password" class="block font-bold text-slate-700 mb-1.5">
                                    Ulangi Kata Sandi <span class="text-[#DC0808]">*</span>
                                </label>
                                <div class="relative flex items-center">
                                    <span class="absolute left-3.5 text-slate-400 pointer-events-none">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                        </svg>
                                    </span>
                                    <input type="password" id="konfirmasi_password" name="konfirmasi_password" required
                                        minlength="5" oninput="cekValidasiRegister()" placeholder="Ketik ulang sandi"
                                        class="w-full pl-10 pr-11 py-2.5 rounded-xl border border-slate-300 text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#DC0808]/20 focus:border-[#DC0808] transition">
                                    <button type="button" onclick="toggleSandiRegister('konfirmasi_password', this)"
                                        title="Lihat / Sembunyikan Kata Sandi"
                                        class="absolute right-0 h-full px-3 border-l border-slate-200 text-slate-400 hover:text-[#8f0909] flex items-center justify-center cursor-pointer transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Indikator Validasi Sandi Real-Time -->
                        <div
                            class="px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 flex flex-wrap items-center gap-4 text-[11px]">
                            <span id="regSyaratPanjang"
                                class="inline-flex items-center gap-1.5 font-semibold text-slate-400 transition">
                                <span id="regDotPanjang" class="w-2 h-2 rounded-full bg-slate-300"></span>
                                Minimal 5 karakter
                            </span>
                            <span id="regSyaratCocok"
                                class="inline-flex items-center gap-1.5 font-semibold text-slate-400 transition">
                                <span id="regDotCocok" class="w-2 h-2 rounded-full bg-slate-300"></span>
                                Konfirmasi kata sandi cocok
                            </span>
                        </div>

                        <!-- Tombol Utama & Sekunder Berbentuk Pil -->
                        <div class="pt-1 space-y-2.5">
                            <button type="submit"
                                class="w-full py-3 px-5 rounded-full bg-gradient-to-r from-[#8f0909] to-[#DC0808] hover:from-[#750606] hover:to-[#b80606] text-white font-extrabold text-xs tracking-wide shadow-md transition cursor-pointer">
                                Daftar Akun Sekarang
                            </button>

                            <a href="login.php"
                                class="block w-full py-2.5 px-5 rounded-full border border-slate-300 hover:border-[#8f0909] hover:bg-rose-50/40 text-slate-700 hover:text-[#8f0909] font-bold text-xs text-center transition">
                                Sudah Punya Akun? Masuk di Sini
                            </a>
                        </div>
                    </form>

                    <!-- Kotak Informasi Keamanan Berikon Perisai -->
                    <div
                        class="mt-5 p-3.5 rounded-2xl bg-rose-50/50 border border-rose-100 flex items-start gap-3 text-[11px] text-slate-600">
                        <div
                            class="w-7 h-7 rounded-xl bg-white border border-rose-200 text-[#8f0909] flex items-center justify-center flex-shrink-0 mt-0.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        </div>
                        <p class="leading-relaxed">
                            Kata sandi dienkripsi menggunakan algoritma <strong class="text-slate-800">bcrypt</strong>.
                            Akun petugas (<strong class="text-slate-800">Laboran</strong>, <strong
                                class="text-slate-800">Kepala Lab</strong>, &amp; <strong class="text-slate-800">Admin
                                Prodi</strong>) hanya dapat dibuat melalui panel manajemen Admin[cite: 5].
                        </p>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <!-- Footer Tipis -->
    <footer class="relative z-10 border-t border-white/10 py-3.5 px-6 text-center text-[11px] text-white/70">
        &copy; <?= date('Y') ?> <strong class="text-white">SPARK</strong> — Smart Portal for Asset Reservation &amp;
        Keeping. Sistem Informasi Sarana &amp; Prasarana Program Studi.
    </footer>

    <script>
        function toggleSandiRegister(inputId, btn) {
            const input = document.getElementById(inputId);
            if (!input) return;

            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            btn.classList.toggle('text-[#8f0909]', isPassword);
            btn.classList.toggle('text-slate-400', !isPassword);
        }

        function cekValidasiRegister() {
            const baru = document.getElementById('password')?.value || '';
            const konf = document.getElementById('konfirmasi_password')?.value || '';

            const elPanjang = document.getElementById('regSyaratPanjang');
            const dotPanjang = document.getElementById('regDotPanjang');
            const elCocok = document.getElementById('regSyaratCocok');
            const dotCocok = document.getElementById('regDotCocok');

            const panjangOk = baru.length >= 5;
            elPanjang.className = `inline-flex items-center gap-1.5 font-semibold transition ${panjangOk ? 'text-emerald-700' : 'text-slate-400'}`;
            dotPanjang.className = `w-2 h-2 rounded-full ${panjangOk ? 'bg-emerald-500' : 'bg-slate-300'}`;

            const cocokOk = baru.length > 0 && baru === konf;
            elCocok.className = `inline-flex items-center gap-1.5 font-semibold transition ${cocokOk ? 'text-emerald-700' : 'text-slate-400'}`;
            dotCocok.className = `w-2 h-2 rounded-full ${cocokOk ? 'bg-emerald-500' : 'bg-slate-300'}`;
        }
    </script>

</body>

</html>