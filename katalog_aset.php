<?php
require_once 'includes/auth_check.php';
$page_title = 'Katalog Ruangan & Barang';

$keyword     = trim($_GET['q'] ?? '');
$id_kategori = (int) ($_GET['kategori'] ?? 0);

// 1. Ambil daftar ruangan beserta gedung, unit pemilik, dan fasilitas permanennya
$sqlRuangan = "
    SELECT r.*, g.nama_gedung, u.nama_unit,
           GROUP_CONCAT(CONCAT(f.nama_fasilitas, ' (', dfr.jumlah, ' ', f.satuan, ' - ', dfr.kondisi, ')') SEPARATOR ', ') AS daftar_fasilitas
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
    ':kw1'  => $keyword,
    ':kw2'  => $likeKw,
    ':kw3'  => $likeKw,
    ':kw4'  => $likeKw,
    ':kat'  => $id_kategori,
    ':kat2' => $id_kategori,
]);
$daftar_barang = $stmtBarang->fetchAll();

include 'includes/header.php';
?>

<!-- Filter & Pencarian -->
<div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm mb-6">
    <form method="GET" class="flex flex-col sm:flex-row gap-3">
        <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>"
               placeholder="Cari nama ruangan, gedung, barang, atau kode inventaris..."
               class="flex-1 px-4 py-2 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        <select name="kategori" class="px-3.5 py-2 rounded-lg border border-slate-300 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <option value="0">Semua Kategori Barang</option>
            <?php foreach ($daftar_kategori as $kat): ?>
                <option value="<?= $kat['id_kategori_barang'] ?>" <?= $id_kategori === (int)$kat['id_kategori_barang'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($kat['nama_kategori']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg transition">
            Cari
        </button>
        <?php if ($keyword !== '' || $id_kategori > 0): ?>
            <a href="katalog_aset.php" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium rounded-lg text-center">
                Reset
            </a>
        <?php endif; ?>
    </form>
</div>

<!-- BAGIAN 1: DAFTAR RUANGAN -->
<div class="mb-8">
    <div class="flex justify-between items-center mb-3">
        <h3 class="font-bold text-slate-800 text-base">Daftar Sarana Ruangan &amp; Laboratorium</h3>
        <?php if (!isAdmin()): ?>
            <a href="peminjaman.php" class="text-xs font-semibold text-indigo-600 hover:underline">+ Ajukan Reservasi Ruangan &rarr;</a>
        <?php endif; ?>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php foreach ($daftar_ruangan as $r): ?>
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex justify-between items-start gap-2 mb-2">
                        <span class="text-xs font-bold px-2.5 py-1 rounded bg-slate-100 text-slate-700">
                            <?= htmlspecialchars($r['kode_ruangan']) ?>
                        </span>
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full <?= $r['status_ruangan'] === 'Tersedia' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' ?>">
                            <?= htmlspecialchars($r['status_ruangan']) ?>
                        </span>
                    </div>
                    <h4 class="font-bold text-slate-800 text-sm"><?= htmlspecialchars($r['nama_ruangan']) ?></h4>
                    <p class="text-xs text-slate-500 mt-0.5">
                        <?= htmlspecialchars($r['nama_gedung']) ?> &bull; Lantai <?= $r['lantai'] ?> &bull; Kapasitas <?= $r['kapasitas'] ?> org
                    </p>
                    <p class="text-[11px] text-indigo-600 font-medium mt-1">Pengelola: <?= htmlspecialchars($r['nama_unit']) ?></p>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 text-xs text-slate-600">
                    <span class="font-semibold text-slate-700 block mb-0.5">Fasilitas Permanen:</span>
                    <?= $r['daftar_fasilitas'] ? htmlspecialchars($r['daftar_fasilitas']) : '<span class="text-slate-400 italic">Standar ruang kelas</span>' ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- BAGIAN 2: KATALOG UNIT BARANG (DARI VIEW v_katalog_aset_tersedia) -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 flex justify-between items-center">
        <div>
            <h3 class="font-bold text-slate-800 text-base">Unit Barang Inventaris Siap Pinjam</h3>
            <p class="text-xs text-slate-500">Menampilkan unit fisik berstatus Tersedia dan kondisi Baik</p>
        </div>
        <span class="text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 px-3 py-1 rounded-full">
            <?= count($daftar_barang) ?> Unit Tersedia
        </span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Kode Inventaris</th>
                    <th class="px-4 py-3">Nama Barang &amp; Merk</th>
                    <th class="px-4 py-3">Kategori</th>
                    <th class="px-4 py-3">Lokasi Simpan</th>
                    <th class="px-4 py-3">Batas Pinjam</th>
                    <th class="px-4 py-3">Akses Mahasiswa</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($daftar_barang)): ?>
                    <tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">Tidak ada unit barang tersedia yang sesuai pencarian.</td></tr>
                <?php else: ?>
                    <?php foreach ($daftar_barang as $b): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-bold text-slate-700"><?= htmlspecialchars($b['kode_inventaris']) ?></td>
                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-800"><?= htmlspecialchars($b['nama_barang']) ?></p>
                            <p class="text-slate-400"><?= htmlspecialchars($b['merk_tipe'] ?? '-') ?> (SN: <?= htmlspecialchars($b['nomor_seri'] ?? '-') ?>)</p>
                        </td>
                        <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($b['nama_kategori']) ?></td>
                        <td class="px-4 py-3 text-slate-600">
                            <?= htmlspecialchars($b['nama_ruangan'] ?? 'Gudang Utama') ?>
                            <span class="block text-[11px] text-slate-400"><?= htmlspecialchars($b['unit_pemilik']) ?></span>
                        </td>
                        <td class="px-4 py-3 font-medium text-slate-700">Maks. <?= $b['maks_hari_pinjam'] ?> hari</td>
                        <td class="px-4 py-3">
                            <?php if ($b['boleh_dipinjam_mahasiswa']): ?>
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-medium">Boleh</span>
                            <?php else: ?>
                                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 font-medium">Khusus Dosen</span>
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