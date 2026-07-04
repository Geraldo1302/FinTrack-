<?php
session_start();
include 'koneksi.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $hasUpperCase = preg_match('/[A-Z]/', $password);
    
    // 1. Validasi Backend
    if (!filter_var($username, FILTER_VALIDATE_EMAIL) || !str_ends_with($username, '@gmail.com')) {
        $error = "Pendaftaran gagal. Username wajib menggunakan email @gmail.com.";
    } elseif (strlen($password) < 8 || !$hasUpperCase) {
        $error = "Password minimal 8 karakter dan harus mengandung setidaknya satu huruf besar.";
    } else {
        $check = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $check->bind_param("s", $username);
        $check->execute();
        
        if ($check->get_result()->num_rows > 0) {
            $error = "Email tersebut sudah terdaftar.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, password, role, is_active) VALUES (?, ?, 'user', 1)");
            $stmt->bind_param("ss", $username, $hashed_password);
            
            if ($stmt->execute()) {
                $success = "Registrasi berhasil! Silakan <a href='login.php' class='text-blue-400 font-bold hover:underline'>Login</a>.";
            } else {
                $error = "Terjadi kesalahan sistem.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi - FinTrack</title>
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
            <h1 class="text-3xl font-black mt-5 tracking-tight">Buat Akun</h1>
            <p class="text-slate-300 text-sm mt-2">Daftarkan akun Anda untuk mengelola keuangan.</p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-500/10 border border-red-500/20 text-red-300 text-sm rounded-2xl p-4 mb-5 text-center font-medium"><?= $error ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="bg-emerald-500/10 border border-emerald-500/20 text-emerald-300 text-sm rounded-2xl p-4 mb-5 text-center font-medium"><?= $success ?></div>
        <?php endif; ?>

        <form method="POST" id="regForm" class="space-y-5">
            <div>
                <label class="block text-sm font-semibold text-slate-200 mb-2">Email Gmail</label>
                <input type="email" name="username" id="username" required placeholder="nama@gmail.com" 
                    class="w-full bg-white/10 border border-white/10 rounded-2xl px-5 py-4 text-white placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                <p id="usernameHint" class="text-[11px] text-rose-300 mt-1 hidden">Wajib menggunakan @gmail.com</p>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-200 mb-2">Password</label>
                <input type="password" name="password" id="password" required placeholder="Min 8 karakter + huruf besar" 
                    class="w-full bg-white/10 border border-white/10 rounded-2xl px-5 py-4 text-white placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                <div class="mt-2">
                    <div class="h-1 w-full bg-white/10 rounded-full overflow-hidden">
                        <div id="strengthBar" class="h-full w-0 transition-all duration-300"></div>
                    </div>
                </div>
            </div>

            <button type="submit" class="w-full bg-gradient-to-r from-blue-600 to-emerald-500 hover:scale-[1.02] transition-all duration-300 text-white font-bold py-4 rounded-2xl shadow-2xl shadow-blue-500/20">
                Daftar Sekarang
            </button>
        </form>

        <div class="text-center mt-6">
            <p class="text-sm text-slate-300">
                Sudah punya akun? <a href="login.php" class="text-blue-400 hover:text-blue-300 font-semibold transition">Login disini</a>
            </p>
        </div>
    </div>

    <script>
        const usernameInput = document.getElementById('username');
        const usernameHint = document.getElementById('usernameHint');
        const passwordInput = document.getElementById('password');
        const strengthBar = document.getElementById('strengthBar');
        const regForm = document.getElementById('regForm');

        // Validasi Email
        usernameInput.addEventListener('input', function() {
            usernameHint.classList.toggle('hidden', this.value === '' || this.value.endsWith('@gmail.com'));
        });

        // Validasi Kekuatan Password
        passwordInput.addEventListener('input', function() {
            const pass = this.value;
            let score = 0;
            if (pass.length >= 8) score++;
            if (/[A-Z]/.test(pass)) score++;
            
            strengthBar.style.width = (score * 50) + '%';
            strengthBar.className = `h-full transition-all duration-300 ${score === 2 ? 'bg-emerald-500' : 'bg-rose-500'}`;
        });

        // Interseptor Form Submit
        regForm.addEventListener('submit', function(e) {
            if (!usernameInput.value.endsWith('@gmail.com')) {
                e.preventDefault();
                alert('Username wajib berupa email @gmail.com');
            } else if (passwordInput.value.length < 8 || !/[A-Z]/.test(passwordInput.value)) {
                e.preventDefault();
                alert('Password minimal 8 karakter dan harus mengandung huruf besar.');
            }
        });
    </script>
</body>
</html>