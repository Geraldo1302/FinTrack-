<?php
include 'auth.php';
include 'koneksi.php';

$uid = (int) $_SESSION["user_id"];
$role = $_SESSION["role"];

if ($role === 'admin') {
    header("Location: admin_panel.php");
    exit;
}

$status_msg = '';

// --- AMBIL TOTAL SALDO AKTIF SEBELUM PROSES UNTUK VALIDASI ---
$total_pem_awal = $conn->query("SELECT SUM(jumlah) as total FROM transaksi WHERE user_id = $uid AND jenis = 'Pemasukan' AND is_deleted = 0")->fetch_assoc()['total'] ?? 0;
$total_peng_awal = $conn->query("SELECT SUM(jumlah) as total FROM transaksi WHERE user_id = $uid AND jenis = 'Pengeluaran' AND is_deleted = 0")->fetch_assoc()['total'] ?? 0;
$saldo_aktif_saat_ini = $total_pem_awal - $total_peng_awal;


// --- PROSES SUBMIT FORM (UPDATE TARGET & TAMBAH TABUNGAN) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Batas maksimal DECIMAL(15,2) untuk angka bulat adalah 13 digit (9.999.999.999.999)
    $batas_maksimal = 9999999999999;

    // 1. Proses Mengubah / Mengatur Target Baru
    if (isset($_POST['action_update_target'])) {
        $target_baru = (float) $_POST['target_dana'];

        if ($target_baru > $batas_maksimal) {
            $status_msg = 'failed_limit';
        } elseif ($target_baru >= 0) {
            $check = $conn->query("SELECT id FROM dana_darurat WHERE user_id = $uid");
            if ($check->num_rows === 0) {
                $conn->query("INSERT INTO dana_darurat (user_id, target_dana, dana_terkumpul) VALUES ($uid, $target_baru, 0)");
            } else {
                $conn->query("UPDATE dana_darurat SET target_dana = $target_baru WHERE user_id = $uid");
            }
            
            // Log aktivitas target baru
            $log_msg = "Mengubah target dana darurat menjadi Rp " . number_format($target_baru, 0, ',', '.');
            $stmt_log = $conn->prepare("INSERT INTO log_aktivitas (user_id, aktivitas) VALUES (?, ?)");
            $stmt_log->bind_param("is", $uid, $log_msg);
            $stmt_log->execute();
            $stmt_log->close();

            $status_msg = 'success_target';
        } else {
            $status_msg = 'failed_invalid';
        }
    }

    // 2. LOGIKA PERBAIKAN: Proses Menambahkan Nominal Tabungan (Dana Darurat)
    if (isset($_POST['action_add_simpanan'])) {
        $nominal_tabung = (float) $_POST['nominal_tabung'];

        if ($nominal_tabung > $batas_maksimal) {
            $status_msg = 'failed_limit';
        } elseif ($nominal_tabung > 0) {
            
            // VALIDASI UTAMA: Cek apakah saldo aktif cukup untuk ditabung?
            if ($nominal_tabung > $saldo_aktif_saat_ini) {
                $status_msg = 'failed_insufficient_balance'; // Trigger pesan error agar tidak minus
            } else {
                
                // A. Pastikan kategori "Dana Darurat" tersedia di database untuk relasi transaksi
                $kat_check = $conn->query("SELECT id FROM kategori WHERE nama_kategori = 'Dana Darurat' AND (user_id = $uid OR user_id IS NULL) LIMIT 1");
                if ($kat_check->num_rows > 0) {
                    $kategori_id = (int)$kat_check->fetch_assoc()['id'];
                } else {
                    $conn->query("INSERT INTO kategori (nama_kategori, jenis, user_id) VALUES ('Dana Darurat', 'Pengeluaran', $uid)");
                    $kategori_id = (int)$conn->insert_id;
                }

                // B. Update / Simpan ke tabel dana_darurat
                $check = $conn->query("SELECT id FROM dana_darurat WHERE user_id = $uid");
                if ($check->num_rows === 0) {
                    $conn->query("INSERT INTO dana_darurat (user_id, target_dana, dana_terkumpul) VALUES ($uid, 0, $nominal_tabung)");
                } else {
                    $conn->query("UPDATE dana_darurat SET dana_terkumpul = dana_terkumpul + $nominal_tabung WHERE user_id = $uid");
                }

                // C. CATAT KE TABEL TRANSAKSI (Agar memotong saldo bersih & tercatat di dashboard)
                $tanggal_sekarang = date('Y-m-d');
                $keterangan_transaksi = "Alokasi Tabungan Dana Darurat via Halaman Dana Darurat";
                $stmt_trans = $conn->prepare("INSERT INTO transaksi (user_id, kategori_id, tanggal, jenis, jumlah, keterangan, is_deleted) VALUES (?, ?, ?, 'Pengeluaran', ?, ?, 0)");
                $stmt_trans->bind_param("iisds", $uid, $kategori_id, $tanggal_sekarang, $nominal_tabung, $keterangan_transaksi);
                $stmt_trans->execute();
                $stmt_trans->close();

                // D. Catat ke log aktivitas sistem
                $log_msg = "Menabung Dana Darurat sebesar Rp " . number_format($nominal_tabung, 0, ',', '.');
                $stmt_log = $conn->prepare("INSERT INTO log_aktivitas (user_id, aktivitas) VALUES (?, ?)");
                $stmt_log->bind_param("is", $uid, $log_msg);
                $stmt_log->execute();
                $stmt_log->close();

                $status_msg = 'success_simpanan';
            }
        } else {
            $status_msg = 'failed_invalid';
        }
    }
}

