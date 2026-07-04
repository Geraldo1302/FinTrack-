<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard_user.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id" class="scroll-smooth">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FinTrack - Smart Financial Management</title>
    <script src="https://cdn.tailwindcss.com"></script>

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

<body class="text-white overflow-x-hidden">

    <!-- Overlay Gelap -->
    <div class="fixed inset-0 bg-black/75 -z-10"></div>

    <!-- Navbar -->
    <header class="fixed top-0 left-0 right-0 z-50 backdrop-blur-xl bg-slate-950/60 border-b border-white/10">
        <div class="max-w-7xl mx-auto px-6 py-4 flex justify-between items-center">

            <!-- Logo -->
            <div class="flex items-center gap-4">
                <!-- Logo Image -->
                <div class="w-14 h-14 rounded-2xl overflow-hidden border border-white/10 shadow-xl bg-white/10 backdrop-blur-xl">
                    <img src="logo.png" alt="Logo FinTrack" class="w-full h-full object-cover">
                </div>

                <!-- Text -->
                <div>
                    <h1 class="text-2xl font-black tracking-tight leading-none">FinTrack</h1>
                    <p class="text-[11px] uppercase tracking-[4px] text-blue-300 mt-1">Smart Finance</p>
                </div>
            </div>

            <!-- Button -->
            <div class="flex items-center gap-3">
                <a href="login.php" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 transition font-semibold text-sm shadow-lg shadow-blue-500/20">
                    Masuk
                </a>
                <!-- Tampilan tetap utuh, href diarahkan kembali ke login -->
                <a href="login.php" class="px-5 py-2.5 rounded-xl border border-white/10 bg-white/10 hover:bg-white/20 transition font-semibold text-sm">
                    Daftar
                </a>
            </div>

        </div>
    </header>

    <!-- Hero -->
    <section class="min-h-screen flex items-center justify-center pt-32 pb-20 px-6">
        <div class="max-w-5xl mx-auto flex items-center justify-center text-center">
            <!-- Hero Content -->
            <div class="space-y-8 flex flex-col items-center">
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-blue-500/20 border border-blue-500/20 text-blue-200 text-xs font-bold uppercase tracking-[2px] backdrop-blur-xl">
                    📊 Financial Management Modern
                </div>

                <h1 class="text-5xl md:text-7xl font-black leading-tight tracking-tight">
                    Kelola <span class="bg-gradient-to-r from-blue-400 to-emerald-400 bg-clip-text text-transparent">Keuangan</span> Dengan Lebih Modern
                </h1>

                <p class="text-slate-200 text-lg leading-relaxed max-w-3xl">
                    FinTrack membantu Anda mencatat pemasukan, pengeluaran, serta memantau kondisi finansial secara real-time dengan tampilan modern dan pengalaman yang nyaman.
                </p>

                <!-- Button -->
                <div class="flex flex-col sm:flex-row gap-4 pt-2">
                    <a href="login.php" class="px-8 py-4 rounded-2xl bg-gradient-to-r from-blue-600 to-blue-700 hover:scale-105 transition-all duration-300 font-bold text-center shadow-2xl shadow-blue-500/20">
                        Mulai Sekarang
                    </a>
                    <a href="#fitur" class="px-8 py-4 rounded-2xl border border-white/10 bg-white/10 hover:bg-white/20 transition-all duration-300 font-semibold text-center backdrop-blur-xl">
                        Lihat Fitur
                    </a>
                </div>

                <!-- Stats -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-10 w-full max-w-3xl">
                    <div class="bg-white/10 border border-white/10 rounded-3xl p-6 backdrop-blur-xl">
                        <h3 class="text-3xl font-black text-blue-400">24/7</h3>
                        <p class="text-sm text-slate-200 mt-1">Akses Sistem</p>
                    </div>
                    <div class="bg-white/10 border border-white/10 rounded-3xl p-6 backdrop-blur-xl">
                        <h3 class="text-3xl font-black text-emerald-400">100%</h3>
                        <p class="text-sm text-slate-200 mt-1">Real-Time</p>
                    </div>
                    <div class="bg-white/10 border border-white/10 rounded-3xl p-6 backdrop-blur-xl">
                        <h3 class="text-3xl font-black text-pink-400">Easy</h3>
                        <p class="text-sm text-slate-200 mt-1">User Friendly</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features -->
    <section id="fitur" class="py-24 px-6">
        <div class="max-w-7xl mx-auto">
            <!-- Heading -->
            <div class="text-center max-w-2xl mx-auto mb-16">
                <span class="inline-flex px-4 py-2 rounded-full bg-white/10 border border-white/10 text-sm text-blue-200 font-semibold backdrop-blur-xl">
                    Fitur Yang Tersedia
                </span>
                <h2 class="text-4xl md:text-5xl font-black mt-6">Semua Yang Anda Butuhkan</h2>
                <p class="text-slate-200 mt-5 text-lg">
                    Kelola seluruh aktivitas finansial dengan fitur modern, cepat, dan mudah digunakan.
                </p>
            </div>

            <!-- Cards -->
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                <!-- Card -->
                <div class="bg-white/10 border border-white/10 rounded-[30px] p-8 hover:-translate-y-2 transition duration-300 backdrop-blur-xl">
                    <div class="w-16 h-16 rounded-2xl bg-blue-500/20 flex items-center justify-center text-3xl mb-6">💰</div>
                    <h3 class="text-2xl font-black mb-3">Pemasukan</h3>
                    <p class="text-slate-200 leading-relaxed">
                        Catat seluruh pemasukan Anda secara otomatis dan pantau perkembangan saldo secara real-time.
                    </p>
                </div>

                <!-- Card -->
                <div class="bg-white/10 border border-white/10 rounded-[30px] p-8 hover:-translate-y-2 transition duration-300 backdrop-blur-xl">
                    <div class="w-16 h-16 rounded-2xl bg-red-500/20 flex items-center justify-center text-3xl mb-6">📉</div>
                    <h3 class="text-2xl font-black mb-3">Pengeluaran</h3>
                    <p class="text-slate-200 leading-relaxed">
                        Pantau seluruh pengeluaran agar keuangan tetap stabil dan lebih terkontrol setiap harinya.
                    </p>
                </div>

                <!-- Card -->
                <div class="bg-white/10 border border-white/10 rounded-[30px] p-8 hover:-translate-y-2 transition duration-300 backdrop-blur-xl">
                    <div class="w-16 h-16 rounded-2xl bg-emerald-500/20 flex items-center justify-center text-3xl mb-6">🎯</div>
                    <h3 class="text-2xl font-black mb-3">Dana Darurat</h3>
                    <p class="text-slate-200 leading-relaxed">
                        Tentukan target dana darurat dan lihat progres pencapaian Anda secara otomatis.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="border-t border-white/10 py-8 mt-16 bg-black/40 backdrop-blur-xl">
        <div class="max-w-7xl mx-auto px-6 flex flex-col md:flex-row justify-between items-center gap-4">
            <p class="text-slate-300 text-sm">&copy; <?= date('Y') ?> FinTrack. All Rights Reserved.</p>
            <div class="flex gap-6 text-sm text-slate-300">
                <span>Modern UI</span>
                <span>Secure System</span>
                <span>Fast Performance</span>
            </div>
        </div>
    </footer>

</body>
</html>