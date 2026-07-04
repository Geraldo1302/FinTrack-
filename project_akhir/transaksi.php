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

// --- PROSES TAMBAH TRANSAKSI ---
if (isset($_POST['action_add_transaksi'])) {
    $jenis = ucfirst(strtolower(trim($_POST['jenis']))); 
    $kategori_id = (int) $_POST['kategori_id'];
    $jumlah = (float) $_POST['jumlah'];
    $tanggal = $_POST['tanggal'];
    $keterangan = htmlspecialchars($_POST['keterangan']);

    if ($jumlah > 0 && !empty($tanggal) && $kategori_id > 0) {
        
        // 1. VALIDASI SALDO JIKA JENISNYA PENGELUARAN
        if ($jenis === 'Pengeluaran') {
            // Hitung total pemasukan aktif saat ini
            $total_pem = $conn->query("SELECT SUM(jumlah) as total FROM transaksi WHERE user_id = $uid AND jenis = 'Pemasukan' AND is_deleted = 0")->fetch_assoc()['total'] ?? 0;
            // Hitung total pengeluaran aktif saat ini
            $total_peng = $conn->query("SELECT SUM(jumlah) as total FROM transaksi WHERE user_id = $uid AND jenis = 'Pengeluaran' AND is_deleted = 0")->fetch_assoc()['total'] ?? 0;
            
            $saldo_aktif = $total_pem - $total_peng;

            // Jika pengeluaran melebihi saldo aktif yang ada, gagalkan proses
            if ($jumlah > $saldo_aktif) {
                header("Location: transaksi.php?status=failed_insufficient_balance");
                exit;
            }
        }

        // 2. INSERT KE TABEL TRANSAKSI JIKA LOLOS VALIDASI
        $stmt = $conn->prepare("INSERT INTO transaksi (user_id, kategori_id, jenis, jumlah, tanggal, keterangan, is_deleted) VALUES (?, ?, ?, ?, ?, ?, 0)");
        $stmt->bind_param("iisdss", $uid, $kategori_id, $jenis, $jumlah, $tanggal, $keterangan);
        
        if ($stmt->execute()) {
            // Format pesan log
            $log_msg = "Menambah transaksi " . $jenis . " sebesar Rp " . number_format($jumlah, 0, ',', '.');
            
            // Catat ke tabel log_aktivitas
            $stmt_log = $conn->prepare("INSERT INTO log_aktivitas (user_id, aktivitas) VALUES (?, ?)");
            $stmt_log->bind_param("is", $uid, $log_msg);
            $stmt_log->execute();
            $stmt_log->close();

            header("Location: transaksi.php?status=success_add");
            exit;
        } else {
            $status_msg = 'failed_db';
        }
        $stmt->close();
    } else {
        $status_msg = 'failed_invalid_input';
    }
}

