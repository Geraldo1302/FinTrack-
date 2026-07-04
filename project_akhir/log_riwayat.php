<?php
include 'auth.php';
include 'koneksi.php';

$uid = (int) $_SESSION["user_id"];

// --- PROSES HAPUS SATU LOG & SINKRONISASI HAPUS TRANSAKSI DI DASHBOARD ---
if (isset($_POST['action_delete_single'])) {
    $waktu_hapus = $_POST['waktu_hapus'];
    
    // 1. Ambil teks aktivitas terlebih dahulu sebelum log-nya dihapus
    $stmt_get = $conn->prepare("SELECT aktivitas FROM log_aktivitas WHERE user_id = ? AND waktu = ?");
    $stmt_get->bind_param("is", $uid, $waktu_hapus);
    $stmt_get->execute();
    $res_log = $stmt_get->get_result();
    
    if ($res_log->num_rows > 0) {
        $log_row = $res_log->fetch_assoc();
        $teks_aktivitas = $log_row['aktivitas'];
        
        // 2. Periksa apakah log ini merupakan log update transaksi (cth: "Mengupdate transaksi ID: 12")
        if (preg_match('/ID:\s*(\d+)/i', $teks_aktivitas, $matches)) {
            $transaksi_id = (int)$matches[1];
            
            // Set is_deleted = 1 agar transaksi ini hilang dari dashboard
            $stmt_del_trans = $conn->prepare("UPDATE transaksi SET is_deleted = 1 WHERE id = ? AND user_id = ?");
            $stmt_del_trans->bind_param("ii", $transaksi_id, $uid);
            $stmt_del_trans->execute();
            $stmt_del_trans->close();
        }
        
        // 3. LOGIKA TAMBAHAN: Jika log berisi penambahan transaksi lewat dashboard / halaman transaksi
        // Karena log tambah hanya berisi nominal (cth: "Menambah transaksi Pemasukan sebesar Rp 50.000"),
        // kita cari transaksi terakhir yang cocok dengan kriteria jenis & jumlah tersebut untuk dihapus dari dashboard.
        elseif (preg_match('/Menambah transaksi\s+(Pemasukan|Pengeluaran)\s+sebesar\s+Rp\s+([\d.]+)/i', $teks_aktivitas, $matches) || 
                preg_match('/Menabung Dana Darurat\s+sebesar\s+Rp\s+([\d.]+)/i', $teks_aktivitas, $matches_dd)) {
            
            if (isset($matches_dd[1])) {
                // Jika log dana darurat, jenis pastilah Pengeluaran
                $jenis_kas = 'Pengeluaran';
                $nominal_bersih = (float)str_replace('.', '', $matches_dd[1]);
            } else {
                $jenis_kas = $matches[1];
                $nominal_bersih = (float)str_replace('.', '', $matches[2]);
            }
            
            // Cari ID transaksi terakhir yang memiliki kriteria sama untuk user tersebut
            $query_cari = "SELECT id FROM transaksi WHERE user_id = $uid AND jenis = '$jenis_kas' AND jumlah = $nominal_bersih AND is_deleted = 0 ORDER BY id DESC LIMIT 1";
            $res_cari = $conn->query($query_cari);
            if ($res_cari && $res_cari->num_rows > 0) {
                $trans_id_ketemu = (int)$res_cari->fetch_assoc()['id'];
                
                // Set is_deleted = 1 pada transaksi yang cocok tersebut
                $conn->query("UPDATE transaksi SET is_deleted = 1 WHERE id = $trans_id_ketemu AND user_id = $uid");
            }
        }
    }
    $stmt_get->close();

    // 4. Hapus data utama dari tabel log_aktivitas sesuai bawaan asli Anda
    $stmt = $conn->prepare("DELETE FROM log_aktivitas WHERE user_id = ? AND waktu = ?");
    $stmt->bind_param("is", $uid, $waktu_hapus);
    $stmt->execute();
    $stmt->close();
    
    header("Location: log_riwayat.php?status=deleted");
    exit;
}

$status_msg = isset($_GET['status']) ? $_GET['status'] : '';

// --- AMBIL DATA USER ---
$user_res = $conn->query("SELECT username, foto_profil FROM users WHERE id = $uid");
$user_data = $user_res->fetch_assoc();

