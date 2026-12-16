<?php
require_once 'includes/auth_check.php';
wajibAdmin();
$page_title = 'Master Ruangan, Jadwal Kelas & Inventaris';

$pesan_sukses = '';
$pesan_error = '';

// =========================================================================
// AKSI POST: RUANGAN, KATALOG, UNIT BARANG, & JADWAL KELAS TETAP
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

        } elseif ($aksi === 'tambah_jadwal_kelas') {
            $id_ruangan = (int) ($_POST['id_ruangan'] ?? 0);
            $hari = $_POST['hari'] ?? '';
            $jam_mulai = $_POST['jam_mulai'] ?? '';
            $jam_selesai = $_POST['jam_selesai'] ?? '';
            $kode_matkul = strtoupper(trim($_POST['kode_matkul'] ?? ''));
            $nama_matkul = trim($_POST['nama_matkul'] ?? '');
            $kelas = trim($_POST['kelas'] ?? '');
            $nama_dosen = trim($_POST['nama_dosen'] ?? '');

            $hari_valid = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

            if ($id_ruangan <= 0 || !in_array($hari, $hari_valid, true) || $jam_mulai === '' || $jam_selesai === '' || $nama_matkul === '' || $kelas === '') {
                $pesan_error = "Ruangan, hari, jam mulai/selesai, nama mata kuliah, dan kelas wajib diisi.";
            } elseif (strtotime($jam_selesai) <= strtotime($jam_mulai)) {
                $pesan_error = "Jam selesai kuliah harus lebih akhir daripada jam mulai.";
            } else {
                $jam_mulai_sql = date('H:i:s', strtotime($jam_mulai));
                $jam_selesai_sql = date('H:i:s', strtotime($jam_selesai));

                // Cek bentrok dengan jadwal kelas aktif lain di ruangan & hari yang sama
                $stmtBentrokKelas = $pdo->prepare("
                    SELECT nama_matkul, kelas, jam_mulai, jam_selesai
                    FROM jadwal_kuliah_tetap
                    WHERE id_ruangan = ?
                      AND hari = ?
                      AND status_jadwal = 'Aktif'
                      AND (jam_mulai < ? AND jam_selesai > ?)
                    LIMIT 1
                ");
                $stmtBentrokKelas->execute([$id_ruangan, $hari, $jam_selesai_sql, $jam_mulai_sql]);
                $bentrok_data = $stmtBentrokKelas->fetch();

                if ($bentrok_data) {
                    $jm = substr($bentrok_data['jam_mulai'], 0, 5);
                    $js = substr($bentrok_data['jam_selesai'], 0, 5);
                    $pesan_error = "Jadwal bentrok! Ruangan tersebut sudah dipakai {$bentrok_data['nama_matkul']} ({$bentrok_data['kelas']}) pada hari {$hari} pukul {$jm}–{$js}.";
                } else {
                    $stmtInsJadwal = $pdo->prepare("
                        INSERT INTO jadwal_kuliah_tetap (id_ruangan, hari, jam_mulai, jam_selesai, kode_matkul, nama_matkul, kelas, nama_dosen, status_jadwal)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Aktif')
                    ");
                    $stmtInsJadwal->execute([
                        $id_ruangan,
                        $hari,
                        $jam_mulai_sql,
                        $jam_selesai_sql,
                        $kode_matkul !== '' ? $kode_matkul : null,
                        $nama_matkul,
                        $kelas,
                        $nama_dosen !== '' ? $nama_dosen : null
                    ]);
                    $pesan_sukses = "Jadwal kelas tetap <strong>" . htmlspecialchars($nama_matkul) . " (" . htmlspecialchars($kelas) . ")</strong> berhasil ditambahkan.";
                }
            }

        } elseif ($aksi === 'ubah_status_jadwal') {
            $id_jadwal = (int) ($_POST['id_jadwal'] ?? 0);
            $status_jadwal = ($_POST['status_jadwal'] ?? 'Aktif') === 'Nonaktif' ? 'Nonaktif' : 'Aktif';
            $stmt = $pdo->prepare("UPDATE jadwal_kuliah_tetap SET status_jadwal = ? WHERE id_jadwal = ?");
            $stmt->execute([$status_jadwal, $id_jadwal]);
            $pesan_sukses = "Status jadwal kelas berhasil diperbarui menjadi <strong>{$status_jadwal}</strong>.";

        } elseif ($aksi === 'hapus_jadwal_kelas') {
            $id_jadwal = (int) ($_POST['id_jadwal'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM jadwal_kuliah_tetap WHERE id_jadwal = ?");
            $stmt->execute([$id_jadwal]);
            $pesan_sukses = "Jadwal kelas tetap berhasil dihapus.";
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

$dosen_list = $pdo->query("
    SELECT DISTINCT pg.nama_lengkap
    FROM pengguna pg
    JOIN pengguna_role pr ON pg.id_pengguna = pr.id_pengguna
    JOIN role r ON pr.id_role = r.id_role
    WHERE r.nama_role = 'Dosen' AND pg.status_akun = 'Aktif'
    ORDER BY pg.nama_lengkap ASC
")->fetchAll(PDO::FETCH_COLUMN);

$ruangan_data = $pdo->query("
    SELECT r.*, g.nama_gedung, u.nama_unit
    FROM ruangan r
    JOIN gedung_lokasi g ON r.id_gedung = g.id_gedung
    JOIN unit_bagian u ON r.id_unit = u.id_unit
    ORDER BY g.kode_gedung, r.kode_ruangan
")->fetchAll();

$jadwal_kelas_data = $pdo->query("
    SELECT j.*, r.kode_ruangan, r.nama_ruangan, g.nama_gedung
    FROM jadwal_kuliah_tetap j
    JOIN ruangan r ON j.id_ruangan = r.id_ruangan
    JOIN gedung_lokasi g ON r.id_gedung = g.id_gedung
    ORDER BY FIELD(j.hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'), j.jam_mulai ASC, r.kode_ruangan ASC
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

$jumlah_unit_tersedia = 0;
$jumlah_unit_aktif = 0;
foreach ($unit_barang_data as $ub) {
    if ($ub['status_ketersediaan'] !== 'Dihapus') {
        $jumlah_unit_aktif++;
    }
    if ($ub['status_ketersediaan'] === 'Tersedia') {
        $jumlah_unit_tersedia++;
    }
}

$jumlah_jadwal_aktif = 0;
foreach ($jadwal_kelas_data as $jk) {
    if ($jk['status_jadwal'] === 'Aktif') {
        $jumlah_jadwal_aktif++;
    }
}

function badgeUnit(string $s): string
{
    return match ($s) {
        'Tersedia' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'Dipinjam' => 'bg-sky-100 text-sky-800 border-sky-200',
        'Dalam Perbaikan' => 'bg-amber-100 text-amber-800 border-amber-200',
        default => 'bg-rose-100 text-rose-800 border-rose-200',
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

<!-- HERO HEADER MASTER SARPRAS -->
<div class="mb-6 rounded-2xl p-5 bg-gradient-to-r from-[#8f0909] via-[#a30c0c] to-[#DC0808] border border-[#6e0606] text-white flex flex-col lg:flex-row lg:items-center justify-between gap-4 shadow-xs">
    <div>
        <span class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-black/25 text-[#FBBF24] border border-white/15 mb-1.5">
            Administrasi Sarpras
        </span>
        <h3 class="font-extrabold text-base sm:text-lg text-white">Manajemen Master Ruangan, Jadwal Kelas &amp; Unit Barang</h3>
        <p class="text-xs text-white/85 mt-0.5">
            Kelola data sarana ruangan, jadwal kuliah tetap prodi, katalog barang, dan registrasi unit fisik ber-barcode.
        </p>
        <div class="flex flex-wrap gap-2 mt-3 text-[11px] font-semibold">
            <a href="#jadwal-kelas" class="px-3 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-white border border-white/20 transition">
                &darr; Kelola Jadwal Kelas
            </a>
            <a href="#master-ruangan" class="px-3 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-white border border-white/20 transition">
                &darr; Daftar Ruangan
            </a>
            <a href="#master-unit" class="px-3 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-white border border-white/20 transition">
                &darr; Unit Barang
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-center flex-shrink-0">
        <div class="px-3.5 py-2 rounded-xl bg-black/20 border border-white/15">
            <span class="text-base font-extrabold text-[#FBBF24] block leading-tight"><?= count($ruangan_data) ?></span>
            <span class="text-[10px] text-white/80 font-semibold">Ruangan</span>
        </div>
        <div class="px-3.5 py-2 rounded-xl bg-black/20 border border-white/15">
            <span class="text-base font-extrabold text-amber-200 block leading-tight"><?= $jumlah_jadwal_aktif ?></span>
            <span class="text-[10px] text-white/80 font-semibold">Kelas Aktif</span>
        </div>
        <div class="px-3.5 py-2 rounded-xl bg-black/20 border border-white/15">
            <span class="text-base font-extrabold text-white block leading-tight"><?= count($katalog_list) ?></span>
            <span class="text-[10px] text-white/80 font-semibold">Katalog</span>
        </div>
        <div class="px-3.5 py-2 rounded-xl bg-black/20 border border-white/15">
            <span class="text-base font-extrabold text-emerald-300 block leading-tight"><?= $jumlah_unit_tersedia ?>/<?= $jumlah_unit_aktif ?></span>
            <span class="text-[10px] text-white/80 font-semibold">Unit Siap</span>
        </div>
    </div>
</div>

<!-- FORM INPUT MASTER ASET (3 KOLOM) -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    <!-- Form 1: Tambah Ruangan -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
        <div>
            <div class="flex items-center gap-2.5 mb-4 pb-3 border-b border-slate-100">
                <span class="w-6 h-6 rounded-lg bg-[#8f0909] text-white text-xs font-extrabold flex items-center justify-center">1</span>
                <h3 class="font-extrabold text-slate-800 text-sm">Tambah Sarana Ruangan</h3>
            </div>
            <form method="POST" class="space-y-3 text-xs">
                <input type="hidden" name="aksi" value="tambah_ruangan">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Gedung Lokasi</label>
                    <select name="id_gedung" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                        <?php foreach ($gedung_list as $g): ?>
                                        <option value="<?= $g['id_gedung'] ?>"><?= htmlspecialchars($g['kode_gedung'] . ' - ' . $g['nama_gedung']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Unit Pengelola</label>
                    <select name="id_unit" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                        <?php foreach ($unit_list as $u): ?>
                                        <option value="<?= $u['id_unit'] ?>"><?= htmlspecialchars($u['nama_unit']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Kode Ruang</label>
                        <input type="text" name="kode_ruangan" required placeholder="S-402"
                               class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Lantai / Kapasitas</label>
                        <div class="flex gap-1.5">
                            <input type="number" name="lantai" required min="1" value="1"
                                   class="w-1/2 px-2 py-2 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#DC0808]" title="Lantai">
                            <input type="number" name="kapasitas" required min="5" value="40"
                                   class="w-1/2 px-2 py-2 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#DC0808]" title="Kapasitas">
                        </div>
                    </div>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Ruangan</label>
                    <input type="text" name="nama_ruangan" required placeholder="Ruang Kuliah S402"
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                </div>
                <button type="submit"
                        class="w-full py-2.5 bg-gradient-to-r from-[#8f0909] to-[#DC0808] hover:from-[#750606] hover:to-[#b80606] text-white font-bold rounded-xl shadow-xs transition cursor-pointer">
                    + Simpan Ruangan
                </button>
            </form>
        </div>
    </div>

    <!-- Form 2: Tambah Katalog Barang -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
        <div>
            <div class="flex items-center gap-2.5 mb-4 pb-3 border-b border-slate-100">
                <span class="w-6 h-6 rounded-lg bg-slate-800 text-white text-xs font-extrabold flex items-center justify-center">2</span>
                <h3 class="font-extrabold text-slate-800 text-sm">Tambah Jenis Katalog Barang</h3>
            </div>
            <form method="POST" class="space-y-3 text-xs">
                <input type="hidden" name="aksi" value="tambah_katalog_barang">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kategori Barang</label>
                    <select name="id_kategori_barang" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                        <?php foreach ($kategori_list as $kb): ?>
                                        <option value="<?= $kb['id_kategori_barang'] ?>"><?= htmlspecialchars($kb['nama_kategori']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Kode Katalog</label>
                        <input type="text" name="kode_katalog" required placeholder="KAT-PRJ-02"
                               class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Maks. Hari Pinjam</label>
                        <input type="number" name="maks_hari_pinjam" required min="1" value="3"
                               class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                    </div>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Barang</label>
                    <input type="text" name="nama_barang" required placeholder="Layar Proyektor Tripod 70 Inch"
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Merk / Tipe</label>
                    <input type="text" name="merk_tipe" placeholder="Microvision MV-70"
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                </div>
                <label class="flex items-center gap-2 text-slate-700 font-medium pt-0.5 cursor-pointer">
                    <input type="checkbox" name="boleh_dipinjam_mahasiswa" value="1" checked class="rounded text-[#DC0808] focus:ring-[#DC0808]">
                    <span>Boleh dipinjam oleh Mahasiswa</span>
                </label>
                <button type="submit"
                        class="w-full py-2.5 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-xl transition cursor-pointer">
                    + Simpan Katalog
                </button>
            </form>
        </div>
    </div>

    <!-- Form 3: Registrasi Unit Fisik Barang (Barcode) -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
        <div>
            <div class="flex items-center gap-2.5 mb-4 pb-3 border-b border-slate-100">
                <span class="w-6 h-6 rounded-lg bg-emerald-600 text-white text-xs font-extrabold flex items-center justify-center">3</span>
                <h3 class="font-extrabold text-slate-800 text-sm">Registrasi Unit Fisik (Barcode)</h3>
            </div>
            <form method="POST" class="space-y-3 text-xs">
                <input type="hidden" name="aksi" value="tambah_unit_barang">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Jenis Barang (Katalog)</label>
                    <select name="id_barang" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                        <?php foreach ($katalog_list as $kt): ?>
                                        <option value="<?= $kt['id_barang'] ?>"><?= htmlspecialchars($kt['nama_barang'] . ' (' . $kt['kode_katalog'] . ')') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Kode Inventaris</label>
                        <input type="text" name="kode_inventaris" required placeholder="INV-PRJ-2026-003"
                               class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Tahun Pengadaan</label>
                        <input type="number" name="tahun_pengadaan" required min="2015" max="2030" value="2026"
                               class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                    </div>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nomor Seri (Serial Number)</label>
                    <input type="text" name="nomor_seri" placeholder="SN-2026-99102"
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Unit Pemilik</label>
                        <select name="id_unit" required class="w-full px-2.5 py-2 rounded-xl border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                            <?php foreach ($unit_list as $u): ?>
                                            <option value="<?= $u['id_unit'] ?>"><?= htmlspecialchars($u['kode_unit']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Lokasi Simpan</label>
                        <select name="id_ruangan" class="w-full px-2.5 py-2 rounded-xl border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                            <option value="0">-- Gudang --</option>
                            <?php foreach ($ruangan_data as $rd): ?>
                                            <option value="<?= $rd['id_ruangan'] ?>"><?= htmlspecialchars($rd['kode_ruangan']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <button type="submit"
                        class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl transition cursor-pointer">
                    + Daftarkan Unit Fisik
                </button>
            </form>
        </div>
    </div>
</div>

<!-- ======================================================================= -->
<!-- BAGIAN 4: KELOLA JADWAL KELAS TETAP PRODI (FORM + TABEL DAFTAR)         -->
<!-- ======================================================================= -->
<div id="jadwal-kelas" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-8">
    <div class="px-5 py-4 border-b border-slate-200 bg-gradient-to-r from-red-50/80 via-white to-amber-50/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="w-7 h-7 rounded-xl bg-gradient-to-br from-[#8f0909] to-[#DC0808] text-[#FBBF24] text-xs font-extrabold flex items-center justify-center shadow-xs">
                4
            </span>
            <div>
                <h3 class="font-extrabold text-slate-800 text-sm">Kelola Jadwal Kelas Tetap Prodi</h3>
                <p class="text-xs text-slate-500">Jadwal aktif otomatis mengunci peminjaman ruangan di Katalog &amp; Form Booking pada hari dan jam kuliah tersebut.</p>
            </div>
        </div>
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-red-50 border border-red-200 text-[#8f0909] text-xs font-bold self-start sm:self-auto">
            <?= $jumlah_jadwal_aktif ?> Jadwal Aktif / <?= count($jadwal_kelas_data) ?> Total
        </span>
    </div>

    <!-- Form Tambah Jadwal Kelas Tetap -->
    <div class="p-5 bg-slate-50/60 border-b border-slate-200">
        <form method="POST" class="space-y-3 text-xs">
            <input type="hidden" name="aksi" value="tambah_jadwal_kelas">

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Ruangan Kuliah *</label>
                    <select name="id_ruangan" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                        <option value="">-- Pilih Ruangan --</option>
                        <?php foreach ($ruangan_data as $r): ?>
                                        <option value="<?= $r['id_ruangan'] ?>">
                                            <?= htmlspecialchars($r['kode_ruangan'] . ' — ' . $r['nama_ruangan']) ?>
                                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Hari Kuliah *</label>
                    <select name="hari" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                        <?php foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'] as $hr): ?>
                                        <option value="<?= $hr ?>"><?= $hr ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jam Mulai *</label>
                        <input type="time" name="jam_mulai" required value="08:00"
                               class="w-full px-2.5 py-2 rounded-xl border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jam Selesai *</label>
                        <input type="time" name="jam_selesai" required value="10:30"
                               class="w-full px-2.5 py-2 rounded-xl border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kelas *</label>
                    <input type="text" name="kelas" required placeholder="Contoh: Kelas A / Kelas B"
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kode Mata Kuliah</label>
                    <input type="text" name="kode_matkul" placeholder="Contoh: IK-201"
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Mata Kuliah *</label>
                    <input type="text" name="nama_matkul" required placeholder="Contoh: Sistem Basis Data"
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Dosen Pengampu</label>
                    <input type="text" name="nama_dosen" list="daftarDosen" placeholder="Pilih atau ketik nama dosen..."
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                    <datalist id="daftarDosen">
                        <?php foreach ($dosen_list as $dsn): ?>
                                        <option value="<?= htmlspecialchars($dsn) ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>

                <div>
                    <button type="submit"
                            class="w-full py-2.5 px-4 bg-gradient-to-r from-[#8f0909] to-[#DC0808] hover:from-[#750606] hover:to-[#b80606] text-white font-bold rounded-xl shadow-xs transition cursor-pointer">
                        + Tambah Jadwal Kelas
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Filter & Tabel Daftar Jadwal Kelas Tetap -->
    <div class="px-5 py-3 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 bg-white">
        <div class="flex items-center gap-2 text-xs">
            <label for="filterHariKelas" class="font-bold text-slate-600">Filter Hari:</label>
            <select id="filterHariKelas" onchange="filterJadwalKelas()"
                    class="px-3 py-1.5 rounded-xl border border-slate-300 bg-white text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                <option value="">Semua Hari</option>
                <?php foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'] as $hr): ?>
                                <option value="<?= $hr ?>"><?= $hr ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <input type="text" id="cariJadwalKelas" onkeyup="filterJadwalKelas()"
               placeholder="Cari mata kuliah, kelas, kode ruang, dosen..."
               class="px-3.5 py-1.5 rounded-xl border border-slate-300 text-xs w-full sm:w-72 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
    </div>

    <div class="overflow-x-auto">
        <table id="tabelJadwalKelas" class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Hari &amp; Jam</th>
                    <th class="px-4 py-3">Ruangan</th>
                    <th class="px-4 py-3">Mata Kuliah</th>
                    <th class="px-4 py-3">Kelas</th>
                    <th class="px-4 py-3">Dosen Pengampu</th>
                    <th class="px-4 py-3">Status &amp; Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($jadwal_kelas_data)): ?>
                                <tr>
                                    <td colspan="6" class="px-4 py-6 text-center text-slate-400 italic">
                                        Belum ada jadwal kelas tetap prodi yang terdaftar.
                                    </td>
                                </tr>
                <?php else: ?>
                                <?php foreach ($jadwal_kelas_data as $jk): ?>
                                            <tr data-hari="<?= htmlspecialchars($jk['hari']) ?>" class="hover:bg-red-50/30 transition <?= $jk['status_jadwal'] === 'Nonaktif' ? 'opacity-60 bg-slate-50/50' : '' ?>">
                                                <td class="px-4 py-3 whitespace-nowrap">
                                                    <span class="inline-block px-2.5 py-0.5 rounded-md bg-red-50 text-[#8f0909] font-extrabold border border-red-200 mr-1.5">
                                                        <?= htmlspecialchars($jk['hari']) ?>
                                                    </span>
                                                    <span class="font-bold text-slate-700">
                                                        <?= substr($jk['jam_mulai'], 0, 5) ?> &ndash; <?= substr($jk['jam_selesai'], 0, 5) ?>
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3">
                                                    <span class="font-extrabold text-slate-800"><?= htmlspecialchars($jk['kode_ruangan']) ?></span>
                                                    <span class="block text-[11px] text-slate-500"><?= htmlspecialchars($jk['nama_ruangan']) ?></span>
                                                </td>
                                                <td class="px-4 py-3">
                                                    <?php if (!empty($jk['kode_matkul'])): ?>
                                                                    <span class="text-[11px] font-bold text-[#8f0909] mr-1">[<?= htmlspecialchars($jk['kode_matkul']) ?>]</span>
                                                    <?php endif; ?>
                                                    <span class="font-bold text-slate-800"><?= htmlspecialchars($jk['nama_matkul']) ?></span>
                                                </td>
                                                <td class="px-4 py-3">
                                                    <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200 font-bold">
                                                        <?= htmlspecialchars($jk['kelas']) ?>
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3 text-slate-600 font-medium">
                                                    <?= htmlspecialchars($jk['nama_dosen'] ?? '-') ?>
                                                </td>
                                                <td class="px-4 py-3">
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <form method="POST" class="inline-flex items-center gap-1">
                                                            <input type="hidden" name="aksi" value="ubah_status_jadwal">
                                                            <input type="hidden" name="id_jadwal" value="<?= $jk['id_jadwal'] ?>">
                                                            <select name="status_jadwal" onchange="this.form.submit()"
                                                                    class="px-2 py-1 rounded-lg border text-[11px] font-bold cursor-pointer focus:outline-none <?= $jk['status_jadwal'] === 'Aktif' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-300' ?>">
                                                                <option value="Aktif" <?= $jk['status_jadwal'] === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                                                                <option value="Nonaktif" <?= $jk['status_jadwal'] === 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                                                            </select>
                                                        </form>

                                                        <form method="POST" onsubmit="return confirm('Hapus jadwal kelas <?= htmlspecialchars($jk['nama_matkul'] . ' - ' . $jk['kelas'], ENT_QUOTES) ?>?');">
                                                            <input type="hidden" name="aksi" value="hapus_jadwal_kelas">
                                                            <input type="hidden" name="id_jadwal" value="<?= $jk['id_jadwal'] ?>">
                                                            <button type="submit"
                                                                    class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-[#DC0808] text-[#DC0808] hover:text-white border border-rose-200 font-bold text-[11px] transition cursor-pointer">
                                                                Hapus
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- TABEL MASTER RUANGAN -->
<div id="master-ruangan" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-8">
    <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h3 class="font-extrabold text-slate-800 text-sm">Data Master Sarana Ruangan</h3>
            <p class="text-xs text-slate-500"><?= count($ruangan_data) ?> ruangan terdaftar beserta unit pengelola &amp; status fisik</p>
        </div>
        <input type="text" id="cariRuangan" onkeyup="filterTabel('cariRuangan', 'tabelRuangan')"
               placeholder="Cari kode / nama ruangan / gedung..."
               class="px-3.5 py-2 rounded-xl border border-slate-300 text-xs w-full sm:w-64 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
    </div>
    <div class="overflow-x-auto">
        <table id="tabelRuangan" class="w-full text-left text-xs">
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
                            <tr class="hover:bg-red-50/30 transition">
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 rounded-lg bg-red-50 text-[#8f0909] font-extrabold border border-red-200">
                                        <?= htmlspecialchars($r['kode_ruangan']) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-bold text-slate-800"><?= htmlspecialchars($r['nama_ruangan']) ?></td>
                                <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($r['nama_gedung']) ?> (Lt. <?= $r['lantai'] ?>)</td>
                                <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($r['nama_unit']) ?></td>
                                <td class="px-4 py-3 font-medium text-slate-700"><?= $r['kapasitas'] ?> Orang</td>
                                <td class="px-4 py-3">
                                    <form method="POST" class="flex items-center gap-2">
                                        <input type="hidden" name="aksi" value="ubah_status_ruangan">
                                        <input type="hidden" name="id_ruangan" value="<?= $r['id_ruangan'] ?>">
                                        <select name="status_ruangan" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                                            <?php foreach (['Tersedia', 'Renovasi', 'Nonaktif'] as $st): ?>
                                                            <option value="<?= $st ?>" <?= $r['status_ruangan'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="px-3 py-1.5 bg-[#8f0909] hover:bg-[#DC0808] text-white rounded-lg font-bold transition cursor-pointer">
                                            Simpan
                                        </button>
                                    </form>
                                </td>
                            </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- TABEL SELURUH UNIT FISIK BARANG -->
<div id="master-unit" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h3 class="font-extrabold text-slate-800 text-sm">Seluruh Inventaris Unit Barang Fisik</h3>
            <p class="text-xs text-slate-500"><?= count($unit_barang_data) ?> unit fisik tercatat di database</p>
        </div>
        <input type="text" id="cariUnitBarang" onkeyup="filterTabel('cariUnitBarang', 'tabelUnitBarang')"
               placeholder="Cari kode inventaris, nama barang, SN..."
               class="px-3.5 py-2 rounded-xl border border-slate-300 text-xs w-full sm:w-64 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
    </div>
    <div class="overflow-x-auto">
        <table id="tabelUnitBarang" class="w-full text-left text-xs">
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
                            <tr class="hover:bg-red-50/30 transition">
                                <td class="px-4 py-3 font-extrabold text-[#8f0909]"><?= htmlspecialchars($ub['kode_inventaris']) ?></td>
                                <td class="px-4 py-3">
                                    <p class="font-bold text-slate-800"><?= htmlspecialchars($ub['nama_barang']) ?></p>
                                    <p class="text-slate-400"><?= htmlspecialchars($ub['merk_tipe'] ?? '-') ?> &bull; SN: <?= htmlspecialchars($ub['nomor_seri'] ?? '-') ?></p>
                                </td>
                                <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($ub['nama_unit']) ?> (<?= htmlspecialchars($ub['kode_ruangan'] ?? 'Gudang') ?>)</td>
                                <td class="px-4 py-3 text-slate-600"><?= $ub['tahun_pengadaan'] ?></td>
                                <td class="px-4 py-3 font-semibold text-slate-700"><?= htmlspecialchars($ub['kondisi_fisik']) ?></td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-1 rounded-full font-bold border <?= badgeUnit($ub['status_ketersediaan']) ?>">
                                        <?= htmlspecialchars($ub['status_ketersediaan']) ?>
                                    </span>
                                </td>
                            </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function filterTabel(inputId, tableId) {
    const q = (document.getElementById(inputId)?.value || '').toLowerCase();
    const rows = document.querySelectorAll('#' + tableId + ' tbody tr');
    rows.forEach(row => {
        const text = (row.innerText || '').toLowerCase();
        row.style.display = text.includes(q) ? '' : 'none';
    });
}

function filterJadwalKelas() {
    const q = (document.getElementById('cariJadwalKelas')?.value || '').toLowerCase();
    const hariFilter = (document.getElementById('filterHariKelas')?.value || '').toLowerCase();
    const rows = document.querySelectorAll('#tabelJadwalKelas tbody tr[data-hari]');
    rows.forEach(row => {
        const text = (row.innerText || '').toLowerCase();
        const hariRow = (row.getAttribute('data-hari') || '').toLowerCase();
        const cocokTeks = text.includes(q);
        const cocokHari = !hariFilter || hariRow === hariFilter;
        row.style.display = (cocokTeks && cocokHari) ? '' : 'none';
    });
}
</script>

<?php include 'includes/footer.php'; ?>