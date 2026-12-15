<?php
require_once 'includes/auth_check.php';

$admin_mode = isAdmin();
$page_title = $admin_mode ? 'Kelola Peminjaman' : 'Peminjaman Saya';

$pesan_sukses = '';
$pesan_error = '';

// =========================================================================
// 1. CEK KELAYAKAN PEMINJAM VIA STORED PROCEDURE (UNTUK SISI USER)
// =========================================================================
$kelayakan = ['layak' => 1, 'pesan' => 'Memenuhi syarat peminjaman.'];
if (!$admin_mode) {
    $stmtKelayakan = $pdo->prepare("CALL sp_cek_kelayakan_peminjam(?)");
    $stmtKelayakan->execute([$id_user_login]);
    $rowKelayakan = $stmtKelayakan->fetch();
    $stmtKelayakan->closeCursor();
    if ($rowKelayakan) {
        $kelayakan = $rowKelayakan;
    }
}

// =========================================================================
// 2. PROSES AKSI FORM (POST)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    try {
        // -----------------------------------------------------------------
        // A. USER: AJUKAN PEMINJAMAN BARU (MULTI-TABEL TRANSACTIONAL)
        // -----------------------------------------------------------------
        if ($aksi === 'ajukan_peminjaman' && !$admin_mode) {
            if ((int) $kelayakan['layak'] !== 1) {
                throw new Exception($kelayakan['pesan']);
            }

            $id_jenis_kegiatan = (int) ($_POST['id_jenis_kegiatan'] ?? 0);
            $judul_kegiatan = trim($_POST['judul_kegiatan'] ?? '');
            $waktu_mulai_raw = trim($_POST['waktu_mulai'] ?? '');
            $waktu_selesai_raw = trim($_POST['waktu_selesai'] ?? '');
            $id_ruangan = (int) ($_POST['id_ruangan'] ?? 0);
            $catatan_ruangan = trim($_POST['catatan_penggunaan'] ?? '');
            $unit_barang_pilih = $_POST['id_unit_barang'] ?? [];
            $jenis_dokumen = $_POST['jenis_dokumen'] ?? 'Surat Izin Kegiatan';

            if ($id_jenis_kegiatan <= 0 || $judul_kegiatan === '' || $waktu_mulai_raw === '' || $waktu_selesai_raw === '') {
                throw new Exception('Harap lengkapi jenis kegiatan, judul kegiatan, serta waktu mulai dan selesai.');
            }

            $waktu_mulai = date('Y-m-d H:i:s', strtotime($waktu_mulai_raw));
            $waktu_selesai = date('Y-m-d H:i:s', strtotime($waktu_selesai_raw));

            if (strtotime($waktu_selesai) <= strtotime($waktu_mulai)) {
                throw new Exception('Waktu selesai peminjaman harus lebih akhir daripada waktu mulai.');
            }

            if ($id_ruangan <= 0 && empty($unit_barang_pilih)) {
                throw new Exception('Pilih minimal satu ruangan atau satu unit barang inventaris untuk dipinjam.');
            }

            // Cek aturan wajib_surat_izin pada jenis_kegiatan
            $stmtJk = $pdo->prepare("SELECT nama_kegiatan, wajib_surat_izin FROM jenis_kegiatan WHERE id_jenis_kegiatan = ?");
            $stmtJk->execute([$id_jenis_kegiatan]);
            $jkInfo = $stmtJk->fetch();
            if (!$jkInfo) {
                throw new Exception('Jenis kegiatan tidak valid.');
            }

            $ada_file_upload = isset($_FILES['file_dokumen']) && $_FILES['file_dokumen']['error'] === UPLOAD_ERR_OK;
            if ((int) $jkInfo['wajib_surat_izin'] === 1 && !$ada_file_upload) {
                throw new Exception("Jenis kegiatan \"{$jkInfo['nama_kegiatan']}\" mewajibkan unggahan dokumen pendukung (surat izin/proposal).");
            }

            // Cek bentrok jadwal ruangan (termasuk yang masih Menunggu Verifikasi)
            if ($id_ruangan > 0) {
                $stmtCekRuang = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM detail_pinjam_ruangan dpr
                    JOIN peminjaman p ON dpr.id_peminjaman = p.id_peminjaman
                    WHERE dpr.id_ruangan = ?
                      AND p.status_peminjaman IN ('Menunggu Verifikasi', 'Disetujui', 'Sedang Berlangsung')
                      AND (p.waktu_mulai < ? AND p.waktu_selesai > ?)
                ");
                $stmtCekRuang->execute([$id_ruangan, $waktu_selesai, $waktu_mulai]);
                if ((int) $stmtCekRuang->fetchColumn() > 0) {
                    throw new Exception('Ruangan yang dipilih sudah terbooking atau sedang menunggu verifikasi pada rentang jam tersebut.');
                }
            }

            // Proses upload file jika ada
            $uploaded_path = null;
            if ($ada_file_upload) {
                $allowed_ext = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
                $orig_name = $_FILES['file_dokumen']['name'];
                $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed_ext, true)) {
                    throw new Exception('Format dokumen tidak didukung. Gunakan PDF, JPG, PNG, atau DOC/DOCX.');
                }
                if ($_FILES['file_dokumen']['size'] > 5 * 1024 * 1024) {
                    throw new Exception('Ukuran file dokumen maksimal 5 MB.');
                }

                $upload_dir = __DIR__ . '/uploads/dokumen';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0775, true);
                }

                $nama_file_baru = 'DOK_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                $target_file = $upload_dir . '/' . $nama_file_baru;
                if (!move_uploaded_file($_FILES['file_dokumen']['tmp_name'], $target_file)) {
                    throw new Exception('Gagal menyimpan file dokumen ke server.');
                }
                $uploaded_path = 'uploads/dokumen/' . $nama_file_baru;
            }

            $pdo->beginTransaction();

            // 1. Insert header peminjaman
            $kode_booking = 'BKG-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
            $stmtInsPjm = $pdo->prepare("
                INSERT INTO peminjaman (kode_booking, id_peminjam, id_jenis_kegiatan, judul_kegiatan, waktu_mulai, waktu_selesai, status_peminjaman)
                VALUES (?, ?, ?, ?, ?, ?, 'Menunggu Verifikasi')
            ");
            $stmtInsPjm->execute([
                $kode_booking,
                $id_user_login,
                $id_jenis_kegiatan,
                $judul_kegiatan,
                $waktu_mulai,
                $waktu_selesai
            ]);
            $id_peminjaman_baru = (int) $pdo->lastInsertId();

            // 2. Insert detail_pinjam_ruangan jika memilih ruangan
            if ($id_ruangan > 0) {
                $stmtInsRuang = $pdo->prepare("
                    INSERT INTO detail_pinjam_ruangan (id_peminjaman, id_ruangan, catatan_penggunaan)
                    VALUES (?, ?, ?)
                ");
                $stmtInsRuang->execute([
                    $id_peminjaman_baru,
                    $id_ruangan,
                    $catatan_ruangan !== '' ? $catatan_ruangan : null
                ]);
            }

            // 3. Insert detail_pinjam_barang jika memilih unit barang
            if (!empty($unit_barang_pilih) && is_array($unit_barang_pilih)) {
                $is_mhs = (($_SESSION['nama_role'] ?? '') === 'Mahasiswa');
                $stmtCekUnit = $pdo->prepare("
                    SELECT ub.id_unit_barang, ub.kondisi_fisik, ub.status_ketersediaan, b.nama_barang, b.boleh_dipinjam_mahasiswa
                    FROM unit_barang ub
                    JOIN barang b ON ub.id_barang = b.id_barang
                    WHERE ub.id_unit_barang = ?
                ");
                $stmtInsBrg = $pdo->prepare("
                    INSERT INTO detail_pinjam_barang (id_peminjaman, id_unit_barang, kondisi_saat_ambil)
                    VALUES (?, ?, ?)
                ");

                foreach ($unit_barang_pilih as $id_ub) {
                    $id_ub = (int) $id_ub;
                    $stmtCekUnit->execute([$id_ub]);
                    $uInfo = $stmtCekUnit->fetch();
                    if (!$uInfo || $uInfo['status_ketersediaan'] !== 'Tersedia' || $uInfo['kondisi_fisik'] !== 'Baik') {
                        throw new Exception('Salah satu unit barang yang dipilih sudah tidak tersedia.');
                    }
                    if ($is_mhs && (int) $uInfo['boleh_dipinjam_mahasiswa'] !== 1) {
                        throw new Exception("Barang \"{$uInfo['nama_barang']}\" hanya dapat dipinjam oleh Dosen/Staf.");
                    }
                    $stmtInsBrg->execute([$id_peminjaman_baru, $id_ub, $uInfo['kondisi_fisik']]);
                }
            }

            // 4. Insert dokumen_pendukung jika ada berkas diunggah
            if ($uploaded_path !== null) {
                $stmtInsDok = $pdo->prepare("
                    INSERT INTO dokumen_pendukung (id_peminjaman, jenis_dokumen, file_path, status_verifikasi)
                    VALUES (?, ?, ?, 'Pending')
                ");
                $stmtInsDok->execute([$id_peminjaman_baru, $jenis_dokumen, $uploaded_path]);
            }

            $pdo->commit();
            $pesan_sukses = "Pengajuan peminjaman berhasil dikirim dengan Kode Booking <strong>{$kode_booking}</strong> dan menunggu verifikasi petugas.";
        }

        // -----------------------------------------------------------------
        // B. USER: BATALKAN PENGAJUAN SENDIRI
        // -----------------------------------------------------------------
        elseif ($aksi === 'batalkan_peminjaman' && !$admin_mode) {
            $id_peminjaman = (int) ($_POST['id_peminjaman'] ?? 0);
            $stmtCekMilik = $pdo->prepare("SELECT kode_booking, status_peminjaman FROM peminjaman WHERE id_peminjaman = ? AND id_peminjam = ?");
            $stmtCekMilik->execute([$id_peminjaman, $id_user_login]);
            $pjm = $stmtCekMilik->fetch();

            if (!$pjm) {
                throw new Exception('Transaksi peminjaman tidak ditemukan.');
            }
            if (!in_array($pjm['status_peminjaman'], ['Menunggu Verifikasi', 'Disetujui'], true)) {
                throw new Exception('Pengajuan yang sudah berlangsung atau selesai tidak dapat dibatalkan.');
            }

            $pdo->prepare("UPDATE peminjaman SET status_peminjaman = 'Dibatalkan' WHERE id_peminjaman = ?")
                ->execute([$id_peminjaman]);
            $pesan_sukses = "Pengajuan <strong>{$pjm['kode_booking']}</strong> berhasil dibatalkan.";
        }

        // -----------------------------------------------------------------
        // C. ADMIN: VERIFIKASI DOKUMEN PENDUKUNG
        // -----------------------------------------------------------------
        elseif ($aksi === 'verifikasi_dokumen' && $admin_mode) {
            $id_dokumen = (int) ($_POST['id_dokumen'] ?? 0);
            $status_verifikasi = $_POST['status_verifikasi'] ?? 'Valid';

            $pdo->prepare("
                UPDATE dokumen_pendukung
                SET status_verifikasi = ?, diverifikasi_oleh = ?
                WHERE id_dokumen = ?
            ")->execute([$status_verifikasi, $id_user_login, $id_dokumen]);

            $pesan_sukses = "Status dokumen pendukung diperbarui menjadi <strong>{$status_verifikasi}</strong>.";
        }

        // -----------------------------------------------------------------
        // D. ADMIN: PERSETUJUAN BERJENJANG (TAHAP 1 & TAHAP 2 / FINAL)
        // -----------------------------------------------------------------
        elseif ($aksi === 'proses_approval' && $admin_mode) {
            $pdo->beginTransaction();

            $id_peminjaman = (int) ($_POST['id_peminjaman'] ?? 0);
            $tahap_approval = (int) ($_POST['tahap_approval'] ?? 1);
            $status_keputusan = $_POST['status_keputusan'] ?? 'Disetujui';
            $catatan_approver = trim($_POST['catatan_approver'] ?? '');

            $stmtApp = $pdo->prepare("
                INSERT INTO persetujuan_peminjaman (id_peminjaman, id_approver, tahap_approval, status_keputusan, catatan_approver, waktu_keputusan)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmtApp->execute([
                $id_peminjaman,
                $id_user_login,
                $tahap_approval,
                $status_keputusan,
                $catatan_approver !== '' ? $catatan_approver : null
            ]);

            if ($status_keputusan === 'Ditolak') {
                $pdo->prepare("UPDATE peminjaman SET status_peminjaman = 'Ditolak' WHERE id_peminjaman = ?")
                    ->execute([$id_peminjaman]);
                $pesan_sukses = "Pengajuan peminjaman telah <strong>Ditolak</strong>.";
            } elseif ($tahap_approval >= 2) {
                // Tahap 2 (Final) -> Ubah status_peminjaman jadi Disetujui (memicu Trigger notifikasi otomatis)
                $pdo->prepare("UPDATE peminjaman SET status_peminjaman = 'Disetujui' WHERE id_peminjaman = ?")
                    ->execute([$id_peminjaman]);
                $pesan_sukses = "Persetujuan Final berhasil disimpan. Status peminjaman kini <strong>Disetujui</strong>.";
            } else {
                $pesan_sukses = "Verifikasi <strong>Tahap 1 (Laboran)</strong> berhasil dicatat. Menunggu persetujuan final Kepala Lab/Admin Prodi.";
            }

            $pdo->commit();
        }

        // -----------------------------------------------------------------
        // E. ADMIN: SERAH TERIMA PENGAMBILAN ASET (CHECK-OUT)
        // -----------------------------------------------------------------
        elseif ($aksi === 'serah_terima_ambil' && $admin_mode) {
            $pdo->beginTransaction();

            $id_peminjaman = (int) ($_POST['id_peminjaman'] ?? 0);
            $catatan_ba = trim($_POST['catatan_berita_acara'] ?? 'Aset diserahkan dalam kondisi baik.');

            $stmtCekSt = $pdo->prepare("SELECT id_serah_terima FROM serah_terima_aset WHERE id_peminjaman = ?");
            $stmtCekSt->execute([$id_peminjaman]);
            if ($stmtCekSt->fetch()) {
                throw new Exception('Berita acara serah terima pengambilan untuk transaksi ini sudah tercatat.');
            }

            $pdo->prepare("
                INSERT INTO serah_terima_aset (id_peminjaman, id_petugas_serah, waktu_ambil_aktual, catatan_berita_acara)
                VALUES (?, ?, NOW(), ?)
            ")->execute([$id_peminjaman, $id_user_login, $catatan_ba]);

            // Trigger trg_after_update_status_peminjaman otomatis mengubah unit_barang menjadi 'Dipinjam'
            $pdo->prepare("UPDATE peminjaman SET status_peminjaman = 'Sedang Berlangsung' WHERE id_peminjaman = ?")
                ->execute([$id_peminjaman]);

            $pdo->commit();
            $pesan_sukses = "Serah terima pengambilan aset dicatat. Status peminjaman kini <strong>Sedang Berlangsung</strong> dan unit barang otomatis berstatus <strong>Dipinjam</strong>.";
        }

        // -----------------------------------------------------------------
        // F. ADMIN: SERAH TERIMA PENGEMBALIAN ASET (CHECK-IN)
        // -----------------------------------------------------------------
        elseif ($aksi === 'serah_terima_kembali' && $admin_mode) {
            $pdo->beginTransaction();

            $id_peminjaman = (int) ($_POST['id_peminjaman'] ?? 0);
            $kondisi_kembali = trim($_POST['kondisi_saat_kembali'] ?? 'Baik');
            $catatan_kembali = trim($_POST['catatan_kembali'] ?? 'Aset dikembalikan lengkap.');

            $pdo->prepare("
                UPDATE serah_terima_aset
                SET id_petugas_terima = ?,
                    waktu_kembali_aktual = NOW(),
                    catatan_berita_acara = CONCAT(COALESCE(catatan_berita_acara, ''), ' | Kembali: ', ?)
                WHERE id_peminjaman = ?
            ")->execute([$id_user_login, $catatan_kembali, $id_peminjaman]);

            $pdo->prepare("
                UPDATE detail_pinjam_barang
                SET kondisi_saat_kembali = ?
                WHERE id_peminjaman = ?
            ")->execute([$kondisi_kembali, $id_peminjaman]);

            // Trigger trg_after_update_status_peminjaman otomatis mengembalikan unit_barang menjadi 'Tersedia'
            $pdo->prepare("UPDATE peminjaman SET status_peminjaman = 'Selesai' WHERE id_peminjaman = ?")
                ->execute([$id_peminjaman]);

            $pdo->commit();
            $pesan_sukses = "Pengembalian aset selesai dicatat. Status transaksi kini <strong>Selesai</strong> dan unit barang otomatis kembali <strong>Tersedia</strong>.";
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $pesan_error = $e->getMessage();
    }
}

// =========================================================================
// 3. DATA REFERENSI UNTUK FORM PENGAJUAN USER
// =========================================================================
$daftar_jenis_kegiatan = [];
$daftar_ruangan_opsi = [];
$daftar_barang_opsi = [];

if (!$admin_mode) {
    $daftar_jenis_kegiatan = $pdo->query("SELECT * FROM jenis_kegiatan ORDER BY id_jenis_kegiatan ASC")->fetchAll();

    $daftar_ruangan_opsi = $pdo->query("
        SELECT r.id_ruangan, r.kode_ruangan, r.nama_ruangan, r.kapasitas, g.nama_gedung
        FROM ruangan r
        JOIN gedung_lokasi g ON r.id_gedung = g.id_gedung
        WHERE r.status_ruangan = 'Tersedia'
        ORDER BY g.kode_gedung, r.kode_ruangan
    ")->fetchAll();

    $is_mahasiswa = (($_SESSION['nama_role'] ?? '') === 'Mahasiswa');
    $sqlBrgOpsi = "
        SELECT *
        FROM v_katalog_aset_tersedia
        " . ($is_mahasiswa ? "WHERE boleh_dipinjam_mahasiswa = 1" : "") . "
        ORDER BY nama_barang ASC, kode_inventaris ASC
    ";
    $daftar_barang_opsi = $pdo->query($sqlBrgOpsi)->fetchAll();
}

// =========================================================================
// 4. FILTER & QUERY DAFTAR PEMINJAMAN (DARI VIEW v_rekap_peminjaman_lengkap)
// =========================================================================
$filter_status = trim($_GET['status'] ?? '');
$keyword = trim($_GET['q'] ?? '');

$whereClauses = [];
$params = [];

if (!$admin_mode) {
    $whereClauses[] = "p.id_peminjam = :id_user";
    $params[':id_user'] = $id_user_login;
}

if ($filter_status !== '') {
    $whereClauses[] = "p.status_peminjaman = :status";
    $params[':status'] = $filter_status;
}

if ($keyword !== '') {
    $whereClauses[] = "(v.kode_booking LIKE :kw1 OR v.judul_kegiatan LIKE :kw2 OR v.nama_peminjam LIKE :kw3 OR v.daftar_ruangan LIKE :kw4 OR v.daftar_barang LIKE :kw5)";
    $like = "%$keyword%";
    $params[':kw1'] = $like;
    $params[':kw2'] = $like;
    $params[':kw3'] = $like;
    $params[':kw4'] = $like;
    $params[':kw5'] = $like;
}

$whereSql = !empty($whereClauses) ? ('WHERE ' . implode(' AND ', $whereClauses)) : '';

$sqlList = "
    SELECT v.*, p.id_peminjam, p.created_at,
           st.id_serah_terima, st.waktu_ambil_aktual, st.waktu_kembali_aktual, st.catatan_berita_acara
    FROM v_rekap_peminjaman_lengkap v
    JOIN peminjaman p ON v.id_peminjaman = p.id_peminjaman
    LEFT JOIN serah_terima_aset st ON p.id_peminjaman = st.id_peminjaman
    {$whereSql}
    ORDER BY p.id_peminjaman DESC
";
$stmtList = $pdo->prepare($sqlList);
$stmtList->execute($params);
$daftar_peminjaman = $stmtList->fetchAll();

// Ambil riwayat approval & dokumen pendukung untuk transaksi yang tampil
$approval_map = [];
$dokumen_map = [];
if (!empty($daftar_peminjaman)) {
    $ids = array_column($daftar_peminjaman, 'id_peminjaman');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $stmtAppList = $pdo->prepare("
        SELECT pp.*, pg.nama_lengkap AS nama_approver
        FROM persetujuan_peminjaman pp
        JOIN pengguna pg ON pp.id_approver = pg.id_pengguna
        WHERE pp.id_peminjaman IN ({$placeholders})
        ORDER BY pp.tahap_approval ASC, pp.id_persetujuan ASC
    ");
    $stmtAppList->execute($ids);
    foreach ($stmtAppList->fetchAll() as $ap) {
        $approval_map[$ap['id_peminjaman']][] = $ap;
    }

    $stmtDokList = $pdo->prepare("
        SELECT *
        FROM dokumen_pendukung
        WHERE id_peminjaman IN ({$placeholders})
        ORDER BY id_dokumen ASC
    ");
    $stmtDokList->execute($ids);
    foreach ($stmtDokList->fetchAll() as $dk) {
        $dokumen_map[$dk['id_peminjaman']][] = $dk;
    }
}

// Hitung ringkasan status untuk pil filter cepat
$sqlCount = $admin_mode
    ? "SELECT status_peminjaman, COUNT(*) AS total FROM peminjaman GROUP BY status_peminjaman"
    : "SELECT status_peminjaman, COUNT(*) AS total FROM peminjaman WHERE id_peminjam = {$id_user_login} GROUP BY status_peminjaman";
$status_counts = [];
$total_semua = 0;
foreach ($pdo->query($sqlCount)->fetchAll() as $sc) {
    $status_counts[$sc['status_peminjaman']] = (int) $sc['total'];
    $total_semua += (int) $sc['total'];
}

function badgeStatusPinjam(string $status): string
{
    return match ($status) {
        'Menunggu Verifikasi' => 'bg-amber-100 text-amber-800 border-amber-200',
        'Disetujui' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'Sedang Berlangsung' => 'bg-red-100 text-[#8f0909] border-red-200',
        'Selesai' => 'bg-slate-100 text-slate-700 border-slate-200',
        'Ditolak', 'Dibatalkan' => 'bg-rose-100 text-rose-800 border-rose-200',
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

<?php if (!$admin_mode): ?>
        <!-- ===================================================================== -->
        <!-- BANNER KELAYAKAN PEMINJAM (STORED PROCEDURE sp_cek_kelayakan_peminjam)-->
        <!-- ===================================================================== -->
        <?php $is_layak = ((int) $kelayakan['layak'] === 1); ?>
        <div class="mb-6 rounded-2xl p-4 sm:p-5 border flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xs <?= $is_layak ? 'bg-gradient-to-r from-[#8f0909] via-[#a30c0c] to-[#DC0808] border-[#6e0606] text-white' : 'bg-rose-50 border-rose-300 text-rose-900' ?>">
            <div class="flex items-start gap-3.5">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0 <?= $is_layak ? 'bg-white/15 text-[#FBBF24] border border-white/20' : 'bg-rose-100 text-[#DC0808]' ?>">
                    <?php if ($is_layak): ?>
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                    <?php else: ?>
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                    <?php endif; ?>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 class="font-bold text-sm sm:text-base <?= $is_layak ? 'text-white' : 'text-rose-900' ?>">
                            <?= $is_layak ? 'Status Akun: Layak Mengajukan Peminjaman' : 'Akses Pengajuan Peminjaman Ditangguhkan' ?>
                        </h3>
                        <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full <?= $is_layak ? 'bg-[#FBBF24] text-[#6e0606]' : 'bg-rose-200 text-rose-800' ?>">
                            <?= $is_layak ? 'Aktif & Bebas Sanksi' : 'Terblokir Sanksi' ?>
                        </span>
                    </div>
                    <p class="text-xs mt-1 <?= $is_layak ? 'text-white/85' : 'text-rose-700' ?>">
                        <?= htmlspecialchars($kelayakan['pesan']) ?>
                    </p>
                </div>
            </div>

            <?php if ($is_layak): ?>
                    <button type="button" onclick="toggleFormPinjam()"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-white text-[#8f0909] hover:bg-[#FBBF24] hover:text-[#570303] text-xs font-extrabold shadow-md transition flex-shrink-0 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Ajukan Peminjaman Baru</span>
                    </button>
            <?php endif; ?>
        </div>

        <!-- ===================================================================== -->
        <!-- FORM PENGAJUAN PEMINJAMAN BARU (SISI USER)                            -->
        <!-- ===================================================================== -->
        <?php if ($is_layak): ?>
            <div id="panelFormPinjam" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6 mb-7">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4 mb-5">
                    <div>
                        <h3 class="font-extrabold text-slate-800 text-base">Formulir Reservasi Ruangan &amp; Inventaris Barang</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Sistem otomatis memeriksa bentrok jadwal ruangan dan ketersediaan fisik unit ber-barcode.</p>
                    </div>
                    <a href="katalog_aset.php" class="text-xs font-bold text-[#8f0909] hover:text-[#DC0808] hover:underline">
                        Cek Katalog &amp; Jadwal &rarr;
                    </a>
                </div>

                <form method="POST" enctype="multipart/form-data" class="space-y-5 text-xs">
                    <input type="hidden" name="aksi" value="ajukan_peminjaman">

                    <!-- Baris 1: Jenis Kegiatan & Judul Kegiatan -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Jenis Kegiatan <span class="text-[#DC0808]">*</span></label>
                            <select name="id_jenis_kegiatan" id="selectJenisKegiatan" required
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808] focus:border-[#DC0808]">
                                <?php foreach ($daftar_jenis_kegiatan as $jk): ?>
                                        <option value="<?= $jk['id_jenis_kegiatan'] ?>" data-wajib="<?= (int) $jk['wajib_surat_izin'] ?>">
                                            <?= htmlspecialchars($jk['nama_kegiatan']) ?>             <?= (int) $jk['wajib_surat_izin'] === 1 ? '(Wajib Surat Izin)' : '(Tanpa Surat Wajib)' ?>
                                        </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Judul / Nama Kegiatan <span class="text-[#DC0808]">*</span></label>
                            <input type="text" name="judul_kegiatan" required
                                   placeholder="Contoh: Praktikum Basis Data Kelas B / Rapat Koordinasi Himpunan"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808] focus:border-[#DC0808]">
                        </div>
                    </div>

                    <!-- Baris 2: Waktu Mulai & Waktu Selesai -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Waktu Mulai Peminjaman <span class="text-[#DC0808]">*</span></label>
                            <input type="datetime-local" name="waktu_mulai" required
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808] focus:border-[#DC0808]">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Waktu Selesai Peminjaman <span class="text-[#DC0808]">*</span></label>
                            <input type="datetime-local" name="waktu_selesai" required
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808] focus:border-[#DC0808]">
                        </div>
                    </div>

                    <!-- Baris 3: Pilihan Ruangan & Catatan -->
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="font-extrabold text-slate-800 text-xs uppercase tracking-wider">1. Reservasi Ruangan (Opsional jika hanya pinjam barang)</span>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Pilih Ruangan / Lab</label>
                                <select name="id_ruangan" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                                    <option value="0">-- Tidak Meminjam Ruangan --</option>
                                    <?php foreach ($daftar_ruangan_opsi as $ro): ?>
                                            <option value="<?= $ro['id_ruangan'] ?>">
                                                [<?= htmlspecialchars($ro['kode_ruangan']) ?>] <?= htmlspecialchars($ro['nama_ruangan']) ?> — <?= htmlspecialchars($ro['nama_gedung']) ?> (Kap. <?= $ro['kapasitas'] ?>)
                                            </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Catatan Penggunaan Ruangan</label>
                                <input type="text" name="catatan_penggunaan" placeholder="Contoh: Butuh akses AC dan proyektor ruang"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                            </div>
                        </div>
                    </div>

                    <!-- Baris 4: Pilihan Unit Barang Fisik -->
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <span class="font-extrabold text-slate-800 text-xs uppercase tracking-wider">2. Pilih Unit Barang Inventaris (Opsional jika hanya pinjam ruangan)</span>
                            <input type="text" id="filterUnitInput" onkeyup="filterUnitChecklist()"
                                   placeholder="Filter nama barang / kode barcode..."
                                   class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs w-full sm:w-64 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                        </div>

                        <?php if (empty($daftar_barang_opsi)): ?>
                                <p class="text-slate-400 italic">Saat ini tidak ada unit barang tersedia yang dapat dipinjam.</p>
                        <?php else: ?>
                                <div id="listUnitChecklist" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2.5 max-h-56 overflow-y-auto pr-1">
                                    <?php foreach ($daftar_barang_opsi as $bo): ?>
                                            <label class="unit-item flex items-start gap-2.5 p-2.5 rounded-xl bg-white border border-slate-200 hover:border-[#DC0808] cursor-pointer transition"
                                                   data-search="<?= strtolower(htmlspecialchars($bo['kode_inventaris'] . ' ' . $bo['nama_barang'] . ' ' . ($bo['merk_tipe'] ?? ''))) ?>">
                                                <input type="checkbox" name="id_unit_barang[]" value="<?= $bo['id_unit_barang'] ?>"
                                                       class="mt-0.5 rounded text-[#DC0808] focus:ring-[#DC0808]">
                                                <div class="min-w-0 flex-1">
                                                    <div class="flex items-center justify-between gap-1">
                                                        <span class="font-bold text-[#8f0909] text-[11px]"><?= htmlspecialchars($bo['kode_inventaris']) ?></span>
                                                        <span class="text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-600">Maks. <?= $bo['maks_hari_pinjam'] ?>h</span>
                                                    </div>
                                                    <p class="font-semibold text-slate-800 truncate"><?= htmlspecialchars($bo['nama_barang']) ?></p>
                                                    <p class="text-[11px] text-slate-400 truncate"><?= htmlspecialchars($bo['nama_ruangan'] ?? 'Gudang Utama') ?></p>
                                                </div>
                                            </label>
                                    <?php endforeach; ?>
                                </div>
                        <?php endif; ?>
                    </div>

                    <!-- Baris 5: Dokumen Pendukung -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Jenis Dokumen Pendukung</label>
                            <select name="jenis_dokumen" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">
                                <option value="Surat Izin Kegiatan">Surat Izin Kegiatan</option>
                                <option value="KTM">Kartu Tanda Mahasiswa (KTM)</option>
                                <option value="Proposal">Proposal Kegiatan</option>
                                <option value="Lainnya">Dokumen Lainnya</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">
                                Unggah Berkas (PDF/JPG/PNG/DOC, Maks. 5MB)
                                <span id="badgeWajibDok" class="ml-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">Wajib sesuai kegiatan</span>
                            </label>
                            <input type="file" name="file_dokumen" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#8f0909] file:text-white hover:file:bg-[#DC0808]">
                        </div>
                    </div>

                    <div class="pt-2 flex justify-end gap-3">
                        <button type="submit"
                                class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-gradient-to-r from-[#8f0909] to-[#DC0808] hover:from-[#750606] hover:to-[#b80606] text-white font-bold shadow-md shadow-red-900/20 transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>Kirim Pengajuan Peminjaman</span>
                        </button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
<?php endif; ?>

<!-- ========================================================================= -->
<!-- FILTER TAB STATUS & PENCARIAN RIWAYAT PEMINJAMAN                          -->
<!-- ========================================================================= -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 mb-6 space-y-4">
    <!-- Tab Pil Status -->
    <div class="flex flex-wrap gap-2">
        <?php
        $tabs = [
            '' => ['label' => 'Semua', 'count' => $total_semua],
            'Menunggu Verifikasi' => ['label' => 'Menunggu Verifikasi', 'count' => $status_counts['Menunggu Verifikasi'] ?? 0],
            'Disetujui' => ['label' => 'Disetujui', 'count' => $status_counts['Disetujui'] ?? 0],
            'Sedang Berlangsung' => ['label' => 'Sedang Berlangsung', 'count' => $status_counts['Sedang Berlangsung'] ?? 0],
            'Selesai' => ['label' => 'Selesai', 'count' => $status_counts['Selesai'] ?? 0],
            'Ditolak' => ['label' => 'Ditolak', 'count' => $status_counts['Ditolak'] ?? 0],
            'Dibatalkan' => ['label' => 'Dibatalkan', 'count' => $status_counts['Dibatalkan'] ?? 0],
        ];
        foreach ($tabs as $val => $info):
            $aktif = ($filter_status === $val);
            ?>
                <a href="peminjaman.php?<?= http_build_query(array_filter(['status' => $val, 'q' => $keyword])) ?>"
                   class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold border transition <?= $aktif ? 'bg-[#8f0909] text-white border-[#8f0909] shadow-xs' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-red-50 hover:text-[#8f0909] hover:border-red-200' ?>">
                    <span><?= $info['label'] ?></span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] <?= $aktif ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' ?>">
                        <?= $info['count'] ?>
                    </span>
                </a>
        <?php endforeach; ?>
    </div>

    <!-- Baris Pencarian -->
    <form method="GET" class="flex flex-col sm:flex-row gap-2.5">
        <?php if ($filter_status !== ''): ?>
                <input type="hidden" name="status" value="<?= htmlspecialchars($filter_status) ?>">
        <?php endif; ?>
        <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>"
               placeholder="Cari kode booking, judul kegiatan, ruangan, atau kode barang..."
               class="flex-1 px-4 py-2 rounded-xl border border-slate-300 text-xs focus:outline-none focus:ring-2 focus:ring-[#DC0808] focus:border-[#DC0808]">
        <button type="submit" class="px-5 py-2 rounded-xl bg-[#8f0909] hover:bg-[#DC0808] text-white text-xs font-bold transition cursor-pointer">
            Cari Transaksi
        </button>
        <?php if ($keyword !== '' || $filter_status !== ''): ?>
                <a href="peminjaman.php" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold text-center">
                    Reset
                </a>
        <?php endif; ?>
    </form>
</div>

<!-- ========================================================================= -->
<!-- DAFTAR TRANSAKSI PEMINJAMAN (KARTU DETAIL & AKSI)                         -->
<!-- ========================================================================= -->
<div class="space-y-4">
    <?php if (empty($daftar_peminjaman)): ?>
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center">
                <div class="w-12 h-12 rounded-2xl bg-red-50 text-[#8f0909] flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </div>
                <h4 class="font-bold text-slate-800 text-sm">Belum Ada Data Peminjaman</h4>
                <p class="text-xs text-slate-500 mt-1">Transaksi peminjaman yang sesuai filter belum ditemukan.</p>
            </div>
    <?php else: ?>
            <?php foreach ($daftar_peminjaman as $p): ?>
                    <?php
                    $id_pjm = (int) $p['id_peminjaman'];
                    $riwayat_ap = $approval_map[$id_pjm] ?? [];
                    $riwayat_dk = $dokumen_map[$id_pjm] ?? [];
                    $sudah_tahap1 = false;
                    foreach ($riwayat_ap as $ap) {
                        if ((int) $ap['tahap_approval'] === 1 && $ap['status_keputusan'] === 'Disetujui') {
                            $sudah_tahap1 = true;
                        }
                    }
                    ?>
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden hover:border-red-200 transition">
                        <!-- Header Kartu Transaksi -->
                        <div class="px-5 py-4 bg-slate-50/80 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-1 rounded-lg bg-[#8f0909] text-white font-bold text-xs tracking-wide">
                                    <?= htmlspecialchars($p['kode_booking']) ?>
                                </span>
                                <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 font-semibold text-xs">
                                    <?= htmlspecialchars($p['nama_kegiatan']) ?>
                                </span>
                                <?php if ($admin_mode): ?>
                                        <span class="text-xs font-bold text-slate-700">
                                            &bull; <?= htmlspecialchars($p['nama_peminjam']) ?> <span class="text-slate-400 font-normal">(<?= htmlspecialchars($p['nim_nip']) ?>)</span>
                                        </span>
                                <?php endif; ?>
                            </div>

                            <span class="self-start sm:self-auto px-3 py-1 rounded-full text-xs font-bold border <?= badgeStatusPinjam($p['status_peminjaman']) ?>">
                                <?= htmlspecialchars($p['status_peminjaman']) ?>
                            </span>
                        </div>

                        <!-- Isi Detail Transaksi -->
                        <div class="p-5 grid grid-cols-1 lg:grid-cols-12 gap-5 text-xs">
                            <!-- Kolom Kiri: Info Kegiatan & Aset Dipinjam (7 Kolom) -->
                            <div class="lg:col-span-7 space-y-3">
                                <div>
                                    <h4 class="font-extrabold text-slate-800 text-sm"><?= htmlspecialchars($p['judul_kegiatan']) ?></h4>
                                    <p class="text-slate-500 mt-1 flex items-center gap-1.5">
                                        <svg class="w-4 h-4 text-[#DC0808] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <span>
                                            <strong><?= date('d M Y, H:i', strtotime($p['waktu_mulai'])) ?></strong>
                                            s/d
                                            <strong><?= date('d M Y, H:i', strtotime($p['waktu_selesai'])) ?></strong>
                                        </span>
                                    </p>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Ruangan Direservasi</span>
                                        <p class="font-semibold text-slate-800">
                                            <?= $p['daftar_ruangan'] ? htmlspecialchars($p['daftar_ruangan']) : '<span class="text-slate-400 italic font-normal">Tidak meminjam ruangan</span>' ?>
                                        </p>
                                    </div>

                                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Unit Barang Dipinjam</span>
                                        <p class="font-semibold text-slate-800">
                                            <?= $p['daftar_barang'] ? htmlspecialchars($p['daftar_barang']) : '<span class="text-slate-400 italic font-normal">Tidak meminjam barang</span>' ?>
                                        </p>
                                    </div>
                                </div>

                                <!-- Info Serah Terima Aset jika sudah ada -->
                                <?php if (!empty($p['id_serah_terima'])): ?>
                                        <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-200 text-emerald-900">
                                            <span class="font-bold block mb-0.5">Berita Acara Serah Terima Aset:</span>
                                            <p>
                                                Ambil Aktual: <strong><?= date('d M Y H:i', strtotime($p['waktu_ambil_aktual'])) ?></strong>
                                                <?php if (!empty($p['waktu_kembali_aktual'])): ?>
                                                        &bull; Kembali Aktual: <strong><?= date('d M Y H:i', strtotime($p['waktu_kembali_aktual'])) ?></strong>
                                                <?php endif; ?>
                                            </p>
                                            <?php if (!empty($p['catatan_berita_acara'])): ?>
                                                    <p class="text-[11px] text-emerald-700 mt-0.5"><?= htmlspecialchars($p['catatan_berita_acara']) ?></p>
                                            <?php endif; ?>
                                        </div>
                                <?php endif; ?>
                            </div>

                            <!-- Kolom Kanan: Dokumen, Riwayat Approval, & Tombol Aksi (5 Kolom) -->
                            <div class="lg:col-span-5 lg:border-l lg:border-slate-100 lg:pl-5 flex flex-col justify-between space-y-4">
                                <div class="space-y-3">
                                    <!-- Dokumen Pendukung -->
                                    <div>
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Dokumen Pendukung</span>
                                        <?php if (empty($riwayat_dk)): ?>
                                                <span class="text-slate-400 italic">Tidak ada lampiran dokumen</span>
                                        <?php else: ?>
                                                <div class="space-y-1.5">
                                                    <?php foreach ($riwayat_dk as $dk): ?>
                                                            <div class="flex items-center justify-between gap-2 p-2 rounded-lg bg-slate-50 border border-slate-200/80">
                                                                <a href="<?= htmlspecialchars($dk['file_path']) ?>" target="_blank"
                                                                   class="font-bold text-[#8f0909] hover:underline truncate">
                                                                    <?= htmlspecialchars($dk['jenis_dokumen']) ?> &#8599;
                                                                </a>
                                                                <div class="flex items-center gap-1.5 flex-shrink-0">
                                                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold <?= $dk['status_verifikasi'] === 'Valid' ? 'bg-emerald-100 text-emerald-700' : ($dk['status_verifikasi'] === 'Tidak Valid' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') ?>">
                                                                        <?= htmlspecialchars($dk['status_verifikasi']) ?>
                                                                    </span>
                                                                    <?php if ($admin_mode && $dk['status_verifikasi'] === 'Pending'): ?>
                                                                            <form method="POST" class="inline-flex gap-1">
                                                                                <input type="hidden" name="aksi" value="verifikasi_dokumen">
                                                                                <input type="hidden" name="id_dokumen" value="<?= $dk['id_dokumen'] ?>">
                                                                                <button type="submit" name="status_verifikasi" value="Valid"
                                                                                        class="px-2 py-0.5 rounded bg-emerald-600 text-white text-[10px] font-bold hover:bg-emerald-700 cursor-pointer">
                                                                                    Valid
                                                                                </button>
                                                                                <button type="submit" name="status_verifikasi" value="Tidak Valid"
                                                                                        class="px-2 py-0.5 rounded bg-rose-600 text-white text-[10px] font-bold hover:bg-rose-700 cursor-pointer">
                                                                                    Tolak
                                                                                </button>
                                                                            </form>
                                                                    <?php endif; ?>
                                                                </div>
                                                            </div>
                                                    <?php endforeach; ?>
                                                </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Riwayat Persetujuan Berjenjang -->
                                    <div>
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Riwayat Persetujuan Berjenjang</span>
                                        <?php if (empty($riwayat_ap)): ?>
                                                <span class="text-slate-400 italic">Menunggu pemeriksaan petugas</span>
                                        <?php else: ?>
                                                <ul class="space-y-1.5">
                                                    <?php foreach ($riwayat_ap as $ap): ?>
                                                            <li class="p-2 rounded-lg bg-slate-50 border border-slate-200/80 text-[11px]">
                                                                <div class="flex items-center justify-between">
                                                                    <span class="font-bold text-slate-700">
                                                                        Tahap <?= (int) $ap['tahap_approval'] ?> (<?= htmlspecialchars($ap['nama_approver']) ?>)
                                                                    </span>
                                                                    <span class="font-bold <?= $ap['status_keputusan'] === 'Disetujui' ? 'text-emerald-600' : 'text-rose-600' ?>">
                                                                        <?= htmlspecialchars($ap['status_keputusan']) ?>
                                                                    </span>
                                                                </div>
                                                                <?php if (!empty($ap['catatan_approver'])): ?>
                                                                        <p class="text-slate-500 mt-0.5">"<?= htmlspecialchars($ap['catatan_approver']) ?>"</p>
                                                                <?php endif; ?>
                                                            </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- TOMBOL AKSI SESUAI PERAN & STATUS -->
                                <div class="pt-3 border-t border-slate-100">
                                    <?php if (!$admin_mode): ?>
                                            <?php if (in_array($p['status_peminjaman'], ['Menunggu Verifikasi', 'Disetujui'], true)): ?>
                                                    <form method="POST" onsubmit="return confirm('Batalkan pengajuan peminjaman <?= htmlspecialchars($p['kode_booking']) ?>?');">
                                                        <input type="hidden" name="aksi" value="batalkan_peminjaman">
                                                        <input type="hidden" name="id_peminjaman" value="<?= $id_pjm ?>">
                                                        <button type="submit"
                                                                class="w-full py-2 px-3 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 font-bold transition cursor-pointer">
                                                            Batalkan Pengajuan
                                                        </button>
                                                    </form>
                                            <?php endif; ?>
                                    <?php else: ?>
                                            <!-- AKSI ADMIN: APPROVAL BERJENJANG -->
                                            <?php if ($p['status_peminjaman'] === 'Menunggu Verifikasi'): ?>
                                                    <form method="POST" class="space-y-2">
                                                        <input type="hidden" name="aksi" value="proses_approval">
                                                        <input type="hidden" name="id_peminjaman" value="<?= $id_pjm ?>">
                                                        <input type="text" name="catatan_approver" placeholder="Catatan verifikasi/persetujuan (opsional)..."
                                                               class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs">
                                                        <div class="flex flex-wrap gap-1.5">
                                                            <?php if (!$sudah_tahap1): ?>
                                                                    <button type="submit" name="tahap_approval" value="1"
                                                                            onclick="this.form.status_keputusan.value='Disetujui'"
                                                                            class="flex-1 py-1.5 px-2.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white font-bold transition cursor-pointer">
                                                                        Verifikasi Tahap 1
                                                                    </button>
                                                            <?php endif; ?>
                                                            <button type="submit" name="tahap_approval" value="2"
                                                                    onclick="this.form.status_keputusan.value='Disetujui'"
                                                                    class="flex-1 py-1.5 px-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold transition cursor-pointer">
                                                                Setujui Final
                                                            </button>
                                                            <button type="submit" name="tahap_approval" value="<?= $sudah_tahap1 ? '2' : '1' ?>"
                                                                    onclick="this.form.status_keputusan.value='Ditolak'"
                                                                    class="py-1.5 px-3 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold transition cursor-pointer">
                                                                Tolak
                                                            </button>
                                                            <input type="hidden" name="status_keputusan" value="Disetujui">
                                                        </div>
                                                    </form>
                                            <?php elseif ($p['status_peminjaman'] === 'Disetujui'): ?>
                                                    <!-- AKSI ADMIN: SERAH TERIMA PENGAMBILAN -->
                                                    <form method="POST" class="space-y-2">
                                                        <input type="hidden" name="aksi" value="serah_terima_ambil">
                                                        <input type="hidden" name="id_peminjaman" value="<?= $id_pjm ?>">
                                                        <input type="text" name="catatan_berita_acara" placeholder="Catatan serah terima kunci / unit barang..."
                                                               class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs">
                                                        <button type="submit"
                                                                class="w-full py-2 px-3 rounded-xl bg-gradient-to-r from-[#8f0909] to-[#DC0808] hover:from-[#750606] hover:to-[#b80606] text-white font-bold shadow-xs transition cursor-pointer">
                                                            Serah Terima Ambil (Check-Out)
                                                        </button>
                                                    </form>
                                            <?php elseif ($p['status_peminjaman'] === 'Sedang Berlangsung'): ?>
                                                    <!-- AKSI ADMIN: SERAH TERIMA PENGEMBALIAN -->
                                                    <form method="POST" class="space-y-2">
                                                        <input type="hidden" name="aksi" value="serah_terima_kembali">
                                                        <input type="hidden" name="id_peminjaman" value="<?= $id_pjm ?>">
                                                        <div class="grid grid-cols-2 gap-1.5">
                                                            <input type="text" name="kondisi_saat_kembali" value="Baik" placeholder="Kondisi kembali"
                                                                   class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs">
                                                            <input type="text" name="catatan_kembali" placeholder="Catatan pengembalian..."
                                                                   class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs">
                                                        </div>
                                                        <button type="submit"
                                                                class="w-full py-2 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-xs transition cursor-pointer">
                                                            Catat Pengembalian (Check-In)
                                                        </button>
                                                    </form>
                                            <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
            <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
function toggleFormPinjam() {
    const panel = document.getElementById('panelFormPinjam');
    if (panel) {
        panel.classList.toggle('hidden');
        if (!panel.classList.contains('hidden')) {
            panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
}

function filterUnitChecklist() {
    const q = (document.getElementById('filterUnitInput')?.value || '').toLowerCase();
    document.querySelectorAll('.unit-item').forEach(item => {
        const hay = item.getAttribute('data-search') || '';
        item.style.display = hay.includes(q) ? 'flex' : 'none';
    });
}

const selJk = document.getElementById('selectJenisKegiatan');
const badgeDok = document.getElementById('badgeWajibDok');
if (selJk && badgeDok) {
    const syncWajibDok = () => {
        const opt = selJk.options[selJk.selectedIndex];
        const wajib = opt?.getAttribute('data-wajib') === '1';
        badgeDok.textContent = wajib ? 'Wajib diunggah' : 'Opsional';
        badgeDok.className = wajib
            ? 'ml-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-red-100 text-[#8f0909]'
            : 'ml-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600';
    };
    selJk.addEventListener('change', syncWajibDok);
    syncWajibDok();
}
</script>

<?php include 'includes/footer.php'; ?>