<?php
$page_title = $page_title ?? 'Dashboard SPARK';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> — SPARK</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
    </style>
</head>

<body class="bg-[#F8FAFC] text-slate-800 antialiased overflow-hidden">
    <div class="h-screen flex overflow-hidden">
        <?php include __DIR__ . '/sidebar.php'; ?>

        <!-- Area Kanan (Header + Konten Utama) -->
        <div class="flex-1 flex flex-col min-w-0 h-full overflow-y-auto">
            <!-- Top Navbar (#EB4B28 sejajar tinggi h-[74px] dengan Sidebar) -->
            <header
                class="h-[74px] bg-[#EB4B28] border-b border-[#d43d1c] text-white px-4 sm:px-6 lg:px-8 flex items-center justify-between sticky top-0 z-20 flex-shrink-0 shadow-xs">
                <div class="flex items-center gap-3 min-w-0">
                    <!-- Tombol Hamburger Mobile -->
                    <button id="btnSidebarMobile" type="button" aria-label="Buka menu"
                        class="md:hidden p-2 rounded-xl border border-white/25 bg-white/10 text-white hover:bg-white/20 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <div class="min-w-0">
                        <h2 class="text-base sm:text-lg font-extrabold text-white tracking-tight truncate">
                            <?= htmlspecialchars($page_title) ?>
                        </h2>
                        <p class="text-[11px] text-white/85 hidden sm:block truncate">
                            Smart Portal for Asset Reservation &amp; Keeping
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 sm:gap-3.5 flex-shrink-0">
                    <!-- Dropdown Lonceng Notifikasi -->
                    <div class="relative">
                        <button id="btnNotif" type="button" aria-label="Notifikasi"
                            class="relative p-2.5 rounded-xl border border-white/25 bg-white/12 text-white hover:bg-white/22 focus:outline-none transition">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" stroke-width="2"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            <?php if ($jumlah_notif_baru > 0): ?>
                                <span
                                    class="absolute -top-1.5 -right-1.5 px-1.5 py-0.5 bg-[#FBBF24] text-[#730505] text-[10px] font-extrabold rounded-full shadow-xs leading-none">
                                    <?= $jumlah_notif_baru ?>
                                </span>
                            <?php endif; ?>
                        </button>

                        <div id="menuNotif"
                            class="hidden absolute right-0 mt-2.5 w-80 sm:w-96 bg-white text-slate-800 rounded-2xl shadow-[0_18px_45px_rgba(15,23,42,0.18)] border border-slate-200 overflow-hidden z-30">
                            <div
                                class="px-4 py-3 bg-gradient-to-r from-[#8f0909] to-[#730505] text-white text-xs font-bold flex items-center justify-between">
                                <span class="flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-[#FBBF24]"></span>
                                    Notifikasi (<?= $jumlah_notif_baru ?> Baru)
                                </span>
                                <?php if ($jumlah_notif_baru > 0): ?>
                                    <a href="baca_notifikasi.php?aksi=baca_semua"
                                        class="text-[11px] font-semibold text-[#FBBF24] hover:text-white underline">
                                        Tandai semua dibaca
                                    </a>
                                <?php endif; ?>
                            </div>

                            <div class="divide-y divide-slate-100 max-h-80 overflow-y-auto">
                                <?php if (empty($daftar_notif)): ?>
                                    <p class="p-5 text-xs text-slate-400 text-center">Belum ada notifikasi baru.</p>
                                <?php else: ?>
                                    <?php foreach ($daftar_notif as $n): ?>
                                        <a href="baca_notifikasi.php?aksi=baca_satu&id=<?= $n['id_notifikasi'] ?>"
                                            class="block p-3.5 text-xs transition hover:bg-slate-50 <?= $n['is_read'] ? 'bg-white' : 'bg-red-50/50' ?>">
                                            <div class="flex justify-between items-start gap-2 mb-1">
                                                <span class="font-bold text-slate-800 flex items-center gap-1.5">
                                                    <?php if (!$n['is_read']): ?>
                                                        <span class="w-2 h-2 rounded-full bg-[#DC0808] flex-shrink-0"></span>
                                                    <?php endif; ?>
                                                    <?= htmlspecialchars($n['judul']) ?>
                                                </span>
                                                <span
                                                    class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 flex-shrink-0">
                                                    <?= htmlspecialchars($n['kategori_notif']) ?>
                                                </span>
                                            </div>
                                            <p class="text-slate-600 leading-relaxed"><?= htmlspecialchars($n['pesan']) ?></p>
                                            <p class="text-[10px] text-slate-400 mt-1.5">
                                                <?= date('d M Y H:i', strtotime($n['created_at'])) ?>
                                                <?= $n['is_read'] ? '&bull; Sudah dibaca' : '&bull; <span class="text-[#DC0808] font-bold">Klik untuk membaca</span>' ?>
                                            </p>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>

                            <a href="notifikasi.php"
                                class="block py-2.5 text-center text-xs font-bold text-[#DC0808] bg-slate-50 hover:bg-red-50/60 border-t border-slate-200 transition">
                                Lihat Semua Notifikasi &rarr;
                            </a>
                        </div>
                    </div>

                    <!-- Tombol Ubah Sandi & Keluar -->
                    <div class="flex items-center gap-2 pl-2.5 sm:pl-3.5 border-l border-white/25">
                        <a href="ubah_password.php" title="Ubah Kata Sandi"
                            class="px-3.5 py-2 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-full transition flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-white/90" fill="none" stroke="currentColor" stroke-width="2"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                            </svg>
                            <span class="hidden sm:inline">Ubah Sandi</span>
                        </a>

                        <a href="logout.php"
                            class="px-3.5 py-2 text-xs font-bold text-[#8f0909] bg-white hover:bg-amber-50 rounded-full shadow-xs transition flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-[#DC0808]" fill="none" stroke="currentColor" stroke-width="2.2"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                            <span>Keluar</span>
                        </a>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">