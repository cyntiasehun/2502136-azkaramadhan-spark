<?php
$current_page = basename($_SERVER['PHP_SELF']);
function navClass(string $file, string $current): string
{
    return $file === $current
        ? 'bg-indigo-600 text-white font-semibold shadow-sm'
        : 'text-slate-300 hover:bg-slate-800 hover:text-white';
}
?>
<aside class="w-64 bg-slate-900 text-slate-200 flex-shrink-0 hidden md:flex flex-col">
    <div class="px-6 py-5 border-b border-slate-800 flex items-center gap-3">
        <div class="w-9 h-9 rounded-lg bg-indigo-600 flex items-center justify-center font-bold text-white">
            S
        </div>
        <div>
            <span class="text-lg font-bold text-white tracking-wide block leading-none">SPARK</span>
            <span class="text-[11px] text-slate-400">Asset &amp; Sarpras Portal</span>
        </div>
    </div>

    <nav class="flex-1 px-4 py-5 space-y-6 text-sm overflow-y-auto">
        <div>
            <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-2">Menu Utama</p>
            <div class="space-y-1">
                <a href="index.php"
                    class="block px-3 py-2.5 rounded-lg transition <?= navClass('index.php', $current_page) ?>">
                    Dashboard
                </a>
                <a href="katalog_aset.php"
                    class="block px-3 py-2.5 rounded-lg transition <?= navClass('katalog_aset.php', $current_page) ?>">
                    Katalog Ruangan &amp; Barang
                </a>
            </div>
        </div>

        <div>
            <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-2">Layanan &amp;
                Transaksi</p>
            <div class="space-y-1">
                <a href="peminjaman.php"
                    class="block px-3 py-2.5 rounded-lg transition <?= navClass('peminjaman.php', $current_page) ?>">
                    <?= isAdmin() ? 'Kelola Peminjaman' : 'Peminjaman Saya' ?>
                </a>
                <a href="pengaduan.php"
                    class="block px-3 py-2.5 rounded-lg transition <?= navClass('pengaduan.php', $current_page) ?>">
                    <?= isAdmin() ? 'Helpdesk Pengaduan' : 'Pengaduan Fasilitas' ?>
                </a>
            </div>
        </div>

        <?php if (isAdmin()): ?>
            <div>
                <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-2">Administrasi Sarpras
                </p>
                <div class="space-y-1">
                    <a href="pengguna.php"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium <?= basename($_SERVER['PHP_SELF']) === 'pengguna.php' ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        <span>Manajemen Akun</span>
                    </a>
                    <a href="master_aset.php"
                        class="block px-3 py-2.5 rounded-lg transition <?= navClass('master_aset.php', $current_page) ?>">
                        Master Ruangan &amp; Unit
                    </a>
                    <a href="kerusakan.php"
                        class="block px-3 py-2.5 rounded-lg transition <?= navClass('kerusakan.php', $current_page) ?>">
                        Kerusakan &amp; Perbaikan
                    </a>
                    <a href="sanksi.php"
                        class="block px-3 py-2.5 rounded-lg transition <?= navClass('sanksi.php', $current_page) ?>">
                        Pelanggaran &amp; Sanksi
                    </a>
                    <a href="laporan.php"
                        class="block px-3 py-2.5 rounded-lg transition <?= navClass('laporan.php', $current_page) ?>">
                        Laporan Analitik
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </nav>

    <div class="p-4 border-t border-slate-800 text-xs text-slate-400">
        NIM/NIP: <span class="text-slate-200 font-medium"><?= htmlspecialchars($_SESSION['nim_nip']) ?></span>
    </div>
</aside>