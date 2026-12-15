<?php
require_once 'includes/auth_check.php';
wajibAdmin();
$page_title = 'Manajemen Pengguna & Hak Akses';

$pesan_sukses = '';
$pesan_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'tambah_pengguna') {
            $nim_nip = trim($_POST['nim_nip'] ?? '');
            $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
            $email_kampus = trim($_POST['email_kampus'] ?? '');
            $no_hp = trim($_POST['no_hp'] ?? '');
            $username = strtolower(trim($_POST['username'] ?? ''));
            $password_form = trim($_POST['password'] ?? '');
            $roles_dipilih = $_POST['roles'] ?? [];

            // Jika kolom kata sandi dikosongkan, otomatis pakai 2 digit awal + 3 digit akhir NIM/NIP
            $sandi_awal = $password_form !== ''
                ? $password_form
                : (substr($nim_nip, 0, 2) . substr($nim_nip, -3));

            if (empty($roles_dipilih)) {
                $pesan_error = 'Pilih minimal satu peran (role) untuk pengguna baru.';
            } elseif (strlen($nim_nip) < 5) {
                $pesan_error = 'NIM/NIP minimal terdiri dari 5 digit.';
            } elseif (strlen($sandi_awal) < 5) {
                $pesan_error = 'Kata sandi minimal 5 karakter.';
            } else {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    INSERT INTO pengguna (nim_nip, nama_lengkap, email_kampus, username, password_hash, no_hp, status_akun)
                    VALUES (?, ?, ?, ?, ?, ?, 'Aktif')
                ");
                $stmt->execute([
                    $nim_nip,
                    $nama_lengkap,
                    $email_kampus,
                    $username,
                    password_hash($sandi_awal, PASSWORD_DEFAULT),
                    $no_hp !== '' ? $no_hp : null
                ]);
                $id_baru = (int) $pdo->lastInsertId();

                $stmtRole = $pdo->prepare("
                    INSERT INTO pengguna_role (id_pengguna, id_role, tanggal_ditetapkan)
                    VALUES (?, ?, CURDATE())
                ");
                foreach ($roles_dipilih as $id_r) {
                    $stmtRole->execute([$id_baru, (int) $id_r]);
                }

                $pdo->commit();
                $pesan_sukses = "Akun baru <strong>" . htmlspecialchars($username) . "</strong> berhasil dibuat dengan kata sandi awal: <code class='bg-emerald-100 px-1.5 py-0.5 rounded font-bold'>" . htmlspecialchars($sandi_awal) . "</code>.";
            }
        } elseif ($aksi === 'ubah_status_akun') {
            $id_target = (int) $_POST['id_pengguna'];
            $status_baru = $_POST['status_akun'];

            if ($id_target === (int) $id_user_login && $status_baru !== 'Aktif') {
                $pesan_error = 'Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang login.';
            } else {
                $stmt = $pdo->prepare("UPDATE pengguna SET status_akun = ? WHERE id_pengguna = ?");
                $stmt->execute([$status_baru, $id_target]);
                $pesan_sukses = "Status akun pengguna berhasil diperbarui menjadi <strong>" . htmlspecialchars($status_baru) . "</strong>.";
            }
        } elseif ($aksi === 'reset_password') {
            $id_target = (int) $_POST['id_pengguna'];
            $password_baru = $_POST['password_baru'] ?? '';

            if (strlen($password_baru) < 5) {
                $pesan_error = 'Kata sandi baru minimal 5 karakter.';
            } else {
                $stmt = $pdo->prepare("UPDATE pengguna SET password_hash = ? WHERE id_pengguna = ?");
                $stmt->execute([password_hash($password_baru, PASSWORD_DEFAULT), $id_target]);
                $pesan_sukses = 'Kata sandi pengguna berhasil direset.';
            }
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $pesan_error = 'Kesalahan database (pastikan NIM/NIP, Email, dan Username unik): ' . $e->getMessage();
    }
}

$semua_role = $pdo->query("SELECT * FROM role ORDER BY level_akses DESC, id_role ASC")->fetchAll();

