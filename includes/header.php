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
</head>

<body class="bg-slate-50 text-slate-800 antialiased">
    <div class="min-h-screen flex">
        <?php include __DIR__ . '/sidebar.php'; ?>

        <div class="flex-1 flex flex-col min-w-0">
            <!-- Top Navbar -->
            <header
                class="bg-white border-b border-slate-200 px-10 py-3.5 flex items-center justify-between sticky top-0 z-20">
                <div>
                    <h2 class="text-lg font-bold text-slate-800"><?= htmlspecialchars($page_title) ?></h2>
                    <p class="text-xs text-slate-500">Sistem Informasi Sarana, Inventaris, &amp; Pengaduan Program Studi
                    </p>
                </div>

                <div class="flex items-center gap-4">
                    <!-- Dropdown Lonceng Notifikasi -->
                    <div class="relative">
                        <button id="btnNotif" type="button"
                            class="relative p-2 rounded-lg text-slate-600 hover:bg-slate-100 focus:outline-none">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            <?php if ($jumlah_notif_baru > 0): ?>
                                <span
                                    class="absolute -top-0.5 -right-0.5 px-1.5 py-0.2 bg-rose-600 text-white text-[10px] font-bold rounded-full">
                                    <?= $jumlah_notif_baru ?>
                                </span>
                            <?php endif; ?>
                        </button>

                        <div id="menuNotif"
                            class="hidden absolute right-0 mt-2 w-80 bg-white rounded-xl shadow-xl border border-slate-200 overflow-hidden z-30">
                            <div class="px-4 py-2.5 bg-slate-900 text-white text-xs font-semibold flex justify-between">
                                <span>Notifikasi Terbaru</span>
                                <span><?= $jumlah_notif_baru ?> Belum Dibaca</span>
                            </div>
                            <div class="divide-y divide-slate-100 max-h-72 overflow-y-auto">
                                <?php if (empty($daftar_notif)): ?>
                                    <p class="p-4 text-xs text-slate-500 text-center">Belum ada notifikasi.</p>
                                <?php else: ?>
                                    <?php foreach ($daftar_notif as $n): ?>
                                        <div class="p-3 text-xs <?= $n['is_read'] ? 'bg-white' : 'bg-indigo-50/60' ?>">
                                            <div class="flex justify-between items-center mb-1">
                                                <span
                                                    class="font-semibold text-slate-800"><?= htmlspecialchars($n['judul']) ?></span>
                                                <span
                                                    class="text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-600"><?= htmlspecialchars($n['kategori_notif']) ?></span>
                                            </div>
                                            <p class="text-slate-600 leading-relaxed"><?= htmlspecialchars($n['pesan']) ?></p>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Info Pengguna & Badge Role -->
                    <div class="flex items-center gap-3 pl-3 border-l border-slate-200">
                        <div class="text-right hidden sm:block">
                            <p class="text-sm font-semibold text-slate-800 leading-none">
                                <?= htmlspecialchars($_SESSION['nama_lengkap']) ?>
                            </p>
                            <span
                                class="inline-block mt-1 text-[11px] font-medium px-2 py-0.5 rounded-full <?= isAdmin() ? 'bg-indigo-100 text-indigo-700' : 'bg-emerald-100 text-emerald-700' ?>">
                                <?= htmlspecialchars($_SESSION['nama_role']) ?>
                                (<?= htmlspecialchars($_SESSION['level_akses']) ?>)
                            </span>
                        </div>
                        <a href="logout.php"
                            class="px-3 py-1.5 text-xs font-medium text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-lg border border-rose-200 transition">
                            Keluar
                        </a>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-6 max-w-7xl w-full mx-auto"></main>