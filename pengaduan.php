<?php
require_once 'includes/auth_check.php';

$admin_mode = isAdmin();
$page_title = $admin_mode ? 'Helpdesk Pengaduan' : 'Pengaduan Fasilitas';

$pesan_sukses = '';
$pesan_error = '';

// =========================================================================
// 1. AKSI POST: USER MENGIRIM TIKET PENGADUAN BARU
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'buat_aduan' && !$admin_mode) {
    $id_kategori = (int) ($_POST['id_kategori_pengaduan'] ?? 0);
    $prioritas = $_POST['prioritas'] ?? 'Normal';
    $judul = trim($_POST['judul_pengaduan'] ?? '');
    $isi = trim($_POST['isi_pengaduan'] ?? '');
    $id_ruangan = (int) ($_POST['id_ruangan'] ?? 0);
    $id_unit_brg = (int) ($_POST['id_unit_barang'] ?? 0);

    if ($id_kategori <= 0 || $judul === '' || $isi === '') {
        $pesan_error = 'Kategori, judul keluhan, dan deskripsi lengkap wajib diisi.';
    } else {
        try {
            $pdo->beginTransaction();

            $nextId = (int) $pdo->query("SELECT IFNULL(MAX(id_pengaduan), 0) + 1 FROM pengaduan")->fetchColumn();
            $nomor_tiket = 'TIK-' . date('Y') . '-' . str_pad((string) $nextId, 3, '0', STR_PAD_LEFT);

            $stmtIns = $pdo->prepare("
                INSERT INTO pengaduan (nomor_tiket, id_pelapor, id_kategori_pengaduan, judul_pengaduan, isi_pengaduan, prioritas, status_tiket)
                VALUES (?, ?, ?, ?, ?, ?, 'Terbuka')
            ");
            $stmtIns->execute([$nomor_tiket, $id_user_login, $id_kategori, $judul, $isi, $prioritas]);
            $id_aduan_baru = (int) $pdo->lastInsertId();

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
                $allowed_ext = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
                $ext = strtolower(pathinfo($_FILES['foto_bukti']['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed_ext, true)) {
                    throw new Exception('Format lampiran tidak didukung. Gunakan JPG, PNG, WEBP, atau PDF.');
                }
                if ($_FILES['foto_bukti']['size'] > 5 * 1024 * 1024) {
                    throw new Exception('Ukuran file lampiran maksimal 5 MB.');
                }

                $uploadDir = __DIR__ . '/uploads/aduan/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0775, true);
                }
                $namaFile = 'aduan_' . strtolower($nomor_tiket) . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['foto_bukti']['tmp_name'], $uploadDir . $namaFile)) {
                    $stmtLamp = $pdo->prepare("
                        INSERT INTO lampiran_pengaduan (id_pengaduan, file_url, tipe_file)
                        VALUES (?, ?, ?)
                    ");
                    $stmtLamp->execute([$id_aduan_baru, 'uploads/aduan/' . $namaFile, $_FILES['foto_bukti']['type']]);
                }
            }

            // Notifikasi ke petugas sarpras/laboran (id_pengguna = 3)
            $pdo->prepare("
                INSERT INTO notifikasi (id_pengguna, judul, pesan, kategori_notif, is_read)
                VALUES (3, 'Tiket Pengaduan Baru', ?, 'Pengaduan', 0)
            ")->execute(["Tiket {$nomor_tiket}: {$judul} (Prioritas: {$prioritas})"]);

            $pdo->commit();
            $pesan_sukses = "Tiket pengaduan berhasil dikirim dengan nomor <strong>{$nomor_tiket}</strong> dan siap ditinjau petugas.";
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $pesan_error = 'Gagal mengirim pengaduan: ' . $e->getMessage();
        }
    }
}

// =========================================================================
// 2. AKSI POST: ADMIN MENINDAKLANJUTI / ESKALASI TIKET PENGADUAN
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'respon_aduan' && $admin_mode) {
    $id_pengaduan = (int) ($_POST['id_pengaduan'] ?? 0);
    $id_pelapor = (int) ($_POST['id_pelapor'] ?? 0);
    $nomor_tiket = $_POST['nomor_tiket'] ?? '';
    $status_tiket = $_POST['status_tiket'] ?? 'Diproses';
    $catatan_respon = trim($_POST['catatan_respon'] ?? '');
    $eskalasi = isset($_POST['eskalasi_kerusakan']);

    if ($catatan_respon === '') {
        $pesan_error = 'Catatan respon petugas wajib diisi.';
    } else {
        try {
            $pdo->beginTransaction();
            $id_laporan_kerusakan = null;

            // Jika dicentang eskalasi ke laporan kerusakan aset
            if ($eskalasi) {
                $status_tiket = 'Dieskalasi';
                $id_kat_rusak = (int) ($_POST['id_kategori_kerusakan'] ?? 1);
                $keparahan = $_POST['tingkat_keparahan'] ?? 'Sedang';
                $id_ub_rusak = (int) ($_POST['id_unit_barang_terkait'] ?? 0);

                $nextRsk = (int) $pdo->query("SELECT IFNULL(MAX(id_laporan_kerusakan), 0) + 1 FROM laporan_kerusakan")->fetchColumn();
                $kode_laporan = 'RSK-' . date('Y') . '-' . str_pad((string) $nextRsk, 3, '0', STR_PAD_LEFT);

                $stmtRsk = $pdo->prepare("
                    INSERT INTO laporan_kerusakan (kode_laporan, id_kategori_kerusakan, id_pelapor, tanggal_lapor, deskripsi_kerusakan, status_penanganan)
                    VALUES (?, ?, ?, NOW(), ?, 'Dilaporkan')
                ");
                $stmtRsk->execute([$kode_laporan, $id_kat_rusak, $id_user_login, "[Eskalasi {$nomor_tiket}] " . $catatan_respon]);
                $id_laporan_kerusakan = (int) $pdo->lastInsertId();

                // Insert ke detail_aset_rusak (memicu Trigger trg_after_insert_aset_rusak bila ada unit barang)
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
            $pesan_sukses = $eskalasi
                ? "Tiket <strong>{$nomor_tiket}</strong> berhasil dieskalasi menjadi Laporan Kerusakan Aset."
                : "Tindak lanjut tiket <strong>{$nomor_tiket}</strong> berhasil disimpan.";
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $pesan_error = 'Gagal menyimpan tindak lanjut: ' . $e->getMessage();
        }
    }
}

// =========================================================================
// 3. HELPER BADGE & DATA REFERENSI
// =========================================================================
function badgeTiket(string $s): string
{
    return match ($s) {
        'Selesai', 'Ditutup' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'Diproses' => 'bg-sky-100 text-sky-800 border-sky-200',
        'Dieskalasi' => 'bg-red-100 text-[#8f0909] border-red-200',
        default => 'bg-amber-100 text-amber-800 border-amber-200',
    };
}

function badgePrioritas(string $p): string
{
    return match ($p) {
        'Darurat' => 'bg-[#8f0909] text-white',
        'Tinggi' => 'bg-rose-100 text-rose-800',
        'Rendah' => 'bg-slate-100 text-slate-600',
        default => 'bg-amber-100 text-amber-800',
    };
}

$kategori_aduan = $pdo->query("SELECT * FROM kategori_pengaduan ORDER BY id_kategori_pengaduan")->fetchAll();
$ruangan_opsi = $pdo->query("SELECT id_ruangan, kode_ruangan, nama_ruangan FROM ruangan ORDER BY kode_ruangan")->fetchAll();
$barang_opsi = $pdo->query("
    SELECT ub.id_unit_barang, ub.kode_inventaris, b.nama_barang
    FROM unit_barang ub
    JOIN barang b ON ub.id_barang = b.id_barang
    WHERE ub.status_ketersediaan <> 'Dihapus'
    ORDER BY ub.kode_inventaris
")->fetchAll();
$kategori_rusak = $admin_mode
    ? $pdo->query("SELECT * FROM kategori_kerusakan ORDER BY id_kategori_kerusakan")->fetchAll()
    : [];

// =========================================================================
// 4. FILTER & QUERY DAFTAR TIKET PENGADUAN
// =========================================================================
$filter_status = trim($_GET['status'] ?? '');
$keyword = trim($_GET['q'] ?? '');

$whereClauses = [];
$params = [];

if (!$admin_mode) {
    $whereClauses[] = "a.id_pelapor = :id_pelapor";
    $params[':id_pelapor'] = $id_user_login;
}

if ($filter_status !== '') {
    $whereClauses[] = "a.status_tiket = :status_tiket";
    $params[':status_tiket'] = $filter_status;
}

if ($keyword !== '') {
    $whereClauses[] = "(a.nomor_tiket LIKE :kw1 OR a.judul_pengaduan LIKE :kw2 OR a.isi_pengaduan LIKE :kw3 OR ka.nama_kategori LIKE :kw4)";
    $like = "%$keyword%";
    $params[':kw1'] = $like;
    $params[':kw2'] = $like;
    $params[':kw3'] = $like;
    $params[':kw4'] = $like;
}

$whereSql = !empty($whereClauses) ? ('WHERE ' . implode(' AND ', $whereClauses)) : '';

$sqlAduan = "
    SELECT a.*, pg.nama_lengkap AS nama_pelapor, pg.nim_nip,
           ka.nama_kategori, ka.estimasi_sla_jam,
           pta.id_unit_barang, r.kode_ruangan, r.nama_ruangan, ub.kode_inventaris, b.nama_barang,
           (SELECT file_url FROM lampiran_pengaduan lp WHERE lp.id_pengaduan = a.id_pengaduan LIMIT 1) AS file_bukti,
           (SELECT catatan_respon FROM tindak_lanjut_pengaduan tlp WHERE tlp.id_pengaduan = a.id_pengaduan ORDER BY tlp.waktu_respon DESC LIMIT 1) AS respon_terakhir,
           (SELECT waktu_respon FROM tindak_lanjut_pengaduan tlp WHERE tlp.id_pengaduan = a.id_pengaduan ORDER BY tlp.waktu_respon DESC LIMIT 1) AS waktu_respon_terakhir
    FROM pengaduan a
    JOIN pengguna pg ON a.id_pelapor = pg.id_pengguna
    JOIN kategori_pengaduan ka ON a.id_kategori_pengaduan = ka.id_kategori_pengaduan
    LEFT JOIN pengaduan_terkait_aset pta ON a.id_pengaduan = pta.id_pengaduan
    LEFT JOIN ruangan r ON pta.id_ruangan = r.id_ruangan
    LEFT JOIN unit_barang ub ON pta.id_unit_barang = ub.id_unit_barang
    LEFT JOIN barang b ON ub.id_barang = b.id_barang
    {$whereSql}
    ORDER BY FIELD(a.status_tiket, 'Terbuka', 'Diproses', 'Dieskalasi', 'Selesai', 'Ditutup'), a.created_at DESC
";
$stmtAduan = $pdo->prepare($sqlAduan);
$stmtAduan->execute($params);
$daftar_aduan = $stmtAduan->fetchAll();

// Hitung ringkasan status tiket untuk pil filter cepat
$sqlCount = $admin_mode
    ? "SELECT status_tiket, COUNT(*) AS total FROM pengaduan GROUP BY status_tiket"
    : "SELECT status_tiket, COUNT(*) AS total FROM pengaduan WHERE id_pelapor = {$id_user_login} GROUP BY status_tiket";
$status_counts = [];
$total_tiket = 0;
foreach ($pdo->query($sqlCount)->fetchAll() as $sc) {
    $status_counts[$sc['status_tiket']] = (int) $sc['total'];
    $total_tiket += (int) $sc['total'];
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

<?php if (!$admin_mode): ?>
        <!-- ===================================================================== -->
        <!-- HERO HEADER & TOMBOL BUAT TIKET BARU (SISI USER)                      -->
        <!-- ===================================================================== -->
        <div class="mb-6 rounded-2xl p-5 bg-gradient-to-r from-[#8f0909] via-[#a30c0c] to-[#DC0808] border border-[#6e0606] text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xs">
            <div class="flex items-start gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-white/15 border border-white/20 text-[#FBBF24] flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="font-extrabold text-base text-white">Layanan Helpdesk &amp; Pengaduan Sarpras</h3>
                    <p class="text-xs text-white/85 mt-0.5">
                        Laporkan gangguan fasilitas ruangan, jaringan Wi-Fi lab, atau kendala unit barang inventaris dengan nomor tiket terpantau.
                    </p>
                </div>
            </div>

            <button type="button" onclick="toggleFormAduan()"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-white text-[#8f0909] hover:bg-[#FBBF24] hover:text-[#570303] text-xs font-extrabold shadow-md transition flex-shrink-0 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Buat Tiket Pengaduan</span>
            </button>
        </div>

        <!-- ===================================================================== -->
        <!-- FORM KIRIM TIKET PENGADUAN BARU (USER)                                -->
        <!-- ===================================================================== -->
        <div id="panelFormAduan" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6 mb-7">
            <div class="border-b border-slate-100 pb-4 mb-5">
                <h3 class="font-extrabold text-slate-800 text-base">Formulir Laporan Kendala Fasilitas &amp; Aset</h3>
                <p class="text-xs text-slate-500 mt-0.5">Setiap laporan akan diterbitkan nomor tiket unik (TIK-<?= date('Y') ?>-XXX) dan diteruskan ke petugas terkait.</p>
            </div>

            <form method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
                <input type="hidden" name="aksi" value="buat_aduan">

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label class="block font-bold text-slate-700 mb-1.5">Kategori Pengaduan <span class="text-[#DC0808]">*</span></label>
                        <select name="id_kategori_pengaduan" required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808] focus:border-[#DC0808]">
                            <?php foreach ($kategori_aduan as $ka): ?>
                                    <option value="<?= $ka['id_kategori_pengaduan'] ?>">
                                        <?= htmlspecialchars($ka['nama_kategori']) ?> (Target SLA: <?= $ka['estimasi_sla_jam'] ?> jam)
                                    </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Tingkat Prioritas <span class="text-[#DC0808]">*</span></label>
                        <select name="prioritas"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808] focus:border-[#DC0808]">
                            <option value="Normal">Normal</option>
                            <option value="Rendah">Rendah</option>
                            <option value="Tinggi">Tinggi</option>
                            <option value="Darurat">Darurat</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Judul Keluhan <span class="text-[#DC0808]">*</span></label>
                    <input type="text" name="judul_pengaduan" required
                           placeholder="Contoh: AC Lab B101 Meneteskan Air / Proyektor Ruang A101 Berkedip"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808] focus:border-[#DC0808]">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Deskripsi Lengkap Keluhan <span class="text-[#DC0808]">*</span></label>
                    <textarea name="isi_pengaduan" rows="3" required
                              placeholder="Jelaskan kronologi kejadian, posisi meja/ruangan, atau nomor inventaris aset yang bermasalah..."
                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808] focus:border-[#DC0808]"></textarea>
                </div>

                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Ruangan Terkait (Opsional)</label>
                        <select name="id_ruangan"
                                class="w-full px-3 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                            <option value="0">-- Tidak Spesifik Ruangan --</option>
                            <?php foreach ($ruangan_opsi as $ro): ?>
                                    <option value="<?= $ro['id_ruangan'] ?>"><?= htmlspecialchars($ro['kode_ruangan'] . ' - ' . $ro['nama_ruangan']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Unit Barang Terkait (Opsional)</label>
                        <select name="id_unit_barang"
                                class="w-full px-3 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                            <option value="0">-- Tidak Spesifik Barang --</option>
                            <?php foreach ($barang_opsi as $bo): ?>
                                    <option value="<?= $bo['id_unit_barang'] ?>"><?= htmlspecialchars($bo['kode_inventaris'] . ' - ' . $bo['nama_barang']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Foto Bukti / Lampiran (Opsional)</label>
                        <input type="file" name="foto_bukti" accept="image/*,.pdf"
                               class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#8f0909] file:text-white hover:file:bg-[#DC0808]">
                    </div>
                </div>

                <div class="pt-1 flex justify-end">
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-gradient-to-r from-[#8f0909] to-[#DC0808] hover:from-[#750606] hover:to-[#b80606] text-white font-bold shadow-md shadow-red-900/20 transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                        </svg>
                        <span>Kirim Tiket Pengaduan</span>
                    </button>
                </div>
            </form>
        </div>
<?php endif; ?>

<!-- ========================================================================= -->
<!-- FILTER TAB STATUS & PENCARIAN TIKET PENGADUAN                             -->
<!-- ========================================================================= -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 mb-6 space-y-4">
    <div class="flex flex-wrap gap-2">
        <?php
        $tabs = [
            '' => ['label' => 'Semua Tiket', 'count' => $total_tiket],
            'Terbuka' => ['label' => 'Terbuka', 'count' => $status_counts['Terbuka'] ?? 0],
            'Diproses' => ['label' => 'Diproses', 'count' => $status_counts['Diproses'] ?? 0],
            'Dieskalasi' => ['label' => 'Dieskalasi', 'count' => $status_counts['Dieskalasi'] ?? 0],
            'Selesai' => ['label' => 'Selesai', 'count' => $status_counts['Selesai'] ?? 0],
            'Ditutup' => ['label' => 'Ditutup', 'count' => $status_counts['Ditutup'] ?? 0],
        ];
        foreach ($tabs as $val => $info):
            $aktif = ($filter_status === $val);
            ?>
                <a href="pengaduan.php?<?= http_build_query(array_filter(['status' => $val, 'q' => $keyword])) ?>"
                   class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold border transition <?= $aktif ? 'bg-[#8f0909] text-white border-[#8f0909] shadow-xs' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-red-50 hover:text-[#8f0909] hover:border-red-200' ?>">
                    <span><?= $info['label'] ?></span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] <?= $aktif ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' ?>">
                        <?= $info['count'] ?>
                    </span>
                </a>
        <?php endforeach; ?>
    </div>

    <form method="GET" class="flex flex-col sm:flex-row gap-2.5">
        <?php if ($filter_status !== ''): ?>
                <input type="hidden" name="status" value="<?= htmlspecialchars($filter_status) ?>">
        <?php endif; ?>
        <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>"
               placeholder="Cari nomor tiket, judul keluhan, isi laporan, atau kategori..."
               class="flex-1 px-4 py-2 rounded-xl border border-slate-300 text-xs focus:outline-none focus:ring-2 focus:ring-[#DC0808] focus:border-[#DC0808]">
        <button type="submit" class="px-5 py-2 rounded-xl bg-[#8f0909] hover:bg-[#DC0808] text-white text-xs font-bold transition cursor-pointer">
            Cari Tiket
        </button>
        <?php if ($keyword !== '' || $filter_status !== ''): ?>
                <a href="pengaduan.php" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold text-center">
                    Reset
                </a>
        <?php endif; ?>
    </form>
</div>

<!-- ========================================================================= -->
<!-- DAFTAR KARTU TIKET PENGADUAN (USER & ADMIN)                               -->
<!-- ========================================================================= -->
<div class="space-y-4">
    <?php if (empty($daftar_aduan)): ?>
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center">
                <div class="w-12 h-12 rounded-2xl bg-red-50 text-[#8f0909] flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/>
                    </svg>
                </div>
                <h4 class="font-bold text-slate-800 text-sm">Tidak Ada Tiket Pengaduan</h4>
                <p class="text-xs text-slate-500 mt-1">Belum ada tiket pengaduan yang sesuai dengan filter saat ini.</p>
            </div>
    <?php else: ?>
            <?php foreach ($daftar_aduan as $ad): ?>
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden hover:border-red-200 transition">
                        <!-- Header Tiket -->
                        <div class="px-5 py-3.5 bg-slate-50/80 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-1 rounded-lg bg-[#8f0909] text-white font-bold text-xs tracking-wide">
                                    <?= htmlspecialchars($ad['nomor_tiket']) ?>
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= badgePrioritas($ad['prioritas']) ?>">
                                    Prioritas: <?= htmlspecialchars($ad['prioritas']) ?>
                                </span>
                                <span class="text-xs text-slate-500">
                                    &bull; <?= htmlspecialchars($ad['nama_kategori']) ?> (SLA <?= (int) $ad['estimasi_sla_jam'] ?>j)
                                </span>
                                <?php if ($admin_mode): ?>
                                        <span class="text-xs font-bold text-slate-700">
                                            &bull; Pelapor: <?= htmlspecialchars($ad['nama_pelapor']) ?> <span class="text-slate-400 font-normal">(<?= htmlspecialchars($ad['nim_nip']) ?>)</span>
                                        </span>
                                <?php endif; ?>
                            </div>

                            <div class="flex items-center gap-2 self-start sm:self-auto">
                                <span class="text-[11px] text-slate-400"><?= date('d M Y, H:i', strtotime($ad['created_at'])) ?></span>
                                <span class="px-3 py-1 rounded-full text-xs font-bold border <?= badgeTiket($ad['status_tiket']) ?>">
                                    <?= htmlspecialchars($ad['status_tiket']) ?>
                                </span>
                            </div>
                        </div>

                        <!-- Konten & Tindak Lanjut -->
                        <div class="p-5 grid grid-cols-1 <?= $admin_mode ? 'lg:grid-cols-12' : '' ?> gap-5 text-xs">
                            <div class="<?= $admin_mode ? 'lg:col-span-7' : '' ?> space-y-3">
                                <div>
                                    <h4 class="font-extrabold text-slate-800 text-sm"><?= htmlspecialchars($ad['judul_pengaduan']) ?></h4>
                                    <p class="text-slate-600 mt-1 leading-relaxed"><?= nl2br(htmlspecialchars($ad['isi_pengaduan'])) ?></p>
                                </div>

                                <!-- Metadata Objek Terkait & Lampiran Bukti -->
                                <div class="flex flex-wrap items-center gap-2 pt-1">
                                    <?php if (!empty($ad['kode_ruangan'])): ?>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-semibold">
                                                Ruang: <?= htmlspecialchars($ad['kode_ruangan'] . ' - ' . $ad['nama_ruangan']) ?>
                                            </span>
                                    <?php endif; ?>

                                    <?php if (!empty($ad['kode_inventaris'])): ?>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-semibold">
                                                Barang: <?= htmlspecialchars($ad['kode_inventaris'] . ' - ' . $ad['nama_barang']) ?>
                                            </span>
                                    <?php endif; ?>

                                    <?php if (!empty($ad['file_bukti'])): ?>
                                            <a href="<?= htmlspecialchars($ad['file_bukti']) ?>" target="_blank"
                                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-red-50 text-[#8f0909] border border-red-200 font-bold hover:bg-red-100 transition">
                                                Lihat Foto Bukti &#8599;
                                            </a>
                                    <?php endif; ?>
                                </div>

                                <!-- Kotak Respon / Tindak Lanjut Petugas -->
                                <div class="p-3.5 rounded-xl border <?= $ad['respon_terakhir'] ? 'bg-emerald-50/60 border-emerald-200 text-emerald-950' : 'bg-slate-50 border-slate-200/80 text-slate-500' ?>">
                                    <span class="text-[10px] font-bold uppercase tracking-wider block mb-1 <?= $ad['respon_terakhir'] ? 'text-emerald-700' : 'text-slate-400' ?>">
                                        Tindak Lanjut &amp; Respon Petugas
                                        <?php if (!empty($ad['waktu_respon_terakhir'])): ?>
                                                &bull; <?= date('d M Y, H:i', strtotime($ad['waktu_respon_terakhir'])) ?>
                                        <?php endif; ?>
                                    </span>
                                    <?php if ($ad['respon_terakhir']): ?>
                                            <p class="font-medium"><?= nl2br(htmlspecialchars($ad['respon_terakhir'])) ?></p>
                                    <?php else: ?>
                                            <p class="italic">Tiket sedang dalam antrean pemeriksaan petugas sarpras/laboran.</p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if ($admin_mode): ?>
                                    <!-- FORM TINDAK LANJUT & ESKALASI (KHUSUS ADMIN) -->
                                    <div class="lg:col-span-5 lg:border-l lg:border-slate-100 lg:pl-5">
                                        <form method="POST" class="space-y-2.5 bg-slate-50/80 p-3.5 rounded-xl border border-slate-200/80">
                                            <input type="hidden" name="aksi" value="respon_aduan">
                                            <input type="hidden" name="id_pengaduan" value="<?= (int) $ad['id_pengaduan'] ?>">
                                            <input type="hidden" name="id_pelapor" value="<?= (int) $ad['id_pelapor'] ?>">
                                            <input type="hidden" name="nomor_tiket" value="<?= htmlspecialchars($ad['nomor_tiket']) ?>">
                                            <input type="hidden" name="id_unit_barang_terkait" value="<?= (int) ($ad['id_unit_barang'] ?? 0) ?>">

                                            <label class="block font-bold text-slate-700">Catatan Respon / Tindakan Petugas</label>
                                            <textarea name="catatan_respon" rows="2" required
                                                      placeholder="Tulis hasil pengecekan atau tindakan penyelesaian..."
                                                      class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs focus:outline-none focus:ring-2 focus:ring-[#DC0808]"></textarea>

                                            <div class="flex gap-2">
                                                <select name="status_tiket" class="flex-1 px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold">
                                                    <option value="Diproses" <?= $ad['status_tiket'] === 'Diproses' ? 'selected' : '' ?>>Diproses</option>
                                                    <option value="Selesai" <?= $ad['status_tiket'] === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                                                    <option value="Ditutup" <?= $ad['status_tiket'] === 'Ditutup' ? 'selected' : '' ?>>Ditutup</option>
                                                </select>
                                                <button type="submit"
                                                        class="px-4 py-1.5 rounded-lg bg-[#8f0909] hover:bg-[#DC0808] text-white font-bold transition cursor-pointer">
                                                    Simpan
                                                </button>
                                            </div>

                                            <div class="pt-1 border-t border-slate-200/80">
                                                <label class="flex items-center gap-2 text-[11px] font-bold text-[#8f0909] cursor-pointer">
                                                    <input type="checkbox" name="eskalasi_kerusakan" value="1"
                                                           onchange="this.closest('form').querySelector('.opsi-eskalasi').classList.toggle('hidden', !this.checked)"
                                                           class="rounded text-[#DC0808] focus:ring-[#DC0808]">
                                                    <span>Eskalasi menjadi Laporan Kerusakan Aset</span>
                                                </label>

                                                <div class="opsi-eskalasi hidden grid grid-cols-2 gap-2 mt-2">
                                                    <select name="id_kategori_kerusakan" class="px-2 py-1 rounded border border-slate-300 bg-white text-[11px]">
                                                        <?php foreach ($kategori_rusak as $kr): ?>
                                                                <option value="<?= $kr['id_kategori_kerusakan'] ?>"><?= htmlspecialchars($kr['nama_kategori']) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <select name="tingkat_keparahan" class="px-2 py-1 rounded border border-slate-300 bg-white text-[11px]">
                                                        <option value="Ringan">Keparahan: Ringan</option>
                                                        <option value="Sedang" selected>Keparahan: Sedang</option>
                                                        <option value="Berat">Keparahan: Berat</option>
                                                        <option value="Total">Keparahan: Total</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                            <?php endif; ?>
                        </div>
                    </div>
            <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
function toggleFormAduan() {
    const panel = document.getElementById('panelFormAduan');
    if (panel) {
        panel.classList.toggle('hidden');
        if (!panel.classList.contains('hidden')) {
            panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
}
</script>

<?php include 'includes/footer.php'; ?>