// Ambil seluruh pengguna beserta daftar role (M:N pengguna_role)
$daftar_pengguna = $pdo->query("
    SELECT pg.*,
           GROUP_CONCAT(CONCAT(r.nama_role, ' [', r.level_akses, ']') ORDER BY r.id_role SEPARATOR ', ') AS daftar_role
    FROM pengguna pg
    LEFT JOIN pengguna_role pr ON pg.id_pengguna = pr.id_pengguna
    LEFT JOIN role r ON pr.id_role = r.id_role
    GROUP BY pg.id_pengguna
    ORDER BY pg.id_pengguna DESC
")->fetchAll();

// Ambil 15 log autentikasi terakhir dari riwayat_login
$log_login = $pdo->query("
    SELECT rl.*, pg.username, pg.nama_lengkap
    FROM riwayat_login rl
    LEFT JOIN pengguna pg ON rl.id_pengguna = pg.id_pengguna
    ORDER BY rl.waktu_login DESC
    LIMIT 15
")->fetchAll();

include 'includes/header.php';
?>

<?php if ($pesan_sukses): ?>
    <div class="mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm"><?= $pesan_sukses ?>
    </div>
<?php endif; ?>
<?php if ($pesan_error): ?>
    <div class="mb-5 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
        <?= htmlspecialchars($pesan_error) ?>
    </div>
<?php endif; ?>

<!-- FORM TAMBAH AKUN BARU (ADMIN / USER) -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 mb-8">
    <h3 class="font-bold text-slate-800 text-base mb-1">Tambah Akun Pengguna / Petugas Baru</h3>
    <p class="text-xs text-slate-500 mb-4">Mendukung multi-role RBAC. Kosongkan kata sandi awal untuk memakai pola
        otomatis (2 digit awal + 3 digit akhir NIM/NIP).</p>

    <form method="POST" class="space-y-4 text-xs">
        <input type="hidden" name="aksi" value="tambah_pengguna">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">NIM / NIP *</label>
                <input type="text" name="nim_nip" required minlength="5" placeholder="198801012015041001"
                    class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                <input type="text" name="nama_lengkap" required placeholder="Nama lengkap & gelar"
                    class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Email Kampus *</label>
                <input type="email" name="email_kampus" required placeholder="petugas@kampus.ac.id"
                    class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">No. HP</label>
                <input type="text" name="no_hp" placeholder="0812xxxxxxxx"
                    class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-start">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Username *</label>
                <input type="text" name="username" required placeholder="laboran_jaringan"
                    class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Kata Sandi Awal (Opsional)</label>
                <input type="text" name="password" minlength="5" placeholder="Otomatis: 2 awal + 3 akhir NIM/NIP"
                    class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1.5">Penugasan Role (Bisa Lebih dari Satu) *</label>
                <div class="flex flex-wrap gap-2">
                    <?php foreach ($semua_role as $rl): ?>
                        <label
                            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 cursor-pointer hover:bg-indigo-50">
                            <input type="checkbox" name="roles[]" value="<?= $rl['id_role'] ?>"
                                class="rounded text-indigo-600">
                            <span class="font-medium text-slate-700"><?= htmlspecialchars($rl['nama_role']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="pt-1">
            <button type="submit"
                class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-lg transition">
                + Simpan Akun Pengguna
            </button>
        </div>
    </form>
</div>

<!-- TABEL DAFTAR PENGGUNA -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden mb-8">
    <div class="px-5 py-4 border-b border-slate-200">
        <h3 class="font-bold text-slate-800 text-sm">Daftar Akun Terdaftar (<?= count($daftar_pengguna) ?> Pengguna)
        </h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Identitas &amp; Username</th>
                    <th class="px-4 py-3">Peran (RBAC)</th>
                    <th class="px-4 py-3">Terakhir Login</th>
                    <th class="px-4 py-3">Status Akun</th>
                    <th class="px-4 py-3">Reset Sandi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($daftar_pengguna as $pg): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <p class="font-bold text-slate-800"><?= htmlspecialchars($pg['nama_lengkap']) ?></p>
                            <p class="text-slate-500">@<?= htmlspecialchars($pg['username']) ?> &bull;
                                <?= htmlspecialchars($pg['nim_nip']) ?>
                            </p>
                            <p class="text-slate-400"><?= htmlspecialchars($pg['email_kampus']) ?></p>
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2.5 py-1 rounded-md bg-indigo-50 text-indigo-700 font-semibold">
                                <?= htmlspecialchars($pg['daftar_role'] ?? 'Belum ada role') ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-slate-600">
                            <?= $pg['terakhir_login'] ? date('d M Y H:i', strtotime($pg['terakhir_login'])) : 'Belum pernah' ?>
                        </td>
                        <td class="px-4 py-3">
                            <form method="POST" class="flex items-center gap-1.5">
                                <input type="hidden" name="aksi" value="ubah_status_akun">
                                <input type="hidden" name="id_pengguna" value="<?= $pg['id_pengguna'] ?>">
                                <select name="status_akun"
                                    class="px-2 py-1 rounded border border-slate-300 bg-white text-xs">
                                    <?php foreach (['Aktif', 'Nonaktif', 'Suspended'] as $st): ?>
                                        <option value="<?= $st ?>" <?= $pg['status_akun'] === $st ? 'selected' : '' ?>><?= $st ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit"
                                    class="px-2.5 py-1 bg-slate-800 hover:bg-slate-900 text-white rounded font-semibold">
                                    Simpan
                                </button>
                            </form>
                        </td>
                        <td class="px-4 py-3">
                            <form method="POST" class="flex items-center gap-1.5">
                                <input type="hidden" name="aksi" value="reset_password">
                                <input type="hidden" name="id_pengguna" value="<?= $pg['id_pengguna'] ?>">
                                <input type="password" name="password_baru" required minlength="5"
                                    placeholder="Min. 5 karakter"
                                    class="w-28 px-2 py-1 rounded border border-slate-300 text-xs">
                                <button type="submit"
                                    class="px-2.5 py-1 bg-amber-600 hover:bg-amber-700 text-white rounded font-semibold">
                                    Reset
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- TABEL AUDIT RIWAYAT LOGIN -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200">
        <h3 class="font-bold text-slate-800 text-sm">Log Audit Autentikasi Terbaru (`riwayat_login`)</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Waktu Login</th>
                    <th class="px-4 py-3">Pengguna</th>
                    <th class="px-4 py-3">IP Address</th>
                    <th class="px-4 py-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($log_login as $lg): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-2.5 text-slate-600"><?= date('d M Y H:i:s', strtotime($lg['waktu_login'])) ?>
                        </td>
                        <td class="px-4 py-2.5 font-semibold text-slate-800">
                            <?= $lg['username'] ? htmlspecialchars($lg['nama_lengkap'] . ' (@' . $lg['username'] . ')') : '<span class="text-slate-400 italic">Username tidak dikenal</span>' ?>
                        </td>
                        <td class="px-4 py-2.5 font-mono text-slate-600"><?= htmlspecialchars($lg['ip_address'] ?? '-') ?>
                        </td>
                        <td class="px-4 py-2.5">
                            <span
                                class="px-2.5 py-0.5 rounded-full font-medium <?= $lg['status_login'] === 'Berhasil' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' ?>">
                                <?= htmlspecialchars($lg['status_login']) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>