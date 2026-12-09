<?php
require_once 'includes/auth_check.php';
wajibAdmin();
$page_title = 'Kerusakan, Perbaikan, & Afkir Aset';

$pesan_sukses = '';
$pesan_error  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'lapor_rusak') {
            $pdo->beginTransaction();
            $nextRsk = (int) $pdo->query("SELECT IFNULL(MAX(id_laporan_kerusakan), 0) + 1 FROM laporan_kerusakan")->fetchColumn();
            $kode_laporan = 'RSK-' . date('Y') . '-' . str_pad((string)$nextRsk, 3, '0', STR_PAD_LEFT);

            $id_unit_barang = (int) ($_POST['id_unit_barang'] ?? 0);
            $keparahan      = $_POST['tingkat_keparahan'] ?? 'Sedang';

            $stmt = $pdo->prepare("
                INSERT INTO laporan_kerusakan (kode_laporan, id_kategori_kerusakan, id_pelapor, tanggal_lapor, deskripsi_kerusakan, status_penanganan)
                VALUES (?, ?, ?, NOW(), ?, 'Dilaporkan')
            ");
            $stmt->execute([
                $kode_laporan,
                (int)$_POST['id_kategori_kerusakan'],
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
            $pesan_sukses = "Laporan kerusakan <strong>{$kode_laporan}</strong> berhasil dicatat (status unit otomatis berubah menjadi Dalam Perbaikan).";
        } elseif ($aksi === 'catat_servis') {
            $pdo->beginTransaction();
            $id_rsk       = (int) $_POST['id_laporan_kerusakan'];
            $id_vendor    = (int) $_POST['id_vendor'];
            $tindakan     = trim($_POST['tindakan_perbaikan']);
            $biaya        = (float) $_POST['biaya_perbaikan'];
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
            $id_ub  = (int) $_POST['id_unit_barang'];
            $id_rsk = (int) ($_POST['id_laporan_kerusakan'] ?? 0);
            $alasan = trim($_POST['alasan_penghapusan']);

            $nextAfk = (int) $pdo->query("SELECT IFNULL(MAX(id_penghapusan), 0) + 1 FROM penghapusan_aset")->fetchColumn();
            $nomor_ba = 'BA-AFK-' . date('Y') . '-' . str_pad((string)$nextAfk, 3, '0', STR_PAD_LEFT);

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
        if ($pdo->inTransaction()) $pdo->rollBack();
        $pesan_error = "Gagal memproses data: " . $e->getMessage();
    }
}

$kategori_rusak = $pdo->query("SELECT * FROM kategori_kerusakan ORDER BY id_kategori_kerusakan")->fetchAll();
$vendor_list    = $pdo->query("SELECT * FROM vendor_teknisi ORDER BY nama_vendor")->fetchAll();
$unit_aktif     = $pdo->query("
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

$afkir_list = $pdo->query("
    SELECT pa.*, ub.kode_inventaris, b.nama_barang, pg.nama_lengkap AS approver
    FROM penghapusan_aset pa
    JOIN unit_barang ub ON pa.id_unit_barang = ub.id_unit_barang
    JOIN barang b ON ub.id_barang = b.id_barang
    JOIN pengguna pg ON pa.disetujui_oleh = pg.id_pengguna
    ORDER BY pa.tanggal_penghapusan DESC
")->fetchAll();

function badgeRusak(string $s): string
{
    return match ($s) {
        'Selesai'                => 'bg-emerald-100 text-emerald-700',
        'Dalam Perbaikan'        => 'bg-sky-100 text-sky-700',
        'Dilaporkan', 'Dicek Teknisi' => 'bg-amber-100 text-amber-700',
        default                  => 'bg-rose-100 text-rose-700',
    };
}

include 'includes/header.php';
?>

<?php if ($pesan_sukses): ?>
    <div class="mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm"><?= $pesan_sukses ?></div>
<?php endif; ?>
<?php if ($pesan_error): ?>
    <div class="mb-5 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm"><?= htmlspecialchars($pesan_error) ?></div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <!-- Form 1: Lapor Kerusakan Baru -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="font-bold text-slate-800 text-sm mb-3">1. Catat Temuan Kerusakan Aset</h3>
        <form method="POST" class="space-y-3 text-xs">
            <input type="hidden" name="aksi" value="lapor_rusak">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kategori Kerusakan</label>
                    <select name="id_kategori_kerusakan" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <?php foreach ($kategori_rusak as $kr): ?>
                            <option value="<?= $kr['id_kategori_kerusakan'] ?>"><?= htmlspecialchars($kr['nama_kategori']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Tingkat Keparahan</label>
                    <select name="tingkat_keparahan" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value="Ringan">Ringan</option>
                        <option value="Sedang" selected>Sedang</option>
                        <option value="Berat">Berat</option>
                        <option value="Total">Total</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Unit Barang Terdampak</label>
                <select name="id_unit_barang" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value="0">-- Fasilitas Ruangan (Non-Unit Barang) --</option>
                    <?php foreach ($unit_aktif as $ua): ?>
                        <option value="<?= $ua['id_unit_barang'] ?>"><?= htmlspecialchars($ua['kode_inventaris'] . ' - ' . $ua['nama_barang']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Deskripsi Kerusakan</label>
                <textarea name="deskripsi_kerusakan" rows="2" required placeholder="Jelaskan gejala kerusakan yang ditemukan..."
                          class="w-full px-3 py-2 rounded-lg border border-slate-300"></textarea>
            </div>
            <button type="submit" class="w-full py-2 bg-amber-600 hover:bg-amber-700 text-white font-semibold rounded-lg transition">
                + Buat Laporan Kerusakan
            </button>
        </form>
    </div>

    <!-- Form 2: Penerbitan Berita Acara Afkir -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="font-bold text-slate-800 text-sm mb-3">2. Penghapusan Aset Permanen (Berita Acara Afkir)</h3>
        <form method="POST" class="space-y-3 text-xs" onsubmit="return confirm('Yakin menghapus permanen unit barang ini dari stok aktif?');">
            <input type="hidden" name="aksi" value="afkir_aset">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Pilih Unit Barang yang Diafkirkan</label>
                <select name="id_unit_barang" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <?php foreach ($unit_aktif as $ua): ?>
                        <option value="<?= $ua['id_unit_barang'] ?>"><?= htmlspecialchars($ua['kode_inventaris'] . ' - ' . $ua['nama_barang'] . ' [' . $ua['status_ketersediaan'] . ']') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Referensi Laporan Kerusakan (Opsional)</label>
                <select name="id_laporan_kerusakan" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value="0">-- Tanpa Referensi Laporan --</option>
                    <?php foreach ($laporan_list as $lk): ?>
                        <option value="<?= $lk['id_laporan_kerusakan'] ?>"><?= htmlspecialchars($lk['kode_laporan'] . ' (' . $lk['status_penanganan'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Alasan Penghapusan Aset</label>
                <textarea name="alasan_penghapusan" rows="2" required placeholder="Contoh: Kerusakan motherboard total, biaya perbaikan melebihi nilai ekonomis..."
                          class="w-full px-3 py-2 rounded-lg border border-slate-300"></textarea>
            </div>
            <button type="submit" class="w-full py-2 bg-rose-600 hover:bg-rose-700 text-white font-semibold rounded-lg transition">
                Terbitkan Berita Acara Afkir
            </button>
        </form>
    </div>
</div>

<!-- TABEL DAFTAR KERUSAKAN & TINDAK LANJUT SERVIS VENDOR -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden mb-8">
    <div class="px-5 py-4 border-b border-slate-200">
        <h3 class="font-bold text-slate-800 text-sm">Daftar Laporan Kerusakan &amp; Penugasan Vendor Servis</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Kode &amp; Aset</th>
                    <th class="px-4 py-3">Deskripsi Kerusakan</th>
                    <th class="px-4 py-3">Status &amp; Biaya</th>
                    <th class="px-4 py-3">Catat / Update Servis Vendor</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($laporan_list as $lk): ?>
                <tr class="hover:bg-slate-50 align-top">
                    <td class="px-4 py-3.5">
                        <span class="font-bold text-slate-800 block"><?= htmlspecialchars($lk['kode_laporan']) ?></span>
                        <span class="text-indigo-600 font-semibold">
                            <?= $lk['kode_inventaris'] ? htmlspecialchars($lk['kode_inventaris'] . ' - ' . $lk['nama_barang']) : 'Fasilitas Ruangan' ?>
                        </span>
                        <span class="block text-slate-400 mt-0.5">Keparahan: <?= htmlspecialchars($lk['tingkat_keparahan'] ?? '-') ?></span>
                    </td>
                    <td class="px-4 py-3.5 max-w-xs">
                        <p class="text-slate-700"><?= htmlspecialchars($lk['deskripsi_kerusakan']) ?></p>
                        <p class="text-slate-400 mt-1">Pelapor: <?= htmlspecialchars($lk['pelapor']) ?> (<?= date('d M Y', strtotime($lk['tanggal_lapor'])) ?>)</p>
                    </td>
                    <td class="px-4 py-3.5">
                        <span class="px-2.5 py-1 rounded-full font-medium inline-block <?= badgeRusak($lk['status_penanganan']) ?>">
                            <?= htmlspecialchars($lk['status_penanganan']) ?>
                        </span>
                        <p class="mt-1.5 text-slate-600 font-semibold">
                            Total Biaya: Rp <?= number_format((float)($lk['total_biaya_servis'] ?? 0), 0, ',', '.') ?>
                        </p>
                    </td>
                    <td class="px-4 py-3.5 min-w-[280px]">
                        <?php if (!in_array($lk['status_penanganan'], ['Selesai', 'Tidak Dapat Diperbaiki'])): ?>
                        <form method="POST" class="space-y-1.5">
                            <input type="hidden" name="aksi" value="catat_servis">
                            <input type="hidden" name="id_laporan_kerusakan" value="<?= $lk['id_laporan_kerusakan'] ?>">
                            <select name="id_vendor" class="w-full px-2 py-1 rounded border border-slate-300 text-[11px] bg-white">
                                <?php foreach ($vendor_list as $v): ?>
                                    <option value="<?= $v['id_vendor'] ?>"><?= htmlspecialchars($v['nama_vendor']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" name="tindakan_perbaikan" required placeholder="Tindakan servis..."
                                   class="w-full px-2 py-1 rounded border border-slate-300 text-[11px]">
                            <div class="flex gap-1.5">
                                <input type="number" name="biaya_perbaikan" min="0" step="1000" value="0" placeholder="Biaya (Rp)"
                                       class="w-1/2 px-2 py-1 rounded border border-slate-300 text-[11px]">
                                <select name="hasil_servis" class="w-1/2 px-2 py-1 rounded border border-slate-300 text-[11px] bg-white">
                                    <option value="Proses">Proses</option>
                                    <option value="Berhasil Normal">Berhasil Normal</option>
                                    <option value="Gagal / Afkir">Gagal / Afkir</option>
                                </select>
                            </div>
                            <button type="submit" class="w-full py-1 bg-indigo-600 hover:bg-indigo-700 text-white rounded font-semibold">
                                Simpan Log Servis
                            </button>
                        </form>
                        <?php else: ?>
                            <span class="text-slate-400 italic">Penanganan telah ditutup</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- TABEL RIWAYAT PENGHAPUSAN ASET (AFKIR) -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200">
        <h3 class="font-bold text-slate-800 text-sm">Arsip Berita Acara Penghapusan Aset (Afkir)</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Nomor BA Afkir</th>
                    <th class="px-4 py-3">Unit Barang</th>
                    <th class="px-4 py-3">Tanggal</th>
                    <th class="px-4 py-3">Alasan Penghapusan</th>
                    <th class="px-4 py-3">Disetujui Oleh</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($afkir_list as $af): ?>
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 font-bold text-rose-700"><?= htmlspecialchars($af['nomor_ba_afkir']) ?></td>
                    <td class="px-4 py-3 font-semibold text-slate-800"><?= htmlspecialchars($af['kode_inventaris'] . ' - ' . $af['nama_barang']) ?></td>
                    <td class="px-4 py-3 text-slate-600"><?= date('d M Y', strtotime($af['tanggal_penghapusan'])) ?></td>
                    <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($af['alasan_penghapusan']) ?></td>
                    <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($af['approver']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>