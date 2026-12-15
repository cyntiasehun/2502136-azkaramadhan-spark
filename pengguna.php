<?php
require_once 'includes/auth_check.php';
wajibAdmin();
date_default_timezone_set('Asia/Jakarta');
$pdo->exec("SET time_zone = '+07:00'");

$page_title = 'Daftar Akun & Hak Akses';

$pesan_sukses = '';
$pesan_error = '';

// =========================================================================
// 1. PROSES AKSI POST ADMIN (TAMBAH AKUN, UBAH STATUS, & RESET PASSWORD)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'tambah_pengguna') {
            $nim_nip = trim($_POST['nim_nip'] ?? '');
            $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
            $email_kampus = trim($_POST['email_kampus'] ?? '');
            $no_hp = trim($_POST['no_hp'] ?? '');
            $username = strtolower(trim($_POST['username'] ?? ''));
            $password = $_POST['password'] ?? '';
            $roles_dipilih = $_POST['roles'] ?? [];

            if ($nim_nip === '' || $nama_lengkap === '' || $email_kampus === '' || $username === '') {
                $pesan_error = 'Harap lengkapi NIM/NIP, Nama Lengkap, Email Kampus, dan Username.';
            } elseif (empty($roles_dipilih)) {
                $pesan_error = 'Pilih minimal satu peran (role) untuk pengguna baru.';
            } elseif (strlen($password) < 6) {
                $pesan_error = 'Kata sandi awal minimal 6 karakter.';
            } else {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    INSERT INTO pengguna (nim_nip, nama_lengkap, email_kampus, username, password_hash, no_hp, status_akun)
                    VALUES (?, ?, ?, ?, ?, ?, 'Aktif')
                ");
                $stmt->execute([
                    $nim_nip,
                    $nama_lengkap,
                    $email_kampus,
                    $username,
                    password_hash($password, PASSWORD_DEFAULT),
                    $no_hp !== '' ? $no_hp : '-'
                ]);
                $id_baru = (int) $pdo->lastInsertId();

                $stmtRole = $pdo->prepare("
                    INSERT INTO pengguna_role (id_pengguna, id_role, tanggal_ditetapkan)
                    VALUES (?, ?, CURDATE())
                ");
                foreach ($roles_dipilih as $id_r) {
                    $stmtRole->execute([$id_baru, (int) $id_r]);
                }

                $pdo->commit();
                $pesan_sukses = "Akun baru <strong>@" . htmlspecialchars($username) . "</strong> berhasil ditambahkan beserta pembagian role RBAC-nya.";
            }
        } elseif ($aksi === 'ubah_status_akun') {
            $id_target = (int) ($_POST['id_pengguna'] ?? 0);
            $status_baru = $_POST['status_akun'] ?? 'Aktif';

            if (!in_array($status_baru, ['Aktif', 'Nonaktif', 'Suspended'], true)) {
                $pesan_error = 'Status akun tidak valid.';
            } elseif ($id_target === (int) $id_user_login && $status_baru !== 'Aktif') {
                $pesan_error = 'Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang login.';
            } else {
                $stmt = $pdo->prepare("UPDATE pengguna SET status_akun = ? WHERE id_pengguna = ?");
                $stmt->execute([$status_baru, $id_target]);
                $pesan_sukses = "Status akun pengguna berhasil diperbarui menjadi <strong>" . htmlspecialchars($status_baru) . "</strong>.";
            }
        } elseif ($aksi === 'reset_password') {
            $id_target = (int) ($_POST['id_pengguna'] ?? 0);
            $password_baru = $_POST['password_baru'] ?? '';

            if (strlen($password_baru) < 6) {
                $pesan_error = 'Kata sandi baru minimal 6 karakter.';
            } else {
                $stmt = $pdo->prepare("UPDATE pengguna SET password_hash = ? WHERE id_pengguna = ?");
                $stmt->execute([password_hash($password_baru, PASSWORD_DEFAULT), $id_target]);
                $pesan_sukses = 'Kata sandi pengguna berhasil direset.';
            }
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $pesan_error = 'Kesalahan database (pastikan NIM/NIP, Email, dan Username belum terdaftar): ' . $e->getMessage();
    }
}

// =========================================================================
// 2. DATA KATEGORI ROLE, DAFTAR AKUN TERKELOMPOK, & LOG LOGIN
// =========================================================================
$keyword = trim($_GET['q'] ?? '');

