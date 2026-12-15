<?php
require_once 'includes/auth_check.php';
$page_title = 'Pusat Notifikasi';

$filter = $_GET['filter'] ?? 'semua';

if ($filter === 'belum_dibaca') {
    $stmt = $pdo->prepare("
        SELECT * FROM notifikasi
        WHERE id_pengguna = ? AND is_read = 0
        ORDER BY created_at DESC
    ");
} else {
    $stmt = $pdo->prepare("
        SELECT * FROM notifikasi
        WHERE id_pengguna = ?
        ORDER BY is_read ASC, created_at DESC
    ");
}
$stmt->execute([$id_user_login]);
$semua_notif = $stmt->fetchAll();

function badgeKategoriNotif(string $kat): string
{
    return match ($kat) {
        'Peminjaman' => 'bg-indigo-100 text-indigo-700',
        'Pengaduan' => 'bg-sky-100 text-sky-700',
        'Kerusakan' => 'bg-amber-100 text-amber-700',
        'Sanksi' => 'bg-rose-100 text-rose-700',
        default => 'bg-slate-100 text-slate-700',
    };
}

include 'includes/header.php';
?>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap gap-3 items-center justify-between">
        <div class="flex items-center gap-2 text-xs">
            <a href="notifikasi.php?filter=semua"
                class="px-3 py-1.5 rounded-lg font-semibold transition <?= $filter !== 'belum_dibaca' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                Semua Notifikasi
            </a>
            <a href="notifikasi.php?filter=belum_dibaca"
                class="px-3 py-1.5 rounded-lg font-semibold transition <?= $filter === 'belum_dibaca' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                Belum Dibaca (
                <?= $jumlah_notif_baru ?>)
            </a>
        </div>

        <?php if ($jumlah_notif_baru > 0): ?>
            <a href="baca_notifikasi.php?aksi=baca_semua"
                class="px-3.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-semibold transition">
                &#10003; Tandai Semua Sudah Dibaca
            </a>
        <?php endif; ?>
    </div>

    <div class="divide-y divide-slate-100">
        <?php if (empty($semua_notif)): ?>
            <div class="p-10 text-center text-sm text-slate-400">
                Tidak ada notifikasi pada kategori ini.
            </div>
        <?php else: ?>
            <?php foreach ($semua_notif as $n): ?>
                <div
                    class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition <?= $n['is_read'] ? 'bg-white' : 'bg-indigo-50/60' ?>">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <?php if (!$n['is_read']): ?>
                                <span class="w-2 h-2 rounded-full bg-indigo-600" title="Belum dibaca"></span>
                            <?php endif; ?>
                            <span class="text-sm font-bold text-slate-800">
                                <?= htmlspecialchars($n['judul']) ?>
                            </span>
                            <span
                                class="text-[11px] font-semibold px-2 py-0.5 rounded-full <?= badgeKategoriNotif($n['kategori_notif']) ?>">
                                <?= htmlspecialchars($n['kategori_notif']) ?>
                            </span>
                            <span class="text-xs text-slate-400">
                                &bull;
                                <?= date('d M Y, H:i', strtotime($n['created_at'])) ?>
                            </span>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            <?= htmlspecialchars($n['pesan']) ?>
                        </p>
                    </div>

                    <div class="flex items-center gap-2 flex-shrink-0">
                        <?php if (!$n['is_read']): ?>
                            <a href="baca_notifikasi.php?aksi=baca_satu&id=<?= $n['id_notifikasi'] ?>&stay=1"
                                class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-xs font-medium transition">
                                Tandai Dibaca
                            </a>
                        <?php endif; ?>
                        <a href="baca_notifikasi.php?aksi=baca_satu&id=<?= $n['id_notifikasi'] ?>"
                            class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold transition">
                            Buka Detail &rarr;
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>