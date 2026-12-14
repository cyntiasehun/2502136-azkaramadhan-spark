<?php
require_once 'includes/auth_check.php';
$page_title = 'Dashboard';

// azka ramadhan 2502136

function badgeStatus(string $status): string
{
    return match ($status) {
        'Disetujui', 'Selesai', 'Tersedia', 'Ditutup' => 'bg-emerald-100 text-emerald-700',
        'Sedang Berlangsung', 'Diproses' => 'bg-sky-100 text-sky-700',
        'Menunggu Verifikasi', 'Terbuka', 'Dieskalasi' => 'bg-amber-100 text-amber-700',
        default => 'bg-rose-100 text-rose-700',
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
    $stmtAktif = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE id_peminjam = ? AND status_peminjaman IN ('Menunggu Verifikasi', 'Disetujui', 'Sedang Berlangsung')");
    $stmtAktif->execute([$id_user_login]);
    $user_pinjam_aktif = $stmtAktif->fetchColumn();

    $stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE id_peminjam = ?");
    $stmtTotal->execute([$id_user_login]);
    $user_pinjam_total = $stmtTotal->fetchColumn();

    $stmtAduan = $pdo->prepare("SELECT COUNT(*) FROM pengaduan WHERE id_pelapor = ?");
    $stmtAduan->execute([$id_user_login]);
    $user_aduan_total = $stmtAduan->fetchColumn();

    // Cek status sanksi aktif menggunakan Stored Procedure
    $stmtCek = $pdo->prepare("CALL sp_cek_kelayakan_peminjam(?)");
    $stmtCek->execute([$id_user_login]);
    $kelayakan = $stmtCek->fetch();
    $stmtCek->closeCursor();

    $stmtListPinjam = $pdo->prepare("
        SELECT kode_booking, judul_kegiatan, waktu_mulai, waktu_selesai, status_peminjaman
        FROM peminjaman
        WHERE id_peminjam = ?
        ORDER BY created_at DESC
        LIMIT 6
    ");
    $stmtListPinjam->execute([$id_user_login]);
    $user_recent_pinjam = $stmtListPinjam->fetchAll();
}

include 'includes/header.php';
?>

<?php if (isset($_GET['error']) && $_GET['error'] === 'akses_ditolak'): ?>
    <div class="mb-5 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm">
        Halaman tersebut hanya dapat diakses oleh akun dengan level <strong>Admin</strong>.
    </div>
<?php endif; ?>

<?php if (isAdmin()): ?>
    <!-- KARTU RINGKASAN ADMIN -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Ruangan Tersedia</p>
            <p class="text-2xl font-bold text-slate-800 mt-1"><?= $total_ruang_tersedia ?> <span
                    class="text-sm font-normal text-slate-400">Ruang</span></p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Unit Barang Siap Pinjam</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1"><?= $total_unit_tersedia ?> <span
                    class="text-sm font-normal text-slate-400">Unit</span></p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Menunggu Verifikasi Pinjam</p>
            <p class="text-2xl font-bold text-amber-600 mt-1"><?= $pinjam_pending ?> <span
                    class="text-sm font-normal text-slate-400">Pengajuan</span></p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Tiket Pengaduan Aktif</p>
            <p class="text-2xl font-bold text-indigo-600 mt-1"><?= $aduan_aktif ?> <span
                    class="text-sm font-normal text-slate-400">Tiket</span></p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Tabel Peminjaman Terbaru -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex justify-between items-center">
                <h3 class="font-bold text-slate-800 text-sm">Pengajuan Peminjaman Terbaru</h3>
                <a href="peminjaman.php" class="text-xs font-semibold text-indigo-600 hover:underline">Lihat Semua
                    &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase">
                        <tr>
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Peminjam &amp; Kegiatan</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($recent_pinjam as $rp): ?>
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-semibold text-slate-700"><?= htmlspecialchars($rp['kode_booking']) ?>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-800"><?= htmlspecialchars($rp['judul_kegiatan']) ?></p>
                                    <p class="text-slate-400"><?= htmlspecialchars($rp['nama_lengkap']) ?></p>
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        class="px-2.5 py-1 rounded-full font-medium <?= badgeStatus($rp['status_peminjaman']) ?>">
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
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex justify-between items-center">
                <h3 class="font-bold text-slate-800 text-sm">Tiket Pengaduan Sarpras Terbaru</h3>
                <a href="pengaduan.php" class="text-xs font-semibold text-indigo-600 hover:underline">Kelola Tiket
                    &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase">
                        <tr>
                            <th class="px-4 py-3">Tiket</th>
                            <th class="px-4 py-3">Keluhan</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($recent_aduan as $ra): ?>
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-semibold text-slate-700"><?= htmlspecialchars($ra['nomor_tiket']) ?>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-800"><?= htmlspecialchars($ra['judul_pengaduan']) ?></p>
                                    <p class="text-slate-400">Pelapor: <?= htmlspecialchars($ra['nama_lengkap']) ?></p>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-1 rounded-full font-medium <?= badgeStatus($ra['status_tiket']) ?>">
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
    <!-- BANNER KELAYAKAN PEMINJAM (DARI STORED PROCEDURE) -->
    <?php if (isset($kelayakan) && (int) $kelayakan['layak'] === 0): ?>
        <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
            <strong>Perhatian:</strong> <?= htmlspecialchars($kelayakan['pesan']) ?>
        </div>
    <?php endif; ?>

    <!-- KARTU RINGKASAN USER -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-6">
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Peminjaman Berjalan / Pending</p>
            <p class="text-2xl font-bold text-indigo-600 mt-1"><?= $user_pinjam_aktif ?></p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Total Riwayat Peminjaman</p>
            <p class="text-2xl font-bold text-slate-800 mt-1"><?= $user_pinjam_total ?></p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Tiket Pengaduan Dikirim</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1"><?= $user_aduan_total ?></p>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap gap-3 justify-between items-center">
            <h3 class="font-bold text-slate-800 text-sm">Riwayat Pengajuan Peminjaman Saya</h3>
            <div class="flex gap-2">
                <a href="peminjaman.php"
                    class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg transition">
                    + Ajukan Peminjaman
                </a>
                <a href="pengaduan.php"
                    class="px-3.5 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-lg transition">
                    + Buat Pengaduan
                </a>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">Kode Booking</th>
                        <th class="px-5 py-3">Nama Kegiatan</th>
                        <th class="px-5 py-3">Jadwal</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($user_recent_pinjam)): ?>
                        <tr>
                            <td colspan="4" class="px-5 py-6 text-center text-slate-400">Belum ada riwayat peminjaman.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($user_recent_pinjam as $up): ?>
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3.5 font-semibold text-slate-700"><?= htmlspecialchars($up['kode_booking']) ?>
                                </td>
                                <td class="px-5 py-3.5 font-medium text-slate-800"><?= htmlspecialchars($up['judul_kegiatan']) ?>
                                </td>
                                <td class="px-5 py-3.5 text-slate-500"><?= date('d M Y H:i', strtotime($up['waktu_mulai'])) ?></td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2.5 py-1 rounded-full font-medium <?= badgeStatus($up['status_peminjaman']) ?>">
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
<?php endif; ?>

<?php include 'includes/footer.php'; ?>