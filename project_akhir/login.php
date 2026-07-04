<?php
session_start();
include 'koneksi.php';

$error = '';

// Jika sudah login
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin_panel.php");
    } else {
        header("Location: dashboard_user.php");
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // 1. VALIDASI BACKEND: Pastikan username menggunakan format @gmail.com
    if (!filter_var($username, FILTER_VALIDATE_EMAIL) || !str_ends_with($username, '@gmail.com')) {
        $error = "Format login gagal. Username wajib menggunakan email @gmail.com valid.";
    } else {

        // Ambil data user
        $stmt = $conn->prepare("SELECT id, password, role, is_active FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $user = $result->fetch_assoc();

            // Cek akun aktif
            if ((int)$user['is_active'] === 0) {
                $error = "Akun Anda telah dinonaktifkan oleh Administrator.";
            } else {

                // Verifikasi password
                if (password_verify($password, $user['password'])) {

                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $username;
                    $_SESSION['role'] = $user['role'];

                    // Log aktivitas
                    $uid = $user['id'];

                    $log_stmt = $conn->prepare("
                        INSERT INTO log_aktivitas (user_id, aktivitas)
                        VALUES (?, 'Pengguna berhasil login ke dalam sistem')
                    ");

                    $log_stmt->bind_param("i", $uid);
                    $log_stmt->execute();

                    // Redirect
                    if ($user['role'] === 'admin') {
                        header("Location: admin_panel.php");
                    } else {
                        header("Location: dashboard_user.php");
                    }
                    exit;

                } else {
                    $error = "Username atau password salah.";
                }
            }
        } else {
            $error = "Username atau password salah.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - FinTrack</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-image: url('bg.png');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: scroll;
        }
    </style>
</head>

<body class="min-h-screen flex items-center justify-center relative text-white px-6 py-10 overflow-y-auto">
    <div class="absolute inset-0 bg-black/75 -z-20"></div>

    <div class="absolute inset-0 -z-10 overflow-hidden">
        <div class="absolute top-0 left-0 w-[500px] h-[500px] bg-blue-600/20 blur-3xl rounded-full"></div>
        <div class="absolute bottom-0 right-0 w-[500px] h-[500px] bg-emerald-500/20 blur-3xl rounded-full"></div>
    </div>

    <div class="w-full max-w-md bg-white/10 backdrop-blur-2xl border border-white/10 rounded-[35px] p-8 shadow-2xl">

        <div class="text-center mb-8">
            <div class="w-24 h-24 rounded-3xl overflow-hidden mx-auto border border-white/10 shadow-2xl">
                <img src="logo.png" alt="Logo FinTrack" class="w-full h-full object-cover">
            </div>

            <h1 class="text-3xl font-black mt-5 tracking-tight">Selamat Datang</h1>
            <p class="text-slate-300 text-sm mt-2 leading-relaxed">
                Masuk ke akun FinTrack Anda untuk mengelola keuangan dengan lebih modern dan terstruktur.
            </p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-500/10 border border-red-500/20 text-red-300 text-sm rounded-2xl p-4 mb-5 text-center font-medium">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" id="loginForm" class="space-y-5">

            <div>
                <label class="block text-sm font-semibold text-slate-200 mb-2">
                    Email Gmail
                </label>
                <input
                    type="email"
                    name="username"
                    id="username"
                    placeholder="nama@gmail.com"
                    required
                    class="w-full bg-white/10 border border-white/10 rounded-2xl px-5 py-4 text-white placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                <p id="usernameHint" class="text-[11px] text-rose-300 mt-1 hidden"></p>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-200 mb-2">
                    Password
                </label>
                <input
                    type="password"
                    name="password"
                    id="password"
                    placeholder="Masukkan password"
                    required
                    class="w-full bg-white/10 border border-white/10 rounded-2xl px-5 py-4 text-white placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                
                <div class="mt-2 space-y-1">

                    <p id="passwordHint" class="text-[10px] text-slate-400 leading-normal mt-1">
                    </p>
                </div>
            </div>

            <button
                type="submit"
                class="w-full bg-gradient-to-r from-blue-600 to-emerald-500 hover:scale-[1.02] transition-all duration-300 text-white font-bold py-4 rounded-2xl shadow-2xl shadow-blue-500/20">
                Masuk Sekarang
            </button>

        </form>

        <div class="text-center mt-6">
            <p class="text-sm text-slate-300">
                Belum punya akun?
                <a href="register.php" class="text-blue-400 hover:text-blue-300 font-semibold transition">
                    Daftar Sekarang
                </a>
            </p>
        </div>

    </div>

    <script>
        const usernameInput = document.getElementById('username');
        const usernameHint = document.getElementById('usernameHint');
        const passwordInput = document.getElementById('password');
        const strengthText = document.getElementById('strengthText');
        const strengthBar = document.getElementById('strengthBar');
        const loginForm = document.getElementById('loginForm');

        // 1. Validasi Username Real-time (@gmail.com)
        usernameInput.addEventListener('input', function() {
            const val = this.value.trim();
            if (val !== '' && !val.endsWith('@gmail.com')) {
                usernameHint.classList.remove('hidden');
            } else {
                usernameHint.classList.add('hidden');
            }
        });

        // 2. Evaluasi Kekuatan Password Real-time
        passwordInput.addEventListener('input', function() {
            const pass = this.value;
            let score = 0;

            if (pass.length === 0) {
                strengthText.innerText = 'Kekuatan password: Belum diisi';
                strengthText.className = 'text-slate-400 font-medium';
                strengthBar.className = 'h-full bg-transparent transition-all duration-300 w-0';
                return;
            }

            // Aturan Kriteria Keamanan
            if (pass.length >= 8) score++; // Cek panjang karakter
            if (/[A-Z]/.test(pass) && /[a-z]/.test(pass)) score++; // Kombinasi huruf besar & kecil
            if (/[0-9]/.test(pass)) score++; // Mengandung angka
            if (/[^A-Za-z0-9]/.test(pass)) score++; // Mengandung simbol

            // Mengubah tampilan bar berdasarkan skor
            if (score <= 1) {
                strengthText.className = 'text-rose-400 font-bold';
                strengthBar.className = 'h-full bg-rose-500 transition-all duration-300 w-1/4';
            } else if (score === 2) {
                strengthText.className = 'text-amber-400 font-bold';
                strengthBar.className = 'h-full bg-amber-500 transition-all duration-300 w-1/2';
            } else if (score === 3) {
                strengthText.className = 'text-blue-400 font-bold';
                strengthBar.className = 'h-full bg-blue-500 transition-all duration-300 w-3/4';
            } else if (score === 4) {
                strengthText.className = 'text-emerald-400 font-bold';
                strengthBar.className = 'h-full bg-emerald-500 transition-all duration-300 w-full';
            }
        });

        // 3. Interseptor Validasi sebelum Form Dikirim (Submit Protection)
        loginForm.addEventListener('submit', function(e) {
            const emailVal = usernameInput.value.trim();
            if (!emailVal.endsWith('@gmail.com')) {
                e.preventDefault();
                alert('Gagal mengirim! Username wajib berupa email @gmail.com yang valid.');
                usernameInput.focus();
            }
        });
    </script>
</body>
</html>