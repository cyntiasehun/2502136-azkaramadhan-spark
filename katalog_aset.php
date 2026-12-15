<?php
require_once 'includes/auth_check.php';
date_default_timezone_set('Asia/Jakarta');
$pdo->exec("SET time_zone = '+07:00'");

$page_title = 'Katalog Ruangan & Barang';

$keyword = trim($_GET['q'] ?? '');
$id_kategori = (int) ($_GET['kategori'] ?? 0);

// 1. Ambil daftar ruangan beserta gedung, unit pemilik, fasilitas permanen, & status pemakaian saat ini
$sqlRuangan = "
    SELECT r.*, g.nama_gedung, u.nama_unit,
           GROUP_CONCAT(DISTINCT CONCAT(f.nama_fasilitas, ' (', dfr.jumlah, ' ', f.satuan, ' - ', dfr.kondisi, ')') SEPARATOR ', ') AS daftar_fasilitas,
           (
               SELECT COUNT(*)
               FROM detail_pinjam_ruangan dpr
               JOIN peminjaman p ON dpr.id_peminjaman = p.id_peminjaman
               WHERE dpr.id_ruangan = r.id_ruangan
                 AND p.status_peminjaman IN ('Disetujui', 'Sedang Berlangsung')
                 AND NOW() BETWEEN p.waktu_mulai AND p.waktu_selesai
           ) AS sedang_dipakai,
           (
               SELECT COUNT(*)
               FROM jadwal_kuliah_tetap jkt
               WHERE jkt.id_ruangan = r.id_ruangan
                 AND jkt.status_jadwal = 'Aktif'
                 AND jkt.hari = ELT(DAYOFWEEK(NOW()), 'Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu')
                 AND CURTIME() BETWEEN jkt.jam_mulai AND jkt.jam_selesai
           ) AS sedang_kelas
    FROM ruangan r
    JOIN gedung_lokasi g ON r.id_gedung = g.id_gedung
    JOIN unit_bagian u ON r.id_unit = u.id_unit
    LEFT JOIN detail_fasilitas_ruangan dfr ON r.id_ruangan = dfr.id_ruangan
    LEFT JOIN fasilitas_ruangan f ON dfr.id_fasilitas = f.id_fasilitas
    WHERE (:kw1 = '' OR r.nama_ruangan LIKE :kw2 OR r.kode_ruangan LIKE :kw3 OR g.nama_gedung LIKE :kw4)
    GROUP BY r.id_ruangan
    ORDER BY g.kode_gedung, r.kode_ruangan
";
$stmtRuang = $pdo->prepare($sqlRuangan);
$likeKw = "%$keyword%";
$stmtRuang->execute([
    ':kw1' => $keyword,
    ':kw2' => $likeKw,
    ':kw3' => $likeKw,
    ':kw4' => $likeKw,
]);
$daftar_ruangan = $stmtRuang->fetchAll();

