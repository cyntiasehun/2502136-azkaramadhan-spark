<?php
require_once 'includes/auth_check.php';
wajibAdmin();
date_default_timezone_set('Asia/Jakarta');
$pdo->exec("SET time_zone = '+07:00'");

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

// Ringkasan angka agregat untuk Hero Banner
$sum_pinjam_ruang = array_sum(array_column($lap_ruangan, 'total_peminjaman'));
$sum_jam_ruang = array_sum(array_column($lap_ruangan, 'total_jam_pakai'));
$sum_total_unit = array_sum(array_column($lap_inventaris, 'total_unit'));
$sum_biaya_servis = array_sum(array_column($lap_vendor, 'total_biaya'));
$sum_total_tiket = array_sum(array_column($lap_pengaduan, 'total_tiket'));
$sum_selesai_tiket = array_sum(array_column($lap_pengaduan, 'tiket_selesai'));
$persen_sla_global = $sum_total_tiket > 0 ? round(($sum_selesai_tiket / $sum_total_tiket) * 100, 1) : 0;

include 'includes/header.php';
?>

<style>
    @media print {
        aside, header, .no-print { display: none !important; }
        body { background: #fff !important; }
        main { padding: 0 !important; max-width: 100% !important; }
        .print-only { display: block !important; }
        .kartu-laporan { display: block !important; break-inside: avoid; box-shadow: none !important; border: 1px solid #cbd5e1 !important; }
    }
</style>

<!-- HEADER KHUSUS SAAT DICETAK KE PDF / PRINTER -->
<div class="hidden print-only mb-5 pb-3 border-b-2 border-[#8f0909]">
    <h2 class="text-lg font-extrabold text-slate-900">LAPORAN REKAPITULASI &amp; ANALISIS SARANA PRASARANA (SPARK)</h2>
    <p class="text-xs text-slate-600 mt-0.5">
        Dicetak oleh: <?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Administrator') ?> &bull; Waktu Cetak: <?= date('d M Y, H:i') ?> WIB
    </p>
</div>

<!-- HERO HEADER LAPORAN ANALITIK -->
<div class="no-print mb-6 rounded-2xl p-5 bg-gradient-to-r from-[#8f0909] via-[#a30c0c] to-[#DC0808] border border-[#6e0606] text-white flex flex-col lg:flex-row lg:items-center justify-between gap-4 shadow-xs">
    <div>
        <span class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-black/25 text-[#FBBF24] border border-white/15 mb-1.5">
            Analitik &amp; Agregasi SQL
        </span>
        <h3 class="font-extrabold text-base sm:text-lg text-white">Laporan Rekapitulasi &amp; Analisis Data Sarpras</h3>
        <p class="text-xs text-white/85 mt-0.5">
            Dihasilkan secara real-time menggunakan multi-table <strong>JOIN</strong> serta fungsi agregat SQL (<strong>COUNT</strong>, <strong>SUM</strong>, <strong>AVG</strong>, <strong>GROUP BY</strong>).
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2.5 flex-shrink-0">
        <div class="grid grid-cols-3 gap-2 text-center">
            <div class="px-3 py-2 rounded-xl bg-black/20 border border-white/15">
                <span class="text-sm sm:text-base font-extrabold text-[#FBBF24] block leading-tight"><?= $sum_pinjam_ruang ?>x</span>
                <span class="text-[10px] text-white/80 font-semibold">Reservasi Ruang</span>
            </div>
            <div class="px-3 py-2 rounded-xl bg-black/20 border border-white/15">
                <span class="text-sm sm:text-base font-extrabold text-white block leading-tight"><?= $sum_total_unit ?></span>
                <span class="text-[10px] text-white/80 font-semibold">Unit Aset</span>
            </div>
            <div class="px-3 py-2 rounded-xl bg-black/20 border border-white/15">
                <span class="text-sm sm:text-base font-extrabold text-emerald-300 block leading-tight"><?= $persen_sla_global ?>%</span>
                <span class="text-[10px] text-white/80 font-semibold">Tiket Selesai</span>
            </div>
        </div>

        <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white text-[#8f0909] hover:bg-[#FBBF24] hover:text-[#570303] text-xs font-extrabold shadow-md transition cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
            </svg>
            <span>Cetak / Simpan PDF</span>
        </button>
    </div>
</div>

<!-- BAR NAVIGASI TAB LAPORAN & PENCARIAN CEPAT -->
<div class="no-print bg-white rounded-2xl border border-slate-200 shadow-sm p-4 mb-6 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
    <div class="flex flex-wrap gap-1.5" id="tabNavLaporan">
        <button type="button" data-target="all" onclick="pilihTabLaporan(this)"
                class="tab-lap inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold border transition cursor-pointer bg-[#8f0909] text-white border-[#8f0909] shadow-xs">
            <span>Semua Laporan (4)</span>
        </button>
        <button type="button" data-target="lap-1" onclick="pilihTabLaporan(this)"
                class="tab-lap inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold border transition cursor-pointer bg-slate-50 text-slate-600 border-slate-200 hover:bg-red-50 hover:text-[#8f0909] hover:border-red-200">
            <span>1. Utilisasi Ruangan</span>
        </button>
        <button type="button" data-target="lap-2" onclick="pilihTabLaporan(this)"
                class="tab-lap inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold border transition cursor-pointer bg-slate-50 text-slate-600 border-slate-200 hover:bg-red-50 hover:text-[#8f0909] hover:border-red-200">
            <span>2. Stok Inventaris</span>
        </button>
        <button type="button" data-target="lap-3" onclick="pilihTabLaporan(this)"
                class="tab-lap inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold border transition cursor-pointer bg-slate-50 text-slate-600 border-slate-200 hover:bg-red-50 hover:text-[#8f0909] hover:border-red-200">
            <span>3. Biaya &amp; Vendor Servis</span>
        </button>
        <button type="button" data-target="lap-4" onclick="pilihTabLaporan(this)"
                class="tab-lap inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold border transition cursor-pointer bg-slate-50 text-slate-600 border-slate-200 hover:bg-red-50 hover:text-[#8f0909] hover:border-red-200">
            <span>4. Statistik Pengaduan</span>
        </button>
    </div>

    <div class="relative w-full lg:w-64">
        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z"/>
        </svg>
        <input type="text" id="cariLaporan" onkeyup="filterSemuaLaporan()"
               placeholder="Saring baris di seluruh tabel..."
               class="w-full pl-8 pr-3.5 py-2 rounded-xl border border-slate-300 bg-white text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
    </div>
</div>

<div class="space-y-7">
    <!-- ===================================================================== -->
    <!-- LAPORAN 1: UTILISASI & FREKUENSI PEMINJAMAN RUANGAN                   -->
    <!-- ===================================================================== -->
    <div id="lap-1" class="kartu-laporan bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 bg-gradient-to-r from-white to-rose-50/40 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="w-7 h-7 rounded-lg bg-[#8f0909] text-white text-xs font-extrabold flex items-center justify-center flex-shrink-0">1</span>
                <div>
                    <h4 class="font-extrabold text-slate-800 text-sm">Laporan Utilisasi &amp; Frekuensi Peminjaman Ruangan</h4>
                    <p class="text-[11px] text-slate-500">Agregasi frekuensi reservasi dan akumulasi jam penggunaan efektif per ruangan</p>
                </div>
            </div>
            <span class="text-xs font-bold bg-rose-50 text-[#8f0909] border border-rose-200 px-3 py-1 rounded-full">
                Total <?= $sum_jam_ruang ?> Jam Terpakai
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="tabel-analitik w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Kode</th>
                        <th class="px-5 py-3.5">Nama Ruangan</th>
                        <th class="px-5 py-3.5">Gedung &amp; Unit Pengelola</th>
                        <th class="px-5 py-3.5 text-right">Frekuensi Pinjam</th>
                        <th class="px-5 py-3.5 text-right">Total Durasi Pakai</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($lap_ruangan as $lr): ?>
                        <tr class="hover:bg-rose-50/35 transition">
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-1 rounded-lg bg-rose-50 text-[#8f0909] border border-rose-200/80 font-extrabold">
                                    <?= htmlspecialchars($lr['kode_ruangan']) ?>
                                </span>
                            </td>
                            <td class="px-5 py-3.5 font-bold text-slate-800"><?= htmlspecialchars($lr['nama_ruangan']) ?></td>
                            <td class="px-5 py-3.5 text-slate-500"><?= htmlspecialchars($lr['nama_gedung'] . ' — ' . $lr['nama_unit']) ?></td>
                            <td class="px-5 py-3.5 text-right">
                                <span class="px-2.5 py-1 rounded-full bg-rose-50 text-[#8f0909] font-extrabold">
                                    <?= (int) $lr['total_peminjaman'] ?> Kali
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right font-bold text-slate-700"><?= (int) $lr['total_jam_pakai'] ?> Jam</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-slate-50/90 border-t border-slate-200 font-extrabold text-slate-800">
                    <tr>
                        <td colspan="3" class="px-5 py-3.5 text-right text-slate-600">Total Keseluruhan Utilisasi Ruangan:</td>
                        <td class="px-5 py-3.5 text-right text-[#8f0909]"><?= $sum_pinjam_ruang ?> Kali</td>
                        <td class="px-5 py-3.5 text-right text-slate-900"><?= $sum_jam_ruang ?> Jam</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- LAPORAN 2: REKAPITULASI UNIT BARANG INVENTARIS PER KATEGORI           -->
    <!-- ===================================================================== -->
    <div id="lap-2" class="kartu-laporan bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 bg-gradient-to-r from-white to-rose-50/40 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="w-7 h-7 rounded-lg bg-[#8f0909] text-white text-xs font-extrabold flex items-center justify-center flex-shrink-0">2</span>
                <div>
                    <h4 class="font-extrabold text-slate-800 text-sm">Laporan Rekapitulasi Unit Barang Inventaris per Kategori</h4>
                    <p class="text-[11px] text-slate-500">Distribusi status ketersediaan fisik unit ber-barcode pada setiap kategori inventaris</p>
                </div>
            </div>
            <span class="text-xs font-bold bg-rose-50 text-[#8f0909] border border-rose-200 px-3 py-1 rounded-full">
                <?= $sum_total_unit ?> Unit Terdaftar
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="tabel-analitik w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Kategori Barang</th>
                        <th class="px-5 py-3.5 text-right">Jenis</th>
                        <th class="px-5 py-3.5 text-right">Total Unit</th>
                        <th class="px-5 py-3.5 text-right">Tersedia</th>
                        <th class="px-5 py-3.5 text-right">Dipinjam</th>
                        <th class="px-5 py-3.5 text-right">Perbaikan</th>
                        <th class="px-5 py-3.5 text-right">Afkir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php
                    $tot_jenis = 0;
                    $tot_tersedia = 0;
                    $tot_dipinjam = 0;
                    $tot_perbaikan = 0;
                    $tot_afkir = 0;
                    foreach ($lap_inventaris as $li):
                        $tot_jenis += (int) $li['jumlah_jenis'];
                        $tot_tersedia += (int) $li['unit_tersedia'];
                        $tot_dipinjam += (int) $li['unit_dipinjam'];
                        $tot_perbaikan += (int) $li['unit_perbaikan'];
                        $tot_afkir += (int) $li['unit_afkir'];
                        ?>
                        <tr class="hover:bg-rose-50/35 transition">
                            <td class="px-5 py-3.5 font-bold text-slate-800"><?= htmlspecialchars($li['nama_kategori']) ?></td>
                            <td class="px-5 py-3.5 text-right text-slate-600"><?= (int) $li['jumlah_jenis'] ?></td>
                            <td class="px-5 py-3.5 text-right font-extrabold text-slate-800"><?= (int) $li['total_unit'] ?></td>
                            <td class="px-5 py-3.5 text-right">
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold"><?= (int) $li['unit_tersedia'] ?></span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <span class="px-2 py-0.5 rounded-full bg-sky-100 text-sky-700 font-bold"><?= (int) $li['unit_dipinjam'] ?></span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold"><?= (int) $li['unit_perbaikan'] ?></span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <span class="px-2 py-0.5 rounded-full bg-rose-100 text-[#8f0909] font-bold"><?= (int) $li['unit_afkir'] ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-slate-50/90 border-t border-slate-200 font-extrabold text-slate-800">
                    <tr>
                        <td class="px-5 py-3.5 text-right text-slate-600">Total Keseluruhan Inventaris:</td>
                        <td class="px-5 py-3.5 text-right text-slate-700"><?= $tot_jenis ?></td>
                        <td class="px-5 py-3.5 text-right text-slate-900"><?= $sum_total_unit ?></td>
                        <td class="px-5 py-3.5 text-right text-emerald-700"><?= $tot_tersedia ?></td>
                        <td class="px-5 py-3.5 text-right text-sky-700"><?= $tot_dipinjam ?></td>
                        <td class="px-5 py-3.5 text-right text-amber-700"><?= $tot_perbaikan ?></td>
                        <td class="px-5 py-3.5 text-right text-[#8f0909]"><?= $tot_afkir ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- LAPORAN 3: BIAYA PERBAIKAN & KINERJA VENDOR TEKNISI                   -->
    <!-- ===================================================================== -->
    <div id="lap-3" class="kartu-laporan bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 bg-gradient-to-r from-white to-rose-50/40 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="w-7 h-7 rounded-lg bg-[#8f0909] text-white text-xs font-extrabold flex items-center justify-center flex-shrink-0">3</span>
                <div>
                    <h4 class="font-extrabold text-slate-800 text-sm">Laporan Biaya Perbaikan &amp; Kinerja Vendor Teknisi</h4>
                    <p class="text-[11px] text-slate-500">Rekap total pengeluaran servis, rata-rata biaya per perbaikan, dan tingkat keberhasilan vendor</p>
                </div>
            </div>
            <span class="text-xs font-bold bg-rose-50 text-[#8f0909] border border-rose-200 px-3 py-1 rounded-full">
                Total Biaya: Rp <?= number_format($sum_biaya_servis, 0, ',', '.') ?>
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="tabel-analitik w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Nama Vendor / Teknisi</th>
                        <th class="px-5 py-3.5">Jenis &amp; PIC</th>
                        <th class="px-5 py-3.5 text-right">Total Servis</th>
                        <th class="px-5 py-3.5 text-right">Normal / Afkir</th>
                        <th class="px-5 py-3.5 text-right">Rata-Rata Biaya</th>
                        <th class="px-5 py-3.5 text-right">Total Biaya</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php
                    $grand_total_biaya = 0;
                    $grand_total_servis = 0;
                    foreach ($lap_vendor as $lv):
                        $grand_total_biaya += (float) $lv['total_biaya'];
                        $grand_total_servis += (int) $lv['total_servis'];
                        ?>
                        <tr class="hover:bg-rose-50/35 transition">
                            <td class="px-5 py-3.5 font-bold text-slate-800"><?= htmlspecialchars($lv['nama_vendor']) ?></td>
                            <td class="px-5 py-3.5">
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold text-[11px]">
                                    <?= htmlspecialchars($lv['jenis_teknisi']) ?>
                                </span>
                                <?php if (!empty($lv['kontak_pic'])): ?>
                                        <span class="block text-[11px] text-slate-400 mt-0.5">PIC: <?= htmlspecialchars($lv['kontak_pic']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-3.5 text-right font-bold text-slate-700"><?= (int) $lv['total_servis'] ?> Kali</td>
                            <td class="px-5 py-3.5 text-right">
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold"><?= (int) $lv['berhasil_normal'] ?></span>
                                <span class="text-slate-300 mx-0.5">/</span>
                                <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold"><?= (int) $lv['gagal_afkir'] ?></span>
                            </td>
                            <td class="px-5 py-3.5 text-right text-slate-600">Rp <?= number_format((float) $lv['rata_rata_biaya'], 0, ',', '.') ?></td>
                            <td class="px-5 py-3.5 text-right font-extrabold text-slate-800">Rp <?= number_format((float) $lv['total_biaya'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-slate-50/90 border-t border-slate-200 font-extrabold text-slate-800">
                    <tr>
                        <td colspan="2" class="px-5 py-3.5 text-right text-slate-600">Grand Total Pengeluaran Perbaikan:</td>
                        <td class="px-5 py-3.5 text-right text-slate-800"><?= $grand_total_servis ?> Kali</td>
                        <td colspan="2"></td>
                        <td class="px-5 py-3.5 text-right text-[#8f0909]">Rp <?= number_format($grand_total_biaya, 0, ',', '.') ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- LAPORAN 4: STATISTIK TIKET PENGADUAN HELPDESK PER KATEGORI            -->
    <!-- ===================================================================== -->
    <div id="lap-4" class="kartu-laporan bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 bg-gradient-to-r from-white to-rose-50/40 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="w-7 h-7 rounded-lg bg-[#8f0909] text-white text-xs font-extrabold flex items-center justify-center flex-shrink-0">4</span>
                <div>
                    <h4 class="font-extrabold text-slate-800 text-sm">Laporan Statistik Tiket Pengaduan Helpdesk per Kategori</h4>
                    <p class="text-[11px] text-slate-500">Evaluasi volume tiket keluhan civitas prodi terhadap target SLA dan rasio penyelesaian</p>
                </div>
            </div>
            <span class="text-xs font-bold bg-rose-50 text-[#8f0909] border border-rose-200 px-3 py-1 rounded-full">
                <?= $sum_selesai_tiket ?> / <?= $sum_total_tiket ?> Tiket Selesai
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="tabel-analitik w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Kategori Pengaduan</th>
                        <th class="px-5 py-3.5 text-right">Target SLA</th>
                        <th class="px-5 py-3.5 text-right">Total Tiket</th>
                        <th class="px-5 py-3.5 text-right">Selesai / Ditutup</th>
                        <th class="px-5 py-3.5 text-right">Masih Aktif</th>
                        <th class="px-5 py-3.5 text-right">Rasio Penyelesaian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php
                    $tot_aktif_tiket = 0;
                    foreach ($lap_pengaduan as $lp):
                        $tot_aktif_tiket += (int) $lp['tiket_aktif'];
                        $rasio = $lp['total_tiket'] > 0 ? round(($lp['tiket_selesai'] / $lp['total_tiket']) * 100, 1) : 0;
                        ?>
                        <tr class="hover:bg-rose-50/35 transition">
                            <td class="px-5 py-3.5 font-bold text-slate-800"><?= htmlspecialchars($lp['nama_kategori']) ?></td>
                            <td class="px-5 py-3.5 text-right">
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 font-semibold">
                                    <?= (int) $lp['estimasi_sla_jam'] ?> Jam
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right font-extrabold text-slate-800"><?= (int) $lp['total_tiket'] ?></td>
                            <td class="px-5 py-3.5 text-right">
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold"><?= (int) $lp['tiket_selesai'] ?></span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold"><?= (int) $lp['tiket_aktif'] ?></span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <div class="w-16 h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full rounded-full bg-[#DC0808]" style="width: <?= min(100, $rasio) ?>%"></div>
                                    </div>
                                    <span class="font-extrabold text-[#8f0909] w-11 text-right"><?= $rasio ?>%</span>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-slate-50/90 border-t border-slate-200 font-extrabold text-slate-800">
                    <tr>
                        <td colspan="2" class="px-5 py-3.5 text-right text-slate-600">Total Keseluruhan Pengaduan:</td>
                        <td class="px-5 py-3.5 text-right text-slate-900"><?= $sum_total_tiket ?></td>
                        <td class="px-5 py-3.5 text-right text-emerald-700"><?= $sum_selesai_tiket ?></td>
                        <td class="px-5 py-3.5 text-right text-amber-700"><?= $tot_aktif_tiket ?></td>
                        <td class="px-5 py-3.5 text-right text-[#8f0909]"><?= $persen_sla_global ?>%</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<script>
function pilihTabLaporan(btn) {
    const target = btn.getAttribute('data-target') || 'all';

    document.querySelectorAll('.tab-lap').forEach(el => {
        el.className = 'tab-lap inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold border transition cursor-pointer bg-slate-50 text-slate-600 border-slate-200 hover:bg-red-50 hover:text-[#8f0909] hover:border-red-200';
    });

    btn.className = 'tab-lap inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold border transition cursor-pointer bg-[#8f0909] text-white border-[#8f0909] shadow-xs';

    document.querySelectorAll('.kartu-laporan').forEach(card => {
        card.style.display = (target === 'all' || card.id === target) ? '' : 'none';
    });
}

function filterSemuaLaporan() {
    const q = (document.getElementById('cariLaporan')?.value || '').toLowerCase();
    document.querySelectorAll('.tabel-analitik tbody tr').forEach(row => {
        const text = (row.innerText || '').toLowerCase();
        row.style.display = text.includes(q) ? '' : 'none';
    });
}
</script>

<?php include 'includes/footer.php'; ?>