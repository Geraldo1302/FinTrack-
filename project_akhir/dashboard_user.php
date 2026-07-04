<?php
include 'auth.php';
include 'koneksi.php';

$uid = (int) $_SESSION["user_id"];
$role = $_SESSION["role"];

if ($role === 'admin') {
    header("Location: admin_panel.php");
    exit;
}

$status_msg = isset($_GET['status']) ? $_GET['status'] : '';

// --- AMBIL DATA KEUANGAN UNTUK RINGKASAN & GRAFIK ---
$total_pemasukan = $conn->query("SELECT SUM(jumlah) as total FROM transaksi WHERE user_id = $uid AND jenis = 'Pemasukan' AND is_deleted = 0")->fetch_assoc()['total'] ?? 0;
$total_pengeluaran = $conn->query("SELECT SUM(jumlah) as total FROM transaksi WHERE user_id = $uid AND jenis = 'Pengeluaran' AND is_deleted = 0")->fetch_assoc()['total'] ?? 0;

$dd_res = $conn->query("SELECT dana_terkumpul FROM dana_darurat WHERE user_id = $uid");
$dana_terkumpul = ($dd_res->num_rows > 0) ? $dd_res->fetch_assoc()['dana_terkumpul'] : 0;

$saldo_bersih = $total_pemasukan - $total_pengeluaran;

// --- AMBIL DAFTAR KATEGORI UNTUK FORM EDIT DI MODAL ---
$kategori_options = [];
$kat_res = $conn->query("SELECT id, nama_kategori, jenis FROM kategori WHERE user_id = $uid OR user_id IS NULL");
while ($row = $kat_res->fetch_assoc()) {
    $kategori_options[] = $row;
}

// --- AMBIL TRANSAKSI TERBARU ---
$transaksi_res = $conn->query("
    SELECT t.id, t.tanggal, t.jenis, t.jumlah, t.keterangan, t.kategori_id, k.nama_kategori 
    FROM transaksi t
    JOIN kategori k ON t.kategori_id = k.id
    WHERE t.user_id = $uid AND t.is_deleted = 0
    ORDER BY t.tanggal DESC, t.id DESC
");
?>

<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard User - FinTrack</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;900&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Inter', sans-serif; 
            background-image: url('bg.png');
            background-size: cover;
            background-position: center;
            background-attachment: scroll;
        }
    </style>