// --- QUERY TAMPILAN DATA TERBARU ---
$data_res = $conn->query("SELECT target_dana, dana_terkumpul FROM dana_darurat WHERE user_id = $uid");
$target_dana = 0;
$dana_terkumpul = 0;

if ($data_res && $data_res->num_rows > 0) {
    $row = $data_res->fetch_assoc();
    $target_dana = (float) $row['target_dana'];
    $dana_terkumpul = (float) $row['dana_terkumpul'];
}

// Rekalkulasi sisa saldo aktif terbaru setelah operasi untuk info di banner jika perlu
$total_pemasukan = $conn->query("SELECT SUM(jumlah) as total FROM transaksi WHERE user_id = $uid AND jenis = 'Pemasukan' AND is_deleted = 0")->fetch_assoc()['total'] ?? 0;
$total_pengeluaran = $conn->query("SELECT SUM(jumlah) as total FROM transaksi WHERE user_id = $uid AND jenis = 'Pengeluaran' AND is_deleted = 0")->fetch_assoc()['total'] ?? 0;
$saldo_bersih_aktif = $total_pemasukan - $total_pengeluaran;

// Menghitung persentase pencapaian
$persentase = 0;
if ($target_dana > 0) {
    $persentase = ($dana_terkumpul / $target_dana) * 100;
    if ($persentase > 100) $persentase = 100; 
}
?>

