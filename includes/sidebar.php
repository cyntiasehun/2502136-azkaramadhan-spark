<?php
$current_page = basename($_SERVER['PHP_SELF']);

function navClass(string $file, string $current): string
{
    return $file === $current
        ? 'bg-white text-[#8f0909] font-bold shadow-md shadow-black/20'
        : 'text-white/85 hover:bg-white/12 hover:text-white font-medium';
}

function iconClass(string $file, string $current): string
{
    return $file === $current
        ? 'text-[#DC0808]'
        : 'text-white/70 group-hover:text-[#FBBF24] transition-colors';
}
?>

<!-- Backdrop Gelap untuk Sidebar Mobile -->
<div id="sidebarBackdrop"
    class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-30 hidden md:hidden transition-opacity"></div>

<!-- Sidebar Utama Dominan Merah Crimson -->
<aside id="appSidebar"
    class="fixed inset-y-0 left-0 z-40 w-64 bg-gradient-to-b from-[#960a0a] via-[#830707] to-[#680404] text-white flex flex-col transform -translate-x-full md:translate-x-0 md:static md:flex-shrink-0 transition-transform duration-200 ease-in-out relative overflow-hidden">

    <!-- Aksen Gelombang Halus di Latar Sidebar -->
    <div class="absolute inset-0 pointer-events-none opacity-25">
        <svg class="w-full h-full object-cover" viewBox="0 0 260 900" fill="none" preserveAspectRatio="none">
            <path d="M-40 180C60 130 170 250 300 200V900H-40V180Z" fill="#b51010" />
            <path d="M-30 580C90 510 180 650 290 590V900H-30V580Z" fill="#4f0202" />
        </svg>
    </div>

    <!-- Header Brand Logo Khas SPARK -->
    <div class="relative z-10 h-[74px] px-5  border-b border-white/15 flex items-center justify-between flex-shrink-0">
        <a href="index.php" class="flex items-center gap-3 group">
            <div
                class="bg-[#DC0808] ring-1 ring-white/30 text-white px-3.5 py-2 rounded-tl-[14px] rounded-br-[14px] rounded-tr-[4px] rounded-bl-[4px] shadow-md shadow-black/25 group-hover:bg-[#b80606] transition">
                <span class="text-base font-extrabold tracking-wider block leading-none">SPARK</span>
            </div>
            <div>
                <span class="text-xs font-extrabold text-white tracking-tight block leading-tight">Portal Sarpras</span>
                <span class="text-[10px] font-semibold text-[#FBBF24] block">Program Studi</span>
            </div>
        </a>

        <!-- Tombol Tutup di Mobile -->
        <button id="closeSidebarMobile" type="button" aria-label="Tutup menu"
            class="md:hidden p-1.5 rounded-lg text-white/75 hover:text-white hover:bg-white/15 transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- Daftar Menu Navigasi -->
    <nav class="relative z-10 flex-1 px-3.5 py-5 space-y-6 text-[13px] overflow-y-auto">
        <!-- MENU UTAMA -->
        <div>
            <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-white/55 mb-2">Menu Utama</p>
            <div class="space-y-1">
                <a href="index.php"
                    class="group flex items-center gap-3 px-3 py-2.5 rounded-xl transition <?= navClass('index.php', $current_page) ?>">
                    <svg class="w-4 h-4 flex-shrink-0 <?= iconClass('index.php', $current_page) ?>" fill="none"
                        stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    <span>Dashboard</span>
                </a>

                <a href="katalog_aset.php"
                    class="group flex items-center gap-3 px-3 py-2.5 rounded-xl transition <?= navClass('katalog_aset.php', $current_page) ?>">
                    <svg class="w-4 h-4 flex-shrink-0 <?= iconClass('katalog_aset.php', $current_page) ?>" fill="none"
                        stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                    </svg>
                    <span>Katalog Ruangan &amp; Barang</span>
                </a>
            </div>
        </div>

        <!-- LAYANAN & TRANSAKSI -->
        <div>
            <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-white/55 mb-2">Layanan &amp; Transaksi
            </p>
            <div class="space-y-1">
                <a href="peminjaman.php"
                    class="group flex items-center gap-3 px-3 py-2.5 rounded-xl transition <?= navClass('peminjaman.php', $current_page) ?>">
                    <svg class="w-4 h-4 flex-shrink-0 <?= iconClass('peminjaman.php', $current_page) ?>" fill="none"
                        stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span><?= isAdmin() ? 'Kelola Peminjaman' : 'Peminjaman Saya' ?></span>
                </a>

                <a href="pengaduan.php"
                    class="group flex items-center gap-3 px-3 py-2.5 rounded-xl transition <?= navClass('pengaduan.php', $current_page) ?>">
                    <svg class="w-4 h-4 flex-shrink-0 <?= iconClass('pengaduan.php', $current_page) ?>" fill="none"
                        stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                    </svg>
                    <span><?= isAdmin() ? 'Helpdesk Pengaduan' : 'Pengaduan Fasilitas' ?></span>
                </a>
            </div>
        </div>

        <!-- ADMINISTRASI SARPRAS (KHUSUS ADMIN) -->
        <?php if (isAdmin()): ?>
            <div>
                <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-white/55 mb-2">Administrasi Sarpras</p>
                <div class="space-y-1">
                    <a href="master_aset.php"
                        class="group flex items-center gap-3 px-3 py-2.5 rounded-xl transition <?= navClass('master_aset.php', $current_page) ?>">
                        <svg class="w-4 h-4 flex-shrink-0 <?= iconClass('master_aset.php', $current_page) ?>" fill="none"
                            stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4" />
                        </svg>
                        <span>Master Ruangan &amp; Unit</span>
                    </a>

                    <a href="kerusakan.php"
                        class="group flex items-center gap-3 px-3 py-2.5 rounded-xl transition <?= navClass('kerusakan.php', $current_page) ?>">
                        <svg class="w-4 h-4 flex-shrink-0 <?= iconClass('kerusakan.php', $current_page) ?>" fill="none"
                            stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>Kerusakan &amp; Perbaikan</span>
                    </a>

                    <a href="sanksi.php"
                        class="group flex items-center gap-3 px-3 py-2.5 rounded-xl transition <?= navClass('sanksi.php', $current_page) ?>">
                        <svg class="w-4 h-4 flex-shrink-0 <?= iconClass('sanksi.php', $current_page) ?>" fill="none"
                            stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <span>Pelanggaran &amp; Sanksi</span>
                    </a>

                    <a href="laporan.php"
                        class="group flex items-center gap-3 px-3 py-2.5 rounded-xl transition <?= navClass('laporan.php', $current_page) ?>">
                        <svg class="w-4 h-4 flex-shrink-0 <?= iconClass('laporan.php', $current_page) ?>" fill="none"
                            stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Laporan Analitik</span>
                    </a>

                    <a href="pengguna.php"
                        class="group flex items-center gap-3 px-3 py-2.5 rounded-xl transition <?= navClass('pengguna.php', $current_page) ?>">
                        <svg class="w-4 h-4 flex-shrink-0 <?= iconClass('pengguna.php', $current_page) ?>" fill="none"
                            stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>Daftar Akun</span>
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </nav>

    <!-- Kartu Identitas NIM/NIP di Bagian Bawah Sidebar -->
    <div class="relative z-10 p-3.5 border-t border-white/15">
        <div class="p-3 rounded-2xl bg-black/25 border border-white/15 text-white">
            <div class="flex items-center justify-between mb-1">
                <span class="text-[10px] font-bold uppercase tracking-wider text-[#FBBF24]">Identitas Aktif</span>
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
            </div>
            <p class="text-xs font-bold tracking-wide truncate"><?= htmlspecialchars($_SESSION['nim_nip']) ?></p>
            <p class="text-[11px] text-white/75 truncate mt-0.5"><?= htmlspecialchars($_SESSION['nama_role']) ?></p>
        </div>
    </div>
</aside>