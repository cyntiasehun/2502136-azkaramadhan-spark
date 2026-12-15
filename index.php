<?php
require_once 'includes/auth_check.php';
$page_title = 'Dashboard';

function badgeStatus(string $status): string
{
    return match ($status) {
        'Disetujui', 'Selesai', 'Tersedia', 'Ditutup' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20',
        'Sedang Berlangsung', 'Diproses' => 'bg-sky-50 text-sky-700 ring-1 ring-sky-600/20',
        'Menunggu Verifikasi', 'Terbuka', 'Dieskalasi' => 'bg-amber-50 text-amber-800 ring-1 ring-amber-600/25',
        default => 'bg-rose-50 text-rose-700 ring-1 ring-rose-600/20',
    };
}

function badgePrioritas(string $prioritas): string
{
    return match ($prioritas) {
        'Darurat', 'Tinggi' => 'bg-rose-50 text-[#DC0808] ring-1 ring-red-600/20',
        'Sedang' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20',
        default => 'bg-slate-100 text-slate-600',
    };
}

if (isAdmin()) {
    // Statistik Dashboard Admin
    $total_ruang_tersedia = $pdo->query("SELECT COUNT(*) FROM ruangan WHERE status_ruangan = 'Tersedia'")->fetchColumn();
    $total_unit_tersedia = $pdo->query("SELECT COUNT(*) FROM unit_barang WHERE status_ketersediaan = 'Tersedia'")->fetchColumn();
    $pinjam_pending = $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status_peminjaman = 'Menunggu Verifikasi'")->fetchColumn();
    $aduan_aktif = $pdo->query("SELECT COUNT(*) FROM pengaduan WHERE status_tiket IN ('Terbuka', 'Diproses', 'Dieskalasi')")->fetchColumn();

    $recent_pinjam = $pdo->query("
        SELECT p.kode_booking, pg.nama_lengkap, p.judul_kegiatan, p.waktu_mulai, p.status_peminjaman
        FROM peminjaman p
        JOIN pengguna pg ON p.id_peminjam = pg.id_pengguna
        ORDER BY p.created_at DESC
        LIMIT 6
    ")->fetchAll();

    $recent_aduan = $pdo->query("
        SELECT a.nomor_tiket, pg.nama_lengkap, a.judul_pengaduan, a.prioritas, a.status_tiket
        FROM pengaduan a
        JOIN pengguna pg ON a.id_pelapor = pg.id_pengguna
        ORDER BY a.created_at DESC
        LIMIT 5
    ")->fetchAll();
} else {
    // Statistik Dashboard User (Mahasiswa / Dosen)
    $stmtAktif = $pdo->prepare("
        SELECT COUNT(*) FROM peminjaman
        WHERE id_peminjam = ? AND status_peminjaman IN ('Menunggu Verifikasi', 'Disetujui', 'Sedang Berlangsung')
    ");
    $stmtAktif->execute([$id_user_login]);
    $user_pinjam_aktif = (int) $stmtAktif->fetchColumn();

    $stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE id_peminjam = ?");
    $stmtTotal->execute([$id_user_login]);
    $user_pinjam_total = (int) $stmtTotal->fetchColumn();

    $stmtAduan = $pdo->prepare("SELECT COUNT(*) FROM pengaduan WHERE id_pelapor = ?");
    $stmtAduan->execute([$id_user_login]);
    $user_aduan_total = (int) $stmtAduan->fetchColumn();

    // Cek status kelayakan & sanksi aktif menggunakan Stored Procedure
    $stmtCek = $pdo->prepare("CALL sp_cek_kelayakan_peminjam(?)");
    $stmtCek->execute([$id_user_login]);
    $kelayakan = $stmtCek->fetch();
    $stmtCek->closeCursor();

    // 6 Riwayat Peminjaman Terbaru User
    $stmtListPinjam = $pdo->prepare("
        SELECT kode_booking, judul_kegiatan, waktu_mulai, waktu_selesai, status_peminjaman
        FROM peminjaman
        WHERE id_peminjam = ?
        ORDER BY created_at DESC
        LIMIT 6
    ");
    $stmtListPinjam->execute([$id_user_login]);
    $user_recent_pinjam = $stmtListPinjam->fetchAll();

    // 4 Tiket Pengaduan Terbaru User
    $stmtListAduan = $pdo->prepare("
        SELECT nomor_tiket, judul_pengaduan, prioritas, status_tiket, created_at
        FROM pengaduan
        WHERE id_pelapor = ?
        ORDER BY created_at DESC
        LIMIT 4
    ");
    $stmtListAduan->execute([$id_user_login]);
    $user_recent_aduan = $stmtListAduan->fetchAll();
}

include 'includes/header.php';
?>

<?php if (isset($_GET['error']) && $_GET['error'] === 'akses_ditolak'): ?>
    <div
        class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm flex items-center gap-3">
        <span
            class="w-8 h-8 rounded-xl bg-[#DC0808] text-white flex items-center justify-center flex-shrink-0 font-bold">!</span>
        <div>
            Halaman tersebut hanya dapat diakses oleh akun dengan level <strong>Admin</strong>.
        </div>
    </div>
<?php endif; ?>

<?php if (isAdmin()): ?>
    <!-- =================================================================== -->
    <!-- TAMPILAN DASHBOARD ADMIN                                            -->
    <!-- =================================================================== -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-7">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-xs hover:border-red-200 transition">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-500">Ruangan Tersedia</span>
                <span class="w-9 h-9 rounded-xl bg-red-50 text-[#DC0808] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                </span>
            </div>
            <p class="text-2xl font-extrabold text-slate-800"><?= $total_ruang_tersedia ?> <span
                    class="text-xs font-medium text-slate-400">Ruang</span></p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-xs hover:border-emerald-200 transition">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-500">Unit Siap Pinjam</span>
                <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </span>
            </div>
            <p class="text-2xl font-extrabold text-emerald-600"><?= $total_unit_tersedia ?> <span
                    class="text-xs font-medium text-slate-400">Unit</span></p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-xs hover:border-amber-200 transition">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-500">Menunggu Verifikasi</span>
                <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <p class="text-2xl font-extrabold text-amber-600"><?= $pinjam_pending ?> <span
                    class="text-xs font-medium text-slate-400">Pengajuan</span></p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-xs hover:border-orange-200 transition">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-500">Pengaduan Aktif</span>
                <span class="w-9 h-9 rounded-xl bg-orange-50 text-[#EB4B28] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                    </svg>
                </span>
            </div>
            <p class="text-2xl font-extrabold text-[#EB4B28]"><?= $aduan_aktif ?> <span
                    class="text-xs font-medium text-slate-400">Tiket</span></p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Tabel Peminjaman Terbaru -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex justify-between items-center">
                <h3 class="font-extrabold text-slate-800 text-sm">Pengajuan Peminjaman Terbaru</h3>
                <a href="peminjaman.php" class="text-xs font-bold text-[#DC0808] hover:text-[#8f0909] transition">Lihat
                    Semua &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/80 text-slate-500 uppercase text-[11px]">
                        <tr>
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Peminjam &amp; Kegiatan</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($recent_pinjam as $rp): ?>
                            <tr class="hover:bg-red-50/30 transition">
                                <td class="px-4 py-3.5 font-mono font-bold text-slate-700">
                                    <?= htmlspecialchars($rp['kode_booking']) ?>
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="font-bold text-slate-800"><?= htmlspecialchars($rp['judul_kegiatan']) ?></p>
                                    <p class="text-slate-400 mt-0.5"><?= htmlspecialchars($rp['nama_lengkap']) ?></p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span
                                        class="px-2.5 py-1 rounded-full font-semibold text-[11px] <?= badgeStatus($rp['status_peminjaman']) ?>">
                                        <?= htmlspecialchars($rp['status_peminjaman']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tabel Tiket Pengaduan Terbaru -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex justify-between items-center">
                <h3 class="font-extrabold text-slate-800 text-sm">Tiket Pengaduan Sarpras Terbaru</h3>
                <a href="pengaduan.php" class="text-xs font-bold text-[#DC0808] hover:text-[#8f0909] transition">Kelola
                    Tiket &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/80 text-slate-500 uppercase text-[11px]">
                        <tr>
                            <th class="px-4 py-3">Tiket</th>
                            <th class="px-4 py-3">Keluhan</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($recent_aduan as $ra): ?>
                            <tr class="hover:bg-red-50/30 transition">
                                <td class="px-4 py-3.5 font-mono font-bold text-slate-700">
                                    <?= htmlspecialchars($ra['nomor_tiket']) ?>
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="font-bold text-slate-800"><?= htmlspecialchars($ra['judul_pengaduan']) ?></p>
                                    <p class="text-slate-400 mt-0.5">Pelapor: <?= htmlspecialchars($ra['nama_lengkap']) ?></p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span
                                        class="px-2.5 py-1 rounded-full font-semibold text-[11px] <?= badgeStatus($ra['status_tiket']) ?>">
                                        <?= htmlspecialchars($ra['status_tiket']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- =================================================================== -->
    <!-- TAMPILAN DASHBOARD USER (MAHASISWA / DOSEN)                         -->
    <!-- =================================================================== -->

    <!-- HERO BANNER SAPAAN USER & AKSES CEPAT -->
    <div
        class="relative overflow-hidden rounded-[24px] bg-gradient-to-r from-[#8f0909] via-[#7b0606] to-[#630404] text-white p-6 sm:p-7 mb-7 shadow-[0_14px_34px_rgba(143,9,9,0.22)]">
        <!-- Pola Gelombang SVG Halus -->
        <div class="absolute inset-0 pointer-events-none opacity-25">
            <svg class="w-full h-full object-cover" viewBox="0 0 900 260" fill="none" preserveAspectRatio="none">
                <path d="M420 -20C540 90 680 30 920 120V280H360L420 -20Z" fill="#b81111" />
                <circle cx="840" cy="45" r="110" fill="#EB4B28" fill-opacity="0.35" />
            </svg>
        </div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-2 max-w-2xl">
                <div class="flex flex-wrap items-center gap-2">
                    <?php if (isset($kelayakan) && (int) $kelayakan['layak'] === 0): ?>
                        <span
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-rose-500/30 border border-rose-300/40 text-[11px] font-bold text-white">
                            Status: Penangguhan Aktif
                        </span>
                    <?php else: ?>
                        <span
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-500/25 border border-emerald-300/35 text-[11px] font-bold text-emerald-200">
                            Status: Layak Meminjam
                        </span>
                    <?php endif; ?>
                </div>

                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight leading-snug">
                    Selamat datang, <span class="text-[#FBBF24]"><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></span>!
                </h1>
                <p class="text-xs sm:text-[13px] text-white/85 leading-relaxed">
                    Kelola peminjaman ruangan kelas, laboratorium, inventaris barang, serta pantau status pengaduan
                    fasilitas program studi dalam satu dashboard.
                </p>
            </div>

            <!-- Tombol Aksi Cepat -->
            <div class="flex flex-wrap sm:flex-nowrap items-center gap-2.5 flex-shrink-0">
                <a href="peminjaman.php"
                    class="px-4 py-2.5 rounded-full bg-[#EB4B28] hover:bg-[#d63e1d] text-white text-xs font-extrabold shadow-md shadow-black/20 transition flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Ajukan Peminjaman</span>
                </a>

                <a href="pengaduan.php"
                    class="px-4 py-2.5 rounded-full bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-bold transition flex items-center gap-2">
                    <svg class="w-4 h-4 text-[#FBBF24]" fill="none" stroke="currentColor" stroke-width="2"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                    </svg>
                    <span>Buat Pengaduan</span>
                </a>
            </div>
        </div>
    </div>

    <!-- BANNER PERINGATAN SANKSI (JIKA ADA DARI STORED PROCEDURE) -->
    <?php if (isset($kelayakan) && (int) $kelayakan['layak'] === 0): ?>
        <div
            class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm flex items-start gap-3">
            <div class="w-8 h-8 rounded-xl bg-[#DC0808] text-white flex items-center justify-center flex-shrink-0 mt-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <div>
                <p class="font-extrabold text-[#8f0909]">Perhatian Kelayakan Peminjaman</p>
                <p class="mt-0.5 leading-relaxed"><?= htmlspecialchars($kelayakan['pesan']) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <!-- 3 KARTU STATISTIK RINGKASAN USER -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-7">
        <!-- Kartu 1: Peminjaman Aktif / Pending -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-xs hover:border-red-200 transition group">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-500">Peminjaman Aktif / Pending</span>
                <span
                    class="w-10 h-10 rounded-xl bg-red-50 text-[#DC0808] group-hover:bg-[#DC0808] group-hover:text-white transition flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </span>
            </div>
            <div class="flex items-baseline gap-2">
                <p class="text-3xl font-extrabold text-[#DC0808]"><?= $user_pinjam_aktif ?></p>
                <span class="text-xs font-medium text-slate-400">pengajuan</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1.5">Menunggu verifikasi, disetujui, atau berlangsung</p>
        </div>

        <!-- Kartu 2: Total Riwayat Peminjaman -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-xs hover:border-amber-200 transition group">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-500">Total Riwayat Peminjaman</span>
                <span
                    class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 group-hover:bg-[#FBBF24] group-hover:text-[#730505] transition flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                </span>
            </div>
            <div class="flex items-baseline gap-2">
                <p class="text-3xl font-extrabold text-slate-800"><?= $user_pinjam_total ?></p>
                <span class="text-xs font-medium text-slate-400">transaksi</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1.5">Seluruh histori peminjaman ruangan &amp; barang</p>
        </div>

        <!-- Kartu 3: Tiket Pengaduan Dikirim -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-xs hover:border-orange-200 transition group">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-500">Tiket Pengaduan Dikirim</span>
                <span
                    class="w-10 h-10 rounded-xl bg-orange-50 text-[#EB4B28] group-hover:bg-[#EB4B28] group-hover:text-white transition flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                    </svg>
                </span>
            </div>
            <div class="flex items-baseline gap-2">
                <p class="text-3xl font-extrabold text-[#EB4B28]"><?= $user_aduan_total ?></p>
                <span class="text-xs font-medium text-slate-400">tiket</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1.5">Laporan kendala sarana &amp; prasarana prodi</p>
        </div>
    </div>

    <!-- GRID KONTEN UTAMA: RIWAYAT PEMINJAMAN (KIRI) & TIKET PENGADUAN SAYA (KANAN) -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <!-- KOLOM KIRI (2/3): RIWAYAT PENGAJUAN PEMINJAMAN SAYA -->
        <div class="xl:col-span-2 bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden flex flex-col">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap gap-3 justify-between items-center">
                <div>
                    <h3 class="font-extrabold text-slate-800 text-sm">Riwayat Pengajuan Peminjaman Saya</h3>
                    <p class="text-[11px] text-slate-400 mt-0.5">6 transaksi peminjaman terbaru milik Anda</p>
                </div>
                <a href="peminjaman.php"
                    class="text-xs font-bold text-[#DC0808] hover:text-[#8f0909] flex items-center gap-1 transition">
                    <span>Kelola &amp; Lihat Semua</span>
                    <span>&rarr;</span>
                </a>
            </div>

            <div class="overflow-x-auto flex-1">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/90 text-slate-500 uppercase text-[11px] tracking-wider">
                        <tr>
                            <th class="px-5 py-3">Kode Booking</th>
                            <th class="px-5 py-3">Nama Kegiatan</th>
                            <th class="px-5 py-3">Jadwal Pemakaian</th>
                            <th class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($user_recent_pinjam)): ?>
                            <tr>
                                <td colspan="4" class="px-5 py-12 text-center">
                                    <div class="max-w-xs mx-auto space-y-2.5">
                                        <div
                                            class="w-11 h-11 rounded-2xl bg-red-50 text-[#DC0808] mx-auto flex items-center justify-center">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                        </div>
                                        <p class="font-bold text-slate-700 text-xs">Belum ada riwayat peminjaman</p>
                                        <p class="text-[11px] text-slate-400">Mulai ajukan peminjaman ruang kelas, lab, atau
                                            inventaris barang prodi.</p>
                                        <div class="pt-1">
                                            <a href="peminjaman.php"
                                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#DC0808] hover:bg-[#B80606] text-white text-[11px] font-bold transition">
                                                + Ajukan Peminjaman
                                            </a>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($user_recent_pinjam as $up): ?>
                                <tr class="hover:bg-red-50/30 transition">
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <span
                                            class="px-2.5 py-1 rounded-lg bg-slate-100 font-mono font-bold text-slate-700 text-[11px]">
                                            <?= htmlspecialchars($up['kode_booking']) ?>
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 font-bold text-slate-800">
                                        <?= htmlspecialchars($up['judul_kegiatan']) ?>
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-500 whitespace-nowrap">
                                        <span
                                            class="font-medium text-slate-700"><?= date('d M Y', strtotime($up['waktu_mulai'])) ?></span>
                                        <span class="block text-[11px] text-slate-400">
                                            <?= date('H:i', strtotime($up['waktu_mulai'])) ?> –
                                            <?= date('H:i', strtotime($up['waktu_selesai'])) ?> WIB
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <span
                                            class="px-2.5 py-1 rounded-full font-semibold text-[11px] <?= badgeStatus($up['status_peminjaman']) ?>">
                                            <?= htmlspecialchars($up['status_peminjaman']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- KOLOM KANAN (1/3): TIKET PENGADUAN SAYA & KATALOG CEPAT -->
        <div class="space-y-6">
            <!-- Kartu Tiket Pengaduan Terbaru User -->
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="font-extrabold text-slate-800 text-sm">Pengaduan Terbaru Saya</h3>
                        <p class="text-[11px] text-slate-400 mt-0.5">Status tiket laporan Anda</p>
                    </div>
                    <a href="pengaduan.php" class="text-xs font-bold text-[#DC0808] hover:text-[#8f0909] transition">
                        Semua &rarr;
                    </a>
                </div>

                <div class="divide-y divide-slate-100">
                    <?php if (empty($user_recent_aduan)): ?>
                        <div class="p-6 text-center">
                            <p class="text-xs text-slate-400 mb-3">Belum ada tiket pengaduan yang dikirim.</p>
                            <a href="pengaduan.php"
                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full border border-slate-300 hover:border-[#DC0808] text-xs font-bold text-slate-700 hover:text-[#DC0808] transition">
                                + Laporkan Kendala
                            </a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($user_recent_aduan as $ua): ?>
                            <div class="p-4 hover:bg-red-50/25 transition">
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <span class="font-mono text-[11px] font-bold text-slate-500">
                                        <?= htmlspecialchars($ua['nomor_tiket']) ?>
                                    </span>
                                    <span
                                        class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= badgeStatus($ua['status_tiket']) ?>">
                                        <?= htmlspecialchars($ua['status_tiket']) ?>
                                    </span>
                                </div>
                                <p class="text-xs font-bold text-slate-800 line-clamp-1">
                                    <?= htmlspecialchars($ua['judul_pengaduan']) ?>
                                </p>
                                <div class="flex items-center justify-between mt-2 text-[10px] text-slate-400">
                                    <span><?= date('d M Y, H:i', strtotime($ua['created_at'])) ?></span>
                                    <span class="px-2 py-0.5 rounded-md font-semibold <?= badgePrioritas($ua['prioritas']) ?>">
                                        Prioritas: <?= htmlspecialchars($ua['prioritas']) ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Kartu Pintasan Cek Katalog -->
            <div
                class="rounded-2xl bg-gradient-to-br from-amber-50 via-orange-50/70 to-red-50/60 border border-amber-200/80 p-5">
                <div class="flex items-start gap-3">
                    <div
                        class="w-10 h-10 rounded-xl bg-[#EB4B28] text-white flex items-center justify-center flex-shrink-0 shadow-xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                        </svg>
                    </div>
                    <div class="space-y-1.5">
                        <h4 class="text-xs font-extrabold text-slate-800">Cek Ketersediaan Sebelum Meminjam</h4>
                        <p class="text-[11px] text-slate-600 leading-relaxed">
                            Lihat daftar ruangan laboratorium, kelas, serta unit proyektor atau perangkat yang sedang
                            tersedia secara real-time.
                        </p>
                        <div class="pt-1">
                            <a href="katalog_aset.php"
                                class="inline-flex items-center gap-1 text-xs font-extrabold text-[#DC0808] hover:text-[#8f0909] transition">
                                <span>Buka Katalog Sarpras</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>