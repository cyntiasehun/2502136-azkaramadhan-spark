<?php
require_once 'includes/auth_check.php';
$page_title = 'Pusat Notifikasi';

$filter = $_GET['filter'] ?? 'semua';

// Hitung total keseluruhan notifikasi milik user untuk ringkasan header
$stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM notifikasi WHERE id_pengguna = ?");
$stmtTotal->execute([$id_user_login]);
$total_semua_notif   = (int) $stmtTotal->fetchColumn();
$jumlah_sudah_dibaca = max(0, $total_semua_notif - $jumlah_notif_baru);

// Ambil daftar notifikasi sesuai tab filter
if ($filter === 'belum_dibaca') {
    $stmt = $pdo->prepare("
        SELECT * FROM notifikasi
        WHERE id_pengguna = ? AND is_read = 0
        ORDER BY created_at DESC
    ");
} elseif ($filter === 'sudah_dibaca') {
    $stmt = $pdo->prepare("
        SELECT * FROM notifikasi
        WHERE id_pengguna = ? AND is_read = 1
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
        'Peminjaman' => 'bg-red-100 text-[#8f0909] border-red-200',
        'Pengaduan'  => 'bg-sky-100 text-sky-800 border-sky-200',
        'Kerusakan'  => 'bg-amber-100 text-amber-800 border-amber-200',
        'Sanksi'     => 'bg-rose-100 text-rose-800 border-rose-200',
        default      => 'bg-slate-100 text-slate-700 border-slate-200',
    };
}

include 'includes/header.php';
?>

<!-- HERO BANNER PUSAT NOTIFIKASI -->
<div class="mb-6 rounded-2xl p-5 bg-gradient-to-r from-[#8f0909] via-[#a30c0c] to-[#DC0808] border border-[#6e0606] text-white flex flex-col lg:flex-row lg:items-center justify-between gap-4 shadow-xs">
    <div>
        <span class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-black/25 text-[#FBBF24] border border-white/15 mb-1.5">
            Notifikasi Sistem
        </span>
        <h3 class="font-extrabold text-base sm:text-lg text-white">Pusat Notifikasi &amp; Pembaruan Status</h3>
        <p class="text-xs text-white/85 mt-0.5">
            Pantau informasi persetujuan peminjaman, tindak lanjut pengaduan, perbaikan aset, dan status akun Anda.
        </p>
    </div>

    <div class="grid grid-cols-3 gap-2.5 text-center flex-shrink-0">
        <div class="px-3.5 py-2 rounded-xl bg-black/20 border border-white/15">
            <span class="text-base font-extrabold text-[#FBBF24] block leading-tight"><?= $jumlah_notif_baru ?></span>
            <span class="text-[10px] text-white/80 font-semibold">Belum Dibaca</span>
        </div>
        <div class="px-3.5 py-2 rounded-xl bg-black/20 border border-white/15">
            <span class="text-base font-extrabold text-emerald-300 block leading-tight"><?= $jumlah_sudah_dibaca ?></span>
            <span class="text-[10px] text-white/80 font-semibold">Sudah Dibaca</span>
        </div>
        <div class="px-3.5 py-2 rounded-xl bg-black/20 border border-white/15">
            <span class="text-base font-extrabold text-white block leading-tight"><?= $total_semua_notif ?></span>
            <span class="text-[10px] text-white/80 font-semibold">Total Pesan</span>
        </div>
    </div>
</div>

<!-- PANEL FILTER & DAFTAR NOTIFIKASI -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <!-- Bar Filter Tab, Pencarian, & Tombol Tandai Semua -->
    <div class="px-5 py-4 border-b border-slate-200 bg-slate-50/60 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="notifikasi.php?filter=semua"
               class="px-3.5 py-1.5 rounded-xl font-bold transition <?= ($filter !== 'belum_dibaca' && $filter !== 'sudah_dibaca') ? 'bg-gradient-to-r from-[#8f0909] to-[#DC0808] text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-red-50 hover:text-[#8f0909]' ?>">
                Semua (<?= $total_semua_notif ?>)
            </a>
            <a href="notifikasi.php?filter=belum_dibaca"
               class="px-3.5 py-1.5 rounded-xl font-bold transition <?= $filter === 'belum_dibaca' ? 'bg-gradient-to-r from-[#8f0909] to-[#DC0808] text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-red-50 hover:text-[#8f0909]' ?>">
                Belum Dibaca (<?= $jumlah_notif_baru ?>)
            </a>
            <a href="notifikasi.php?filter=sudah_dibaca"
               class="px-3.5 py-1.5 rounded-xl font-bold transition <?= $filter === 'sudah_dibaca' ? 'bg-gradient-to-r from-[#8f0909] to-[#DC0808] text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-red-50 hover:text-[#8f0909]' ?>">
                Sudah Dibaca (<?= $jumlah_sudah_dibaca ?>)
            </a>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center gap-2.5">
            <input type="text" id="cariNotifikasi" onkeyup="filterNotifikasi()"
                   placeholder="Cari judul atau isi notifikasi..."
                   class="px-3.5 py-1.5 rounded-xl border border-slate-300 bg-white text-xs w-full sm:w-60 focus:outline-none focus:ring-2 focus:ring-[#DC0808]">

            <?php if ($jumlah_notif_baru > 0): ?>
                <a href="baca_notifikasi.php?aksi=baca_semua"
                   class="inline-flex items-center justify-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition whitespace-nowrap">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                    Tandai Semua Dibaca
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Daftar Item Notifikasi -->
    <div id="daftarNotifikasi" class="divide-y divide-slate-100">
        <?php if (empty($semua_notif)): ?>
            <div class="p-12 text-center">
                <div class="w-12 h-12 rounded-2xl bg-red-50 text-[#8f0909] border border-red-100 flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                </div>
                <p class="text-sm font-bold text-slate-700">Tidak ada notifikasi</p>
                <p class="text-xs text-slate-400 mt-1">Belum ada pemberitahuan pada filter yang dipilih.</p>
            </div>
        <?php else: ?>
            <?php foreach ($semua_notif as $n): ?>
                <?php $belum_dibaca = !(bool) $n['is_read']; ?>
                <div class="item-notif p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition <?= $belum_dibaca ? 'bg-red-50/45 border-l-4 border-l-[#DC0808] hover:bg-red-50/75' : 'bg-white hover:bg-slate-50/80' ?>">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <?php if ($belum_dibaca): ?>
                                <span class="w-2.5 h-2.5 rounded-full bg-[#DC0808] ring-4 ring-red-100 flex-shrink-0" title="Belum dibaca"></span>
                            <?php endif; ?>

                            <span class="text-sm font-extrabold <?= $belum_dibaca ? 'text-slate-900' : 'text-slate-700' ?>">
                                <?= htmlspecialchars($n['judul']) ?>
                            </span>

                            <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full border <?= badgeKategoriNotif($n['kategori_notif']) ?>">
                                <?= htmlspecialchars($n['kategori_notif']) ?>
                            </span>

                            <span class="text-xs text-slate-400 font-medium">
                                &bull; <?= date('d M Y, H:i', strtotime($n['created_at'])) ?> WIB
                            </span>

                            <?php if (!$belum_dibaca): ?>
                                <span class="text-[11px] text-slate-400 italic">&bull; Sudah dibaca</span>
                            <?php endif; ?>
                        </div>

                        <p class="text-xs text-slate-600 leading-relaxed max-w-3xl">
                            <?= htmlspecialchars($n['pesan']) ?>
                        </p>
                    </div>

                    <div class="flex items-center gap-2 flex-shrink-0">
                        <?php if ($belum_dibaca): ?>
                            <a href="baca_notifikasi.php?aksi=baca_satu&id=<?= $n['id_notifikasi'] ?>&stay=1"
                               class="px-3 py-1.5 rounded-xl bg-white hover:bg-red-50 text-slate-700 hover:text-[#8f0909] border border-slate-300 hover:border-red-200 text-xs font-bold transition">
                                Tandai Dibaca
                            </a>
                        <?php endif; ?>

                        <a href="baca_notifikasi.php?aksi=baca_satu&id=<?= $n['id_notifikasi'] ?>"
                           class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition <?= $belum_dibaca ? 'bg-gradient-to-r from-[#8f0909] to-[#DC0808] hover:from-[#750606] hover:to-[#b80606] text-white shadow-xs' : 'bg-slate-100 hover:bg-red-50 text-slate-700 hover:text-[#8f0909] border border-slate-200' ?>">
                            Buka Detail &rarr;
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
function filterNotifikasi() {
    const q = (document.getElementById('cariNotifikasi')?.value || '').toLowerCase();
    const items = document.querySelectorAll('#daftarNotifikasi .item-notif');
    items.forEach(item => {
        const text = (item.innerText || '').toLowerCase();
        item.style.display = text.includes(q) ? '' : 'none';
    });
}
</script>

<?php include 'includes/footer.php'; ?>