<?php
require_once 'includes/auth_check.php';
wajibAdmin();
$page_title = 'Master Ruangan & Inventaris Unit';

$pesan_sukses = '';
$pesan_error = '';

// =========================================================================
// AKSI POST: TAMBAH RUANGAN, UPDATE STATUS RUANGAN, TAMBAH BARANG & UNIT
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'tambah_ruangan') {
            $stmt = $pdo->prepare("
                INSERT INTO ruangan (id_gedung, id_unit, kode_ruangan, nama_ruangan, lantai, kapasitas, status_ruangan)
                VALUES (?, ?, ?, ?, ?, ?, 'Tersedia')
            ");
            $stmt->execute([
                (int) $_POST['id_gedung'],
                (int) $_POST['id_unit'],
                strtoupper(trim($_POST['kode_ruangan'])),
                trim($_POST['nama_ruangan']),
                (int) $_POST['lantai'],
                (int) $_POST['kapasitas']
            ]);
            $pesan_sukses = "Ruangan baru berhasil ditambahkan ke master sarana.";
        } elseif ($aksi === 'ubah_status_ruangan') {
            $stmt = $pdo->prepare("UPDATE ruangan SET status_ruangan = ? WHERE id_ruangan = ?");
            $stmt->execute([$_POST['status_ruangan'], (int) $_POST['id_ruangan']]);
            $pesan_sukses = "Status ruangan berhasil diperbarui.";
        } elseif ($aksi === 'tambah_katalog_barang') {
            $stmt = $pdo->prepare("
                INSERT INTO barang (id_kategori_barang, kode_katalog, nama_barang, merk_tipe, maks_hari_pinjam, boleh_dipinjam_mahasiswa)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                (int) $_POST['id_kategori_barang'],
                strtoupper(trim($_POST['kode_katalog'])),
                trim($_POST['nama_barang']),
                trim($_POST['merk_tipe']),
                (int) $_POST['maks_hari_pinjam'],
                isset($_POST['boleh_dipinjam_mahasiswa']) ? 1 : 0
            ]);
            $pesan_sukses = "Jenis barang baru berhasil ditambahkan ke katalog.";
        } elseif ($aksi === 'tambah_unit_barang') {
            $id_ruangan = (int) $_POST['id_ruangan'];
            $stmt = $pdo->prepare("
                INSERT INTO unit_barang (id_barang, id_unit, id_ruangan, kode_inventaris, nomor_seri, tahun_pengadaan, kondisi_fisik, status_ketersediaan)
                VALUES (?, ?, ?, ?, ?, ?, 'Baik', 'Tersedia')
            ");
            $stmt->execute([
                (int) $_POST['id_barang'],
                (int) $_POST['id_unit'],
                $id_ruangan > 0 ? $id_ruangan : null,
                strtoupper(trim($_POST['kode_inventaris'])),
                trim($_POST['nomor_seri']),
                (int) $_POST['tahun_pengadaan']
            ]);
            $pesan_sukses = "Unit fisik barang ber-barcode berhasil didaftarkan.";
        }
    } catch (PDOException $e) {
        $pesan_error = "Terjadi kesalahan database: " . $e->getMessage();
    }
}

// =========================================================================
// DATA REFERENSI & TABEL UTAMA
// =========================================================================
$gedung_list = $pdo->query("SELECT * FROM gedung_lokasi ORDER BY kode_gedung")->fetchAll();
$unit_list = $pdo->query("SELECT * FROM unit_bagian ORDER BY nama_unit")->fetchAll();
$kategori_list = $pdo->query("SELECT * FROM kategori_barang ORDER BY nama_kategori")->fetchAll();
$katalog_list = $pdo->query("SELECT * FROM barang ORDER BY nama_barang")->fetchAll();

