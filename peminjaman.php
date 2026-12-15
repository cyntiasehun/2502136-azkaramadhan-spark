<?php
require_once 'includes/auth_check.php';
date_default_timezone_set('Asia/Jakarta');
$pdo->exec("SET time_zone = '+07:00'");

$page_title = isAdmin() ? 'Kelola Peminjaman & Approval' : 'Peminjaman Sarana & Barang';

$pesan_sukses = '';
$pesan_error = '';

// =========================================================================
// AKSI POST: USER MENGAJUKAN PEMINJAMAN BARU
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'ajukan_pinjam' && !isAdmin()) {
    // 1. Cek kelayakan akun & sanksi via Stored Procedure
    $stmtCek = $pdo->prepare("CALL sp_cek_kelayakan_peminjam(?)");
    $stmtCek->execute([$id_user_login]);
    $hasilCek = $stmtCek->fetch();
    $stmtCek->closeCursor();

    if ((int) $hasilCek['layak'] === 0) {
        $pesan_error = $hasilCek['pesan'];
    } else {
        $id_jenis_kegiatan = (int) ($_POST['id_jenis_kegiatan'] ?? 0);
        $judul_kegiatan = trim($_POST['judul_kegiatan'] ?? '');
        $waktu_mulai = $_POST['waktu_mulai'] ?? '';
        $waktu_selesai = $_POST['waktu_selesai'] ?? '';
        $id_ruangan = (int) ($_POST['id_ruangan'] ?? 0);
        $catatan_ruang = trim($_POST['catatan_penggunaan'] ?? '');
        $unit_terpilih = $_POST['unit_barang'] ?? [];
        $jenis_dokumen = $_POST['jenis_dokumen'] ?? 'Surat Izin Kegiatan';

        if ($judul_kegiatan === '' || $waktu_mulai === '' || $waktu_selesai === '') {
            $pesan_error = "Judul kegiatan dan jadwal waktu mulai/selesai wajib diisi.";
        } elseif (strtotime($waktu_selesai) <= strtotime($waktu_mulai)) {
            $pesan_error = "Waktu selesai harus lebih akhir daripada waktu mulai.";
        } elseif ($id_ruangan === 0 && empty($unit_terpilih)) {
            $pesan_error = "Pilih minimal satu ruangan atau satu unit barang untuk dipinjam.";
        } else {
            // 2. Cek bentrok jadwal jika memilih ruangan (Kelas Tetap Prodi + Booking Lain)
            $bentrok = false;
            $info_bentrok = '';

            if ($id_ruangan > 0) {
                // 2a. Cek terhadap Jadwal Kelas Tetap Prodi per hari
                $nama_hari_map = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                $tgl_awal = strtotime(date('Y-m-d', strtotime($waktu_mulai)));
                $tgl_akhir = strtotime(date('Y-m-d', strtotime($waktu_selesai)));

                $stmtKelas = $pdo->prepare("
                    SELECT nama_matkul, kelas, hari, jam_mulai, jam_selesai
                    FROM jadwal_kuliah_tetap
                    WHERE id_ruangan = ?
                      AND status_jadwal = 'Aktif'
                      AND hari = ?
                      AND (jam_mulai < ? AND jam_selesai > ?)
                    LIMIT 1
                ");

                for ($tgl = $tgl_awal; $tgl <= $tgl_akhir; $tgl = strtotime('+1 day', $tgl)) {
                    $hari_cek = $nama_hari_map[(int) date('w', $tgl)];
                    $jam_awal_cek = ($tgl === $tgl_awal) ? date('H:i:s', strtotime($waktu_mulai)) : '00:00:00';
                    $jam_akhir_cek = ($tgl === $tgl_akhir) ? date('H:i:s', strtotime($waktu_selesai)) : '23:59:59';

                    $stmtKelas->execute([$id_ruangan, $hari_cek, $jam_akhir_cek, $jam_awal_cek]);
                    $kelas_tabrakan = $stmtKelas->fetch();

                    if ($kelas_tabrakan) {
                        $bentrok = true;
                        $jm = substr($kelas_tabrakan['jam_mulai'], 0, 5);
                        $js = substr($kelas_tabrakan['jam_selesai'], 0, 5);
                        $info_bentrok = "Ruangan tidak tersedia karena dipakai jadwal kelas tetap prodi: {$kelas_tabrakan['nama_matkul']} ({$kelas_tabrakan['kelas']}) setiap hari {$kelas_tabrakan['hari']} pukul {$jm}–{$js}.";
                        break;
                    }
                }

                // 2b. Cek terhadap peminjaman insidental lain jika lolos cek kelas tetap
                if (!$bentrok) {
                    $stmtBentrok = $pdo->prepare("
                        SELECT COUNT(*) FROM detail_pinjam_ruangan dpr
                        JOIN peminjaman p ON dpr.id_peminjaman = p.id_peminjaman
                        WHERE dpr.id_ruangan = ?
                          AND p.status_peminjaman IN ('Menunggu Verifikasi', 'Disetujui', 'Sedang Berlangsung')
                          AND (? < p.waktu_selesai AND ? > p.waktu_mulai)
                    ");
                    $stmtBentrok->execute([$id_ruangan, $waktu_mulai, $waktu_selesai]);
                    if ((int) $stmtBentrok->fetchColumn() > 0) {
                        $bentrok = true;
                        $info_bentrok = "Jadwal bentrok! Ruangan yang dipilih sudah dibooking atau sedang menunggu verifikasi pada rentang waktu tersebut.";
                    }
                }
            }

            if ($bentrok) {
                $pesan_error = $info_bentrok;
            } else {
                try {
                    $pdo->beginTransaction();

                    // Generate kode booking unik
                    $nextId = (int) $pdo->query("SELECT IFNULL(MAX(id_peminjaman), 0) + 1 FROM peminjaman")->fetchColumn();
                    $kode_booking = 'BKG-' . date('Y') . '-' . str_pad((string) $nextId, 3, '0', STR_PAD_LEFT);

                    // Insert ke tabel utama peminjaman
                    $stmtInsPjm = $pdo->prepare("
                        INSERT INTO peminjaman (kode_booking, id_peminjam, id_jenis_kegiatan, judul_kegiatan, waktu_mulai, waktu_selesai, status_peminjaman)
                        VALUES (?, ?, ?, ?, ?, ?, 'Menunggu Verifikasi')
                    ");
                    $stmtInsPjm->execute([$kode_booking, $id_user_login, $id_jenis_kegiatan, $judul_kegiatan, $waktu_mulai, $waktu_selesai]);
                    $id_peminjaman_baru = $pdo->lastInsertId();

                    // Insert detail ruangan jika dipilih
                    if ($id_ruangan > 0) {
                        $stmtInsR = $pdo->prepare("
                            INSERT INTO detail_pinjam_ruangan (id_peminjaman, id_ruangan, catatan_penggunaan)
                            VALUES (?, ?, ?)
                        ");
                        $stmtInsR->execute([$id_peminjaman_baru, $id_ruangan, $catatan_ruang]);
                    }

                    // Insert detail unit barang jika dipilih
                    if (!empty($unit_terpilih)) {
                        $stmtInsB = $pdo->prepare("
                            INSERT INTO detail_pinjam_barang (id_peminjaman, id_unit_barang, kondisi_saat_ambil)
                            VALUES (?, ?, 'Menunggu persetujuan')
                        ");
                        foreach ($unit_terpilih as $id_ub) {
                            $stmtInsB->execute([$id_peminjaman_baru, (int) $id_ub]);
                        }
                    }

                    // Upload dokumen pendukung jika ada file dilampirkan
                    if (isset($_FILES['file_dokumen']) && $_FILES['file_dokumen']['error'] === UPLOAD_ERR_OK) {
                        $uploadDir = __DIR__ . '/uploads/dokumen/';
                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0777, true);
                        }
                        $ext = pathinfo($_FILES['file_dokumen']['name'], PATHINFO_EXTENSION);
                        $namaFile = 'dok_' . strtolower($kode_booking) . '_' . time() . '.' . $ext;
                        if (move_uploaded_file($_FILES['file_dokumen']['tmp_name'], $uploadDir . $namaFile)) {
                            $stmtDok = $pdo->prepare("
                                INSERT INTO dokumen_pendukung (id_peminjaman, jenis_dokumen, file_path, status_verifikasi)
                                VALUES (?, ?, ?, 'Pending')
                            ");
                            $stmtDok->execute([$id_peminjaman_baru, $jenis_dokumen, 'uploads/dokumen/' . $namaFile]);
                        }
                    }

                    // Kirim notifikasi ke Admin Prodi (id_pengguna = 1)
                    $stmtNotif = $pdo->prepare("
                        INSERT INTO notifikasi (id_pengguna, judul, pesan, kategori_notif, is_read)
                        VALUES (1, 'Pengajuan Peminjaman Baru', ?, 'Peminjaman', 0)
                    ");
                    $stmtNotif->execute(["Pengajuan {$kode_booking} ({$judul_kegiatan}) menunggu verifikasi."]);

                    $pdo->commit();
                    $pesan_sukses = "Pengajuan peminjaman berhasil dikirim dengan kode booking <strong>{$kode_booking}</strong>.";
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $pesan_error = "Gagal menyimpan pengajuan: " . $e->getMessage();
                }
            }
        }
    }
}

// =========================================================================
// AKSI POST: USER MEMBATALKAN PENGAJUAN PENDING
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'batal_user' && !isAdmin()) {
    $id_pjm = (int) ($_POST['id_peminjaman'] ?? 0);
    $stmtBatal = $pdo->prepare("
        UPDATE peminjaman SET status_peminjaman = 'Dibatalkan'
        WHERE id_peminjaman = ? AND id_peminjam = ? AND status_peminjaman = 'Menunggu Verifikasi'
    ");
    $stmtBatal->execute([$id_pjm, $id_user_login]);
    $pesan_sukses = "Pengajuan peminjaman berhasil dibatalkan.";
}

// =========================================================================
// AKSI POST: ADMIN APPROVAL BERJENJANG & SERAH TERIMA
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isAdmin()) {
    $aksi = $_POST['aksi'] ?? '';
    $id_pjm = (int) ($_POST['id_peminjaman'] ?? 0);
    $catatan = trim($_POST['catatan_approver'] ?? '');

    if ($aksi === 'approve_tahap1') {
        $pdo->prepare("UPDATE dokumen_pendukung SET status_verifikasi = 'Valid', diverifikasi_oleh = ? WHERE id_peminjaman = ?")
            ->execute([$id_user_login, $id_pjm]);
        $pdo->prepare("
            INSERT INTO persetujuan_peminjaman (id_peminjaman, id_approver, tahap_approval, status_keputusan, catatan_approver, waktu_keputusan)
            VALUES (?, ?, 1, 'Disetujui', ?, NOW())
        ")->execute([$id_pjm, $id_user_login, $catatan ?: 'Dokumen & kelayakan teknis terverifikasi']);
        $pdo->prepare("
            INSERT INTO notifikasi (id_pengguna, judul, pesan, kategori_notif, is_read)
            VALUES (2, 'Menunggu Approval Final', ?, 'Peminjaman', 0)
        ")->execute(["Peminjaman ID #{$id_pjm} telah lolos verifikasi tahap 1 dan menunggu persetujuan akhir."]);
        $pesan_sukses = "Verifikasi Tahap 1 (Teknis) dicatat. Diteruskan ke persetujuan akhir.";
    } elseif ($aksi === 'approve_final') {
        $tahap = ($_SESSION['nama_role'] === 'Kepala Lab') ? 2 : 1;
        $pdo->prepare("UPDATE dokumen_pendukung SET status_verifikasi = 'Valid', diverifikasi_oleh = ? WHERE id_peminjaman = ? AND status_verifikasi = 'Pending'")
            ->execute([$id_user_login, $id_pjm]);
        $pdo->prepare("
            INSERT INTO persetujuan_peminjaman (id_peminjaman, id_approver, tahap_approval, status_keputusan, catatan_approver, waktu_keputusan)
            VALUES (?, ?, ?, 'Disetujui', ?, NOW())
        ")->execute([$id_pjm, $id_user_login, $tahap, $catatan ?: 'Disetujui untuk pelaksanaan kegiatan']);
        $pdo->prepare("UPDATE peminjaman SET status_peminjaman = 'Disetujui' WHERE id_peminjaman = ?")
            ->execute([$id_pjm]);
        $pesan_sukses = "Pengajuan peminjaman resmi <strong>Disetujui</strong> (notifikasi otomatis terkirim ke peminjam).";
    } elseif ($aksi === 'tolak_pinjam') {
        $pdo->prepare("
            INSERT INTO persetujuan_peminjaman (id_peminjaman, id_approver, tahap_approval, status_keputusan, catatan_approver, waktu_keputusan)
            VALUES (?, ?, 1, 'Ditolak', ?, NOW())
        ")->execute([$id_pjm, $id_user_login, $catatan ?: 'Pengajuan ditolak petugas']);
        $pdo->prepare("UPDATE peminjaman SET status_peminjaman = 'Ditolak' WHERE id_peminjaman = ?")
            ->execute([$id_pjm]);
        $pesan_sukses = "Pengajuan peminjaman telah <strong>Ditolak</strong>.";
    } elseif ($aksi === 'serah_ambil') {
        $pdo->prepare("
            INSERT INTO serah_terima_aset (id_peminjaman, id_petugas_serah, waktu_ambil_aktual, catatan_berita_acara)
            VALUES (?, ?, NOW(), 'Aset diserahkan dalam kondisi baik dan lengkap')
            ON DUPLICATE KEY UPDATE id_petugas_serah = VALUES(id_petugas_serah), waktu_ambil_aktual = NOW()
        ")->execute([$id_pjm, $id_user_login]);
        $pdo->prepare("UPDATE detail_pinjam_barang SET kondisi_saat_ambil = 'Baik, lengkap' WHERE id_peminjaman = ?")
            ->execute([$id_pjm]);
        $pdo->prepare("UPDATE peminjaman SET status_peminjaman = 'Sedang Berlangsung' WHERE id_peminjaman = ?")
            ->execute([$id_pjm]);
        $pesan_sukses = "Berita acara serah terima dicatat. Status peminjaman kini <strong>Sedang Berlangsung</strong>.";
    } elseif ($aksi === 'serah_kembali') {
        $pdo->prepare("
            UPDATE serah_terima_aset
            SET id_petugas_terima = ?, waktu_kembali_aktual = NOW(), catatan_berita_acara = CONCAT(IFNULL(catatan_berita_acara,''), ' | Dikembalikan lengkap')
            WHERE id_peminjaman = ?
        ")->execute([$id_user_login, $id_pjm]);
        $pdo->prepare("UPDATE detail_pinjam_barang SET kondisi_saat_kembali = 'Baik, lengkap' WHERE id_peminjaman = ?")
            ->execute([$id_pjm]);
        $pdo->prepare("UPDATE peminjaman SET status_peminjaman = 'Selesai' WHERE id_peminjaman = ?")
            ->execute([$id_pjm]);
        $pesan_sukses = "Pengembalian aset selesai dicatat. Unit barang otomatis kembali berstatus <strong>Tersedia</strong>.";
    }
}

// =========================================================================
// DATA UNTUK TAMPILAN
// =========================================================================
function badgePinjam(string $s): string
{
    return match ($s) {
        'Disetujui', 'Selesai' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
        'Sedang Berlangsung' => 'bg-sky-100 text-sky-700 border-sky-200',
        'Menunggu Verifikasi' => 'bg-amber-100 text-amber-800 border-amber-200',
        default => 'bg-rose-100 text-rose-700 border-rose-200',
    };
}

if (!isAdmin()) {
    $stmtCek = $pdo->prepare("CALL sp_cek_kelayakan_peminjam(?)");
    $stmtCek->execute([$id_user_login]);
    $kelayakan = $stmtCek->fetch();
    $stmtCek->closeCursor();

    $jenis_kegiatan_list = $pdo->query("SELECT * FROM jenis_kegiatan ORDER BY id_jenis_kegiatan")->fetchAll();
    $ruangan_list = $pdo->query("SELECT r.*, g.nama_gedung FROM ruangan r JOIN gedung_lokasi g ON r.id_gedung = g.id_gedung WHERE r.status_ruangan = 'Tersedia' ORDER BY r.kode_ruangan")->fetchAll();

    // Peta jadwal kelas tetap per ruangan untuk info real-time di form
    $stmtKelasForm = $pdo->query("
        SELECT id_ruangan, hari, jam_mulai, jam_selesai, nama_matkul, kelas
        FROM jadwal_kuliah_tetap
        WHERE status_jadwal = 'Aktif'
        ORDER BY FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'), jam_mulai ASC
    ");
    $kelas_map_form = [];
    foreach ($stmtKelasForm->fetchAll() as $kf) {
        $kelas_map_form[(int) $kf['id_ruangan']][] = [
            'hari' => $kf['hari'],
            'jam' => substr($kf['jam_mulai'], 0, 5) . '–' . substr($kf['jam_selesai'], 0, 5),
            'matkul' => $kf['nama_matkul'],
            'kelas' => $kf['kelas'],
        ];
    }

    if ($_SESSION['nama_role'] === 'Mahasiswa') {
        $barang_list = $pdo->query("SELECT * FROM v_katalog_aset_tersedia WHERE boleh_dipinjam_mahasiswa = 1 ORDER BY nama_barang, kode_inventaris")->fetchAll();
    } else {
        $barang_list = $pdo->query("SELECT * FROM v_katalog_aset_tersedia ORDER BY nama_barang, kode_inventaris")->fetchAll();
    }

    $stmtRiwayat = $pdo->prepare("
        SELECT v.* FROM v_rekap_peminjaman_lengkap v
        JOIN peminjaman p ON v.id_peminjaman = p.id_peminjaman
        WHERE p.id_peminjam = ?
        ORDER BY p.created_at DESC
    ");
    $stmtRiwayat->execute([$id_user_login]);
    $riwayat_user = $stmtRiwayat->fetchAll();
} else {
    $semua_peminjaman = $pdo->query("
        SELECT v.*, p.id_peminjam,
               (SELECT COUNT(*) FROM persetujuan_peminjaman pp WHERE pp.id_peminjaman = v.id_peminjaman AND pp.tahap_approval = 1 AND pp.status_keputusan = 'Disetujui') AS tahap1_ok,
               (SELECT file_path FROM dokumen_pendukung dp WHERE dp.id_peminjaman = v.id_peminjaman LIMIT 1) AS file_dokumen
        FROM v_rekap_peminjaman_lengkap v
        JOIN peminjaman p ON v.id_peminjaman = p.id_peminjaman
        ORDER BY FIELD(v.status_peminjaman, 'Menunggu Verifikasi', 'Disetujui', 'Sedang Berlangsung', 'Selesai', 'Ditolak', 'Dibatalkan'), p.created_at DESC
    ")->fetchAll();
}

include 'includes/header.php';
?>

<?php if ($pesan_sukses): ?>
    <div
        class="mb-5 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-start gap-3 shadow-xs">
        <svg class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2"
            viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <div><?= $pesan_sukses ?></div>
    </div>
<?php endif; ?>

<?php if ($pesan_error): ?>
    <div
        class="mb-5 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-start gap-3 shadow-xs">
        <svg class="w-5 h-5 text-[#DC0808] flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2"
            viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <div><?= htmlspecialchars($pesan_error) ?></div>
    </div>
<?php endif; ?>

<?php if (!isAdmin()): ?>
    <!-- =============================================================== -->
    <!-- TAMPILAN USER: BANNER KELAYAKAN, FORM PENGAJUAN, & RIWAYAT      -->
    <!-- =============================================================== -->
    <?php if ((int) $kelayakan['layak'] === 0): ?>
        <div class="mb-6 p-5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm shadow-xs">
            <strong class="block text-rose-900 mb-0.5">Pengajuan Peminjaman Dinonaktifkan</strong>
            <?= htmlspecialchars($kelayakan['pesan']) ?>
        </div>
    <?php else: ?>
        <!-- Banner Status Kelayakan Aktif -->
        <div
            class="mb-6 rounded-2xl p-5 bg-gradient-to-r from-[#8f0909] via-[#a30c0c] to-[#DC0808] border border-[#6e0606] text-white flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
            <div>
                <span
                    class="inline-block text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-black/25 text-[#FBBF24] border border-white/15 mb-1">
                    Status Kelayakan Peminjam
                </span>
                <h3 class="font-extrabold text-sm sm:text-base text-white"><?= htmlspecialchars($kelayakan['pesan']) ?></h3>
                <p class="text-xs text-white/80 mt-0.5">Peminjaman ruangan hanya diproses di luar jadwal kelas tetap prodi dan
                    transaksi aktif lainnya.</p>
            </div>
            <span
                class="px-3.5 py-1.5 rounded-full bg-emerald-500/20 border border-emerald-300/40 text-emerald-200 text-xs font-bold self-start sm:self-center">
                Akun Terverifikasi
            </span>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 mb-8">
            <h3 class="font-extrabold text-slate-800 text-base mb-1">Form Pengajuan Peminjaman Sarana &amp; Barang</h3>
            <p class="text-xs text-slate-500 mb-5">Anda dapat meminjam ruangan saja, unit barang saja, atau keduanya sekaligus
                dalam satu pengajuan.</p>

            <form method="POST" enctype="multipart/form-data" class="space-y-5 text-xs">
                <input type="hidden" name="aksi" value="ajukan_pinjam">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Jenis Kegiatan <span
                                class="text-[#DC0808]">*</span></label>
                        <select name="id_jenis_kegiatan" required
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                            <?php foreach ($jenis_kegiatan_list as $jk): ?>
                                <option value="<?= $jk['id_jenis_kegiatan'] ?>">
                                    <?= htmlspecialchars($jk['nama_kegiatan']) ?>
                                    <?= $jk['wajib_surat_izin'] ? '(Wajib Surat Izin)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Judul / Nama Kegiatan <span
                                class="text-[#DC0808]">*</span></label>
                        <input type="text" name="judul_kegiatan" required placeholder="Contoh: Praktikum Pengganti Basis Data"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Waktu Mulai <span
                                class="text-[#DC0808]">*</span></label>
                        <input type="datetime-local" name="waktu_mulai" required
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Waktu Selesai <span
                                class="text-[#DC0808]">*</span></label>
                        <input type="datetime-local" name="waktu_selesai" required
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Pilih Ruangan (Opsional)</label>
                        <select id="selectRuangan" name="id_ruangan" onchange="tampilkanInfoKelasRuangan()"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                            <option value="0">-- Tidak Meminjam Ruangan --</option>
                            <?php foreach ($ruangan_list as $r): ?>
                                <option value="<?= $r['id_ruangan'] ?>">
                                    <?= htmlspecialchars($r['kode_ruangan'] . ' - ' . $r['nama_ruangan'] . ' (Kap. ' . $r['kapasitas'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <!-- Kotak Peringatan Jadwal Kelas Tetap Otomatis -->
                        <div id="infoKelasRuangan"
                            class="hidden mt-2 p-3 rounded-xl bg-rose-50 border border-rose-200 text-[11px] text-slate-700">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Catatan Penggunaan Ruangan</label>
                        <input type="text" name="catatan_penggunaan" placeholder="Contoh: Butuh akses proyektor & AC"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Pilih Unit Barang Inventaris (Opsional — bisa centang
                        lebih dari satu)</label>
                    <div
                        class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 max-h-48 overflow-y-auto p-3 rounded-xl border border-slate-200 bg-slate-50">
                        <?php foreach ($barang_list as $b): ?>
                            <label
                                class="flex items-start gap-2 p-2.5 rounded-xl bg-white border border-slate-200 text-xs cursor-pointer hover:border-[#DC0808] transition">
                                <input type="checkbox" name="unit_barang[]" value="<?= $b['id_unit_barang'] ?>"
                                    class="mt-0.5 rounded text-[#DC0808] focus:ring-[#DC0808]">
                                <span>
                                    <strong class="text-slate-800 block"><?= htmlspecialchars($b['nama_barang']) ?></strong>
                                    <span class="text-slate-500"><?= htmlspecialchars($b['kode_inventaris']) ?> &bull; Maks
                                        <?= $b['maks_hari_pinjam'] ?> hr</span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Jenis Dokumen Pendukung</label>
                        <select name="jenis_dokumen"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                            <option value="Surat Izin Kegiatan">Surat Izin Kegiatan</option>
                            <option value="Proposal">Proposal Kegiatan</option>
                            <option value="KTM">Kartu Tanda Mahasiswa (KTM)</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Unggah Berkas (PDF / JPG / PNG)</label>
                        <input type="file" name="file_dokumen" accept=".pdf,.jpg,.jpeg,.png"
                            class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-rose-50 file:text-[#8f0909] hover:file:bg-rose-100">
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit"
                        class="px-6 py-2.5 bg-gradient-to-r from-[#8f0909] to-[#DC0808] hover:from-[#750606] hover:to-[#b80606] text-white text-sm font-bold rounded-xl shadow-sm transition cursor-pointer">
                        Kirim Pengajuan Peminjaman
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- TABEL RIWAYAT PEMINJAMAN USER -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 bg-gradient-to-r from-white to-rose-50/40">
            <h3 class="font-extrabold text-slate-800 text-sm">Daftar Pengajuan Peminjaman Saya</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3.5">Kode</th>
                        <th class="px-4 py-3.5">Kegiatan &amp; Jadwal</th>
                        <th class="px-4 py-3.5">Sarana &amp; Barang Dipinjam</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($riwayat_user)): ?>
                        <tr>
                            <td colspan="5" class="px-4 py-7 text-center text-slate-400 italic">Belum ada data peminjaman.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($riwayat_user as $ru): ?>
                            <tr class="hover:bg-rose-50/35 transition">
                                <td class="px-4 py-3.5">
                                    <span class="px-2.5 py-1 rounded-lg bg-rose-50 text-[#8f0909] border border-rose-200 font-bold">
                                        <?= htmlspecialchars($ru['kode_booking']) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="font-bold text-slate-800"><?= htmlspecialchars($ru['judul_kegiatan']) ?></p>
                                    <p class="text-slate-500 mt-0.5"><?= date('d M Y H:i', strtotime($ru['waktu_mulai'])) ?> s/d
                                        <?= date('H:i', strtotime($ru['waktu_selesai'])) ?></p>
                                </td>
                                <td class="px-4 py-3.5 text-slate-600">
                                    <?php if ($ru['daftar_ruangan']): ?>
                                        <span class="block"><strong>Ruang:</strong>
                                            <?= htmlspecialchars($ru['daftar_ruangan']) ?></span>
                                    <?php endif; ?>
                                    <?php if ($ru['daftar_barang']): ?>
                                        <span class="block"><strong>Barang:</strong>
                                            <?= htmlspecialchars($ru['daftar_barang']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span
                                        class="px-2.5 py-1 rounded-full border font-bold text-[11px] <?= badgePinjam($ru['status_peminjaman']) ?>">
                                        <?= htmlspecialchars($ru['status_peminjaman']) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <?php if ($ru['status_peminjaman'] === 'Menunggu Verifikasi'): ?>
                                        <form method="POST" onsubmit="return confirm('Batalkan pengajuan ini?');">
                                            <input type="hidden" name="aksi" value="batal_user">
                                            <input type="hidden" name="id_peminjaman" value="<?= $ru['id_peminjaman'] ?>">
                                            <button type="submit"
                                                class="text-[#DC0808] hover:underline font-bold cursor-pointer">Batalkan</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-slate-400">-</span>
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
        const jadwalKelasRuangan = <?= json_encode($kelas_map_form ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

        function tampilkanInfoKelasRuangan() {
            const idRuang = document.getElementById('selectRuangan')?.value || '0';
            const box = document.getElementById('infoKelasRuangan');
            if (!box) return;

            const list = jadwalKelasRuangan[idRuang];
            if (!list || list.length === 0) {
                box.classList.add('hidden');
                box.innerHTML = '';
                return;
            }

            const items = list.map(item =>
                `<li><strong>${item.hari} (${item.jam})</strong> &mdash; ${item.kelas}: ${item.matkul}</li>`
            ).join('');

            box.innerHTML = `
            <span class="font-extrabold text-[#8f0909] block mb-1">Perhatian — Jadwal Kelas Tetap di Ruangan Ini (Tidak Bisa Dibooking):</span>
            <ul class="list-disc list-inside space-y-0.5 text-slate-700">${items}</ul>
        `;
            box.classList.remove('hidden');
        }
    </script>

<?php else: ?>
    <!-- =============================================================== -->
    <!-- TAMPILAN ADMIN: APPROVAL BERJENJANG & SERAH TERIMA ASET         -->
    <!-- =============================================================== -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div
            class="px-5 py-4 border-b border-slate-200 bg-gradient-to-r from-white to-rose-50/40 flex justify-between items-center">
            <div>
                <h3 class="font-extrabold text-slate-800 text-base">Daftar Transaksi Peminjaman Sarpras</h3>
                <p class="text-xs text-slate-500">Login sebagai <strong
                        class="text-[#8f0909]"><?= htmlspecialchars($_SESSION['nama_role']) ?></strong> &mdash; Verifikasi
                    berjenjang &amp; berita acara serah terima</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3.5">Kode &amp; Peminjam</th>
                        <th class="px-4 py-3.5">Kegiatan &amp; Jadwal</th>
                        <th class="px-4 py-3.5">Aset Dipinjam</th>
                        <th class="px-4 py-3.5">Status &amp; Jenjang</th>
                        <th class="px-4 py-3.5">Tindakan Petugas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($semua_peminjaman as $sp): ?>
                        <tr class="hover:bg-rose-50/35 transition align-top">
                            <td class="px-4 py-3.5">
                                <span
                                    class="font-extrabold text-[#8f0909] block"><?= htmlspecialchars($sp['kode_booking']) ?></span>
                                <span class="text-slate-700 font-semibold"><?= htmlspecialchars($sp['nama_peminjam']) ?></span>
                                <span class="text-slate-400 block"><?= htmlspecialchars($sp['nim_nip']) ?></span>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-bold text-slate-800"><?= htmlspecialchars($sp['judul_kegiatan']) ?></p>
                                <p class="text-slate-500 mt-0.5"><?= date('d M Y H:i', strtotime($sp['waktu_mulai'])) ?> &ndash;
                                    <?= date('H:i', strtotime($sp['waktu_selesai'])) ?></p>
                                <?php if ($sp['file_dokumen']): ?>
                                    <a href="<?= htmlspecialchars($sp['file_dokumen']) ?>" target="_blank"
                                        class="inline-block mt-1 text-[#DC0808] hover:underline font-semibold">
                                        Lihat Dokumen Syarat &nearr;
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3.5 text-slate-600 max-w-xs">
                                <?php if ($sp['daftar_ruangan']): ?>
                                    <span class="block"><strong>Ruang:</strong>
                                        <?= htmlspecialchars($sp['daftar_ruangan']) ?></span>
                                <?php endif; ?>
                                <?php if ($sp['daftar_barang']): ?>
                                    <span class="block"><strong>Barang:</strong>
                                        <?= htmlspecialchars($sp['daftar_barang']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3.5">
                                <span
                                    class="px-2.5 py-1 rounded-full border font-bold text-[11px] inline-block <?= badgePinjam($sp['status_peminjaman']) ?>">
                                    <?= htmlspecialchars($sp['status_peminjaman']) ?>
                                </span>
                                <?php if ($sp['status_peminjaman'] === 'Menunggu Verifikasi'): ?>
                                    <span
                                        class="block mt-1 text-[11px] <?= $sp['tahap1_ok'] > 0 ? 'text-[#8f0909] font-semibold' : 'text-slate-400' ?>">
                                        <?= $sp['tahap1_ok'] > 0 ? 'Tahap 1 OK (Menunggu Final)' : 'Belum Verifikasi Tahap 1' ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3.5">
                                <?php if ($sp['status_peminjaman'] === 'Menunggu Verifikasi'): ?>
                                    <form method="POST" class="space-y-1.5">
                                        <input type="hidden" name="id_peminjaman" value="<?= $sp['id_peminjaman'] ?>">
                                        <input type="text" name="catatan_approver" placeholder="Catatan petugas..."
                                            class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-[11px] focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                                        <div class="flex flex-wrap gap-1.5">
                                            <?php if ($_SESSION['nama_role'] === 'Laboran' && (int) $sp['tahap1_ok'] === 0): ?>
                                                <button type="submit" name="aksi" value="approve_tahap1"
                                                    class="px-2.5 py-1 bg-sky-600 hover:bg-sky-700 text-white rounded-lg font-bold cursor-pointer">
                                                    Verifikasi Tahap 1
                                                </button>
                                            <?php endif; ?>
                                            <button type="submit" name="aksi" value="approve_final"
                                                class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-bold cursor-pointer">
                                                Setujui Final
                                            </button>
                                            <button type="submit" name="aksi" value="tolak_pinjam"
                                                class="px-2.5 py-1 bg-[#DC0808] hover:bg-[#b50606] text-white rounded-lg font-bold cursor-pointer">
                                                Tolak
                                            </button>
                                        </div>
                                    </form>
                                <?php elseif ($sp['status_peminjaman'] === 'Disetujui'): ?>
                                    <form method="POST">
                                        <input type="hidden" name="id_peminjaman" value="<?= $sp['id_peminjaman'] ?>">
                                        <button type="submit" name="aksi" value="serah_ambil"
                                            class="px-3 py-1.5 bg-[#8f0909] hover:bg-[#DC0808] text-white rounded-lg font-bold cursor-pointer">
                                            Serah Terima Ambil
                                        </button>
                                    </form>
                                <?php elseif ($sp['status_peminjaman'] === 'Sedang Berlangsung'): ?>
                                    <form method="POST">
                                        <input type="hidden" name="id_peminjaman" value="<?= $sp['id_peminjaman'] ?>">
                                        <button type="submit" name="aksi" value="serah_kembali"
                                            class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-bold cursor-pointer">
                                            Catat Pengembalian
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-slate-400">Selesai diproses</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>