// Ambil seluruh kategori role (diurutkan mulai dari Mahasiswa, Dosen, dst.)
$daftar_role = $pdo->query("
    SELECT id_role, nama_role, level_akses, deskripsi
    FROM role
    ORDER BY id_role DESC
")->fetchAll();

// Ambil daftar role untuk form tambah akun (Admin di atas atau urut ID)
$semua_role_form = $pdo->query("
    SELECT id_role, nama_role, level_akses
    FROM role
    ORDER BY level_akses DESC, id_role ASC
")->fetchAll();

// Ambil seluruh akun beserta kategori role-nya dari relasi pengguna_role
$sql = "
    SELECT
        r.id_role,
        pg.id_pengguna,
        pg.nim_nip,
        pg.nama_lengkap,
        pg.email_kampus,
        pg.username,
        pg.no_hp,
        pg.status_akun,
        pg.terakhir_login,
        pr.tanggal_ditetapkan
    FROM pengguna pg
    INNER JOIN pengguna_role pr ON pg.id_pengguna = pr.id_pengguna
    INNER JOIN role r ON pr.id_role = r.id_role
";

$params = [];
if ($keyword !== '') {
    $sql .= " WHERE pg.nama_lengkap LIKE ? OR pg.nim_nip LIKE ? OR pg.username LIKE ? OR pg.email_kampus LIKE ?";
    $like = "%{$keyword}%";
    $params = [$like, $like, $like, $like];
}

$sql .= " ORDER BY pg.nama_lengkap ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$hasil = $stmt->fetchAll();

// Kelompokkan data akun ke masing-masing kategori role
$akun_per_role = [];
foreach ($daftar_role as $role) {
    $akun_per_role[$role['id_role']] = [];
}

$unique_user_ids = [];
$unique_aktif_ids = [];
foreach ($hasil as $row) {
    $akun_per_role[$row['id_role']][] = $row;
    $unique_user_ids[$row['id_pengguna']] = true;
    if ($row['status_akun'] === 'Aktif') {
        $unique_aktif_ids[$row['id_pengguna']] = true;
    }
}

$total_akun_unik = count($unique_user_ids);
$total_akun_aktif = count($unique_aktif_ids);

// Ambil 15 log autentikasi terakhir dari riwayat_login
$log_login = $pdo->query("
    SELECT rl.*, pg.username, pg.nama_lengkap
    FROM riwayat_login rl
    LEFT JOIN pengguna pg ON rl.id_pengguna = pg.id_pengguna
    ORDER BY rl.waktu_login DESC
    LIMIT 15
")->fetchAll();

include 'includes/header.php';
?>

<!-- NOTIFIKASI UMPAN BALIK -->
<?php if ($pesan_sukses): ?>
        <div class="mb-5 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-start gap-3 shadow-xs">
            <svg class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div><?= $pesan_sukses ?></div>
        </div>
<?php endif; ?>

<?php if ($pesan_error): ?>
        <div class="mb-5 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-start gap-3 shadow-xs">
            <svg class="w-5 h-5 text-[#DC0808] flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div><?= htmlspecialchars($pesan_error) ?></div>
        </div>
<?php endif; ?>

<!-- HERO HEADER DAFTAR AKUN & HAK AKSES -->
<div class="mb-6 rounded-2xl p-5 bg-gradient-to-r from-[#8f0909] via-[#a30c0c] to-[#DC0808] border border-[#6e0606] text-white flex flex-col lg:flex-row lg:items-center justify-between gap-4 shadow-xs">
    <div>
        <span class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-black/25 text-[#FBBF24] border border-white/15 mb-1.5">
            Direktori &amp; Kontrol RBAC
        </span>
        <h3 class="font-extrabold text-base sm:text-lg text-white">Daftar Akun Pengguna &amp; Manajemen Hak Akses</h3>
        <p class="text-xs text-white/85 mt-0.5">
            Kelola akun civitas dan petugas per kategori peran, atur status aktif akun, reset sandi, serta pantau log autentikasi.
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2.5 flex-shrink-0">
        <div class="grid grid-cols-3 gap-2 text-center">
            <div class="px-3 py-2 rounded-xl bg-black/20 border border-white/15">
                <span class="text-sm sm:text-base font-extrabold text-[#FBBF24] block leading-tight"><?= $total_akun_unik ?></span>
                <span class="text-[10px] text-white/80 font-semibold">Total Akun</span>
            </div>
            <div class="px-3 py-2 rounded-xl bg-black/20 border border-white/15">
                <span class="text-sm sm:text-base font-extrabold text-emerald-300 block leading-tight"><?= $total_akun_aktif ?></span>
                <span class="text-[10px] text-white/80 font-semibold">Aktif</span>
            </div>
            <div class="px-3 py-2 rounded-xl bg-black/20 border border-white/15">
                <span class="text-sm sm:text-base font-extrabold text-white block leading-tight"><?= count($daftar_role) ?></span>
                <span class="text-[10px] text-white/80 font-semibold">Kategori</span>
            </div>
        </div>

        <button type="button" onclick="toggleFormTambahAkun()"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white text-[#8f0909] hover:bg-[#FBBF24] hover:text-[#570303] text-xs font-extrabold shadow-md transition cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Tambah Akun Baru</span>
        </button>
    </div>
</div>

<!-- FORM TAMBAH AKUN BARU (DAPAT DILIPAT / DIBUKA KAPAN SAJA) -->
<div id="panelTambahAkun" class="hidden bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6 mb-7">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4 pb-3.5 border-b border-slate-100">
        <div class="flex items-center gap-2.5">
            <span class="w-6 h-6 rounded-lg bg-[#8f0909] text-white text-xs font-extrabold flex items-center justify-center">+</span>
            <div>
                <h3 class="font-extrabold text-slate-800 text-sm">Tambah Akun Pengguna / Petugas Baru</h3>
                <p class="text-[11px] text-slate-500">Mendukung penugasan multi-role RBAC (misalnya Dosen yang sekaligus menjabat Kepala Lab).</p>
            </div>
        </div>
        <button type="button" onclick="toggleFormTambahAkun()" class="text-xs font-bold text-slate-400 hover:text-[#DC0808] cursor-pointer">
            Tutup Form &times;
        </button>
    </div>

    <form method="POST" class="space-y-4 text-xs">
        <input type="hidden" name="aksi" value="tambah_pengguna">

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div>
                <label class="block font-bold text-slate-700 mb-1">NIM / NIP <span class="text-[#DC0808]">*</span></label>
                <input type="text" name="nim_nip" required placeholder="230101099 / 19880101..."
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Nama Lengkap <span class="text-[#DC0808]">*</span></label>
                <input type="text" name="nama_lengkap" required placeholder="Nama lengkap & gelar"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Email Kampus <span class="text-[#DC0808]">*</span></label>
                <input type="email" name="email_kampus" required placeholder="nama@kampus.ac.id"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">No. HP <span class="text-[#DC0808]">*</span></label>
                <input type="text" name="no_hp" required placeholder="0812xxxxxxxx"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3.5 items-start">
            <div class="lg:col-span-3">
                <label class="block font-bold text-slate-700 mb-1">Username <span class="text-[#DC0808]">*</span></label>
                <input type="text" name="username" required placeholder="username_unik"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
            </div>
            <div class="lg:col-span-3">
                <label class="block font-bold text-slate-700 mb-1">Kata Sandi Awal <span class="text-[#DC0808]">*</span></label>
                <input type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
            </div>
            <div class="lg:col-span-6">
                <label class="block font-bold text-slate-700 mb-1.5">Penugasan Role (Bisa Lebih dari Satu) <span class="text-[#DC0808]">*</span></label>
                <div class="flex flex-wrap gap-2">
                    <?php foreach ($semua_role_form as $rl): ?>
                            <label class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer hover:border-[#DC0808] hover:bg-rose-50/40 transition">
                                <input type="checkbox" name="roles[]" value="<?= $rl['id_role'] ?>" class="rounded text-[#DC0808] focus:ring-[#DC0808]">
                                <span class="font-bold text-slate-700"><?= htmlspecialchars($rl['nama_role']) ?></span>
                                <span class="text-[10px] px-1.5 py-0.5 rounded bg-white border border-slate-200 text-slate-500"><?= htmlspecialchars($rl['level_akses']) ?></span>
                            </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="pt-1 flex justify-end">
            <button type="submit"
                    class="px-5 py-2.5 bg-gradient-to-r from-[#8f0909] to-[#DC0808] hover:from-[#750606] hover:to-[#b80606] text-white font-bold rounded-xl shadow-xs transition cursor-pointer">
                + Simpan Akun Pengguna
            </button>
        </div>
    </form>
</div>

<!-- KARTU RINGKASAN JUMLAH AKUN PER KATEGORI -->
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5 mb-6">
    <?php foreach ($daftar_role as $role): ?>
            <?php
            $jumlah = count($akun_per_role[$role['id_role']]);
            $is_admin = ($role['level_akses'] === 'Admin');
            ?>
            <a href="#kategori-<?= $role['id_role'] ?>"
               onclick="pilihTabKategoriById('kategori-<?= $role['id_role'] ?>')"
               class="bg-white rounded-2xl border border-slate-200 hover:border-red-300 p-4 shadow-sm hover:shadow-md transition group">
                <div class="flex items-center justify-between gap-2 mb-1.5">
                    <span class="text-xs font-bold text-slate-600 group-hover:text-[#8f0909] transition truncate">
                        <?= htmlspecialchars($role['nama_role']) ?>
                    </span>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full flex-shrink-0 <?= $is_admin ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-rose-50 text-[#8f0909] border border-rose-200' ?>">
                        <?= htmlspecialchars($role['level_akses']) ?>
                    </span>
                </div>
                <p class="text-2xl font-extrabold text-slate-800">
                    <?= $jumlah ?> <span class="text-xs font-medium text-slate-400">akun</span>
                </p>
            </a>
    <?php endforeach; ?>
</div>

<!-- PANEL PENCARIAN & TAB FILTER CEPAT KATEGORI -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-5 mb-7 space-y-3.5">
    <form method="GET" class="flex flex-col sm:flex-row gap-2.5 text-xs">
        <div class="relative flex-1">
            <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z"/>
            </svg>
            <input type="text" id="inputCariAkun" name="q" value="<?= htmlspecialchars($keyword) ?>"
                   onkeyup="filterAkunLive()"
                   placeholder="Cari nama lengkap, NIM/NIP, username, atau email kampus..."
                   class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-300 text-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#DC0808]/20 focus:border-[#DC0808] transition">
        </div>
        <div class="flex gap-2">
            <button type="submit"
                    class="px-5 py-2.5 bg-[#DC0808] hover:bg-[#b50606] text-white font-bold rounded-xl shadow-xs transition cursor-pointer">
                Cari Akun
            </button>
            <?php if ($keyword !== ''): ?>
                    <a href="pengguna.php"
                       class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl text-center transition">
                        Reset
                    </a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Tab Pil Filter Kategori Role -->
    <div class="flex flex-wrap items-center gap-1.5 pt-1 border-t border-slate-100">
        <button type="button" data-target="all" onclick="pilihTabKategori(this)"
                class="tab-role inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-[11px] font-bold border transition cursor-pointer bg-[#8f0909] text-white border-[#8f0909] shadow-xs">
            <span>Semua Kategori (<?= count($daftar_role) ?>)</span>
        </button>
        <?php foreach ($daftar_role as $role): ?>
                <button type="button" data-target="kategori-<?= $role['id_role'] ?>" onclick="pilihTabKategori(this)"
                        class="tab-role inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-[11px] font-bold border transition cursor-pointer bg-slate-50 text-slate-600 border-slate-200 hover:bg-red-50 hover:text-[#8f0909] hover:border-red-200">
                    <span><?= htmlspecialchars($role['nama_role']) ?></span>
                    <span class="tab-badge px-1.5 py-0.2 rounded-full text-[10px] bg-slate-200/80 text-slate-700">
                        <?= count($akun_per_role[$role['id_role']]) ?>
                    </span>
                </button>
        <?php endforeach; ?>
    </div>
</div>

<!-- DAFTAR AKUN DIKELOMPOKKAN PER KATEGORI ROLE + KONTROL ADMIN -->
<div class="space-y-6 mb-8">
    <?php foreach ($daftar_role as $idx => $role): ?>
            <?php
            $daftar_akun = $akun_per_role[$role['id_role']];
            $is_admin = ($role['level_akses'] === 'Admin');
            ?>
            <section id="kategori-<?= $role['id_role'] ?>"
                     class="section-role bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden scroll-mt-6">
                <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 bg-gradient-to-r from-white to-rose-50/40">
                    <div class="flex items-start sm:items-center gap-3">
                        <span class="w-7 h-7 rounded-lg bg-[#8f0909] text-white text-xs font-extrabold flex items-center justify-center flex-shrink-0 mt-0.5 sm:mt-0">
                            <?= $idx + 1 ?>
                        </span>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-extrabold text-slate-800 text-sm">
                                    Kategori: <?= htmlspecialchars($role['nama_role']) ?>
                                </h3>
                                <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full <?= $is_admin ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-rose-50 text-[#8f0909] border border-rose-200' ?>">
                                    Level <?= htmlspecialchars($role['level_akses']) ?>
                                </span>
                            </div>
                            <?php if (!empty($role['deskripsi'])): ?>
                                    <p class="text-[11px] text-slate-500 mt-0.5"><?= htmlspecialchars($role['deskripsi']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <span class="text-xs font-bold px-3.5 py-1 rounded-full bg-rose-50 text-[#8f0909] border border-rose-200 self-start sm:self-center flex-shrink-0">
                        Total: <?= count($daftar_akun) ?> Pengguna
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="tabel-akun w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider text-[11px] border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3.5 w-10">No</th>
                                <th class="px-4 py-3.5">Nama &amp; NIM/NIP</th>
                                <th class="px-4 py-3.5">Username &amp; Kontak</th>
                                <th class="px-4 py-3.5">Terakhir Login</th>
                                <th class="px-4 py-3.5">Status Akun</th>
                                <th class="px-4 py-3.5">Reset Sandi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (empty($daftar_akun)): ?>
                                    <tr>
                                        <td colspan="6" class="px-5 py-7 text-center text-slate-400 italic">
                                            Tidak ada akun terdaftar pada kategori <?= htmlspecialchars($role['nama_role']) ?>.
                                        </td>
                                    </tr>
                            <?php else: ?>
                                    <?php foreach ($daftar_akun as $i => $akun): ?>
                                            <tr class="row-akun hover:bg-rose-50/35 transition">
                                                <td class="px-4 py-3.5 text-slate-400 font-semibold"><?= $i + 1 ?></td>
                                                <td class="px-4 py-3.5">
                                                    <p class="font-bold text-slate-800"><?= htmlspecialchars($akun['nama_lengkap']) ?></p>
                                                    <span class="inline-block mt-1 px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[11px] font-semibold">
                                                        <?= htmlspecialchars($akun['nim_nip']) ?>
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3.5">
                                                    <span class="font-bold text-[#8f0909] block">@<?= htmlspecialchars($akun['username']) ?></span>
                                                    <span class="text-slate-400 text-[11px] block"><?= htmlspecialchars($akun['email_kampus']) ?></span>
                                                    <span class="text-slate-500 text-[11px]"><?= htmlspecialchars($akun['no_hp'] ?? '-') ?></span>
                                                </td>
                                                <td class="px-4 py-3.5 text-slate-500 whitespace-nowrap">
                                                    <?= $akun['terakhir_login'] ? date('d M Y, H:i', strtotime($akun['terakhir_login'])) : '<span class="text-slate-400 italic">Belum pernah</span>' ?>
                                                </td>
                                                <td class="px-4 py-3.5 whitespace-nowrap">
                                                    <form method="POST" class="flex items-center gap-1.5">
                                                        <input type="hidden" name="aksi" value="ubah_status_akun">
                                                        <input type="hidden" name="id_pengguna" value="<?= $akun['id_pengguna'] ?>">
                                                        <select name="status_akun"
                                                                class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                                                            <?php foreach (['Aktif', 'Nonaktif', 'Suspended'] as $st): ?>
                                                                    <option value="<?= $st ?>" <?= $akun['status_akun'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                        <button type="submit"
                                                                class="px-3 py-1.5 bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-[11px] font-bold transition cursor-pointer">
                                                            Simpan
                                                        </button>
                                                    </form>
                                                </td>
                                                <td class="px-4 py-3.5 whitespace-nowrap">
                                                    <form method="POST" class="flex items-center gap-1.5">
                                                        <input type="hidden" name="aksi" value="reset_password">
                                                        <input type="hidden" name="id_pengguna" value="<?= $akun['id_pengguna'] ?>">
                                                        <input type="password" name="password_baru" required minlength="6" placeholder="Sandi baru..."
                                                               class="w-28 px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                                                        <button type="submit"
                                                                class="px-3 py-1.5 bg-[#8f0909] hover:bg-[#DC0808] text-white rounded-lg text-[11px] font-bold transition cursor-pointer">
                                                            Reset
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                    <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
    <?php endforeach; ?>
</div>

<!-- TABEL AUDIT RIWAYAT LOGIN TERBARU -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 bg-gradient-to-r from-white to-rose-50/40 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h3 class="font-extrabold text-slate-800 text-sm">Log Audit Autentikasi Terbaru</h3>
            <p class="text-[11px] text-slate-500">15 riwayat percobaan masuk sistem terakhir dari tabel <code class="text-[#8f0909] font-semibold">riwayat_login</code></p>
        </div>
        <span class="text-xs font-bold bg-rose-50 text-[#8f0909] border border-rose-200 px-3 py-1 rounded-full">
            Audit Keamanan
        </span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider text-[11px] border-b border-slate-200">
                <tr>
                    <th class="px-5 py-3.5">Waktu Login</th>
                    <th class="px-5 py-3.5">Pengguna</th>
                    <th class="px-5 py-3.5">IP Address</th>
                    <th class="px-5 py-3.5">Perangkat / Browser</th>
                    <th class="px-5 py-3.5">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($log_login as $lg): ?>
                    <tr class="hover:bg-rose-50/35 transition">
                        <td class="px-5 py-3 text-slate-600 whitespace-nowrap"><?= date('d M Y, H:i:s', strtotime($lg['waktu_login'])) ?></td>
                        <td class="px-5 py-3 font-bold text-slate-800">
                            <?= $lg['username'] ? htmlspecialchars($lg['nama_lengkap'] . ' (@' . $lg['username'] . ')') : '<span class="text-slate-400 italic font-normal">Username tidak dikenal</span>' ?>
                        </td>
                        <td class="px-5 py-3 font-mono text-slate-600"><?= htmlspecialchars($lg['ip_address'] ?? '-') ?></td>
                        <td class="px-5 py-3 text-slate-500 max-w-xs truncate"><?= htmlspecialchars($lg['user_agent'] ?? '-') ?></td>
                        <td class="px-5 py-3 whitespace-nowrap">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border <?= $lg['status_login'] === 'Berhasil' ? 'bg-emerald-100 text-emerald-700 border-emerald-200' : 'bg-rose-100 text-rose-700 border-rose-200' ?>">
                                <?= htmlspecialchars($lg['status_login']) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function toggleFormTambahAkun() {
    const panel = document.getElementById('panelTambahAkun');
    if (panel) {
        panel.classList.toggle('hidden');
        if (!panel.classList.contains('hidden')) {
            panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
}

function pilihTabKategori(btn) {
    const target = btn.getAttribute('data-target') || 'all';

    document.querySelectorAll('.tab-role').forEach(el => {
        el.className = 'tab-role inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-[11px] font-bold border transition cursor-pointer bg-slate-50 text-slate-600 border-slate-200 hover:bg-red-50 hover:text-[#8f0909] hover:border-red-200';
        const badge = el.querySelector('.tab-badge');
        if (badge) badge.className = 'tab-badge px-1.5 py-0.2 rounded-full text-[10px] bg-slate-200/80 text-slate-700';
    });

    btn.className = 'tab-role inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-[11px] font-bold border transition cursor-pointer bg-[#8f0909] text-white border-[#8f0909] shadow-xs';
    const activeBadge = btn.querySelector('.tab-badge');
    if (activeBadge) activeBadge.className = 'tab-badge px-1.5 py-0.2 rounded-full text-[10px] bg-white/20 text-white';

    document.querySelectorAll('.section-role').forEach(sec => {
        sec.style.display = (target === 'all' || sec.id === target) ? '' : 'none';
    });
}

function pilihTabKategoriById(idSection) {
    const btn = document.querySelector(`.tab-role[data-target="${idSection}"]`);
    if (btn) pilihTabKategori(btn);
}

function filterAkunLive() {
    const q = (document.getElementById('inputCariAkun')?.value || '').toLowerCase();
    document.querySelectorAll('.tabel-akun tbody tr.row-akun').forEach(row => {
        const text = (row.innerText || '').toLowerCase();
        row.style.display = text.includes(q) ? '' : 'none';
    });
}
</script>

<?php include 'includes/footer.php'; ?>