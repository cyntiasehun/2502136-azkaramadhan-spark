<?php
require_once 'includes/auth_check.php';
wajibAdmin();
$page_title = 'Pelanggaran & Sanksi Peminjam';

$pesan_sukses = '';
$pesan_error  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'catat_pelanggaran') {
            $pdo->beginTransaction();

            $id_peminjaman        = (int) $_POST['id_peminjaman'];
            $id_jenis_pelanggaran = (int) $_POST['id_jenis_pelanggaran'];
            $kronologi            = trim($_POST['kronologi']);
            $nominal_ganti_rugi   = (float) ($_POST['nominal_ganti_rugi'] ?? 0);

            // Ambil id_peminjam dari peminjaman & durasi skorsing dari jenis_pelanggaran
            $stmtPjm = $pdo->prepare("SELECT id_peminjam, kode_booking FROM peminjaman WHERE id_peminjaman = ?");
            $stmtPjm->execute([$id_peminjaman]);
            $pjm = $stmtPjm->fetch();

            $stmtJns = $pdo->prepare("SELECT nama_pelanggaran, durasi_skorsing_hari FROM jenis_pelanggaran WHERE id_jenis_pelanggaran = ?");
            $stmtJns->execute([$id_jenis_pelanggaran]);
            $jns = $stmtJns->fetch();

            // 1. Insert catatan_pelanggaran
            $stmtCat = $pdo->prepare("
                INSERT INTO catatan_pelanggaran (id_peminjaman, id_jenis_pelanggaran, dicatat_oleh, kronologi, tanggal_kejadian)
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmtCat->execute([$id_peminjaman, $id_jenis_pelanggaran, $id_user_login, $kronologi]);
            $id_catatan_baru = $pdo->lastInsertId();

            // 2. Hitung tanggal berakhir skorsing & insert sanksi_pengguna
            $hari = (int) $jns['durasi_skorsing_hari'];
            $tgl_mulai    = date('Y-m-d');
            $tgl_berakhir = date('Y-m-d', strtotime("+{$hari} days"));

            $stmtSnk = $pdo->prepare("
                INSERT INTO sanksi_pengguna (id_catatan_pelanggaran, id_pengguna, tanggal_mulai, tanggal_berakhir, nominal_ganti_rugi, status_sanksi)
                VALUES (?, ?, ?, ?, ?, 'Aktif')
            ");
            $stmtSnk->execute([$id_catatan_baru, $pjm['id_peminjam'], $tgl_mulai, $tgl_berakhir, $nominal_ganti_rugi]);

            // 3. Kirim notifikasi otomatis ke pengguna
            $pdo->prepare("
                INSERT INTO notifikasi (id_pengguna, judul, pesan, kategori_notif, is_read)
                VALUES (?, 'Pemberitahuan Sanksi Peminjaman', ?, 'Sanksi', 0)
            ")->execute([
                $pjm['id_peminjam'],
                "Tercatat pelanggaran ({$jns['nama_pelanggaran']}) pada booking {$pjm['kode_booking']}. Akun dikenakan skorsing hingga {$tgl_berakhir}."
            ]);

            $pdo->commit();
            $pesan_sukses = "Catatan pelanggaran dan sanksi aktif berhasil ditetapkan hingga <strong>{$tgl_berakhir}</strong>.";
        } elseif ($aksi === 'selesaikan_sanksi') {
            $id_sanksi   = (int) $_POST['id_sanksi'];
            $id_pengguna = (int) $_POST['id_pengguna'];
            $status_baru = $_POST['status_sanksi'];

            $pdo->prepare("UPDATE sanksi_pengguna SET status_sanksi = ? WHERE id_sanksi = ?")->execute([$status_baru, $id_sanksi]);
            // Pastikan akun pengguna kembali Aktif bila sebelumnya Suspended
            $pdo->prepare("UPDATE pengguna SET status_akun = 'Aktif' WHERE id_pengguna = ? AND status_akun = 'Suspended'")->execute([$id_pengguna]);

            $pesan_sukses = "Status sanksi diperbarui menjadi <strong>{$status_baru}</strong> dan hak peminjaman pengguna dipulihkan.";
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $pesan_error = "Terjadi kesalahan: " . $e->getMessage();
    }
}