</head>
<body class="text-white min-h-screen overflow-x-hidden relative">

    <div class="fixed inset-0 bg-black/75 -z-10"></div>

    <div class="max-w-7xl mx-auto px-6 py-8 space-y-8">
        
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 border-b border-white/10 pb-5">
            <div>
                <h1 class="text-2xl font-black tracking-tight">FinTrack Dashboard</h1>
                <p class="text-xs text-slate-400">Kelola dan pantau aliran kas keuangan Anda.</p>
            </div>
            
            <div class="flex flex-wrap items-center gap-3 w-full md:w-auto">
                <a href="transaksi.php" class="bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-all shadow-md">
                    Tambah Transaksi
                </a>
                <a href="dana_darurat.php" class="bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-all shadow-md">
                    Dana Darurat
                </a>
                <a href="log_riwayat.php" class="bg-white/10 hover:bg-white/20 text-slate-200 text-xs font-bold px-4 py-2.5 rounded-xl transition-all border border-white/10 backdrop-blur-xl">
                    Riwayat Log
                </a>
                <a href="logout.php" class="bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-all">
                    Keluar
                </a>
            </div>
        </div>

        <?php if ($status_msg === 'success_update'): ?>
            <div class="bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-xs p-3 rounded-xl backdrop-blur-xl">Transaksi berhasil diperbarui!</div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="bg-white/10 border border-white/10 p-6 rounded-[30px] backdrop-blur-xl shadow-xl">
                    <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Total Pemasukan</span>
                    <h3 class="text-xl font-black text-emerald-400 mt-1">Rp <?= number_format($total_pemasukan, 0, ',', '.') ?></h3>
                </div>
                <div class="bg-white/10 border border-white/10 p-6 rounded-[30px] backdrop-blur-xl shadow-xl">
                    <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Total Pengeluaran</span>
                    <h3 class="text-xl font-black text-rose-400 mt-1">Rp <?= number_format($total_pengeluaran, 0, ',', '.') ?></h3>
                </div>
                <div class="bg-white/10 border border-white/10 p-6 rounded-[30px] backdrop-blur-xl shadow-xl">
                    <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Saldo Bersih Aktif</span>
                    <h3 class="text-xl font-black text-blue-400 mt-1">Rp <?= number_format($saldo_bersih, 0, ',', '.') ?></h3>
                </div>
                <div class="bg-white/10 border border-white/10 p-6 rounded-[30px] backdrop-blur-xl shadow-xl">
                    <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Tabungan Dana Darurat</span>
                    <h3 class="text-xl font-black text-amber-400 mt-1">Rp <?= number_format($dana_terkumpul, 0, ',', '.') ?></h3>
                </div>
            </div>

            <div class="bg-white/10 border border-white/10 p-6 rounded-[30px] backdrop-blur-xl shadow-xl flex flex-col justify-between">
                <div class="border-b border-white/5 pb-2 mb-2">
                    <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider">Alokasi Keuangan</h3>
                </div>
                <div class="relative h-44 w-full flex items-center justify-center">
                    <canvas id="userChart"></canvas>
                </div>
            </div>
        </div>

        <div class="bg-white/10 border border-white/10 rounded-[30px] backdrop-blur-xl shadow-xl overflow-hidden">
            <div class="p-6 border-b border-white/10 bg-white/[0.02]">
                <h2 class="text-sm font-black tracking-wide uppercase">Daftar Transaksi Terakhir</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-black/40 text-slate-400 uppercase font-semibold border-b border-white/5">
                        <tr>
                            <th class="py-4 px-6">Tanggal</th>
                            <th class="py-4 px-6">Kategori</th>
                            <th class="py-4 px-6">Keterangan</th>
                            <th class="py-4 px-6 text-right">Jumlah</th>
                            <th class="py-4 px-6 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        <?php if ($transaksi_res->num_rows > 0): ?>
                            <?php while ($transaksi = $transaksi_res->fetch_assoc()): ?>
                                <tr class="hover:bg-white/[0.02] transition-colors">
                                    <td class="py-4 px-6 text-slate-400"><?= date('d M Y', strtotime($transaksi['tanggal'])) ?></td>
                                    <td class="py-4 px-6">
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold <?= $transaksi['jenis'] === 'Pemasukan' ? 'bg-emerald-500/10 text-emerald-400' : 'bg-rose-500/10 text-rose-400' ?>">
                                            <?= htmlspecialchars($transaksi['nama_kategori']) ?>
                                        </span>
                                    </td>
                                    <td class="py-4 px-6 text-slate-300"><?= htmlspecialchars($transaksi['keterangan'] ?: '-') ?></td>
                                    <td class="py-4 px-6 text-right font-bold <?= $transaksi['jenis'] === 'Pemasukan' ? 'text-emerald-400' : 'text-rose-400' ?>">
                                        <?= $transaksi['jenis'] === 'Pemasukan' ? '+' : '-' ?> Rp <?= number_format($transaksi['jumlah'], 0, ',', '.') ?>
                                    </td>
                                    <td class="py-4 px-6 text-center">
                                        <button onclick='openEditModal(<?= json_encode($transaksi) ?>)' class="text-blue-400 hover:text-blue-300 font-medium underline">
                                            Edit
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-500 italic">Belum ada catatan transaksi aktif.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="editModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm hidden">
        <div class="bg-slate-900/90 border border-white/10 rounded-[30px] backdrop-blur-xl w-full max-w-md p-6 space-y-4 shadow-2xl relative mx-4">
            <div class="flex justify-between items-center border-b border-white/5 pb-2">
                <h3 class="text-sm font-black text-slate-200 uppercase tracking-wider">Edit Catatan Transaksi</h3>
                <button onclick="closeEditModal()" class="text-slate-400 hover:text-white text-lg font-bold">&times;</button>
            </div>
            
            <form action="update_transaction.php" method="POST" class="space-y-4">
                <input type="hidden" name="id" id="edit_id">
                <div>
                    <label class="block text-[10px] text-slate-400 font-bold uppercase mb-1">Tanggal</label>
                    <input type="date" name="tanggal" id="edit_tanggal" required 
                        class="w-full bg-black/40 border border-white/10 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 font-bold uppercase mb-1">Kategori (Jenis Otomatis)</label>
                    <select name="kategori_id" id="edit_kategori_id" required 
                        class="w-full bg-black/40 border border-white/10 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-blue-500">
                        <?php foreach ($kategori_options as $option): ?>
                            <option value="<?= $option['id'] ?>" class="bg-slate-900">
                                [<?= $option['jenis'] ?>] <?= htmlspecialchars($option['nama_kategori']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 font-bold uppercase mb-1">Jumlah Angka (Rp)</label>
                    <input type="number" name="jumlah" id="edit_jumlah" required min="1" step="any"
                        class="w-full bg-black/40 border border-white/10 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 font-bold uppercase mb-1">Keterangan Catatan</label>
                    <input type="text" name="keterangan" id="edit_keterangan" 
                        class="w-full bg-black/40 border border-white/10 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-blue-500">
                </div>
                <div class="flex gap-2 pt-2">
                    <button type="button" onclick="closeEditModal()" class="w-1/2 bg-white/10 hover:bg-white/20 text-slate-200 py-2 rounded-xl text-xs font-bold transition-all border border-white/5">
                        Batal
                    </button>
                    <button type="submit" class="w-1/2 bg-blue-600 hover:bg-blue-500 text-white py-2 rounded-xl text-xs font-bold transition-all shadow-md">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // --- 1. INISIALISASI GRAFIK LINGKARAN (DOUGHNUT) ---
        const ctx = document.getElementById('userChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Pemasukan', 'Pengeluaran', 'Dana Darurat'],
                datasets: [{
                    data: [<?= $total_pemasukan ?>, <?= $total_pengeluaran ?>, <?= $dana_terkumpul ?>],
                    backgroundColor: ['#34d399', '#f87171', '#60a5fa'],
                    borderColor: 'rgba(15, 23, 42, 0.8)',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: '#94a3b8', font: { size: 11, family: 'Inter' } }
                    }
                }
            }
        });

        // --- 2. LOGIKA MODAL EDIT ---
        const modal = document.getElementById('editModal');
        
        function openEditModal(transaksi) {
            document.getElementById('edit_id').value = transaksi.id;
            document.getElementById('edit_tanggal').value = transaksi.tanggal;
            document.getElementById('edit_kategori_id').value = transaksi.kategori_id;
            document.getElementById('edit_jumlah').value = transaksi.jumlah;
            document.getElementById('edit_keterangan').value = transaksi.keterangan;
            modal.classList.remove('hidden');
        }

        function closeEditModal() {
            modal.classList.add('hidden');
        }

        window.onclick = function(event) {
            if (event.target == modal) {
                closeEditModal();
            }
        }
    </script>
</body>
</html>