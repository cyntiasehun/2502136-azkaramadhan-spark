<?php
require_once 'includes/auth_check.php';
wajibAdmin();
$page_title = 'Laporan Analitik Sarpras';

// =========================================================================
// LAPORAN 1: UTILISASI & FREKUENSI PEMINJAMAN RUANGAN (4-TABLE JOIN + COUNT + SUM)
// =========================================================================
$lap_ruangan = $pdo->query("
    SELECT r.kode_ruangan, r.nama_ruangan, g.nama_gedung, u.nama_unit,
           COUNT(p.id_peminjaman) AS total_peminjaman,
           COALESCE(SUM(TIMESTAMPDIFF(HOUR, p.waktu_mulai, p.waktu_selesai)), 0) AS total_jam_pakai
    FROM ruangan r
    JOIN gedung_lokasi g ON r.id_gedung = g.id_gedung
    JOIN unit_bagian u ON r.id_unit = u.id_unit
    LEFT JOIN detail_pinjam_ruangan dpr ON r.id_ruangan = dpr.id_ruangan
    LEFT JOIN peminjaman p ON dpr.id_peminjaman = p.id_peminjaman
         AND p.status_peminjaman IN ('Disetujui', 'Sedang Berlangsung', 'Selesai')
    GROUP BY r.id_ruangan, r.kode_ruangan, r.nama_ruangan, g.nama_gedung, u.nama_unit
    ORDER BY total_peminjaman DESC, total_jam_pakai DESC
")->fetchAll();

// =========================================================================
// LAPORAN 2: REKAPITULASI STOK & KONDISI UNIT BARANG PER KATEGORI (3-TABLE JOIN + COUNT + SUM)
// =========================================================================
$lap_inventaris = $pdo->query("
    SELECT kb.nama_kategori,
           COUNT(DISTINCT b.id_barang) AS jumlah_jenis,
           COUNT(ub.id_unit_barang) AS total_unit,
           COALESCE(SUM(CASE WHEN ub.status_ketersediaan = 'Tersedia' THEN 1 ELSE 0 END), 0) AS unit_tersedia,
           COALESCE(SUM(CASE WHEN ub.status_ketersediaan = 'Dipinjam' THEN 1 ELSE 0 END), 0) AS unit_dipinjam,
           COALESCE(SUM(CASE WHEN ub.status_ketersediaan = 'Dalam Perbaikan' THEN 1 ELSE 0 END), 0) AS unit_perbaikan,
           COALESCE(SUM(CASE WHEN ub.status_ketersediaan = 'Dihapus' THEN 1 ELSE 0 END), 0) AS unit_afkir
    FROM kategori_barang kb
    LEFT JOIN barang b ON kb.id_kategori_barang = b.id_kategori_barang
    LEFT JOIN unit_barang ub ON b.id_barang = ub.id_barang
    GROUP BY kb.id_kategori_barang, kb.nama_kategori
    ORDER BY total_unit DESC
")->fetchAll();

// =========================================================================
// LAPORAN 3: BIAYA PERBAIKAN ASET & PERFORMA VENDOR TEKNISI (JOIN + COUNT + SUM + AVG)
// =========================================================================
$lap_vendor = $pdo->query("
    SELECT vt.nama_vendor, vt.jenis_teknisi, vt.kontak_pic,
           COUNT(pa.id_perbaikan) AS total_servis,
           COALESCE(SUM(CASE WHEN pa.hasil_servis = 'Berhasil Normal' THEN 1 ELSE 0 END), 0) AS berhasil_normal,
           COALESCE(SUM(CASE WHEN pa.hasil_servis = 'Gagal / Afkir' THEN 1 ELSE 0 END), 0) AS gagal_afkir,
           COALESCE(SUM(pa.biaya_perbaikan), 0) AS total_biaya,
           COALESCE(AVG(pa.biaya_perbaikan), 0) AS rata_rata_biaya
    FROM vendor_teknisi vt
    LEFT JOIN perbaikan_aset pa ON vt.id_vendor = pa.id_vendor
    GROUP BY vt.id_vendor, vt.nama_vendor, vt.jenis_teknisi, vt.kontak_pic
    ORDER BY total_biaya DESC
")->fetchAll();

// =========================================================================
// LAPORAN 4: STATISTIK PENYELESAIAN TIKET PENGADUAN PER KATEGORI (JOIN + COUNT + SUM)
// =========================================================================
$lap_pengaduan = $pdo->query("
    SELECT kp.nama_kategori, kp.estimasi_sla_jam,
           COUNT(pg.id_pengaduan) AS total_tiket,
           COALESCE(SUM(CASE WHEN pg.status_tiket IN ('Selesai', 'Ditutup') THEN 1 ELSE 0 END), 0) AS tiket_selesai,
           COALESCE(SUM(CASE WHEN pg.status_tiket IN ('Terbuka', 'Diproses', 'Dieskalasi') THEN 1 ELSE 0 END), 0) AS tiket_aktif
    FROM kategori_pengaduan kp
    LEFT JOIN pengaduan pg ON kp.id_kategori_pengaduan = pg.id_kategori_pengaduan
    GROUP BY kp.id_kategori_pengaduan, kp.nama_kategori, kp.estimasi_sla_jam
    ORDER BY total_tiket DESC
")->fetchAll();

include 'includes/header.php';
?>

<style>
    @media print {
        aside, header, .no-print { display: none !important; }
        body { background: #fff !important; }
        main { padding: 0 !important; max-width: 100% !important; }
    }
</style>

<div class="flex flex-wrap justify-between items-center gap-3 mb-6 no-print">
    <div>
        <h3 class="font-bold text-slate-800 text-base">Laporan Rekapitulasi &amp; Analisis Data Sarpras</h3>
        <p class="text-xs text-slate-500">Dihasilkan secara real-time menggunakan multi-table JOIN dan fungsi agregat SQL (COUNT, SUM, AVG, GROUP BY)</p>
    </div>
    <button onclick="window.print()" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg shadow-sm transition">
        Cetak / Simpan PDF
    </button>
</div>

<div class="space-y-8">
    <!-- LAPORAN 1 -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50/70">
            <h4 class="font-bold text-slate-800 text-sm">1. Laporan Utilisasi &amp; Frekuensi Peminjaman Ruangan</h4>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Nama Ruangan</th>
                        <th class="px-4 py-3">Gedung &amp; Unit</th>
                        <th class="px-4 py-3 text-right">Frekuensi Pinjam</th>
                        <th class="px-4 py-3 text-right">Total Durasi Pakai</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($lap_ruangan as $lr): ?>
                    <tr>
                        <td class="px-4 py-3 font-bold text-slate-700"><?= htmlspecialchars($lr['kode_ruangan']) ?></td>
                        <td class="px-4 py-3 font-medium text-slate-800"><?= htmlspecialchars($lr['nama_ruangan']) ?></td>
                        <td class="px-4 py-3 text-slate-500"><?= htmlspecialchars($lr['nama_gedung'] . ' — ' . $lr['nama_unit']) ?></td>
                        <td class="px-4 py-3 text-right font-bold text-indigo-600"><?= $lr['total_peminjaman'] ?> Kali</td>
                        <td class="px-4 py-3 text-right font-semibold text-slate-700"><?= $lr['total_jam_pakai'] ?> Jam</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- LAPORAN 2 -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50/70">
            <h4 class="font-bold text-slate-800 text-sm">2. Laporan Rekapitulasi Unit Barang Inventaris per Kategori</h4>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Kategori Barang</th>
                        <th class="px-4 py-3 text-right">Jenis</th>
                        <th class="px-4 py-3 text-right">Total Unit</th>
                        <th class="px-4 py-3 text-right">Tersedia</th>
                        <th class="px-4 py-3 text-right">Dipinjam</th>
                        <th class="px-4 py-3 text-right">Perbaikan</th>
                        <th class="px-4 py-3 text-right">Afkir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($lap_inventaris as $li): ?>
                    <tr>
                        <td class="px-4 py-3 font-semibold text-slate-800"><?= htmlspecialchars($li['nama_kategori']) ?></td>
                        <td class="px-4 py-3 text-right text-slate-600"><?= $li['jumlah_jenis'] ?></td>
                        <td class="px-4 py-3 text-right font-bold text-slate-800"><?= $li['total_unit'] ?></td>
                        <td class="px-4 py-3 text-right font-semibold text-emerald-600"><?= $li['unit_tersedia'] ?></td>
                        <td class="px-4 py-3 text-right font-semibold text-sky-600"><?= $li['unit_dipinjam'] ?></td>
                        <td class="px-4 py-3 text-right font-semibold text-amber-600"><?= $li['unit_perbaikan'] ?></td>
                        <td class="px-4 py-3 text-right font-semibold text-rose-600"><?= $li['unit_afkir'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- LAPORAN 3 -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50/70">
            <h4 class="font-bold text-slate-800 text-sm">3. Laporan Biaya Perbaikan &amp; Kinerja Vendor Teknisi</h4>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Nama Vendor / Teknisi</th>
                        <th class="px-4 py-3">Jenis</th>
                        <th class="px-4 py-3 text-right">Total Servis</th>
                        <th class="px-4 py-3 text-right">Normal / Afkir</th>
                        <th class="px-4 py-3 text-right">Rata-Rata Biaya</th>
                        <th class="px-4 py-3 text-right">Total Biaya</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php
                    $grand_total_biaya = 0;
                    foreach ($lap_vendor as $lv):
                        $grand_total_biaya += (float)$lv['total_biaya'];
                    ?>
                    <tr>
                        <td class="px-4 py-3 font-semibold text-slate-800"><?= htmlspecialchars($lv['nama_vendor']) ?></td>
                        <td class="px-4 py-3 text-slate-500"><?= htmlspecialchars($lv['jenis_teknisi']) ?></td>
                        <td class="px-4 py-3 text-right font-semibold text-slate-700"><?= $lv['total_servis'] ?> Kali</td>
                        <td class="px-4 py-3 text-right text-slate-600">
                            <span class="text-emerald-600 font-semibold"><?= $lv['berhasil_normal'] ?></span> /
                            <span class="text-rose-600 font-semibold"><?= $lv['gagal_afkir'] ?></span>
                        </td>
                        <td class="px-4 py-3 text-right text-slate-600">Rp <?= number_format((float)$lv['rata_rata_biaya'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3 text-right font-bold text-slate-800">Rp <?= number_format((float)$lv['total_biaya'], 0, ',', '.') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-slate-50 font-bold text-slate-800">
                    <tr>
                        <td colspan="5" class="px-4 py-3 text-right">Grand Total Pengeluaran Perbaikan:</td>
                        <td class="px-4 py-3 text-right text-indigo-700">Rp <?= number_format($grand_total_biaya, 0, ',', '.') ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- LAPORAN 4 -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50/70">
            <h4 class="font-bold text-slate-800 text-sm">4. Laporan Statistik Tiket Pengaduan Helpdesk per Kategori</h4>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Kategori Pengaduan</th>
                        <th class="px-4 py-3 text-right">Target SLA</th>
                        <th class="px-4 py-3 text-right">Total Tiket</th>
                        <th class="px-4 py-3 text-right">Selesai / Ditutup</th>
                        <th class="px-4 py-3 text-right">Masih Aktif</th>
                        <th class="px-4 py-3 text-right">Rasio Penyelesaian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($lap_pengaduan as $lp):
                        $rasio = $lp['total_tiket'] > 0 ? round(($lp['tiket_selesai'] / $lp['total_tiket']) * 100, 1) : 0;
                    ?>
                    <tr>
                        <td class="px-4 py-3 font-semibold text-slate-800"><?= htmlspecialchars($lp['nama_kategori']) ?></td>
                        <td class="px-4 py-3 text-right text-slate-500"><?= $lp['estimasi_sla_jam'] ?> Jam</td>
                        <td class="px-4 py-3 text-right font-bold text-slate-800"><?= $lp['total_tiket'] ?></td>
                        <td class="px-4 py-3 text-right font-semibold text-emerald-600"><?= $lp['tiket_selesai'] ?></td>
                        <td class="px-4 py-3 text-right font-semibold text-amber-600"><?= $lp['tiket_aktif'] ?></td>
                        <td class="px-4 py-3 text-right font-bold text-indigo-600"><?= $rasio ?>%</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>