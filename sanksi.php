<?php
require_once 'includes/auth_check.php';
wajibAdmin();
date_default_timezone_set('Asia/Jakarta');
$pdo->exec("SET time_zone = '+07:00'");

$page_title = 'Pelanggaran & Sanksi Peminjam';

$pesan_sukses = '';
$pesan_error = '';

// =========================================================================
// 1. PROSES AKSI POST (CATAT PELANGGARAN & SELESAIKAN / BEBASKAN SANKSI)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'catat_pelanggaran') {
            $pdo->beginTransaction();

            $id_peminjaman = (int) ($_POST['id_peminjaman'] ?? 0);
            $id_jenis_pelanggaran = (int) ($_POST['id_jenis_pelanggaran'] ?? 0);
            $kronologi = trim($_POST['kronologi'] ?? '');
            $nominal_ganti_rugi = (float) ($_POST['nominal_ganti_rugi'] ?? 0);

            if ($id_peminjaman <= 0 || $id_jenis_pelanggaran <= 0 || $kronologi === '') {
                throw new Exception('Harap lengkapi transaksi peminjaman, jenis pelanggaran, dan kronologi kejadian.');
            }

            // Ambil id_peminjam dari peminjaman & durasi skorsing dari jenis_pelanggaran
            $stmtPjm = $pdo->prepare("SELECT id_peminjam, kode_booking FROM peminjaman WHERE id_peminjaman = ?");
            $stmtPjm->execute([$id_peminjaman]);
            $pjm = $stmtPjm->fetch();
            if (!$pjm) {
                throw new Exception('Data transaksi peminjaman tidak ditemukan.');
            }

            $stmtJns = $pdo->prepare("SELECT nama_pelanggaran, durasi_skorsing_hari FROM jenis_pelanggaran WHERE id_jenis_pelanggaran = ?");
            $stmtJns->execute([$id_jenis_pelanggaran]);
            $jns = $stmtJns->fetch();
            if (!$jns) {
                throw new Exception('Jenis pelanggaran tidak valid.');
            }

            // 1. Insert catatan_pelanggaran
            $stmtCat = $pdo->prepare("
                INSERT INTO catatan_pelanggaran (id_peminjaman, id_jenis_pelanggaran, dicatat_oleh, kronologi, tanggal_kejadian)
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmtCat->execute([$id_peminjaman, $id_jenis_pelanggaran, $id_user_login, $kronologi]);
            $id_catatan_baru = $pdo->lastInsertId();

            // 2. Hitung tanggal berakhir skorsing & insert sanksi_pengguna
            $hari = (int) $jns['durasi_skorsing_hari'];
            $tgl_mulai = date('Y-m-d');
            $tgl_berakhir = date('Y-m-d', strtotime("+{$hari} days"));

            $stmtSnk = $pdo->prepare("
                INSERT INTO sanksi_pengguna (id_catatan_pelanggaran, id_pengguna, tanggal_mulai, tanggal_berakhir, nominal_ganti_rugi, status_sanksi)
                VALUES (?, ?, ?, ?, ?, 'Aktif')
            ");
            $stmtSnk->execute([$id_catatan_baru, $pjm['id_peminjam'], $tgl_mulai, $tgl_berakhir, $nominal_ganti_rugi]);

            // 3. Kirim notifikasi otomatis ke pengguna
            $info_denda = $nominal_ganti_rugi > 0
                ? ' Kewajiban ganti rugi: Rp ' . number_format($nominal_ganti_rugi, 0, ',', '.') . '.'
                : '';

            $pdo->prepare("
                INSERT INTO notifikasi (id_pengguna, judul, pesan, kategori_notif, is_read)
                VALUES (?, 'Pemberitahuan Sanksi Peminjaman', ?, 'Sanksi', 0)
            ")->execute([
                        $pjm['id_peminjam'],
                        "Tercatat pelanggaran ({$jns['nama_pelanggaran']}) pada booking {$pjm['kode_booking']}. Akun dikenakan skorsing hingga " . date('d M Y', strtotime($tgl_berakhir)) . ".{$info_denda}"
                    ]);

            $pdo->commit();
            $pesan_sukses = "Catatan pelanggaran dan sanksi <strong>Aktif</strong> berhasil ditetapkan hingga <strong>" . date('d M Y', strtotime($tgl_berakhir)) . "</strong>.";
        } elseif ($aksi === 'selesaikan_sanksi') {
            $id_sanksi = (int) ($_POST['id_sanksi'] ?? 0);
            $id_pengguna = (int) ($_POST['id_pengguna'] ?? 0);
            $status_baru = $_POST['status_sanksi'] ?? 'Selesai';

            if (!in_array($status_baru, ['Selesai', 'Dibebaskan'], true)) {
                throw new Exception('Status penyelesaian sanksi tidak valid.');
            }

            $pdo->prepare("UPDATE sanksi_pengguna SET status_sanksi = ? WHERE id_sanksi = ?")
                ->execute([$status_baru, $id_sanksi]);

            // Pastikan akun pengguna kembali Aktif bila sebelumnya Suspended
            $pdo->prepare("UPDATE pengguna SET status_akun = 'Aktif' WHERE id_pengguna = ? AND status_akun = 'Suspended'")
                ->execute([$id_pengguna]);

            $pesan_sukses = "Status sanksi diperbarui menjadi <strong>{$status_baru}</strong> dan hak peminjaman pengguna telah dipulihkan.";
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $pesan_error = "Terjadi kesalahan: " . $e->getMessage();
    }
}

