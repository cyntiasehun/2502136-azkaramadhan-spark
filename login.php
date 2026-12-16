<?php
session_start();
require_once 'config/koneksi.php';

if (isset($_SESSION['id_pengguna'])) {
    header("Location: index.php");
    exit;
}

$error = '';
$info = '';

if (isset($_GET['pesan'])) {
    if ($_GET['pesan'] === 'logout') {
        $info = 'Anda berhasil keluar dari sistem.';
    } elseif ($_GET['pesan'] === 'registrasi_sukses') {
        $info = 'Pendaftaran berhasil! Masuk menggunakan NIM/NIP dan kata sandi default (2 digit awal + 3 digit akhir NIM/NIP).';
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
        ORDER BY FIELD(r.level_akses, 'Admin', 'User'), r.id_role ASC
        LIMIT 1
    ");
    $stmt->execute([$username_input, $username_input, $username_input]);
    $user = $stmt->fetch();

    if ($user) {
        if (password_verify($password_input, $user['password_hash'])) {
            if ($user['status_akun'] !== 'Aktif') {
                $error = "Akun Anda berstatus <strong>" . htmlspecialchars($user['status_akun']) . "</strong>. Hubungi Admin Prodi.";
            } else {
                session_regenerate_id(true);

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

                // 3. Ambil seluruh role dan kode_permission dari role_permission
                $stmtRoles = $pdo->prepare("
                    SELECT r.nama_role
                    FROM pengguna_role pr
                    JOIN role r ON pr.id_role = r.id_role
                    WHERE pr.id_pengguna = ?
                    ORDER BY r.id_role ASC
                ");
                $stmtRoles->execute([$user['id_pengguna']]);
                $daftar_role_user = $stmtRoles->fetchAll(PDO::FETCH_COLUMN);

                $stmtPerm = $pdo->prepare("
                    SELECT DISTINCT pm.kode_permission
                    FROM pengguna_role pr
                    JOIN role_permission rp ON pr.id_role = rp.id_role
                    JOIN permission pm ON rp.id_permission = pm.id_permission
                    WHERE pr.id_pengguna = ?
                ");
                $stmtPerm->execute([$user['id_pengguna']]);
                $daftar_permission = $stmtPerm->fetchAll(PDO::FETCH_COLUMN);

                // 4. Simpan sesi identitas, role, dan permissions
                $_SESSION['id_pengguna'] = (int) $user['id_pengguna'];
                $_SESSION['id_log'] = $id_log;
                $_SESSION['nim_nip'] = $user['nim_nip'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['id_role'] = (int) $user['id_role'];
                $_SESSION['nama_role'] = $user['nama_role'];
                $_SESSION['daftar_role'] = $daftar_role_user;
                $_SESSION['level_akses'] = $user['level_akses'];
                $_SESSION['permissions'] = $daftar_permission;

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
    <title>Masuk — SPARK Sarpras Prodi</title>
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

<body class="min-h-screen bg-[#8f0808] text-white flex flex-col justify-between relative overflow-x-hidden">

    <!-- Latar Kurva Gelombang Halus -->
    <div class="fixed inset-0 pointer-events-none">
        <svg class="w-full h-full object-cover" viewBox="0 0 1440 900" fill="none" preserveAspectRatio="none">
            <path d="M-100 320C260 190 610 420 1010 270C1250 180 1410 230 1560 190V900H-100V320Z" fill="#9c0b0b"
                fill-opacity="0.55" />
            <path d="M-80 610C340 480 730 720 1160 550C1330 485 1450 520 1560 490V900H-80V610Z" fill="#780505"
                fill-opacity="0.65" />
        </svg>
    </div>

    <!-- Konten Utama Dua Kolom Terpusat -->
    <main class="relative z-10 flex-1 flex items-center justify-center px-6 sm:px-10 lg:px-16 py-10">
        <div class="w-full max-w-5xl grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">

            <!-- Sisi Kiri: Headline & Deskripsi Layanan -->
            <div class="hidden lg:block lg:col-span-6 space-y-5">
                <h1 class="text-[42px] xl:text-[46px] font-extrabold leading-[1.15] tracking-tight">
                    <span class="text-[#FBBF24] block">Satu akun SPARK.</span>
                    <span class="text-white block">Untuk semua</span>
                    <span class="text-white block">layanan sarpras.</span>
                </h1>

                <p class="text-white/90 text-[15px] leading-relaxed max-w-md font-normal">
                    SPARK membantu civitas akademika dan tenaga kependidikan Program Studi mengakses peminjaman ruangan,
                    inventaris peralatan, serta layanan pengaduan sarpras yang terintegrasi dengan satu akun.
                </p>
            </div>

            <!-- Sisi Kanan: Kartu Form Login -->
            <div class="lg:col-span-6 w-full max-w-[420px] mx-auto">
                <div
                    class="bg-white text-slate-800 rounded-[28px] shadow-[0_20px_50px_rgba(0,0,0,0.28)] px-8 sm:px-10 pt-9 pb-8">

                    <!-- Lencana Brand Logo SPARK -->
                    <div class="flex justify-center mb-7">
                        <div
                            class="inline-flex items-center justify-center bg-[#DC0808] text-white px-9 py-3.5 rounded-tl-[22px] rounded-br-[22px] rounded-tr-[6px] rounded-bl-[6px] shadow-[0_8px_20px_rgba(220,8,8,0.28)]">
                            <span class="text-3xl font-extrabold tracking-wider leading-none">SPARK</span>
                        </div>
                    </div>

                    <?php if ($error): ?>
                        <div
                            class="mb-4 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs leading-relaxed">
                            <?= $error ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($info): ?>
                        <div
                            class="mb-4 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs leading-relaxed">
                            <?= htmlspecialchars($info) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" class="space-y-4">
                        <div>
                            <label for="username" class="block text-[13px] font-bold text-slate-800 mb-2">Akun
                                SPARK</label>
                            <input type="text" id="username" name="username" required autofocus
                                value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                                placeholder="NIM/NIP, username, atau email kampus"
                                class="w-full px-3.5 py-2.5 rounded-lg border border-slate-400/80 bg-[#eef4ff]/65 focus:bg-white text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#DC0808]/20 focus:border-[#DC0808] transition">
                        </div>

                        <div>
                            <label for="inputPassword" class="block text-[13px] font-bold text-slate-800 mb-2">Kata
                                sandi</label>
                            <div
                                class="flex items-stretch rounded-lg border border-slate-400/80 overflow-hidden bg-[#eef4ff]/65 focus-within:bg-white focus-within:ring-2 focus-within:ring-[#DC0808]/20 focus-within:border-[#DC0808] transition">
                                <input type="password" id="inputPassword" name="password" required
                                    placeholder="••••••••"
                                    class="flex-1 min-w-0 px-3.5 py-2.5 bg-transparent text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none">
                                <button type="button" onclick="togglePassword()"
                                    aria-label="Lihat atau sembunyikan kata sandi"
                                    class="px-4 border-l border-slate-300 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center transition cursor-pointer">
                                    <svg id="iconEyeOpen" class="w-5 h-5" fill="none" stroke="currentColor"
                                        stroke-width="1.75" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <svg id="iconEyeOff" class="w-5 h-5 hidden" fill="none" stroke="currentColor"
                                        stroke-width="1.75" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="pt-2">
                            <button type="submit"
                                class="w-full py-3 px-5 rounded-full bg-[#D90404] hover:bg-[#b50303] active:scale-[0.99] text-white font-bold text-sm shadow-sm transition cursor-pointer">
                                Masuk
                            </button>
                        </div>
                    </form>

                    <!-- Pemisah & Tombol Daftar Akun -->
                    <div class="border-t border-slate-200 my-5"></div>

                    <p class="text-center text-xs text-slate-500 mb-3">
                        Belum memiliki akun atau butuh bantuan akses?
                    </p>

                    <a href="register.php"
                        class="w-full py-2.5 px-4 rounded-full border border-slate-300 hover:border-[#D90404] hover:bg-rose-50/40 text-[#D90404] font-bold text-[13px] flex items-center justify-center gap-2 transition">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                        </svg>
                        <span>Daftar Akun Baru</span>
                    </a>

                    <!-- Kotak Peringatan Keamanan -->
                    <div
                        class="mt-4 px-3.5 py-2.5 rounded-xl bg-slate-100 flex items-center gap-2.5 text-[11px] text-slate-500">
                        <svg class="w-4 h-4 text-[#D90404] flex-shrink-0" fill="none" stroke="currentColor"
                            stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                        <span>Jangan bagikan kata sandi akun SPARK Anda kepada siapa pun.</span>
                    </div>

                    <!-- Laci Akun Demo Ringkas (Opsional saat Presentasi) -->
                    <details class="mt-3 text-center text-[11px] text-slate-400">
                        <summary class="cursor-pointer hover:text-[#D90404] select-none transition">
                            Akun Uji Coba Demo
                        </summary>
                        <div class="mt-2.5 grid grid-cols-2 gap-2 text-left text-[11px] text-slate-600">
                            <div class="p-2 rounded-lg bg-slate-50 border border-slate-200">
                                <span class="font-bold text-slate-800 block">Admin Prodi</span>
                                <code>198504122010121001</code>
                                <span class="block text-[#D90404] font-bold">Sandi: 19001</span>
                            </div>
                            <div class="p-2 rounded-lg bg-slate-50 border border-slate-200">
                                <span class="font-bold text-slate-800 block">Kepala Lab</span>
                                <code>198008172008011002</code>
                                <span class="block text-[#D90404] font-bold">Sandi: 19002</span>
                            </div>
                            <div class="p-2 rounded-lg bg-slate-50 border border-slate-200">
                                <span class="font-bold text-slate-800 block">Laboran RPL</span>
                                <code>199402102019031003</code>
                                <span class="block text-[#D90404] font-bold">Sandi: 19003</span>
                            </div>
                            <div class="p-2 rounded-lg bg-slate-50 border border-slate-200">
                                <span class="font-bold text-slate-800 block">Mahasiswa</span>
                                <code>230101001</code>
                                <span class="block text-[#D90404] font-bold">Sandi: 23001</span>
                            </div>
                        </div>
                    </details>

                </div>
            </div>
        </div>
    </main>

    <!-- Footer Terpusat -->
    <footer class="relative z-10 px-6 pb-5">
        <div
            class="max-w-3xl mx-auto pt-4 border-t border-white/20 text-center text-[11px] text-white/85 leading-relaxed">
            <p class="font-semibold">&copy; <?= date('Y') ?> SPARK &mdash; Smart Protal for Asset Reservation &amp;
                Keeping</p>
            <p class="text-white/75">Program Studi Pendidikan Ilmu Komputer</p>
        </div>
    </footer>

    <script>
        function togglePassword() {
            const input = document.getElementById('inputPassword');
            const eyeOpen = document.getElementById('iconEyeOpen');
            const eyeOff = document.getElementById('iconEyeOff');

            if (input.type === 'password') {
                input.type = 'text';
                eyeOpen.classList.add('hidden');
                eyeOff.classList.remove('hidden');
            } else {
                input.type = 'password';
                eyeOpen.classList.remove('hidden');
                eyeOff.classList.add('hidden');
            }
        }
    </script>
</body>

</html>