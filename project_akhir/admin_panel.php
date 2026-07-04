<?php
session_start();
include 'koneksi.php';

// Proteksi Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Action Toggle Status
if (isset($_POST['action_toggle_status'])) {
    $target_uid = (int)$_POST['user_id'];
    $status_baru = ((int)$_POST['status_sekarang'] === 1) ? 0 : 1;
    $stmt = $conn->prepare("UPDATE users SET is_active = ? WHERE id = ? AND role != 'admin'");
    $stmt->bind_param("ii", $status_baru, $target_uid);
    $stmt->execute();
    header("Location: admin_panel.php");
    exit;
}

// Data Statistik
$total_user = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'")->fetch_assoc()['total'];
$user_aktif = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'user' AND is_active = 1")->fetch_assoc()['total'];
$user_nonaktif = $total_user - $user_aktif;

// Query Filter & Search
$search = $_GET['search'] ?? '';
$filter_status = $_GET['filter_status'] ?? 'semua';
$query = "SELECT id, username, is_active, created_at FROM users WHERE role = 'user'";
if ($search !== '') $query .= " AND username LIKE '%" . $conn->real_escape_string($search) . "%'";
if ($filter_status === 'aktif') $query .= " AND is_active = 1";
if ($filter_status === 'nonaktif') $query .= " AND is_active = 0";
$query .= " ORDER BY created_at DESC";
$users_list = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Admin Panel - FinTrack</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; background-image: url('bg.png'); background-size: cover; background-attachment: fixed; }
    </style>
</head>
<body class="min-h-screen text-white p-6 flex flex-col items-center">
    
    <div class="fixed inset-0 bg-black/75 -z-20"></div>
    <div class="absolute inset-0 -z-10 overflow-hidden">
        <div class="absolute top-0 left-0 w-[500px] h-[500px] bg-blue-600/20 blur-3xl rounded-full"></div>
        <div class="absolute bottom-0 right-0 w-[500px] h-[500px] bg-emerald-500/20 blur-3xl rounded-full"></div>
    </div>

    <div class="w-full max-w-5xl bg-white/10 backdrop-blur-2xl border border-white/10 rounded-[35px] p-8 shadow-2xl">
        
        <nav class="flex justify-between items-center mb-8 border-b border-white/10 pb-6">
            <div>
                <h1 class="text-3xl font-black">Admin Panel</h1>
                <p class="text-slate-300 text-sm">Dashboard Monitoring Pengguna FinTrack</p>
            </div>
            <a href="logout.php" class="bg-rose-500/20 hover:bg-rose-500/40 text-rose-300 px-6 py-3 rounded-2xl text-sm font-bold transition">Keluar</a>
        </nav>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
            <div class="grid grid-cols-1 gap-4">
                <div class="bg-white/5 border border-white/10 p-5 rounded-2xl">
                    <p class="text-slate-400 text-xs font-bold uppercase">Total User</p>
                    <p class="text-3xl font-black mt-2"><?= $total_user ?></p>
                </div>
                <div class="bg-emerald-500/10 border border-emerald-500/20 p-5 rounded-2xl">
                    <p class="text-emerald-400 text-xs font-bold uppercase">User Aktif</p>
                    <p class="text-3xl font-black mt-2 text-emerald-400"><?= $user_aktif ?></p>
                </div>
                <div class="bg-rose-500/10 border border-rose-500/20 p-5 rounded-2xl">
                    <p class="text-rose-400 text-xs font-bold uppercase">User Non-Aktif</p>
                    <p class="text-3xl font-black mt-2 text-rose-400"><?= $user_nonaktif ?></p>
                </div>
            </div>

            <div class="bg-white/5 border border-white/10 p-6 rounded-2xl flex flex-col items-center">
                <canvas id="userChart" height="200"></canvas>
            </div>
        </div>

        <form method="GET" class="flex gap-4 mb-6">
            <input type="text" name="search" placeholder="Cari username..." value="<?= htmlspecialchars($search) ?>" 
                class="flex-1 bg-white/5 border border-white/10 rounded-2xl px-6 py-4 text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
            <select name="filter_status" class="bg-white/5 border border-white/10 rounded-2xl px-4 py-4 text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="semua">Semua</option>
                <option value="aktif" <?= $filter_status == 'aktif' ? 'selected' : '' ?>>Aktif</option>
                <option value="nonaktif" <?= $filter_status == 'nonaktif' ? 'selected' : '' ?>>Non-Aktif</option>
            </select>
            <button type="submit" class="bg-blue-600 px-8 py-4 rounded-2xl font-bold hover:bg-blue-700 transition">Cari</button>
        </form>

        <div class="overflow-x-auto bg-white/5 rounded-2xl border border-white/10">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-slate-400 border-b border-white/10">
                        <th class="py-4 px-6 text-left">Username</th>
                        <th class="py-4 px-6 text-left">Status</th>
                        <th class="py-4 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = $users_list->fetch_assoc()): ?>
                        <tr class="border-b border-white/5 hover:bg-white/5 transition">
                            <td class="py-4 px-6 font-semibold"><?= htmlspecialchars($user['username']) ?></td>
                            <td class="py-4 px-6">
                                <span class="<?= $user['is_active'] ? 'text-emerald-400' : 'text-rose-400' ?> font-bold">
                                    <?= $user['is_active'] ? 'Aktif' : 'Non-Aktif' ?>
                                </span>
                            </td>
                            <td class="py-4 px-6 text-right">
                                <form method="POST">
                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                    <input type="hidden" name="status_sekarang" value="<?= $user['is_active'] ?>">
                                    <button type="submit" name="action_toggle_status" class="text-xs font-bold text-blue-400 hover:text-blue-300 underline">
                                        <?= $user['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        const ctx = document.getElementById('userChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Aktif', 'Non-Aktif'],
                datasets: [{
                    data: [<?= $user_aktif ?>, <?= $user_nonaktif ?>],
                    backgroundColor: ['#10b981', '#f43f5e'],
                    borderWidth: 0
                }]
            },
            options: { plugins: { legend: { labels: { color: 'white' } } } }
        });
    </script>
</body>
</html>