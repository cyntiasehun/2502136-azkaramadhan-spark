<?php
require_once 'includes/auth_check.php';
date_default_timezone_set('Asia/Jakarta');
$pdo->exec("SET time_zone = '+07:00'");

$page_title = 'Ubah Kata Sandi';

$pesan_sukses = '';
$pesan_error  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password_lama       = $_POST['password_lama'] ?? '';
    $password_baru       = $_POST['password_baru'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

    $stmt = $pdo->prepare("SELECT password_hash FROM pengguna WHERE id_pengguna = ? LIMIT 1");
    $stmt->execute([$id_user_login]);
    $akun = $stmt->fetch();

    if (!$akun || !password_verify($password_lama, $akun['password_hash'])) {
        $pesan_error = 'Kata sandi saat ini yang Anda masukkan tidak sesuai.';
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

<div class="max-w-2xl mx-auto">
    <!-- NOTIFIKASI SUKSES / ERROR -->
    <?php if ($pesan_sukses): ?>
        <div class="mb-5 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-start gap-3 shadow-xs">
            <svg class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div>
                <p class="font-bold">Berhasil Diperbarui</p>
                <p class="text-xs mt-0.5"><?= htmlspecialchars($pesan_sukses) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($pesan_error): ?>
        <div class="mb-5 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-start gap-3 shadow-xs">
            <svg class="w-5 h-5 text-[#DC0808] flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div>
                <p class="font-bold">Perubahan Gagal</p>
                <p class="text-xs mt-0.5"><?= htmlspecialchars($pesan_error) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <!-- KARTU UTAMA UBAH KATA SANDI -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <!-- Header Gradien Merah Crimson SPARK -->
        <div class="px-6 py-5 bg-gradient-to-r from-[#8f0909] via-[#a30c0c] to-[#DC0808] border-b border-[#6e0606] text-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-black/25 border border-white/15 flex items-center justify-center text-[#FBBF24] flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </div>
                <div>
                    <span class="inline-block text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-black/25 text-[#FBBF24] border border-white/15 mb-1">
                        Keamanan Akun
                    </span>
                    <h3 class="text-base font-extrabold text-white leading-tight">Ubah Kata Sandi</h3>
                    <p class="text-xs text-white/80 mt-0.5">Perbarui kata sandi akun SPARK Anda secara berkala.</p>
                </div>
            </div>
        </div>

        <!-- Ringkasan Identitas Akun yang Sedang Login -->
        <div class="px-6 py-4 bg-rose-50/45 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div>
                <span class="text-slate-400 block text-[11px]">Pemilik Akun</span>
                <span class="font-extrabold text-slate-800 text-sm"><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? '-') ?></span>
                <?php if (!empty($_SESSION['username'])): ?>
                    <span class="text-[#8f0909] font-bold ml-1">(@<?= htmlspecialchars($_SESSION['username']) ?>)</span>
                <?php endif; ?>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 font-mono font-semibold text-slate-700">
                    <?= htmlspecialchars($_SESSION['nim_nip'] ?? '-') ?>
                </span>
                <?php if (!empty($_SESSION['nama_role'])): ?>
                    <span class="px-2.5 py-1 rounded-full bg-rose-100 text-[#8f0909] border border-rose-200 font-bold text-[11px]">
                        <?= htmlspecialchars($_SESSION['nama_role']) ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Form Ubah Kata Sandi -->
        <form method="POST" class="p-6 sm:p-7 space-y-5 text-xs">
            <!-- Kata Sandi Saat Ini -->
            <div>
                <label for="password_lama" class="block font-bold text-slate-700 mb-1.5">
                    Kata Sandi Saat Ini <span class="text-[#DC0808]">*</span>
                </label>
                <div class="relative">
                    <input type="password" id="password_lama" name="password_lama" required
                           placeholder="Masukkan kata sandi lama Anda"
                           class="w-full pl-4 pr-11 py-2.5 rounded-xl border border-slate-300 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#DC0808]/20 focus:border-[#DC0808] transition">
                    <button type="button" onclick="toggleVisibilitasSandi('password_lama', this)"
                            title="Lihat / Sembunyikan Kata Sandi"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-[#8f0909] p-1 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                    </button>
                </div>
                <p class="text-[11px] text-slate-400 mt-1.5">
                    Belum pernah diganti? Kata sandi bawaan adalah gabungan <strong>2 digit awal + 3 digit akhir NIM/NIP</strong>.
                </p>
            </div>

            <div class="border-t border-slate-100 pt-4 space-y-4">
                <!-- Kata Sandi Baru -->
                <div>
                    <label for="password_baru" class="block font-bold text-slate-700 mb-1.5">
                        Kata Sandi Baru <span class="text-[#DC0808]">*</span>
                    </label>
                    <div class="relative">
                        <input type="password" id="password_baru" name="password_baru" required minlength="5"
                               oninput="cekValidasiSandi()"
                               placeholder="Minimal 5 karakter"
                               class="w-full pl-4 pr-11 py-2.5 rounded-xl border border-slate-300 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#DC0808]/20 focus:border-[#DC0808] transition">
                        <button type="button" onclick="toggleVisibilitasSandi('password_baru', this)"
                                title="Lihat / Sembunyikan Kata Sandi"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-[#8f0909] p-1 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Ulangi Kata Sandi Baru -->
                <div>
                    <label for="konfirmasi_password" class="block font-bold text-slate-700 mb-1.5">
                        Ulangi Kata Sandi Baru <span class="text-[#DC0808]">*</span>
                    </label>
                    <div class="relative">
                        <input type="password" id="konfirmasi_password" name="konfirmasi_password" required minlength="5"
                               oninput="cekValidasiSandi()"
                               placeholder="Ketik ulang kata sandi baru"
                               class="w-full pl-4 pr-11 py-2.5 rounded-xl border border-slate-300 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#DC0808]/20 focus:border-[#DC0808] transition">
                        <button type="button" onclick="toggleVisibilitasSandi('konfirmasi_password', this)"
                                title="Lihat / Sembunyikan Kata Sandi"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-[#8f0909] p-1 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Indikator Syarat Sandi Real-Time -->
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex flex-wrap items-center gap-4 text-[11px]">
                    <span id="syaratPanjang" class="inline-flex items-center gap-1.5 font-semibold text-slate-400 transition">
                        <span class="w-2 h-2 rounded-full bg-slate-300" id="dotPanjang"></span>
                        Minimal 5 karakter
                    </span>
                    <span id="syaratCocok" class="inline-flex items-center gap-1.5 font-semibold text-slate-400 transition">
                        <span class="w-2 h-2 rounded-full bg-slate-300" id="dotCocok"></span>
                        Konfirmasi sandi cocok
                    </span>
                </div>
            </div>

            <!-- Tombol Aksi -->
            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <a href="index.php"
                   class="px-4 py-2.5 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-100 font-bold text-xs transition">
                    Batal
                </a>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-[#8f0909] to-[#DC0808] hover:from-[#750606] hover:to-[#b80606] text-white font-bold text-xs shadow-sm transition cursor-pointer">
                    Simpan Kata Sandi Baru
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleVisibilitasSandi(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;

    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';
    btn.classList.toggle('text-[#8f0909]', isPassword);
    btn.classList.toggle('text-slate-400', !isPassword);
}

function cekValidasiSandi() {
    const baru = document.getElementById('password_baru')?.value || '';
    const konf = document.getElementById('konfirmasi_password')?.value || '';

    const elPanjang  = document.getElementById('syaratPanjang');
    const dotPanjang = document.getElementById('dotPanjang');
    const elCocok    = document.getElementById('syaratCocok');
    const dotCocok   = document.getElementById('dotCocok');

    const panjangOk = baru.length >= 5;
    elPanjang.className  = `inline-flex items-center gap-1.5 font-semibold transition ${panjangOk ? 'text-emerald-700' : 'text-slate-400'}`;
    dotPanjang.className = `w-2 h-2 rounded-full ${panjangOk ? 'bg-emerald-500' : 'bg-slate-300'}`;

    const cocokOk = baru.length > 0 && baru === konf;
    elCocok.className  = `inline-flex items-center gap-1.5 font-semibold transition ${cocokOk ? 'text-emerald-700' : 'text-slate-400'}`;
    dotCocok.className = `w-2 h-2 rounded-full ${cocokOk ? 'bg-emerald-500' : 'bg-slate-300'}`;
}
</script>

<?php include 'includes/footer.php'; ?>