<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dana Darurat - FinTrack</title>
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

    <div class="max-w-4xl mx-auto px-6 py-10 space-y-8">
        
        <div class="flex justify-between items-center border-b border-white/10 pb-5">
            <div>
                <h1 class="text-2xl font-black tracking-tight">Manajemen Dana Darurat</h1>
                <p class="text-xs text-slate-400">Persiapkan dana tak terduga untuk masa depan yang aman.</p>
            </div>
            <a href="dashboard_user.php" class="bg-white/10 hover:bg-white/20 text-slate-200 text-xs font-bold px-4 py-2.5 rounded-xl transition-all border border-white/10 backdrop-blur-xl">
                Kembali ke Dashboard
            </a>
        </div>

        <?php if ($status_msg === 'success_target'): ?>
            <div class="bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-xs p-3 rounded-xl backdrop-blur-xl">✔ Target dana darurat berhasil diperbarui!</div>
        <?php elseif ($status_msg === 'success_simpanan'): ?>
            <div class="bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-xs p-3 rounded-xl backdrop-blur-xl">✔ Alokasi dana darurat berhasil disimpan dan tercatat di daftar transaksi!</div>
        <?php elseif ($status_msg === 'failed_insufficient_balance'): ?>
            <div class="bg-rose-500/10 border border-rose-500/20 text-rose-400 text-xs p-3 rounded-xl backdrop-blur-xl font-semibold">❌ Gagal Menabung! Saldo bersih aktif Anda saat ini tidak mencukupi untuk dialokasikan.</div>
        <?php elseif ($status_msg === 'failed_limit'): ?>
            <div class="bg-amber-500/10 border border-amber-500/20 text-amber-400 text-xs p-3 rounded-xl backdrop-blur-xl">⚠ Nominal yang dimasukkan melewati batas maksimal sistem keuangan.</div>
        <?php elseif ($status_msg === 'failed_invalid'): ?>
            <div class="bg-rose-500/10 border border-rose-500/20 text-rose-400 text-xs p-3 rounded-xl backdrop-blur-xl">❌ Input salah atau tidak boleh kurang dari nol.</div>
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div class="bg-white/10 border border-white/10 rounded-[30px] p-6 backdrop-blur-xl shadow-xl">
                <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Dana Terkumpul</span>
                <h3 class="text-2xl font-black text-amber-400 mt-1">Rp <?= number_format($dana_terkumpul, 0, ',', '.') ?></h3>
            </div>
            <div class="bg-white/10 border border-white/10 rounded-[30px] p-6 backdrop-blur-xl shadow-xl">
                <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Target Dana</span>
                <h3 class="text-2xl font-black text-blue-400 mt-1">Rp <?= number_format($target_dana, 0, ',', '.') ?></h3>
            </div>
        </div>

        <div class="bg-white/10 border border-white/10 rounded-[30px] p-6 backdrop-blur-xl shadow-xl space-y-2">
            <div class="flex justify-between items-center text-xs font-semibold">
                <span class="text-slate-300">Progres Pencapaian</span>
                <span class="text-amber-400 font-bold"><?= number_format($persentase, 1, ',', '.') ?>%</span>
            </div>
            <div class="w-full bg-black/40 rounded-full h-3 overflow-hidden p-0.5 border border-white/5">
                <div class="bg-gradient-to-r from-amber-500 to-yellow-400 h-full rounded-full transition-all duration-500" style="width: <?= $persentase ?>%"></div>
            </div>
            <p class="text-[10px] text-slate-400 italic pt-1">
                Sisa saldo aktif Anda saat ini yang dapat dialokasikan: <span class="text-white font-medium">Rp <?= number_format($saldo_bersih_aktif, 0, ',', '.') ?></span>
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            
            <div class="bg-white/[0.03] backdrop-blur-xl border border-white/10 rounded-2xl p-5 shadow-xl space-y-4">
                <div class="border-b border-white/5 pb-2">
                    <h3 class="text-xs font-bold text-slate-200 uppercase tracking-wider">🎯 Atur Target Dana</h3>
                </div>
                <form action="dana_darurat.php" method="POST" class="space-y-3">
                    <div>
                        <label class="block text-[10px] text-slate-400 font-medium mb-1 uppercase">Target Baru (Rp)</label>
                        <input type="number" name="target_dana" required min="0" max="9999999999999" value="<?= (int)$target_dana ?>"
                            class="w-full bg-slate-900/60 border border-white/10 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-blue-500 transition-colors">
                    </div>
                    <button type="submit" name="action_update_target" 
                        class="w-full bg-blue-600 hover:bg-blue-500 border border-blue-400/20 text-white py-2 rounded-xl text-xs font-bold transition-all shadow-md">
                        Perbarui Target
                    </button>
                </form>
            </div>

            <div class="bg-white/[0.03] backdrop-blur-xl border border-white/10 rounded-2xl p-5 shadow-xl space-y-4">
                <div class="border-b border-white/5 pb-2">
                    <h3 class="text-xs font-bold text-slate-200 uppercase tracking-wider">💰 Masukkan Alokasi Dana</h3>
                </div>
                <form action="dana_darurat.php" method="POST" class="space-y-3">
                    <div>
                        <label class="block text-[10px] text-slate-400 font-medium mb-1 uppercase">Jumlah yang Ditabung</label>
                        <input type="number" name="nominal_tabung" required min="1" max="9999999999999" placeholder="Contoh: 500000" 
                            class="w-full bg-slate-900/60 border border-white/10 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-emerald-500 transition-colors">
                    </div>
                    <button type="submit" name="action_add_simpanan" 
                        class="w-full bg-emerald-600 hover:bg-emerald-500 border border-emerald-400/20 text-white py-2 rounded-xl text-xs font-bold transition-all shadow-md">
                        Simpan Ke Tabungan
                    </button>
                </form>
            </div>

        </div>

    </div>

</body>
</html>