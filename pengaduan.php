<?php
require_once 'includes/auth_check.php';
$page_title = isAdmin() ? 'Helpdesk Pengaduan Sarpras' : 'Layanan Pengaduan Fasilitas';

$pesan_sukses = '';
$pesan_error  = '';

// =========================================================================
// AKSI POST: USER MENGIRIM TIKET PENGADUAN BARU
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'buat_aduan' && !isAdmin()) {
    $id_kategori = (int) ($_POST['id_kategori_pengaduan'] ?? 0);
    $prioritas   = $_POST['prioritas'] ?? 'Normal';
    $judul       = trim($_POST['judul_pengaduan'] ?? '');
    $isi         = trim($_POST['isi_pengaduan'] ?? '');
    $id_ruangan  = (int) ($_POST['id_ruangan'] ?? 0);
    $id_unit_brg = (int) ($_POST['id_unit_barang'] ?? 0);

    if ($judul === '' || $isi === '') {
        $pesan_error = "Judul dan rincian keluhan wajib diisi.";
    } else {
        try {
            $pdo->beginTransaction();

            $nextId = (int) $pdo->query("SELECT IFNULL(MAX(id_pengaduan), 0) + 1 FROM pengaduan")->fetchColumn();
            $nomor_tiket = 'TIK-' . date('Y') . '-' . str_pad((string)$nextId, 3, '0', STR_PAD_LEFT);

            $stmtIns = $pdo->prepare("
                INSERT INTO pengaduan (nomor_tiket, id_pelapor, id_kategori_pengaduan, judul_pengaduan, isi_pengaduan, prioritas, status_tiket)
                VALUES (?, ?, ?, ?, ?, ?, 'Terbuka')
            ");
            $stmtIns->execute([$nomor_tiket, $id_user_login, $id_kategori, $judul, $isi, $prioritas]);
            $id_aduan_baru = $pdo->lastInsertId();

            // Simpan relasi objek terkait jika dipilih
            if ($id_ruangan > 0 || $id_unit_brg > 0) {
                $stmtObj = $pdo->prepare("
                    INSERT INTO pengaduan_terkait_aset (id_pengaduan, id_unit_barang, id_ruangan)
                    VALUES (?, ?, ?)
                ");
                $stmtObj->execute([
                    $id_aduan_baru,
                    $id_unit_brg > 0 ? $id_unit_brg : null,
                    $id_ruangan > 0 ? $id_ruangan : null
                ]);
            }

            // Simpan lampiran foto bukti jika diunggah
            if (isset($_FILES['foto_bukti']) && $_FILES['foto_bukti']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = __DIR__ . '/uploads/aduan/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $ext = pathinfo($_FILES['foto_bukti']['name'], PATHINFO_EXTENSION);
                $namaFile = 'aduan_' . strtolower($nomor_tiket) . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['foto_bukti']['tmp_name'], $uploadDir . $namaFile)) {
                    $stmtLamp = $pdo->prepare("
                        INSERT INTO lampiran_pengaduan (id_pengaduan, file_url, tipe_file)
                        VALUES (?, ?, ?)
                    ");
                    $stmtLamp->execute([$id_aduan_baru, 'uploads/aduan/' . $namaFile, $_FILES['foto_bukti']['type']]);
                }
            }

            // Notifikasi ke Laboran (id_pengguna = 3)
            $pdo->prepare("
                INSERT INTO notifikasi (id_pengguna, judul, pesan, kategori_notif, is_read)
                VALUES (3, 'Tiket Pengaduan Baru', ?, 'Pengaduan', 0)
            ")->execute(["Tiket {$nomor_tiket}: {$judul} (Prioritas: {$prioritas})"]);

            $pdo->commit();
            $pesan_sukses = "Tiket pengaduan berhasil dikirim dengan nomor <strong>{$nomor_tiket}</strong>.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $pesan_error = "Gagal mengirim pengaduan: " . $e->getMessage();
        }
    }
}

// =========================================================================
// AKSI POST: ADMIN MENINDAKLANJUTI / ESKALASI TIKET PENGADUAN
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'respon_aduan' && isAdmin()) {
    $id_pengaduan   = (int) ($_POST['id_pengaduan'] ?? 0);
    $id_pelapor     = (int) ($_POST['id_pelapor'] ?? 0);
    $nomor_tiket    = $_POST['nomor_tiket'] ?? '';
    $status_tiket   = $_POST['status_tiket'] ?? 'Diproses';
    $catatan_respon = trim($_POST['catatan_respon'] ?? '');
    $eskalasi       = isset($_POST['eskalasi_kerusakan']);

    if ($catatan_respon === '') {
        $pesan_error = "Catatan respon petugas wajib diisi.";
    } else {
        try {
            $pdo->beginTransaction();
            $id_laporan_kerusakan = null;

            // Jika dicentang eskalasi ke laporan kerusakan aset
            if ($eskalasi) {
                $status_tiket = 'Dieskalasi';
                $id_kat_rusak = (int) ($_POST['id_kategori_kerusakan'] ?? 1);
                $keparahan    = $_POST['tingkat_keparahan'] ?? 'Sedang';
                $id_ub_rusak  = (int) ($_POST['id_unit_barang_terkait'] ?? 0);

                $nextRsk = (int) $pdo->query("SELECT IFNULL(MAX(id_laporan_kerusakan), 0) + 1 FROM laporan_kerusakan")->fetchColumn();
                $kode_laporan = 'RSK-' . date('Y') . '-' . str_pad((string)$nextRsk, 3, '0', STR_PAD_LEFT);

                $stmtRsk = $pdo->prepare("
                    INSERT INTO laporan_kerusakan (kode_laporan, id_kategori_kerusakan, id_pelapor, tanggal_lapor, deskripsi_kerusakan, status_penanganan)
                    VALUES (?, ?, ?, NOW(), ?, 'Dilaporkan')
                ");
                $stmtRsk->execute([$kode_laporan, $id_kat_rusak, $id_user_login, "[Eskalasi {$nomor_tiket}] " . $catatan_respon]);
                $id_laporan_kerusakan = $pdo->lastInsertId();

                // Insert ke detail_aset_rusak (memicu Trigger trg_after_insert_aset_rusak jika ada unit barang)
                $stmtDar = $pdo->prepare("
                    INSERT INTO detail_aset_rusak (id_laporan_kerusakan, id_unit_barang, tingkat_keparahan)
                    VALUES (?, ?, ?)
                ");
                $stmtDar->execute([$id_laporan_kerusakan, $id_ub_rusak > 0 ? $id_ub_rusak : null, $keparahan]);
            }

            // Simpan riwayat tindak lanjut
            $stmtTl = $pdo->prepare("
                INSERT INTO tindak_lanjut_pengaduan (id_pengaduan, id_petugas, id_laporan_kerusakan, catatan_respon)
                VALUES (?, ?, ?, ?)
            ");
            $stmtTl->execute([$id_pengaduan, $id_user_login, $id_laporan_kerusakan, $catatan_respon]);

            // Update status tiket pengaduan
            $pdo->prepare("UPDATE pengaduan SET status_tiket = ? WHERE id_pengaduan = ?")
                ->execute([$status_tiket, $id_pengaduan]);

            // Kirim notifikasi ke pelapor
            $pdo->prepare("
                INSERT INTO notifikasi (id_pengguna, judul, pesan, kategori_notif, is_read)
                VALUES (?, ?, ?, 'Pengaduan', 0)
            ")->execute([
                $id_pelapor,
                "Update Tiket {$nomor_tiket}: {$status_tiket}",
                "Petugas menanggapi tiket Anda: {$catatan_respon}"
            ]);

            $pdo->commit();
            $pesan_sukses = "Tindak lanjut tiket <strong>{$nomor_tiket}</strong> berhasil disimpan.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $pesan_error = "Gagal menyimpan tindak lanjut: " . $e->getMessage();
        }
    }
}

function badgeTiket(string $s): string
{
    return match ($s) {
        'Selesai', 'Ditutup' => 'bg-emerald-100 text-emerald-700',
        'Diproses'           => 'bg-sky-100 text-sky-700',
        'Dieskalasi'         => 'bg-purple-100 text-purple-700',
        default              => 'bg-amber-100 text-amber-700',
    };
}

$kategori_aduan = $pdo->query("SELECT * FROM kategori_pengaduan ORDER BY id_kategori_pengaduan")->fetchAll();
$ruangan_opsi   = $pdo->query("SELECT id_ruangan, kode_ruangan, nama_ruangan FROM ruangan ORDER BY kode_ruangan")->fetchAll();
$barang_opsi    = $pdo->query("SELECT ub.id_unit_barang, ub.kode_inventaris, b.nama_barang FROM unit_barang ub JOIN barang b ON ub.id_barang = b.id_barang WHERE ub.status_ketersediaan <> 'Dihapus' ORDER BY ub.kode_inventaris")->fetchAll();

if (!isAdmin()) {
    $stmtUserAduan = $pdo->prepare("
        SELECT a.*, ka.nama_kategori, ka.estimasi_sla_jam,
               (SELECT catatan_respon FROM tindak_lanjut_pengaduan tlp WHERE tlp.id_pengaduan = a.id_pengaduan ORDER BY tlp.waktu_respon DESC LIMIT 1) AS respon_terakhir
        FROM pengaduan a
        JOIN kategori_pengaduan ka ON a.id_kategori_pengaduan = ka.id_kategori_pengaduan
        WHERE a.id_pelapor = ?
        ORDER BY a.created_at DESC
    ");
    $stmtUserAduan->execute([$id_user_login]);
    $daftar_aduan_user = $stmtUserAduan->fetchAll();
} else {
    $kategori_rusak = $pdo->query("SELECT * FROM kategori_kerusakan ORDER BY id_kategori_kerusakan")->fetchAll();
    $semua_aduan = $pdo->query("
        SELECT a.*, pg.nama_lengkap AS nama_pelapor, ka.nama_kategori, ka.estimasi_sla_jam,
               pta.id_unit_barang, r.kode_ruangan, r.nama_ruangan, ub.kode_inventaris, b.nama_barang,
               (SELECT file_url FROM lampiran_pengaduan lp WHERE lp.id_pengaduan = a.id_pengaduan LIMIT 1) AS file_bukti,
               (SELECT catatan_respon FROM tindak_lanjut_pengaduan tlp WHERE tlp.id_pengaduan = a.id_pengaduan ORDER BY tlp.waktu_respon DESC LIMIT 1) AS respon_terakhir
        FROM pengaduan a
        JOIN pengguna pg ON a.id_pelapor = pg.id_pengguna
        JOIN kategori_pengaduan ka ON a.id_kategori_pengaduan = ka.id_kategori_pengaduan
        LEFT JOIN pengaduan_terkait_aset pta ON a.id_pengaduan = pta.id_pengaduan
        LEFT JOIN ruangan r ON pta.id_ruangan = r.id_ruangan
        LEFT JOIN unit_barang ub ON pta.id_unit_barang = ub.id_unit_barang
        LEFT JOIN barang b ON ub.id_barang = b.id_barang
        ORDER BY FIELD(a.status_tiket, 'Terbuka', 'Diproses', 'Dieskalasi', 'Selesai', 'Ditutup'), a.created_at DESC
    ")->fetchAll();
}

include 'includes/header.php';
?>

<?php if ($pesan_sukses): ?>
    <div class="mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
        <?= $pesan_sukses ?>
    </div>
<?php endif; ?>

<?php if ($pesan_error): ?>
    <div class="mb-5 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
        <?= htmlspecialchars($pesan_error) ?>
    </div>
<?php endif; ?>

<?php if (!isAdmin()): ?>
    <!-- FORM KIRIM TIKET PENGADUAN (USER) -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 mb-8">
        <h3 class="font-bold text-slate-800 text-base mb-1">Buat Tiket Pengaduan Sarpras</h3>
        <p class="text-xs text-slate-500 mb-5">Laporkan kendala ruangan, jaringan Wi-Fi, atau kelengkapan barang pinjaman agar segera ditangani laboran.</p>

        <form method="POST" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="aksi" value="buat_aduan">

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kategori Pengaduan *</label>
                    <select name="id_kategori_pengaduan" required class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-sm bg-white">
                        <?php foreach ($kategori_aduan as $ka): ?>
                            <option value="<?= $ka['id_kategori_pengaduan'] ?>">
                                <?= htmlspecialchars($ka['nama_kategori']) ?> (Target SLA: <?= $ka['estimasi_sla_jam'] ?> jam)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tingkat Prioritas *</label>
                    <select name="prioritas" class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-sm bg-white">
                        <option value="Normal">Normal</option>
                        <option value="Rendah">Rendah</option>
                        <option value="Tinggi">Tinggi</option>
                        <option value="Darurat">Darurat</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Judul Keluhan *</label>
                <input type="text" name="judul_pengaduan" required placeholder="Contoh: Proyektor di Ruang A101 berkedip"
                       class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Deskripsi Lengkap Keluhan *</label>
                <textarea name="isi_pengaduan" rows="3" required placeholder="Jelaskan kronologi, posisi meja/ruang, atau kendala yang dialami..."
                          class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-sm"></textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Ruangan Terkait (Opsional)</label>
                    <select name="id_ruangan" class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-sm bg-white">
                        <option value="0">-- Pilih Ruangan --</option>
                        <?php foreach ($ruangan_opsi as $ro): ?>
                            <option value="<?= $ro['id_ruangan'] ?>"><?= htmlspecialchars($ro['kode_ruangan'] . ' - ' . $ro['nama_ruangan']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Unit Barang Terkait (Opsional)</label>
                    <select name="id_unit_barang" class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-sm bg-white">
                        <option value="0">-- Pilih Unit Barang --</option>
                        <?php foreach ($barang_opsi as $bo): ?>
                            <option value="<?= $bo['id_unit_barang'] ?>"><?= htmlspecialchars($bo['kode_inventaris'] . ' - ' . $bo['nama_barang']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Foto Bukti (Opsional)</label>
                    <input type="file" name="foto_bukti" accept="image/*"
                           class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700">
                </div>
            </div>

            <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                Kirim Tiket Pengaduan
            </button>
        </form>
    </div>

    <!-- DAFTAR TIKET PENGADUAN USER -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h3 class="font-bold text-slate-800 text-sm">Riwayat Tiket Pengaduan Saya</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Nomor Tiket</th>
                        <th class="px-4 py-3">Keluhan &amp; Kategori</th>
                        <th class="px-4 py-3">Tanggapan Petugas</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($daftar_aduan_user)): ?>
                        <tr><td colspan="4" class="px-4 py-6 text-center text-slate-400">Belum ada tiket pengaduan.</td></tr>
                    <?php else: ?>
                        <?php foreach ($daftar_aduan_user as $au): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-bold text-slate-700"><?= htmlspecialchars($au['nomor_tiket']) ?></td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-800"><?= htmlspecialchars($au['judul_pengaduan']) ?></p>
                                <p class="text-slate-500"><?= htmlspecialchars($au['nama_kategori']) ?></p>
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                <?= $au['respon_terakhir'] ? htmlspecialchars($au['respon_terakhir']) : '<span class="text-slate-400 italic">Menunggu respon petugas</span>' ?>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-1 rounded-full font-medium <?= badgeTiket($au['status_tiket']) ?>">
                                    <?= htmlspecialchars($au['status_tiket']) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php else: ?>
    <!-- TAMPILAN ADMIN: TINDAK LANJUT & ESKALASI TIKET PENGADUAN -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h3 class="font-bold text-slate-800 text-base">Daftar Tiket Helpdesk Sarpras</h3>
            <p class="text-xs text-slate-500">Tanggapi keluhan civitas atau eskalasikan menjadi Laporan Kerusakan Aset</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Tiket &amp; Pelapor</th>
                        <th class="px-4 py-3">Detail Keluhan &amp; Objek</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Form Tindak Lanjut</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($semua_aduan as $sa): ?>
                    <tr class="hover:bg-slate-50 align-top">
                        <td class="px-4 py-3.5">
                            <span class="font-bold text-slate-800 block"><?= htmlspecialchars($sa['nomor_tiket']) ?></span>
                            <span class="text-slate-600 font-medium"><?= htmlspecialchars($sa['nama_pelapor']) ?></span>
                            <span class="mt-1 inline-block px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold">
                                Prioritas: <?= htmlspecialchars($sa['prioritas']) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3.5 max-w-sm">
                            <p class="font-bold text-slate-800"><?= htmlspecialchars($sa['judul_pengaduan']) ?></p>
                            <p class="text-slate-600 mt-0.5"><?= htmlspecialchars($sa['isi_pengaduan']) ?></p>
                            <?php if ($sa['kode_ruangan'] || $sa['kode_inventaris']): ?>
                                <p class="mt-1 text-indigo-600 font-medium">
                                    Objek: <?= htmlspecialchars(trim(($sa['kode_ruangan'] ?? '') . ' ' . ($sa['kode_inventaris'] ?? ''))) ?>
                                </p>
                            <?php endif; ?>
                            <?php if ($sa['file_bukti']): ?>
                                <a href="<?= htmlspecialchars($sa['file_bukti']) ?>" target="_blank" class="inline-block mt-1 text-indigo-600 hover:underline">
                                    Lihat Foto Bukti &nearr;
                                </a>
                            <?php endif; ?>
                            <?php if ($sa['respon_terakhir']): ?>
                                <div class="mt-2 p-2 rounded bg-slate-100 text-slate-700">
                                    <strong>Respon terakhir:</strong> <?= htmlspecialchars($sa['respon_terakhir']) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3.5">
                            <span class="px-2.5 py-1 rounded-full font-medium <?= badgeTiket($sa['status_tiket']) ?>">
                                <?= htmlspecialchars($sa['status_tiket']) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3.5 min-w-[260px]">
                            <form method="POST" class="space-y-2">
                                <input type="hidden" name="aksi" value="respon_aduan">
                                <input type="hidden" name="id_pengaduan" value="<?= $sa['id_pengaduan'] ?>">
                                <input type="hidden" name="id_pelapor" value="<?= $sa['id_pelapor'] ?>">
                                <input type="hidden" name="nomor_tiket" value="<?= htmlspecialchars($sa['nomor_tiket']) ?>">
                                <input type="hidden" name="id_unit_barang_terkait" value="<?= (int)$sa['id_unit_barang'] ?>">

                                <textarea name="catatan_respon" rows="2" required placeholder="Tulis tindakan / respon petugas..."
                                          class="w-full px-2.5 py-1.5 rounded border border-slate-300 text-[11px]"></textarea>

                                <div class="flex gap-2">
                                    <select name="status_tiket" class="flex-1 px-2 py-1 rounded border border-slate-300 text-[11px] bg-white">
                                        <option value="Diproses" <?= $sa['status_tiket'] === 'Diproses' ? 'selected' : '' ?>>Diproses</option>
                                        <option value="Selesai" <?= $sa['status_tiket'] === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                                        <option value="Ditutup" <?= $sa['status_tiket'] === 'Ditutup' ? 'selected' : '' ?>>Ditutup</option>
                                    </select>
                                    <button type="submit" class="px-3 py-1 bg-indigo-600 hover:bg-indigo-700 text-white rounded font-semibold">
                                        Simpan
                                    </button>
                                </div>

                                <label class="flex items-center gap-1.5 text-[11px] text-rose-700 font-medium pt-1">
                                    <input type="checkbox" name="eskalasi_kerusakan" value="1">
                                    Eskalasi ke Laporan Kerusakan Aset
                                </label>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>