// =========================================================================
// 2. DATA REFERENSI & DAFTAR SANKSI PENGGUNA
// =========================================================================
$peminjaman_opsi = $pdo->query("
    SELECT p.id_peminjaman, p.kode_booking, p.judul_kegiatan, pg.nama_lengkap, pg.nim_nip
    FROM peminjaman p
    JOIN pengguna pg ON p.id_peminjam = pg.id_pengguna
    ORDER BY p.id_peminjaman DESC
")->fetchAll();

$jenis_pelanggaran_list = $pdo->query("SELECT * FROM jenis_pelanggaran ORDER BY id_jenis_pelanggaran")->fetchAll();

$daftar_sanksi = $pdo->query("
    SELECT sp.*, pg.nim_nip, pg.nama_lengkap, p.kode_booking, p.judul_kegiatan,
           jp.nama_pelanggaran, cp.kronologi, cp.tanggal_kejadian,
           petugas.nama_lengkap AS nama_pencatat
    FROM sanksi_pengguna sp
    JOIN catatan_pelanggaran cp ON sp.id_catatan_pelanggaran = cp.id_catatan_pelanggaran
    JOIN peminjaman p ON cp.id_peminjaman = p.id_peminjaman
    JOIN jenis_pelanggaran jp ON cp.id_jenis_pelanggaran = jp.id_jenis_pelanggaran
    JOIN pengguna pg ON sp.id_pengguna = pg.id_pengguna
    LEFT JOIN pengguna petugas ON cp.dicatat_oleh = petugas.id_pengguna
    ORDER BY FIELD(sp.status_sanksi, 'Aktif', 'Selesai', 'Dibebaskan'), sp.tanggal_mulai DESC
")->fetchAll();

// Hitung ringkasan status sanksi untuk hero banner & tab filter
$status_counts = [
    'Aktif' => 0,
    'Selesai' => 0,
    'Dibebaskan' => 0,
];
$total_ganti_rugi_aktif = 0;

foreach ($daftar_sanksi as $ds) {
    $st = $ds['status_sanksi'];
    if (isset($status_counts[$st])) {
        $status_counts[$st]++;
    }
    if ($st === 'Aktif') {
        $total_ganti_rugi_aktif += (float) $ds['nominal_ganti_rugi'];
    }
}

function badgeStatusSanksi(string $status): string
{
    return match ($status) {
        'Aktif' => 'bg-rose-100 text-rose-800 border-rose-200',
        'Selesai' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'Dibebaskan' => 'bg-slate-100 text-slate-700 border-slate-200',
        default => 'bg-slate-100 text-slate-700 border-slate-200',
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

<!-- HERO HEADER PELANGGARAN & SANKSI -->
<div class="mb-6 rounded-2xl p-5 bg-gradient-to-r from-[#8f0909] via-[#a30c0c] to-[#DC0808] border border-[#6e0606] text-white flex flex-col md:flex-row md:items-center justify-between gap-4 shadow-xs">
    <div>
        <span class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-black/25 text-[#FBBF24] border border-white/15 mb-1.5">
            Administrasi &amp; Kedisiplinan
        </span>
        <h3 class="font-extrabold text-base sm:text-lg text-white">Manajemen Pelanggaran &amp; Sanksi Peminjam</h3>
        <p class="text-xs text-white/85 mt-0.5">
            Pengguna dengan sanksi berstatus <strong>Aktif</strong> otomatis ditangguhkan hak peminjamannya oleh prosedur kelayakan sistem.
        </p>
    </div>

    <div class="grid grid-cols-3 gap-2.5 text-center flex-shrink-0">
        <div class="px-3.5 py-2 rounded-xl bg-black/20 border border-white/15">
            <span class="text-base font-extrabold text-[#FBBF24] block leading-tight"><?= $status_counts['Aktif'] ?></span>
            <span class="text-[10px] text-white/80 font-semibold">Sanksi Aktif</span>
        </div>
        <div class="px-3.5 py-2 rounded-xl bg-black/20 border border-white/15">
            <span class="text-base font-extrabold text-emerald-300 block leading-tight"><?= $status_counts['Selesai'] ?></span>
            <span class="text-[10px] text-white/80 font-semibold">Selesai</span>
        </div>
        <div class="px-3.5 py-2 rounded-xl bg-black/20 border border-white/15">
            <span class="text-base font-extrabold text-white block leading-tight"><?= $status_counts['Dibebaskan'] ?></span>
            <span class="text-[10px] text-white/80 font-semibold">Dibebaskan</span>
        </div>
    </div>
</div>

<!-- FORM CATAT PELANGGARAN BARU -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6 mb-8">
    <div class="flex flex-wrap items-center justify-between gap-2.5 mb-4 pb-3.5 border-b border-slate-100">
        <div class="flex items-center gap-2.5">
            <span class="w-6 h-6 rounded-lg bg-[#8f0909] text-white text-xs font-extrabold flex items-center justify-center">1</span>
            <div>
                <h3 class="font-extrabold text-slate-800 text-sm">Catat Pelanggaran &amp; Terapkan Sanksi</h3>
                <p class="text-[11px] text-slate-500">Durasi skorsing dihitung otomatis berdasarkan aturan jenis pelanggaran yang dipilih.</p>
            </div>
        </div>
        <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200">
            Auto Blokir &amp; Notifikasi Peminjam
        </span>
    </div>

    <form method="POST" class="space-y-4 text-xs">
        <input type="hidden" name="aksi" value="catat_pelanggaran">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Transaksi Peminjaman Terkait <span class="text-[#DC0808]">*</span></label>
                <select name="id_peminjaman" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808] focus:border-[#DC0808]">
                    <?php foreach ($peminjaman_opsi as $po): ?>
                            <option value="<?= $po['id_peminjaman'] ?>">
                                <?= htmlspecialchars($po['kode_booking'] . ' — ' . $po['nama_lengkap'] . ' (' . $po['judul_kegiatan'] . ')') ?>
                            </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Jenis Pelanggaran <span class="text-[#DC0808]">*</span></label>
                <select name="id_jenis_pelanggaran" id="selectJenisPelanggaran" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808] focus:border-[#DC0808]">
                    <?php foreach ($jenis_pelanggaran_list as $jp): ?>
                            <option value="<?= $jp['id_jenis_pelanggaran'] ?>"
                                    data-durasi="<?= (int) $jp['durasi_skorsing_hari'] ?>"
                                    data-ket="<?= htmlspecialchars($jp['keterangan_sanksi'] ?? 'Skorsing sementara hak peminjaman.') ?>">
                                <?= htmlspecialchars($jp['nama_pelanggaran']) ?> (Skorsing <?= (int) $jp['durasi_skorsing_hari'] ?> Hari)
                            </option>
                    <?php endforeach; ?>
                </select>
                <p id="infoKetPelanggaran" class="text-[11px] text-slate-500 mt-1.5 px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200/70"></p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-7">
                <label class="block font-bold text-slate-700 mb-1.5">Kronologi Kejadian <span class="text-[#DC0808]">*</span></label>
                <input type="text" name="kronologi" required placeholder="Contoh: Terlambat mengembalikan proyektor selama 1 hari tanpa konfirmasi"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808] focus:border-[#DC0808]">
            </div>

            <div class="md:col-span-5 flex flex-col sm:flex-row gap-3 items-stretch sm:items-end">
                <div class="flex-1">
                    <label class="block font-bold text-slate-700 mb-1.5">Nominal Ganti Rugi (Rp)</label>
                    <input type="number" name="nominal_ganti_rugi" min="0" step="5000" value="0"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808] focus:border-[#DC0808]">
                </div>
                <button type="submit"
                        class="px-5 py-2.5 bg-gradient-to-r from-[#8f0909] to-[#DC0808] hover:from-[#750606] hover:to-[#b80606] text-white font-bold rounded-xl shadow-xs transition cursor-pointer flex-shrink-0">
                    + Tetapkan Sanksi
                </button>
            </div>
        </div>
    </form>
</div>

<!-- TABEL DAFTAR SANKSI PENGGUNA -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 bg-gradient-to-r from-white to-rose-50/40 space-y-3.5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-rose-50 border border-rose-200 text-[#DC0808] flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="font-extrabold text-slate-800 text-sm">Daftar Sanksi &amp; Penangguhan Hak Pinjam</h3>
                    <p class="text-xs text-slate-500">
                        Total tanggungan ganti rugi aktif: <strong class="text-[#8f0909]">Rp <?= number_format($total_ganti_rugi_aktif, 0, ',', '.') ?></strong>
                    </p>
                </div>
            </div>

            <input type="text" id="cariSanksi" onkeyup="filterTabelSanksi()"
                   placeholder="Cari nama, NIM/NIP, kode booking, pelanggaran..."
                   class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-xs w-full sm:w-64 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
        </div>

        <!-- Tab Pil Filter Status Sanksi -->
        <div class="flex flex-wrap gap-1.5">
            <?php
            $sanksi_tabs = [
                '' => ['label' => 'Semua Sanksi', 'count' => count($daftar_sanksi)],
                'Aktif' => ['label' => 'Aktif (Terblokir)', 'count' => $status_counts['Aktif']],
                'Selesai' => ['label' => 'Selesai', 'count' => $status_counts['Selesai']],
                'Dibebaskan' => ['label' => 'Dibebaskan', 'count' => $status_counts['Dibebaskan']],
            ];
            foreach ($sanksi_tabs as $st_val => $st_info):
                $is_first = ($st_val === '');
                ?>
                    <button type="button"
                            data-filter-status="<?= htmlspecialchars($st_val) ?>"
                            onclick="pilihTabSanksi(this)"
                            class="tab-sanksi inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold border transition cursor-pointer <?= $is_first ? 'bg-[#8f0909] text-white border-[#8f0909] shadow-xs' : 'bg-white text-slate-600 border-slate-200 hover:bg-red-50 hover:text-[#8f0909] hover:border-red-200' ?>">
                        <span><?= $st_info['label'] ?></span>
                        <span class="tab-badge px-1.5 py-0.2 rounded-full text-[10px] <?= $is_first ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' ?>">
                            <?= $st_info['count'] ?>
                        </span>
                    </button>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table id="tabelSanksi" class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider text-[11px] border-b border-slate-200">
                <tr>
                    <th class="px-5 py-3.5">Peminjam &amp; Booking</th>
                    <th class="px-5 py-3.5">Pelanggaran &amp; Kronologi</th>
                    <th class="px-5 py-3.5">Masa Berlaku Skorsing</th>
                    <th class="px-5 py-3.5">Ganti Rugi</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5">Tindakan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($daftar_sanksi)): ?>
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-400">
                                Belum ada catatan pelanggaran atau sanksi pengguna.
                            </td>
                        </tr>
                <?php else: ?>
                        <?php foreach ($daftar_sanksi as $ds): ?>
                            <tr class="row-sanksi hover:bg-rose-50/35 transition align-top"
                                data-status="<?= htmlspecialchars($ds['status_sanksi']) ?>">
                                <td class="px-5 py-4">
                                    <p class="font-bold text-slate-800"><?= htmlspecialchars($ds['nama_lengkap']) ?></p>
                                    <p class="text-[11px] text-slate-400 mt-0.5"><?= htmlspecialchars($ds['nim_nip']) ?></p>
                                    <span class="inline-block mt-1.5 px-2 py-0.5 rounded-md bg-rose-50 text-[#8f0909] border border-rose-200/80 font-extrabold text-[10px]">
                                        <?= htmlspecialchars($ds['kode_booking']) ?>
                                    </span>
                                </td>

                                <td class="px-5 py-4 max-w-xs">
                                    <span class="inline-block px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-bold text-[11px] mb-1">
                                        <?= htmlspecialchars($ds['nama_pelanggaran']) ?>
                                    </span>
                                    <p class="text-slate-600 leading-relaxed"><?= htmlspecialchars($ds['kronologi']) ?></p>
                                    <p class="text-[11px] text-slate-400 mt-1">
                                        Kejadian: <?= date('d M Y, H:i', strtotime($ds['tanggal_kejadian'])) ?>
                                        <?php if (!empty($ds['nama_pencatat'])): ?>
                                                &bull; Oleh: <?= htmlspecialchars($ds['nama_pencatat']) ?>
                                        <?php endif; ?>
                                    </p>
                                </td>

                                <td class="px-5 py-4 text-slate-600 whitespace-nowrap">
                                    <span class="block text-[11px] text-slate-400">Mulai: <?= date('d M Y', strtotime($ds['tanggal_mulai'])) ?></span>
                                    <span class="block font-bold text-slate-800 mt-0.5">s/d <?= date('d M Y', strtotime($ds['tanggal_berakhir'])) ?></span>
                                </td>

                                <td class="px-5 py-4 whitespace-nowrap">
                                    <?php if ((float) $ds['nominal_ganti_rugi'] > 0): ?>
                                            <span class="px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 font-extrabold">
                                                Rp <?= number_format((float) $ds['nominal_ganti_rugi'], 0, ',', '.') ?>
                                            </span>
                                    <?php else: ?>
                                            <span class="text-slate-400 font-medium">Rp 0</span>
                                    <?php endif; ?>
                                </td>

                                <td class="px-5 py-4 whitespace-nowrap">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold border inline-block <?= badgeStatusSanksi($ds['status_sanksi']) ?>">
                                        <?= htmlspecialchars($ds['status_sanksi']) ?>
                                    </span>
                                </td>

                                <td class="px-5 py-4 whitespace-nowrap">
                                    <?php if ($ds['status_sanksi'] === 'Aktif'): ?>
                                            <form method="POST" class="flex flex-wrap gap-1.5"
                                                  onsubmit="return confirm('Perbarui status sanksi dan pulihkan hak peminjaman akun ini?');">
                                                <input type="hidden" name="aksi" value="selesaikan_sanksi">
                                                <input type="hidden" name="id_sanksi" value="<?= $ds['id_sanksi'] ?>">
                                                <input type="hidden" name="id_pengguna" value="<?= $ds['id_pengguna'] ?>">
                                                <button type="submit" name="status_sanksi" value="Selesai"
                                                        class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-[11px] font-bold shadow-xs transition cursor-pointer">
                                                    Selesai
                                                </button>
                                                <button type="submit" name="status_sanksi" value="Dibebaskan"
                                                        class="px-3 py-1.5 bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-[11px] font-bold shadow-xs transition cursor-pointer">
                                                    Bebaskan
                                                </button>
                                            </form>
                                    <?php else: ?>
                                            <span class="inline-block px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200/70 text-[11px] text-slate-400 italic">
                                                Tidak aktif
                                            </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
const selPelanggaran = document.getElementById('selectJenisPelanggaran');
const infoKet = document.getElementById('infoKetPelanggaran');
if (selPelanggaran && infoKet) {
    const syncKet = () => {
        const opt = selPelanggaran.options[selPelanggaran.selectedIndex];
        const ket = opt?.getAttribute('data-ket') || '';
        infoKet.textContent = ket ? 'Ketentuan Sanksi: ' + ket : '';
    };
    selPelanggaran.addEventListener('change', syncKet);
    syncKet();
}

let statusTerpilihSanksi = '';

function pilihTabSanksi(btn) {
    statusTerpilihSanksi = btn.getAttribute('data-filter-status') || '';

    document.querySelectorAll('.tab-sanksi').forEach(el => {
        el.className = 'tab-sanksi inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold border transition cursor-pointer bg-white text-slate-600 border-slate-200 hover:bg-red-50 hover:text-[#8f0909] hover:border-red-200';
        const badge = el.querySelector('.tab-badge');
        if (badge) badge.className = 'tab-badge px-1.5 py-0.2 rounded-full text-[10px] bg-slate-100 text-slate-700';
    });

    btn.className = 'tab-sanksi inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold border transition cursor-pointer bg-[#8f0909] text-white border-[#8f0909] shadow-xs';
    const activeBadge = btn.querySelector('.tab-badge');
    if (activeBadge) activeBadge.className = 'tab-badge px-1.5 py-0.2 rounded-full text-[10px] bg-white/20 text-white';

    filterTabelSanksi();
}

function filterTabelSanksi() {
    const q = (document.getElementById('cariSanksi')?.value || '').toLowerCase();
    document.querySelectorAll('#tabelSanksi tbody tr.row-sanksi').forEach(row => {
        const st   = row.getAttribute('data-status') || '';
        const text = (row.innerText || '').toLowerCase();
        const cocokStatus = (statusTerpilihSanksi === '' || st === statusTerpilihSanksi);
        const cocokCari   = text.includes(q);
        row.style.display = (cocokStatus && cocokCari) ? '' : 'none';
    });
}
</script>

<?php include 'includes/footer.php'; ?>