// --- AMBIL LOG AKTIVITAS ---
$log_res = $conn->query("
    SELECT aktivitas, waktu 
    FROM log_aktivitas \r
    WHERE user_id = $uid \r
    ORDER BY waktu DESC\r
");

$logs = [];
if ($log_res) {
    while ($row = $log_res->fetch_assoc()) {
        $logs[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="id" class="scroll-smooth">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Aktivitas - FinTrack</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;900&display=swap" rel="stylesheet">
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.23/jspdf.plugin.autotable.min.js"></script>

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

<body class="text-white min-h-screen overflow-x-hidden relative flex flex-col justify-between">

    <div class="fixed inset-0 bg-black/75 -z-10"></div>

    <main class="max-w-4xl w-full mx-auto px-6 py-10 space-y-8 flex-grow">
        
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border-b border-white/10 pb-5">
            <div>
                <h1 class="text-2xl font-black tracking-tight">Log Aktivitas Pengguna</h1>
                <p class="text-xs text-slate-400">Riwayat audit jejak tindakan manipulasi data Anda di sistem.</p>
            </div>
            <div class="flex gap-2.5 w-full sm:w-auto">
                <button onclick="generatePDF()" class="bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-all shadow-md">
                    Unduh PDF
                </button>
                <a href="dashboard_user.php" class="bg-white/10 hover:bg-white/20 text-slate-200 text-xs font-bold px-4 py-2.5 rounded-xl transition-all border border-white/10 backdrop-blur-xl">
                    Dashboard
                </a>
            </div>
        </div>

        <?php if ($status_msg === 'deleted'): ?>
            <div class="bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-xs p-3 rounded-xl backdrop-blur-xl">
                ✔ Baris log berhasil dibersihkan dan riwayat data di dashboard otomatis disinkronkan!
            </div>
        <?php endif; ?>

        <div class="bg-white/10 border border-white/10 rounded-[30px] backdrop-blur-xl shadow-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table id="logTable" class="w-full text-left text-xs">
                    <thead class="bg-black/40 text-slate-400 uppercase font-semibold border-b border-white/5">
                        <tr>
                            <th class="py-4 px-6 w-12 text-center">No</th>
                            <th class="py-4 px-6 w-44">Waktu Kejadian</th>
                            <th class="py-4 px-6">Tindakan Aktivitas</th>
                            <th class="py-4 px-6 text-center w-20">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        <?php if (!empty($logs)): ?>
                            <?php $no = 1; foreach ($logs as $log): ?>
                                <tr class="hover:bg-white/[0.02] transition-colors">
                                    <td class="py-4 px-6 text-center text-slate-500 font-medium"><?= $no++; ?></td>
                                    <td class="py-4 px-6 text-slate-400 font-mono"><?= date('d-m-Y H:i:s', strtotime($log['waktu'])); ?> WIB</td>
                                    <td class="py-4 px-6 text-slate-200 tracking-wide"><?= htmlspecialchars($log['aktivitas']); ?></td>
                                    <td class="py-4 px-6 text-center">
                                        <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus log ini? Tindakan ini akan menyinkronkan data transaksi terkait.');">
                                            <input type="hidden" name="waktu_hapus" value="<?= $log['waktu']; ?>">
                                            <button type="submit" name="action_delete_single" class="text-rose-400 hover:text-rose-300 font-bold underline">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="p-8 text-center text-slate-500 italic">Belum ada riwayat aktivitas.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <footer class="py-6 text-center text-xs text-slate-600 border-t border-white/5 mt-12">
        &copy; <?= date('Y'); ?> FinTrack. All rights reserved.
    </footer>

    <script>
        function generatePDF() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            const username = "<?= htmlspecialchars($user_data['username'] ?? 'User'); ?>";
            
            doc.setFontSize(18);
            doc.text("FinTrack - Laporan Log Aktivitas", 14, 20);
            doc.setFontSize(10);
            doc.text(`Dicetak oleh: ${username}`, 14, 28);
            
            doc.autoTable({
                html: '#logTable',
                startY: 35,
                columnStyles: { 3: { cellWidth: 0 } }, 
                didParseCell: function(data) {
                    if (data.column.index === 3) data.cell.text = ''; 
                }
            });

            doc.save(`Log_Aktivitas_${username}.pdf`);
        }
    </script>
</body>
</html>