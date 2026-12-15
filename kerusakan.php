<?php
require_once 'includes/auth_check.php';
wajibAdmin();
date_default_timezone_set('Asia/Jakarta');
$pdo->exec("SET time_zone = '+07:00'");

$page_title = 'Kerusakan, Perbaikan, & Afkir Aset';

$pesan_sukses = '';
$pesan_error = '';

// =========================================================================
// 1. PROSES AKSI POST (LAPOR RUSAK, CATAT SERVIS VENDOR, & AFKIR ASET)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'lapor_rusak') {
            $pdo->beginTransaction();
            $nextRsk = (int) $pdo->query("SELECT IFNULL(MAX(id_laporan_kerusakan), 0) + 1 FROM laporan_kerusakan")->fetchColumn();
            $kode_laporan = 'RSK-' . date('Y') . '-' . str_pad((string) $nextRsk, 3, '0', STR_PAD_LEFT);

            $id_unit_barang = (int) ($_POST['id_unit_barang'] ?? 0);
            $keparahan = $_POST['tingkat_keparahan'] ?? 'Sedang';

            $stmt = $pdo->prepare("
                INSERT INTO laporan_kerusakan (kode_laporan, id_kategori_kerusakan, id_pelapor, tanggal_lapor, deskripsi_kerusakan, status_penanganan)
                VALUES (?, ?, ?, NOW(), ?, 'Dilaporkan')
            ");
            $stmt->execute([
                $kode_laporan,
                (int) $_POST['id_kategori_kerusakan'],
                $id_user_login,
                trim($_POST['deskripsi_kerusakan'])
            ]);
            $id_rsk_baru = $pdo->lastInsertId();

            // Insert detail_aset_rusak -> otomatis memicu Trigger trg_after_insert_aset_rusak
            $stmtDet = $pdo->prepare("
                INSERT INTO detail_aset_rusak (id_laporan_kerusakan, id_unit_barang, tingkat_keparahan)
                VALUES (?, ?, ?)
            ");
            $stmtDet->execute([$id_rsk_baru, $id_unit_barang > 0 ? $id_unit_barang : null, $keparahan]);

            $pdo->commit();
            $pesan_sukses = "Laporan kerusakan <strong>{$kode_laporan}</strong> berhasil dicatat (status unit otomatis berubah menjadi <strong>Dalam Perbaikan</strong>).";
        } elseif ($aksi === 'catat_servis') {
            $pdo->beginTransaction();
            $id_rsk = (int) $_POST['id_laporan_kerusakan'];
            $id_vendor = (int) $_POST['id_vendor'];
            $tindakan = trim($_POST['tindakan_perbaikan']);
            $biaya = (float) $_POST['biaya_perbaikan'];
            $hasil_servis = $_POST['hasil_servis'];

            $tgl_selesai = ($hasil_servis !== 'Proses') ? date('Y-m-d') : null;

            $stmtSrv = $pdo->prepare("
                INSERT INTO perbaikan_aset (id_laporan_kerusakan, id_vendor, id_penanggung_jawab, tanggal_mulai_servis, tanggal_selesai_servis, tindakan_perbaikan, biaya_perbaikan, hasil_servis)
                VALUES (?, ?, ?, CURDATE(), ?, ?, ?, ?)
            ");
            $stmtSrv->execute([$id_rsk, $id_vendor, $id_user_login, $tgl_selesai, $tindakan, $biaya, $hasil_servis]);

            if ($hasil_servis === 'Proses') {
                $pdo->prepare("UPDATE laporan_kerusakan SET status_penanganan = 'Dalam Perbaikan' WHERE id_laporan_kerusakan = ?")->execute([$id_rsk]);
            } elseif ($hasil_servis === 'Berhasil Normal') {
                $pdo->prepare("UPDATE laporan_kerusakan SET status_penanganan = 'Selesai' WHERE id_laporan_kerusakan = ?")->execute([$id_rsk]);
                // Kembalikan unit barang terkait menjadi Tersedia & Baik
                $pdo->prepare("
                    UPDATE unit_barang ub
                    JOIN detail_aset_rusak dar ON ub.id_unit_barang = dar.id_unit_barang
                    SET ub.status_ketersediaan = 'Tersedia', ub.kondisi_fisik = 'Baik'
                    WHERE dar.id_laporan_kerusakan = ? AND ub.status_ketersediaan <> 'Dihapus'
                ")->execute([$id_rsk]);
            } elseif ($hasil_servis === 'Gagal / Afkir') {
                $pdo->prepare("UPDATE laporan_kerusakan SET status_penanganan = 'Tidak Dapat Diperbaiki' WHERE id_laporan_kerusakan = ?")->execute([$id_rsk]);
            }

            $pdo->commit();
            $pesan_sukses = "Data perbaikan/servis vendor berhasil disimpan dengan hasil: <strong>{$hasil_servis}</strong>.";
        } elseif ($aksi === 'afkir_aset') {
            $pdo->beginTransaction();
            $id_ub = (int) $_POST['id_unit_barang'];
            $id_rsk = (int) ($_POST['id_laporan_kerusakan'] ?? 0);
            $alasan = trim($_POST['alasan_penghapusan']);

            $nextAfk = (int) $pdo->query("SELECT IFNULL(MAX(id_penghapusan), 0) + 1 FROM penghapusan_aset")->fetchColumn();
            $nomor_ba = 'BA-AFK-' . date('Y') . '-' . str_pad((string) $nextAfk, 3, '0', STR_PAD_LEFT);

            $stmtAfk = $pdo->prepare("
                INSERT INTO penghapusan_aset (nomor_ba_afkir, id_unit_barang, id_laporan_kerusakan, disetujui_oleh, tanggal_penghapusan, alasan_penghapusan)
                VALUES (?, ?, ?, ?, CURDATE(), ?)
            ");
            $stmtAfk->execute([$nomor_ba, $id_ub, $id_rsk > 0 ? $id_rsk : null, $id_user_login, $alasan]);

            $pdo->prepare("UPDATE unit_barang SET status_ketersediaan = 'Dihapus', kondisi_fisik = 'Rusak Berat' WHERE id_unit_barang = ?")->execute([$id_ub]);

            $pdo->commit();
            $pesan_sukses = "Berita Acara Afkir <strong>{$nomor_ba}</strong> diterbitkan. Unit barang resmi dihapus dari inventaris aktif.";
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $pesan_error = "Gagal memproses data: " . $e->getMessage();
    }
}

// =========================================================================
// 2. DATA REFERENSI & QUERY LAPORAN KERUSAKAN, SERVIS, & AFKIR
// =========================================================================
$kategori_rusak = $pdo->query("SELECT * FROM kategori_kerusakan ORDER BY id_kategori_kerusakan")->fetchAll();
$vendor_list = $pdo->query("SELECT * FROM vendor_teknisi ORDER BY nama_vendor")->fetchAll();
$unit_aktif = $pdo->query("
    SELECT ub.id_unit_barang, ub.kode_inventaris, ub.status_ketersediaan, b.nama_barang
    FROM unit_barang ub
    JOIN barang b ON ub.id_barang = b.id_barang
    WHERE ub.status_ketersediaan <> 'Dihapus'
    ORDER BY ub.kode_inventaris
")->fetchAll();

$laporan_list = $pdo->query("
    SELECT lk.*, kk.nama_kategori, pg.nama_lengkap AS pelapor,
           dar.id_unit_barang, dar.tingkat_keparahan, ub.kode_inventaris, b.nama_barang,
           (SELECT SUM(biaya_perbaikan) FROM perbaikan_aset pa WHERE pa.id_laporan_kerusakan = lk.id_laporan_kerusakan) AS total_biaya_servis
    FROM laporan_kerusakan lk
    JOIN kategori_kerusakan kk ON lk.id_kategori_kerusakan = kk.id_kategori_kerusakan
    JOIN pengguna pg ON lk.id_pelapor = pg.id_pengguna
    LEFT JOIN detail_aset_rusak dar ON lk.id_laporan_kerusakan = dar.id_laporan_kerusakan
    LEFT JOIN unit_barang ub ON dar.id_unit_barang = ub.id_unit_barang
    LEFT JOIN barang b ON ub.id_barang = b.id_barang
    ORDER BY FIELD(lk.status_penanganan, 'Dilaporkan', 'Dicek Teknisi', 'Dalam Perbaikan', 'Tidak Dapat Diperbaiki', 'Selesai'), lk.tanggal_lapor DESC
")->fetchAll();

// Ambil riwayat log servis per laporan kerusakan
$servis_map = [];
$stmtSrvAll = $pdo->query("
    SELECT pa.*, vt.nama_vendor
    FROM perbaikan_aset pa
    JOIN vendor_teknisi vt ON pa.id_vendor = vt.id_vendor
    ORDER BY pa.id_perbaikan DESC
");
foreach ($stmtSrvAll->fetchAll() as $sv) {
    $servis_map[$sv['id_laporan_kerusakan']][] = $sv;
}

$afkir_list = $pdo->query("
    SELECT pa.*, ub.kode_inventaris, b.nama_barang, pg.nama_lengkap AS approver
    FROM penghapusan_aset pa
    JOIN unit_barang ub ON pa.id_unit_barang = ub.id_unit_barang
    JOIN barang b ON ub.id_barang = b.id_barang
    JOIN pengguna pg ON pa.disetujui_oleh = pg.id_pengguna
    ORDER BY pa.tanggal_penghapusan DESC
")->fetchAll();

// Hitung ringkasan status kerusakan untuk hero banner & tab filter
$status_counts = [];
$total_aktif_rusak = 0;
$total_selesai_rusak = 0;
foreach ($laporan_list as $item) {
    $st = $item['status_penanganan'];
    $status_counts[$st] = ($status_counts[$st] ?? 0) + 1;
    if (in_array($st, ['Dilaporkan', 'Dicek Teknisi', 'Dalam Perbaikan'], true)) {
        $total_aktif_rusak++;
    } elseif ($st === 'Selesai') {
        $total_selesai_rusak++;
    }
}

function badgeRusak(string $s): string
{
    return match ($s) {
        'Selesai' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'Dalam Perbaikan' => 'bg-sky-100 text-sky-800 border-sky-200',
        'Dilaporkan', 'Dicek Teknisi' => 'bg-amber-100 text-amber-800 border-amber-200',
        default => 'bg-rose-100 text-rose-800 border-rose-200',
    };
}

function badgeKeparahan(?string $k): string
{
    return match ($k) {
        'Ringan' => 'bg-slate-100 text-slate-700 border-slate-200',
        'Sedang' => 'bg-amber-50 text-amber-800 border-amber-200',
        'Berat' => 'bg-orange-100 text-orange-800 border-orange-200',
        'Total' => 'bg-rose-100 text-[#8f0909] border-rose-200',
        default => 'bg-slate-100 text-slate-600 border-slate-200',
    };
}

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

<!-- HERO HEADER KERUSAKAN & PERBAIKAN -->
<div class="mb-6 rounded-2xl p-5 bg-gradient-to-r from-[#8f0909] via-[#a30c0c] to-[#DC0808] border border-[#6e0606] text-white flex flex-col md:flex-row md:items-center justify-between gap-4 shadow-xs">
    <div>
        <span class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-black/25 text-[#FBBF24] border border-white/15 mb-1.5">
            Administrasi Sarpras
        </span>
        <h3 class="font-extrabold text-base sm:text-lg text-white">Manajemen Kerusakan, Servis Vendor, &amp; Afkir Aset</h3>
        <p class="text-xs text-white/85 mt-0.5">
            Catat temuan kerusakan aset, pantau progres perbaikan teknisi/vendor, dan terbitkan Berita Acara Penghapusan Aset (Afkir).
        </p>
    </div>

    <div class="grid grid-cols-3 gap-2.5 text-center flex-shrink-0">
        <div class="px-3.5 py-2 rounded-xl bg-black/20 border border-white/15">
            <span class="text-base font-extrabold text-[#FBBF24] block leading-tight"><?= $total_aktif_rusak ?></span>
            <span class="text-[10px] text-white/80 font-semibold">Ditangani</span>
        </div>
        <div class="px-3.5 py-2 rounded-xl bg-black/20 border border-white/15">
            <span class="text-base font-extrabold text-emerald-300 block leading-tight"><?= $total_selesai_rusak ?></span>
            <span class="text-[10px] text-white/80 font-semibold">Selesai Servis</span>
        </div>
        <div class="px-3.5 py-2 rounded-xl bg-black/20 border border-white/15">
            <span class="text-base font-extrabold text-white block leading-tight"><?= count($afkir_list) ?></span>
            <span class="text-[10px] text-white/80 font-semibold">Aset Afkir</span>
        </div>
    </div>
</div>

<!-- FORM INPUT KERUSAKAN & PENGHAPUSAN ASET (2 KOLOM) -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <!-- Form 1: Lapor Kerusakan Baru -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between gap-2.5 mb-4 pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <span class="w-6 h-6 rounded-lg bg-[#8f0909] text-white text-xs font-extrabold flex items-center justify-center">1</span>
                    <h3 class="font-extrabold text-slate-800 text-sm">Catat Temuan Kerusakan Aset</h3>
                </div>
                <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200">
                    Auto Kunci Unit
                </span>
            </div>

            <form method="POST" class="space-y-3 text-xs">
                <input type="hidden" name="aksi" value="lapor_rusak">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Kategori Kerusakan <span class="text-[#DC0808]">*</span></label>
                        <select name="id_kategori_kerusakan" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                            <?php foreach ($kategori_rusak as $kr): ?>
                                    <option value="<?= $kr['id_kategori_kerusakan'] ?>"><?= htmlspecialchars($kr['nama_kategori']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Tingkat Keparahan</label>
                        <select name="tingkat_keparahan" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                            <option value="Ringan">Ringan</option>
                            <option value="Sedang" selected>Sedang</option>
                            <option value="Berat">Berat</option>
                            <option value="Total">Total</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Unit Barang Terdampak</label>
                    <select name="id_unit_barang" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                        <option value="0">-- Fasilitas Ruangan (Non-Unit Barang) --</option>
                        <?php foreach ($unit_aktif as $ua): ?>
                                <option value="<?= $ua['id_unit_barang'] ?>">
                                    <?= htmlspecialchars($ua['kode_inventaris'] . ' - ' . $ua['nama_barang'] . ' [' . $ua['status_ketersediaan'] . ']') ?>
                                </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Deskripsi Kerusakan <span class="text-[#DC0808]">*</span></label>
                    <textarea name="deskripsi_kerusakan" rows="2" required placeholder="Jelaskan gejala kerusakan fisik, kelistrikan, atau fungsi yang ditemukan..."
                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808]"></textarea>
                </div>

                <button type="submit"
                        class="w-full py-2.5 bg-gradient-to-r from-[#8f0909] to-[#DC0808] hover:from-[#750606] hover:to-[#b80606] text-white font-bold rounded-xl shadow-xs transition cursor-pointer">
                    + Buat Laporan Kerusakan
                </button>
            </form>
        </div>
    </div>

    <!-- Form 2: Penerbitan Berita Acara Afkir -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between gap-2.5 mb-4 pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <span class="w-6 h-6 rounded-lg bg-slate-800 text-white text-xs font-extrabold flex items-center justify-center">2</span>
                    <h3 class="font-extrabold text-slate-800 text-sm">Penghapusan Aset Permanen (Berita Acara Afkir)</h3>
                </div>
                <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-rose-50 text-[#8f0909] border border-rose-200">
                    Permanen
                </span>
            </div>

            <form method="POST" class="space-y-3 text-xs" onsubmit="return confirm('Yakin menghapus permanen unit barang ini dari stok aktif?');">
                <input type="hidden" name="aksi" value="afkir_aset">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Pilih Unit Barang yang Diafkirkan <span class="text-[#DC0808]">*</span></label>
                    <select name="id_unit_barang" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                        <?php foreach ($unit_aktif as $ua): ?>
                                <option value="<?= $ua['id_unit_barang'] ?>">
                                    <?= htmlspecialchars($ua['kode_inventaris'] . ' - ' . $ua['nama_barang'] . ' [' . $ua['status_ketersediaan'] . ']') ?>
                                </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Referensi Laporan Kerusakan (Opsional)</label>
                    <select name="id_laporan_kerusakan" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                        <option value="0">-- Tanpa Referensi Laporan --</option>
                        <?php foreach ($laporan_list as $lk): ?>
                                <option value="<?= $lk['id_laporan_kerusakan'] ?>">
                                    <?= htmlspecialchars($lk['kode_laporan'] . ' — ' . ($lk['kode_inventaris'] ?? 'Fasilitas') . ' (' . $lk['status_penanganan'] . ')') ?>
                                </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Alasan Penghapusan Aset <span class="text-[#DC0808]">*</span></label>
                    <textarea name="alasan_penghapusan" rows="2" required placeholder="Contoh: Kerusakan komponen utama total, biaya servis melebihi nilai ekonomis..."
                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808]"></textarea>
                </div>

                <button type="submit"
                        class="w-full py-2.5 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-xl shadow-xs transition cursor-pointer">
                    Terbitkan Berita Acara Afkir
                </button>
            </form>
        </div>
    </div>
</div>

<!-- TABEL DAFTAR KERUSAKAN & TINDAK LANJUT SERVIS VENDOR -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-8">
    <div class="px-5 py-4 border-b border-slate-200 bg-gradient-to-r from-white to-rose-50/40 space-y-3.5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-rose-50 border border-rose-200 text-[#DC0808] flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="font-extrabold text-slate-800 text-sm">Daftar Laporan Kerusakan &amp; Penugasan Vendor Servis</h3>
                    <p class="text-xs text-slate-500">Catat tindakan perbaikan vendor dan perbarui status ketersediaan unit barang</p>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                <input type="text" id="cariKerusakan" onkeyup="filterLaporanKerusakan()"
                       placeholder="Cari kode RSK, barcode, barang, pelapor..."
                       class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-xs w-full sm:w-64 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
            </div>
        </div>

        <!-- Tab Pil Filter Status Penanganan -->
        <div class="flex flex-wrap gap-1.5" id="tabStatusKerusakan">
            <?php
            $status_tabs = [
                '' => ['label' => 'Semua Laporan', 'count' => count($laporan_list)],
                'Dilaporkan' => ['label' => 'Dilaporkan', 'count' => $status_counts['Dilaporkan'] ?? 0],
                'Dicek Teknisi' => ['label' => 'Dicek Teknisi', 'count' => $status_counts['Dicek Teknisi'] ?? 0],
                'Dalam Perbaikan' => ['label' => 'Dalam Perbaikan', 'count' => $status_counts['Dalam Perbaikan'] ?? 0],
                'Tidak Dapat Diperbaiki' => ['label' => 'Tidak Dapat Diperbaiki', 'count' => $status_counts['Tidak Dapat Diperbaiki'] ?? 0],
                'Selesai' => ['label' => 'Selesai', 'count' => $status_counts['Selesai'] ?? 0],
            ];
            foreach ($status_tabs as $st_val => $st_info):
                $is_first = ($st_val === '');
                ?>
                    <button type="button"
                            data-filter-status="<?= htmlspecialchars($st_val) ?>"
                            onclick="pilihTabKerusakan(this)"
                            class="tab-rusak inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold border transition cursor-pointer <?= $is_first ? 'bg-[#8f0909] text-white border-[#8f0909] shadow-xs' : 'bg-white text-slate-600 border-slate-200 hover:bg-red-50 hover:text-[#8f0909] hover:border-red-200' ?>">
                        <span><?= $st_info['label'] ?></span>
                        <span class="tab-badge px-1.5 py-0.2 rounded-full text-[10px] <?= $is_first ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' ?>">
                            <?= $st_info['count'] ?>
                        </span>
                    </button>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table id="tabelKerusakan" class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider text-[11px] border-b border-slate-200">
                <tr>
                    <th class="px-5 py-3.5">Kode &amp; Aset Terdampak</th>
                    <th class="px-5 py-3.5">Deskripsi Kerusakan &amp; Riwayat Servis</th>
                    <th class="px-5 py-3.5">Status &amp; Biaya</th>
                    <th class="px-5 py-3.5">Catat / Update Servis Vendor</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($laporan_list)): ?>
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-slate-400">
                                Belum ada laporan kerusakan yang tercatat.
                            </td>
                        </tr>
                <?php else: ?>
                        <?php foreach ($laporan_list as $lk): ?>
                            <?php $riwayat_sv = $servis_map[$lk['id_laporan_kerusakan']] ?? []; ?>
                            <tr class="row-kerusakan hover:bg-rose-50/35 transition align-top"
                                data-status="<?= htmlspecialchars($lk['status_penanganan']) ?>">
                                <td class="px-5 py-4">
                                    <span class="inline-block px-2.5 py-1 rounded-lg bg-rose-50 text-[#8f0909] border border-rose-200/80 font-extrabold tracking-wide mb-1.5">
                                        <?= htmlspecialchars($lk['kode_laporan']) ?>
                                    </span>
                                    <p class="font-bold text-slate-800 leading-snug">
                                        <?= $lk['kode_inventaris'] ? htmlspecialchars($lk['kode_inventaris'] . ' - ' . $lk['nama_barang']) : 'Fasilitas Ruangan' ?>
                                    </p>
                                    <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[10px] font-semibold">
                                            <?= htmlspecialchars($lk['nama_kategori']) ?>
                                        </span>
                                        <span class="px-2 py-0.5 rounded-md border text-[10px] font-bold <?= badgeKeparahan($lk['tingkat_keparahan']) ?>">
                                            Keparahan: <?= htmlspecialchars($lk['tingkat_keparahan'] ?? '-') ?>
                                        </span>
                                    </div>
                                </td>

                                <td class="px-5 py-4 max-w-sm">
                                    <p class="text-slate-700 leading-relaxed"><?= htmlspecialchars($lk['deskripsi_kerusakan']) ?></p>
                                    <p class="text-[11px] text-slate-400 mt-1.5">
                                        Pelapor: <strong class="text-slate-600"><?= htmlspecialchars($lk['pelapor']) ?></strong> &bull; <?= date('d M Y, H:i', strtotime($lk['tanggal_lapor'])) ?>
                                    </p>

                                    <?php if (!empty($riwayat_sv)): ?>
                                            <div class="mt-2.5 p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1">
                                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Log Servis Terakhir:</span>
                                                <?php foreach (array_slice($riwayat_sv, 0, 2) as $sv): ?>
                                                        <p class="text-[11px] text-slate-700">
                                                            <strong class="text-[#8f0909]"><?= htmlspecialchars($sv['nama_vendor']) ?>:</strong>
                                                            <?= htmlspecialchars($sv['tindakan_perbaikan']) ?>
                                                            <span class="text-slate-400">(Rp <?= number_format((float) $sv['biaya_perbaikan'], 0, ',', '.') ?> &bull; <?= htmlspecialchars($sv['hasil_servis']) ?>)</span>
                                                        </p>
                                                <?php endforeach; ?>
                                            </div>
                                    <?php endif; ?>
                                </td>

                                <td class="px-5 py-4">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold border inline-block <?= badgeRusak($lk['status_penanganan']) ?>">
                                        <?= htmlspecialchars($lk['status_penanganan']) ?>
                                    </span>
                                    <div class="mt-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200/70">
                                        <span class="text-[10px] uppercase tracking-wider font-bold text-slate-400 block">Total Biaya Servis</span>
                                        <span class="text-xs font-extrabold text-slate-800">
                                            Rp <?= number_format((float) ($lk['total_biaya_servis'] ?? 0), 0, ',', '.') ?>
                                        </span>
                                    </div>
                                </td>

                                <td class="px-5 py-4 min-w-[290px]">
                                    <?php if (!in_array($lk['status_penanganan'], ['Selesai', 'Tidak Dapat Diperbaiki'], true)): ?>
                                            <form method="POST" class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2">
                                                <input type="hidden" name="aksi" value="catat_servis">
                                                <input type="hidden" name="id_laporan_kerusakan" value="<?= $lk['id_laporan_kerusakan'] ?>">

                                                <select name="id_vendor" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-[11px] text-slate-700 bg-white focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                                                    <?php foreach ($vendor_list as $v): ?>
                                                            <option value="<?= $v['id_vendor'] ?>"><?= htmlspecialchars($v['nama_vendor']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>

                                                <input type="text" name="tindakan_perbaikan" required placeholder="Tindakan servis / penggantian sparepart..."
                                                       class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-[11px] bg-white focus:outline-none focus:ring-2 focus:ring-[#DC0808]">

                                                <div class="flex gap-1.5">
                                                    <input type="number" name="biaya_perbaikan" min="0" step="1000" value="0" placeholder="Biaya (Rp)"
                                                           class="w-1/2 px-2.5 py-1.5 rounded-lg border border-slate-300 text-[11px] bg-white focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                                                    <select name="hasil_servis" class="w-1/2 px-2.5 py-1.5 rounded-lg border border-slate-300 text-[11px] text-slate-700 bg-white focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                                                        <option value="Proses">Proses</option>
                                                        <option value="Berhasil Normal">Berhasil Normal</option>
                                                        <option value="Gagal / Afkir">Gagal / Afkir</option>
                                                    </select>
                                                </div>

                                                <button type="submit"
                                                        class="w-full py-1.5 bg-[#8f0909] hover:bg-[#DC0808] text-white rounded-lg text-[11px] font-bold shadow-xs transition cursor-pointer">
                                                    Simpan Log Servis
                                                </button>
                                            </form>
                                    <?php else: ?>
                                            <div class="px-3 py-2.5 rounded-xl bg-slate-50 border border-slate-200/70 text-[11px] text-slate-500 italic">
                                                Penanganan kerusakan telah ditutup
                                            </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- TABEL RIWAYAT PENGHAPUSAN ASET (AFKIR) -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-gradient-to-r from-white to-rose-50/40">
        <div>
            <h3 class="font-extrabold text-slate-800 text-sm">Arsip Berita Acara Penghapusan Aset (Afkir)</h3>
            <p class="text-xs text-slate-500"><?= count($afkir_list) ?> unit barang telah dihapus permanen dari inventaris aktif</p>
        </div>
        <input type="text" id="cariAfkir" onkeyup="filterTabel('cariAfkir', 'tabelAfkir')"
               placeholder="Cari nomor BA Afkir, kode barang..."
               class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-xs w-full sm:w-64 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
    </div>

    <div class="overflow-x-auto">
        <table id="tabelAfkir" class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider text-[11px] border-b border-slate-200">
                <tr>
                    <th class="px-5 py-3.5">Nomor BA Afkir</th>
                    <th class="px-5 py-3.5">Unit Barang</th>
                    <th class="px-5 py-3.5">Tanggal</th>
                    <th class="px-5 py-3.5">Alasan Penghapusan</th>
                    <th class="px-5 py-3.5">Disetujui Oleh</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($afkir_list)): ?>
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-400">
                                Belum ada arsip Berita Acara Penghapusan Aset (Afkir).
                            </td>
                        </tr>
                <?php else: ?>
                        <?php foreach ($afkir_list as $af): ?>
                            <tr class="hover:bg-rose-50/35 transition">
                                <td class="px-5 py-3.5">
                                    <span class="px-2.5 py-1 rounded-lg bg-rose-50 text-[#8f0909] border border-rose-200 font-extrabold">
                                        <?= htmlspecialchars($af['nomor_ba_afkir']) ?>
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 font-bold text-slate-800">
                                    <?= htmlspecialchars($af['kode_inventaris'] . ' - ' . $af['nama_barang']) ?>
                                </td>
                                <td class="px-5 py-3.5 text-slate-600 font-medium">
                                    <?= date('d M Y', strtotime($af['tanggal_penghapusan'])) ?>
                                </td>
                                <td class="px-5 py-3.5 text-slate-600 max-w-md">
                                    <?= htmlspecialchars($af['alasan_penghapusan']) ?>
                                </td>
                                <td class="px-5 py-3.5 text-slate-700 font-semibold">
                                    <?= htmlspecialchars($af['approver']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
let statusTerpilihRusak = '';

function pilihTabKerusakan(btn) {
    statusTerpilihRusak = btn.getAttribute('data-filter-status') || '';

    document.querySelectorAll('.tab-rusak').forEach(el => {
        el.className = 'tab-rusak inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold border transition cursor-pointer bg-white text-slate-600 border-slate-200 hover:bg-red-50 hover:text-[#8f0909] hover:border-red-200';
        const badge = el.querySelector('.tab-badge');
        if (badge) badge.className = 'tab-badge px-1.5 py-0.2 rounded-full text-[10px] bg-slate-100 text-slate-700';
    });

    btn.className = 'tab-rusak inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold border transition cursor-pointer bg-[#8f0909] text-white border-[#8f0909] shadow-xs';
    const activeBadge = btn.querySelector('.tab-badge');
    if (activeBadge) activeBadge.className = 'tab-badge px-1.5 py-0.2 rounded-full text-[10px] bg-white/20 text-white';

    filterLaporanKerusakan();
}

function filterLaporanKerusakan() {
    const q = (document.getElementById('cariKerusakan')?.value || '').toLowerCase();
    document.querySelectorAll('#tabelKerusakan tbody tr.row-kerusakan').forEach(row => {
        const st   = row.getAttribute('data-status') || '';
        const text = (row.innerText || '').toLowerCase();
        const cocokStatus = (statusTerpilihRusak === '' || st === statusTerpilihRusak);
        const cocokCari   = text.includes(q);
        row.style.display = (cocokStatus && cocokCari) ? '' : 'none';
    });
}

function filterTabel(inputId, tableId) {
    const q = (document.getElementById(inputId)?.value || '').toLowerCase();
    document.querySelectorAll('#' + tableId + ' tbody tr').forEach(row => {
        const text = (row.innerText || '').toLowerCase();
        row.style.display = text.includes(q) ? '' : 'none';
    });
}
</script>

<?php include 'includes/footer.php'; ?>