// --- AMBIL DATA KATEGORI UNTUK DROPDOWN FORM ---
$kategori_options = [];
$kat_res = $conn->query("SELECT id, nama_kategori, jenis FROM kategori WHERE user_id = $uid OR user_id IS NULL ORDER BY jenis DESC, nama_kategori ASC");
while ($row = $kat_res->fetch_assoc()) {
    $kategori_options[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Transaksi - FinTrack</title>
    <script src="https://cdn.tailwindcss.com"></script>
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

    <div class="max-w-3xl mx-auto px-6 py-12 space-y-8">
        
        <div class="flex justify-between items-center border-b border-white/10 pb-5">
            <div>
                <h1 class="text-2xl font-black tracking-tight">Catat Transaksi Baru</h1>
                <p class="text-xs text-slate-400">Masukkan data aliran kas masuk atau keluar Anda.</p>
            </div>
            <a href="dashboard_user.php" class="bg-white/10 hover:bg-white/20 text-slate-200 text-xs font-bold px-4 py-2.5 rounded-xl transition-all border border-white/10 backdrop-blur-xl">
                Kembali ke Dashboard
            </a>
        </div>

        <?php if ($status_msg === 'success_add'): ?>
            <div class="bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-xs p-4 rounded-xl backdrop-blur-xl">
                ✔ Transaksi berhasil disimpan dan dicatat ke sistem log!
            </div>
        <?php elseif ($status_msg === 'failed_insufficient_balance'): ?>
            <div class="bg-rose-500/10 border border-rose-500/20 text-rose-400 text-xs p-4 rounded-xl backdrop-blur-xl font-semibold">
                ❌ Transaksi Gagal! Saldo bersih aktif Anda tidak mencukupi untuk melakukan pengeluaran ini.
            </div>
        <?php elseif ($status_msg === 'failed_invalid_input'): ?>
            <div class="bg-amber-500/10 border border-amber-500/20 text-amber-400 text-xs p-4 rounded-xl backdrop-blur-xl">
                ⚠ Input tidak valid. Pastikan semua kolom wajib diisi dengan benar.
            </div>
        <?php elseif ($status_msg === 'failed_db'): ?>
            <div class="bg-rose-500/10 border border-rose-500/20 text-rose-400 text-xs p-4 rounded-xl backdrop-blur-xl">
                ❌ Terjadi kesalahan database pada sistem. Silakan coba lagi.
            </div>
        <?php endif; ?>

        <div class="bg-white/10 border border-white/10 rounded-[30px] p-8 backdrop-blur-xl shadow-2xl">
            <form action="transaksi.php" method="POST" class="space-y-5">
                
                <div>
                    <label class="block text-[11px] text-slate-400 font-bold uppercase tracking-wider mb-2">Jenis Kas</label>
                    <select name="jenis" id="jenis_transaksi" required 
                        class="w-full bg-black/40 border border-white/10 rounded-xl px-4 py-3 text-xs text-white focus:outline-none focus:border-blue-500 transition-colors">
                        <option value="Pemasukan" class="bg-slate-900 text-emerald-400">Pemasukan (+)</option>
                        <option value="Pengeluaran" class="bg-slate-900 text-rose-400">Pengeluaran (-)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] text-slate-400 font-bold uppercase tracking-wider mb-2">Kategori Keuangan</label>
                    <select name="kategori_id" required 
                        class="w-full bg-black/40 border border-white/10 rounded-xl px-4 py-3 text-xs text-white focus:outline-none focus:border-blue-500 transition-colors">
                        <option value="" disabled selected class="bg-slate-900 text-slate-500">-- Pilih Kategori --</option>
                        <?php foreach ($kategori_options as $option): ?>
                            <option value="<?= $option['id'] ?>" class="bg-slate-900">
                                [<?= $option['jenis'] ?>] <?= htmlspecialchars($option['nama_kategori']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] text-slate-400 font-bold uppercase tracking-wider mb-2">Nominal Angka (Rp)</label>
                    <input type="number" name="jumlah" required min="1" placeholder="Contoh: 150000" 
                        class="w-full bg-black/40 border border-white/10 rounded-xl px-4 py-3 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-blue-500 transition-colors">
                </div>

                <div>
                    <label class="block text-[11px] text-slate-400 font-bold uppercase tracking-wider mb-2">Tanggal</label>
                    <input type="date" name="tanggal" required value="<?= date('Y-m-d') ?>" 
                        class="w-full bg-black/40 border border-white/10 rounded-xl px-4 py-3 text-xs text-white focus:outline-none focus:border-blue-500 transition-colors">
                </div>

                <div>
                    <label class="block text-[11px] text-slate-400 font-bold uppercase tracking-wider mb-2">Keterangan Catatan</label>
                    <input type="text" name="keterangan" placeholder="Contoh: Gaji bulanan / Beli makan siang di kantin" 
                        class="w-full bg-black/40 border border-white/10 rounded-xl px-4 py-3 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-blue-500 transition-colors">
                </div>

                <button type="submit" name="action_add_transaksi" 
                    class="w-full bg-blue-600 hover:bg-blue-500 border border-blue-400/20 text-white py-3 rounded-xl text-xs font-bold transition-all duration-300 shadow-md shadow-blue-600/10 mt-2">
                    Simpan Transaksi
                </button>
            </form>
        </div>
    </div>

</body>
</html>