// 1b. Ambil jadwal kelas tetap prodi per ruangan
$stmtKelasTetap = $pdo->query("
    SELECT id_ruangan, hari, jam_mulai, jam_selesai, kode_matkul, nama_matkul, kelas, nama_dosen
    FROM jadwal_kuliah_tetap
    WHERE status_jadwal = 'Aktif'
    ORDER BY FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'), jam_mulai ASC
");
$kelas_per_ruangan = [];
foreach ($stmtKelasTetap->fetchAll() as $kt) {
    $kelas_per_ruangan[$kt['id_ruangan']][] = $kt;
}

// 1c. Ambil jadwal peminjaman insidental yang sedang berjalan atau akan datang
$stmtJadwal = $pdo->query("
    SELECT dpr.id_ruangan, p.judul_kegiatan, p.waktu_mulai, p.waktu_selesai, p.status_peminjaman
    FROM detail_pinjam_ruangan dpr
    JOIN peminjaman p ON dpr.id_peminjaman = p.id_peminjaman
    WHERE p.status_peminjaman IN ('Menunggu Verifikasi', 'Disetujui', 'Sedang Berlangsung')
      AND p.waktu_selesai >= NOW()
    ORDER BY p.waktu_mulai ASC
");
$jadwal_per_ruangan = [];
foreach ($stmtJadwal->fetchAll() as $jw) {
    $jadwal_per_ruangan[$jw['id_ruangan']][] = $jw;
}

// 2. Ambil daftar kategori barang untuk filter
$daftar_kategori = $pdo->query("SELECT * FROM kategori_barang ORDER BY nama_kategori")->fetchAll();

// 3. Ambil katalog unit barang siap pinjam dari VIEW v_katalog_aset_tersedia
$sqlBarang = "
    SELECT v.*, b.id_kategori_barang
    FROM v_katalog_aset_tersedia v
    JOIN barang b ON v.kode_katalog = b.kode_katalog
    WHERE (:kw1 = '' OR v.nama_barang LIKE :kw2 OR v.kode_inventaris LIKE :kw3 OR v.merk_tipe LIKE :kw4)
      AND (:kat = 0 OR b.id_kategori_barang = :kat2)
    ORDER BY v.nama_barang, v.kode_inventaris
";
$stmtBarang = $pdo->prepare($sqlBarang);
$stmtBarang->execute([
    ':kw1' => $keyword,
    ':kw2' => $likeKw,
    ':kw3' => $likeKw,
    ':kw4' => $likeKw,
    ':kat' => $id_kategori,
    ':kat2' => $id_kategori,
]);
$daftar_barang = $stmtBarang->fetchAll();

include 'includes/header.php';
?>

<!-- PANEL PENCARIAN & FILTER -->
<div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm mb-7">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3.5">
        <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-[#DC0808]"></span>
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600">Cari &amp; Filter Ketersediaan Aset
            </h2>
        </div>
        <div class="flex items-center gap-3 text-xs font-semibold">
            <a href="#daftar-ruangan" class="text-slate-500 hover:text-[#DC0808] transition">Ruangan
                (<?= count($daftar_ruangan) ?>)</a>
            <span class="text-slate-300">|</span>
            <a href="#daftar-barang" class="text-slate-500 hover:text-[#DC0808] transition">Unit Barang
                (<?= count($daftar_barang) ?>)</a>
        </div>
    </div>

    <form method="GET" class="flex flex-col sm:flex-row gap-3">
        <div class="relative flex-1">
            <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"
                fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z" />
            </svg>
            <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>"
                placeholder="Cari nama ruangan, gedung, nama barang, atau kode inventaris..."
                class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-300 text-sm text-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#DC0808]/20 focus:border-[#DC0808] transition">
        </div>

        <select name="kategori"
            class="px-4 py-2.5 rounded-xl border border-slate-300 text-sm text-slate-700 bg-white focus:outline-none focus:ring-2 focus:ring-[#DC0808]/20 focus:border-[#DC0808] transition">
            <option value="0">Semua Kategori Barang</option>
            <?php foreach ($daftar_kategori as $kat): ?>
                <option value="<?= $kat['id_kategori_barang'] ?>" <?= $id_kategori === (int) $kat['id_kategori_barang'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($kat['nama_kategori']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit"
            class="px-6 py-2.5 bg-[#DC0808] hover:bg-[#b50606] text-white text-sm font-semibold rounded-xl shadow-sm transition cursor-pointer">
            Cari Aset
        </button>

        <?php if ($keyword !== '' || $id_kategori > 0): ?>
            <a href="katalog_aset.php"
                class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold rounded-xl text-center transition">
                Reset
            </a>
        <?php endif; ?>
    </form>
</div>

<!-- BAGIAN 1: DAFTAR SARANA RUANGAN & LABORATORIUM -->
<div id="daftar-ruangan" class="mb-9 scroll-mt-6">
    <div class="flex flex-wrap justify-between items-center gap-3 mb-4">
        <div class="flex items-center gap-3">
            <div
                class="w-9 h-9 rounded-xl bg-rose-50 border border-rose-200 text-[#DC0808] flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
            </div>
            <div>
                <h3 class="font-bold text-slate-800 text-base">Daftar Sarana Ruangan &amp; Laboratorium</h3>
                <p class="text-xs text-slate-500">Ruangan hanya dapat dibooking di luar jam kelas tetap prodi dan jadwal
                    terbooking</p>
            </div>
        </div>

        <?php if (!isAdmin()): ?>
            <a href="peminjaman.php"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#EB4B28] hover:bg-[#d63e1c] text-white text-xs font-semibold shadow-sm transition">
                <span>+ Ajukan Reservasi Ruangan</span>
            </a>
        <?php endif; ?>
    </div>

    <?php if (empty($daftar_ruangan)): ?>
        <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-400">
            Tidak ada ruangan yang cocok dengan kata kunci pencarian.
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            <?php foreach ($daftar_ruangan as $r): ?>
                <?php
                $list_kelas = $kelas_per_ruangan[$r['id_ruangan']] ?? [];
                $list_jadwal = $jadwal_per_ruangan[$r['id_ruangan']] ?? [];
                ?>
                <div
                    class="bg-white rounded-2xl border border-slate-200 hover:border-red-200 p-5 shadow-sm hover:shadow-md transition flex flex-col justify-between">
                    <div>
                        <div class="flex justify-between items-start gap-2 mb-3">
                            <span
                                class="text-xs font-extrabold px-2.5 py-1 rounded-lg bg-rose-50 text-[#8f0909] border border-rose-200/80 tracking-wide">
                                <?= htmlspecialchars($r['kode_ruangan']) ?>
                            </span>

                            <?php if ($r['status_ruangan'] !== 'Tersedia'): ?>
                                <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-rose-100 text-rose-700">
                                    <?= htmlspecialchars($r['status_ruangan']) ?>
                                </span>
                            <?php elseif ((int) $r['sedang_kelas'] > 0): ?>
                                <span
                                    class="text-xs font-semibold px-2.5 py-1 rounded-full bg-rose-100 text-[#8f0909] border border-rose-200">
                                    Sedang Ada Kelas
                                </span>
                            <?php elseif ((int) $r['sedang_dipakai'] > 0): ?>
                                <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-amber-100 text-amber-800">
                                    Sedang Digunakan
                                </span>
                            <?php else: ?>
                                <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700">
                                    Tersedia
                                </span>
                            <?php endif; ?>
                        </div>

                        <h4 class="font-bold text-slate-800 text-[15px] leading-snug">
                            <?= htmlspecialchars($r['nama_ruangan']) ?>
                        </h4>
                        <p class="text-xs text-slate-500 mt-1">
                            <?= htmlspecialchars($r['nama_gedung']) ?> &bull; Lantai <?= $r['lantai'] ?> &bull; Kapasitas
                            <?= $r['kapasitas'] ?> org
                        </p>
                        <p class="text-[11px] text-[#DC0808] font-semibold mt-1.5">
                            Pengelola: <?= htmlspecialchars($r['nama_unit']) ?>
                        </p>
                    </div>

                    <div class="mt-4 pt-3.5 border-t border-slate-100 space-y-3 text-xs text-slate-600">
                        <div class="p-3 rounded-xl bg-slate-50/80 border border-slate-100">
                            <span class="font-semibold text-slate-700 block mb-0.5">Fasilitas Permanen:</span>
                            <?= $r['daftar_fasilitas'] ? htmlspecialchars($r['daftar_fasilitas']) : '<span class="text-slate-400 italic">Standar ruang kelas</span>' ?>
                        </div>

                        <!-- Info Jadwal Kelas Tetap Prodi -->
                        <div class="pt-2.5 border-t border-slate-100">
                            <span class="font-semibold text-slate-700 block mb-1.5">Jadwal Kelas Tetap Prodi:</span>
                            <?php if (empty($list_kelas)): ?>
                                <span class="text-[11px] text-slate-400 italic">Tidak ada jadwal kuliah rutin (bebas kelas).</span>
                            <?php else: ?>
                                <ul class="space-y-1.5">
                                    <?php foreach ($list_kelas as $kl): ?>
                                        <li class="px-2.5 py-2 rounded-xl bg-rose-50/70 border border-rose-200/80 text-[11px]">
                                            <div class="flex items-center justify-between gap-1">
                                                <span class="font-extrabold text-[#8f0909]">
                                                    <?= htmlspecialchars($kl['hari']) ?>,
                                                    <?= substr($kl['jam_mulai'], 0, 5) ?>–<?= substr($kl['jam_selesai'], 0, 5) ?>
                                                </span>
                                                <span
                                                    class="px-2 py-0.5 rounded-full bg-white text-[#8f0909] border border-rose-200 font-bold text-[10px]">
                                                    <?= htmlspecialchars($kl['kelas']) ?>
                                                </span>
                                            </div>
                                            <p class="text-slate-700 font-semibold truncate mt-0.5">
                                                <?= htmlspecialchars($kl['nama_matkul']) ?>
                                            </p>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>

                        <!-- Info Jadwal Terbooking / Antrean -->
                        <div class="pt-2.5 border-t border-slate-100">
                            <span class="font-semibold text-slate-700 block mb-1.5">Jadwal Terbooking / Antrean:</span>
                            <?php if (empty($list_jadwal)): ?>
                                <div
                                    class="px-3 py-2 rounded-xl bg-emerald-50/70 border border-emerald-100 text-[11px] font-medium text-emerald-700">
                                    Kosong — siap dipesan di luar jam kelas
                                </div>
                            <?php else: ?>
                                <ul class="space-y-1.5">
                                    <?php foreach (array_slice($list_jadwal, 0, 3) as $jw): ?>
                                        <?php
                                        $mulai = date('d M H:i', strtotime($jw['waktu_mulai']));
                                        $selesai = (date('Y-m-d', strtotime($jw['waktu_mulai'])) === date('Y-m-d', strtotime($jw['waktu_selesai'])))
                                            ? date('H:i', strtotime($jw['waktu_selesai']))
                                            : date('d M H:i', strtotime($jw['waktu_selesai']));
                                        $is_disetujui = in_array($jw['status_peminjaman'], ['Disetujui', 'Sedang Berlangsung'], true);
                                        ?>
                                        <li class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 text-[11px]">
                                            <div class="flex items-center justify-between gap-1">
                                                <span class="font-bold text-slate-700"><?= $mulai ?>–<?= $selesai ?></span>
                                                <span
                                                    class="px-2 py-0.5 rounded-full text-[10px] font-semibold <?= $is_disetujui ? 'bg-rose-100 text-[#8f0909]' : 'bg-amber-100 text-amber-800' ?>">
                                                    <?= htmlspecialchars($jw['status_peminjaman']) ?>
                                                </span>
                                            </div>
                                            <p class="text-slate-500 truncate mt-0.5"><?= htmlspecialchars($jw['judul_kegiatan']) ?></p>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <?php if (count($list_jadwal) > 3): ?>
                                    <p class="text-[11px] text-slate-400 mt-1.5">+<?= count($list_jadwal) - 3 ?> jadwal lainnya</p>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- BAGIAN 2: KATALOG UNIT BARANG (DARI VIEW v_katalog_aset_tersedia) -->
<div id="daftar-barang" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden scroll-mt-6">
    <div
        class="px-6 py-4 border-b border-slate-200 flex flex-wrap gap-3 justify-between items-center bg-gradient-to-r from-white to-rose-50/40">
        <div class="flex items-center gap-3">
            <div
                class="w-9 h-9 rounded-xl bg-rose-50 border border-rose-200 text-[#DC0808] flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
            </div>
            <div>
                <h3 class="font-bold text-slate-800 text-base">Unit Barang Inventaris Siap Pinjam</h3>
                <p class="text-xs text-slate-500">Menampilkan unit fisik berstatus Tersedia dan kondisi Baik</p>
            </div>
        </div>

        <span class="text-xs font-bold bg-rose-50 text-[#8f0909] border border-rose-200 px-3.5 py-1.5 rounded-full">
            <?= count($daftar_barang) ?> Unit Tersedia
        </span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider text-[11px] border-b border-slate-200">
                <tr>
                    <th class="px-5 py-3.5">Kode Inventaris</th>
                    <th class="px-5 py-3.5">Nama Barang &amp; Merk</th>
                    <th class="px-5 py-3.5">Kategori</th>
                    <th class="px-5 py-3.5">Lokasi Simpan</th>
                    <th class="px-5 py-3.5">Batas Pinjam</th>
                    <th class="px-5 py-3.5">Akses Mahasiswa</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($daftar_barang)): ?>
                    <tr>
                        <td colspan="6" class="px-5 py-8 text-center text-slate-400">
                            Tidak ada unit barang tersedia yang sesuai pencarian.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftar_barang as $b): ?>
                        <tr class="hover:bg-rose-50/40 transition">
                            <td class="px-5 py-3.5">
                                <span class="inline-block px-2.5 py-1 rounded-lg bg-slate-100 text-slate-800 font-bold">
                                    <?= htmlspecialchars($b['kode_inventaris']) ?>
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-800"><?= htmlspecialchars($b['nama_barang']) ?></p>
                                <p class="text-slate-400 mt-0.5"><?= htmlspecialchars($b['merk_tipe'] ?? '-') ?> &bull; SN:
                                    <?= htmlspecialchars($b['nomor_seri'] ?? '-') ?>
                                </p>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-1 rounded-md bg-slate-100/80 text-slate-600 font-medium">
                                    <?= htmlspecialchars($b['nama_kategori']) ?>
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-slate-700 font-medium">
                                <?= htmlspecialchars($b['nama_ruangan'] ?? 'Gudang Utama') ?>
                                <span
                                    class="block text-[11px] text-slate-400 font-normal mt-0.5"><?= htmlspecialchars($b['unit_pemilik']) ?></span>
                            </td>
                            <td class="px-5 py-3.5 font-semibold text-slate-700">Maks. <?= $b['maks_hari_pinjam'] ?> hari</td>
                            <td class="px-5 py-3.5">
                                <?php if ($b['boleh_dipinjam_mahasiswa']): ?>
                                    <span
                                        class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700 font-semibold">Boleh</span>
                                <?php else: ?>
                                    <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 font-semibold">Khusus
                                        Dosen</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>