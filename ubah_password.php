<?php
require_once 'includes/auth_check.php';
$page_title = 'Ubah Kata Sandi';

$pesan_sukses = '';
$pesan_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password_lama = $_POST['password_lama'] ?? '';
    $password_baru = $_POST['password_baru'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

    $stmt = $pdo->prepare("SELECT password_hash FROM pengguna WHERE id_pengguna = ? LIMIT 1");
    $stmt->execute([$id_user_login]);
    $akun = $stmt->fetch();

    if (!$akun || !password_verify($password_lama, $akun['password_hash'])) {
        $pesan_error = 'Kata sandi lama yang Anda masukkan tidak sesuai.';
    } elseif (strlen($password_baru) < 5) {
        $pesan_error = 'Kata sandi baru minimal terdiri dari 5 karakter.';
    } elseif ($password_baru !== $konfirmasi_password) {
        $pesan_error = 'Konfirmasi kata sandi baru tidak cocok.';
    } elseif ($password_baru === $password_lama) {
        $pesan_error = 'Kata sandi baru tidak boleh sama dengan kata sandi lama.';
    } else {
        $hash_baru = password_hash($password_baru, PASSWORD_DEFAULT);
        $stmtUpd = $pdo->prepare("UPDATE pengguna SET password_hash = ? WHERE id_pengguna = ?");
        $stmtUpd->execute([$hash_baru, $id_user_login]);

        $pesan_sukses = 'Kata sandi Anda berhasil diperbarui. Gunakan kata sandi baru saat login berikutnya.';
    }
}

include 'includes/header.php';
?>

<div class="max-w-lg mx-auto">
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

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
        <div class="mb-6 pb-4 border-b border-slate-100">
            <h3 class="text-base font-bold text-slate-800">Pengaturan Keamanan Akun</h3>
            <p class="text-xs text-slate-500 mt-1">
                Akun: <strong><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></strong>
                (<?= htmlspecialchars($_SESSION['nim_nip']) ?>)
            </p>
        </div>

        <form method="POST" class="space-y-4 text-sm">
            <div>
                <label class="block font-semibold text-slate-700 mb-1.5">Kata Sandi Saat Ini *</label>
                <input type="password" name="password_lama" required placeholder="Masukkan kata sandi lama"
                    class="w-full px-4 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1.5">Kata Sandi Baru *</label>
                <input type="password" name="password_baru" required minlength="5" placeholder="Minimal 5 karakter"
                    class="w-full px-4 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1.5">Ulangi Kata Sandi Baru *</label>
                <input type="password" name="konfirmasi_password" required minlength="5"
                    placeholder="Ketik ulang kata sandi baru"
                    class="w-full px-4 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <a href="index.php"
                    class="px-4 py-2.5 rounded-lg border border-slate-300 text-slate-700 font-semibold text-xs hover:bg-slate-50 transition">
                    Batal
                </a>
                <button type="submit"
                    class="px-5 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-xs transition shadow-sm">
                    Simpan Kata Sandi Baru
                </button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>