$ruangan_data = $pdo->query("
    SELECT r.*, g.nama_gedung, u.nama_unit
    FROM ruangan r
    JOIN gedung_lokasi g ON r.id_gedung = g.id_gedung
    JOIN unit_bagian u ON r.id_unit = u.id_unit
    ORDER BY g.kode_gedung, r.kode_ruangan
")->fetchAll();

$unit_barang_data = $pdo->query("
    SELECT ub.*, b.nama_barang, b.merk_tipe, kb.nama_kategori, u.nama_unit, r.kode_ruangan
    FROM unit_barang ub
    JOIN barang b ON ub.id_barang = b.id_barang
    JOIN kategori_barang kb ON b.id_kategori_barang = kb.id_kategori_barang
    JOIN unit_bagian u ON ub.id_unit = u.id_unit
    LEFT JOIN ruangan r ON ub.id_ruangan = r.id_ruangan
    ORDER BY ub.id_unit_barang DESC
")->fetchAll();

function badgeUnit(string $s): string
{
    return match ($s) {
        'Tersedia' => 'bg-emerald-100 text-emerald-700',
        'Dipinjam' => 'bg-sky-100 text-sky-700',
        'Dalam Perbaikan' => 'bg-amber-100 text-amber-700',
        default => 'bg-rose-100 text-rose-700',
    };
}

include 'includes/header.php';
?>

<?php if ($pesan_sukses): ?>
    <div class="mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
        <?= htmlspecialchars($pesan_sukses) ?>
    </div>
<?php endif; ?>
<?php if ($pesan_error): ?>
    <div class="mb-5 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
        <?= htmlspecialchars($pesan_error) ?>
    </div>
<?php endif; ?>

<!-- FORM INPUT MASTER (3 KOLOM) -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8 px-10">
    <!-- Form 1: Tambah Ruangan -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="font-bold text-slate-800 text-sm mb-3">1. Tambah Sarana Ruangan</h3>
        <form method="POST" class="space-y-3 text-xs">
            <input type="hidden" name="aksi" value="tambah_ruangan">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Gedung Lokasi</label>
                <select name="id_gedung" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <?php foreach ($gedung_list as $g): ?>
                        <option value="<?= $g['id_gedung'] ?>">
                            <?= htmlspecialchars($g['kode_gedung'] . ' - ' . $g['nama_gedung']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Unit Pengelola</label>
                <select name="id_unit" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <?php foreach ($unit_list as $u): ?>
                        <option value="<?= $u['id_unit'] ?>"><?= htmlspecialchars($u['nama_unit']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kode Ruang</label>
                    <input type="text" name="kode_ruangan" required placeholder="R-A301"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Lantai / Kapasitas</label>
                    <div class="flex gap-1">
                        <input type="number" name="lantai" required min="1" value="1"
                            class="w-1/2 px-2 py-2 rounded-lg border border-slate-300" title="Lantai">
                        <input type="number" name="kapasitas" required min="5" value="40"
                            class="w-1/2 px-2 py-2 rounded-lg border border-slate-300" title="Kapasitas">
                    </div>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nama Ruangan</label>
                <input type="text" name="nama_ruangan" required placeholder="Ruang Kuliah A301"
                    class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <button type="submit"
                class="w-full py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-lg transition">
                + Simpan Ruangan
            </button>
        </form>
    </div>

    <!-- Form 2: Tambah Katalog Barang -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="font-bold text-slate-800 text-sm mb-3">2. Tambah Jenis Katalog Barang</h3>
        <form method="POST" class="space-y-3 text-xs">
            <input type="hidden" name="aksi" value="tambah_katalog_barang">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Kategori Barang</label>
                <select name="id_kategori_barang" required
                    class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <?php foreach ($kategori_list as $kb): ?>
                        <option value="<?= $kb['id_kategori_barang'] ?>"><?= htmlspecialchars($kb['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kode Katalog</label>
                    <input type="text" name="kode_katalog" required placeholder="KAT-PRJ-02"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Maks. Hari Pinjam</label>
                    <input type="number" name="maks_hari_pinjam" required min="1" value="3"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nama Barang</label>
                <input type="text" name="nama_barang" required placeholder="Layar Proyektor Tripod 70 Inch"
                    class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Merk / Tipe</label>
                <input type="text" name="merk_tipe" placeholder="Microvision MV-70"
                    class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <label class="flex items-center gap-2 text-slate-700 pt-1">
                <input type="checkbox" name="boleh_dipinjam_mahasiswa" value="1" checked
                    class="rounded text-indigo-600">
                <span>Boleh dipinjam oleh Mahasiswa</span>
            </label>
            <button type="submit"
                class="w-full py-2 bg-slate-800 hover:bg-slate-900 text-white font-semibold rounded-lg transition">
                + Simpan Katalog
            </button>
        </form>
    </div>

    <!-- Form 3: Registrasi Unit Fisik Barang (Barcode) -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="font-bold text-slate-800 text-sm mb-3">3. Registrasi Unit Fisik (Barcode)</h3>
        <form method="POST" class="space-y-3 text-xs">
            <input type="hidden" name="aksi" value="tambah_unit_barang">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Jenis Barang (Katalog)</label>
                <select name="id_barang" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <?php foreach ($katalog_list as $kt): ?>
                        <option value="<?= $kt['id_barang'] ?>">
                            <?= htmlspecialchars($kt['nama_barang'] . ' (' . $kt['kode_katalog'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kode Inventaris</label>
                    <input type="text" name="kode_inventaris" required placeholder="INV-PRJ-2026-003"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Tahun Pengadaan</label>
                    <input type="number" name="tahun_pengadaan" required min="2015" max="2030" value="2026"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nomor Seri (Serial Number)</label>
                <input type="text" name="nomor_seri" placeholder="SN-2026-99102"
                    class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Unit Pemilik</label>
                    <select name="id_unit" required
                        class="w-full px-2.5 py-2 rounded-lg border border-slate-300 bg-white">
                        <?php foreach ($unit_list as $u): ?>
                            <option value="<?= $u['id_unit'] ?>"><?= htmlspecialchars($u['kode_unit']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Lokasi Simpan</label>
                    <select name="id_ruangan" class="w-full px-2.5 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value="0">-- Gudang --</option>
                        <?php foreach ($ruangan_data as $rd): ?>
                            <option value="<?= $rd['id_ruangan'] ?>"><?= htmlspecialchars($rd['kode_ruangan']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <button type="submit"
                class="w-full py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg transition">
                + Daftarkan Unit Fisik
            </button>
        </form>
    </div>
</div>

<!-- TABEL MASTER RUANGAN -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden mb-8 px-10">
    <div class="px-5 py-4 border-b border-slate-200">
        <h3 class="font-bold text-slate-800 text-sm">Data Master Sarana Ruangan (<?= count($ruangan_data) ?> Ruang)</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3">Nama Ruangan</th>
                    <th class="px-4 py-3">Gedung &amp; Lantai</th>
                    <th class="px-4 py-3">Unit Pengelola</th>
                    <th class="px-4 py-3">Kapasitas</th>
                    <th class="px-4 py-3">Ubah Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($ruangan_data as $r): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-bold text-slate-700"><?= htmlspecialchars($r['kode_ruangan']) ?></td>
                        <td class="px-4 py-3 font-medium text-slate-800"><?= htmlspecialchars($r['nama_ruangan']) ?></td>
                        <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($r['nama_gedung']) ?> (Lt.
                            <?= $r['lantai'] ?>)
                        </td>
                        <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($r['nama_unit']) ?></td>
                        <td class="px-4 py-3 text-slate-600"><?= $r['kapasitas'] ?> Orang</td>
                        <td class="px-4 py-3">
                            <form method="POST" class="flex items-center gap-2">
                                <input type="hidden" name="aksi" value="ubah_status_ruangan">
                                <input type="hidden" name="id_ruangan" value="<?= $r['id_ruangan'] ?>">
                                <select name="status_ruangan"
                                    class="px-2.5 py-1 rounded border border-slate-300 bg-white text-xs">
                                    <?php foreach (['Tersedia', 'Renovasi', 'Nonaktif'] as $st): ?>
                                        <option value="<?= $st ?>" <?= $r['status_ruangan'] === $st ? 'selected' : '' ?>><?= $st ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit"
                                    class="px-2.5 py-1 bg-slate-800 text-white rounded font-semibold hover:bg-slate-900">Simpan</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- TABEL SELURUH UNIT FISIK BARANG -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden px-10">
    <div class="px-5 py-4 border-b border-slate-200">
        <h3 class="font-bold text-slate-800 text-sm">Seluruh Inventaris Unit Barang Fisik
            (<?= count($unit_barang_data) ?> Unit)</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Kode Inventaris</th>
                    <th class="px-4 py-3">Nama Barang &amp; Merk</th>
                    <th class="px-4 py-3">Unit &amp; Ruang Simpan</th>
                    <th class="px-4 py-3">Tahun</th>
                    <th class="px-4 py-3">Kondisi Fisik</th>
                    <th class="px-4 py-3">Status Ketersediaan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($unit_barang_data as $ub): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-bold text-slate-700"><?= htmlspecialchars($ub['kode_inventaris']) ?></td>
                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-800"><?= htmlspecialchars($ub['nama_barang']) ?></p>
                            <p class="text-slate-400"><?= htmlspecialchars($ub['merk_tipe'] ?? '-') ?> &bull; SN:
                                <?= htmlspecialchars($ub['nomor_seri'] ?? '-') ?>
                            </p>
                        </td>
                        <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($ub['nama_unit']) ?>
                            (<?= htmlspecialchars($ub['kode_ruangan'] ?? 'Gudang') ?>)</td>
                        <td class="px-4 py-3 text-slate-600"><?= $ub['tahun_pengadaan'] ?></td>
                        <td class="px-4 py-3 font-medium text-slate-700"><?= htmlspecialchars($ub['kondisi_fisik']) ?></td>
                        <td class="px-4 py-3">
                            <span class="px-2.5 py-1 rounded-full font-medium <?= badgeUnit($ub['status_ketersediaan']) ?>">
                                <?= htmlspecialchars($ub['status_ketersediaan']) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>