$peminjaman_opsi = $pdo->query("
    SELECT p.id_peminjaman, p.kode_booking, p.judul_kegiatan, pg.nama_lengkap
    FROM peminjaman p
    JOIN pengguna pg ON p.id_peminjam = pg.id_pengguna
    ORDER BY p.id_peminjaman DESC
")->fetchAll();

$jenis_pelanggaran_list = $pdo->query("SELECT * FROM jenis_pelanggaran ORDER BY id_jenis_pelanggaran")->fetchAll();

$daftar_sanksi = $pdo->query("
    SELECT sp.*, pg.nim_nip, pg.nama_lengkap, p.kode_booking, jp.nama_pelanggaran, cp.kronologi, cp.tanggal_kejadian
    FROM sanksi_pengguna sp
    JOIN catatan_pelanggaran cp ON sp.id_catatan_pelanggaran = cp.id_catatan_pelanggaran
    JOIN peminjaman p ON cp.id_peminjaman = p.id_peminjaman
    JOIN jenis_pelanggaran jp ON cp.id_jenis_pelanggaran = jp.id_jenis_pelanggaran
    JOIN pengguna pg ON sp.id_pengguna = pg.id_pengguna
    ORDER BY FIELD(sp.status_sanksi, 'Aktif', 'Selesai', 'Dibebaskan'), sp.tanggal_mulai DESC
")->fetchAll();

include 'includes/header.php';
?>

<?php if ($pesan_sukses): ?>
    <div class="mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm"><?= $pesan_sukses ?></div>
<?php endif; ?>
<?php if ($pesan_error): ?>
    <div class="mb-5 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm"><?= htmlspecialchars($pesan_error) ?></div>
<?php endif; ?>

<!-- FORM CATAT PELANGGARAN BARU -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 mb-8">
    <h3 class="font-bold text-slate-800 text-base mb-1">Catat Pelanggaran &amp; Terapkan Sanksi</h3>
    <p class="text-xs text-slate-500 mb-4">Pengguna dengan sanksi berstatus <strong>Aktif</strong> akan otomatis diblokir oleh Stored Procedure saat mencoba mengajukan peminjaman baru.</p>

    <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
        <input type="hidden" name="aksi" value="catat_pelanggaran">
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Transaksi Peminjaman Terkait</label>
            <select name="id_peminjaman" required class="w-full px-3.5 py-2 rounded-lg border border-slate-300 bg-white">
                <?php foreach ($peminjaman_opsi as $po): ?>
                    <option value="<?= $po['id_peminjaman'] ?>">
                        <?= htmlspecialchars($po['kode_booking'] . ' - ' . $po['nama_lengkap'] . ' (' . $po['judul_kegiatan'] . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Jenis Pelanggaran</label>
            <select name="id_jenis_pelanggaran" required class="w-full px-3.5 py-2 rounded-lg border border-slate-300 bg-white">
                <?php foreach ($jenis_pelanggaran_list as $jp): ?>
                    <option value="<?= $jp['id_jenis_pelanggaran'] ?>">
                        <?= htmlspecialchars($jp['nama_pelanggaran']) ?> (Skorsing <?= $jp['durasi_skorsing_hari'] ?> Hari)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Kronologi Kejadian</label>
            <input type="text" name="kronologi" required placeholder="Contoh: Terlambat mengembalikan proyektor selama 1 hari"
                   class="w-full px-3.5 py-2 rounded-lg border border-slate-300">
        </div>
        <div class="flex gap-3 items-end">
            <div class="flex-1">
                <label class="block font-semibold text-slate-700 mb-1">Nominal Ganti Rugi (Rp - Opsional)</label>
                <input type="number" name="nominal_ganti_rugi" min="0" step="5000" value="0"
                       class="w-full px-3.5 py-2 rounded-lg border border-slate-300">
            </div>
            <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white font-semibold rounded-lg transition">
                Tetapkan Sanksi
            </button>
        </div>
    </form>
</div>

<!-- TABEL DAFTAR SANKSI PENGGUNA -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200">
        <h3 class="font-bold text-slate-800 text-sm">Daftar Sanksi &amp; Penangguhan Hak Pinjam</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Peminjam</th>
                    <th class="px-4 py-3">Pelanggaran &amp; Kronologi</th>
                    <th class="px-4 py-3">Masa Berlaku</th>
                    <th class="px-4 py-3">Ganti Rugi</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Tindakan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($daftar_sanksi as $ds): ?>
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3">
                        <p class="font-bold text-slate-800"><?= htmlspecialchars($ds['nama_lengkap']) ?></p>
                        <p class="text-slate-400"><?= htmlspecialchars($ds['nim_nip']) ?> &bull; <?= htmlspecialchars($ds['kode_booking']) ?></p>
                    </td>
                    <td class="px-4 py-3 max-w-xs">
                        <p class="font-semibold text-slate-800"><?= htmlspecialchars($ds['nama_pelanggaran']) ?></p>
                        <p class="text-slate-500"><?= htmlspecialchars($ds['kronologi']) ?></p>
                    </td>
                    <td class="px-4 py-3 text-slate-600">
                        <?= date('d M Y', strtotime($ds['tanggal_mulai'])) ?> s/d <strong><?= date('d M Y', strtotime($ds['tanggal_berakhir'])) ?></strong>
                    </td>
                    <td class="px-4 py-3 font-semibold text-slate-700">
                        Rp <?= number_format((float)$ds['nominal_ganti_rugi'], 0, ',', '.') ?>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2.5 py-1 rounded-full font-medium <?= $ds['status_sanksi'] === 'Aktif' ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' ?>">
                            <?= htmlspecialchars($ds['status_sanksi']) ?>
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <?php if ($ds['status_sanksi'] === 'Aktif'): ?>
                            <form method="POST" class="flex gap-1.5">
                                <input type="hidden" name="aksi" value="selesaikan_sanksi">
                                <input type="hidden" name="id_sanksi" value="<?= $ds['id_sanksi'] ?>">
                                <input type="hidden" name="id_pengguna" value="<?= $ds['id_pengguna'] ?>">
                                <button type="submit" name="status_sanksi" value="Selesai"
                                        class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded font-semibold">
                                    Selesai
                                </button>
                                <button type="submit" name="status_sanksi" value="Dibebaskan"
                                        class="px-2.5 py-1 bg-slate-700 hover:bg-slate-800 text-white rounded font-semibold">
                                    Bebaskan
                                </button>
                            </form>
                        <?php else: ?>
                            <span class="text-slate-400">Tidak aktif</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>