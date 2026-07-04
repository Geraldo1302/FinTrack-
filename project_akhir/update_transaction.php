<?php
include 'auth.php';
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Pastikan data POST terkirim
    if (!isset($_POST['id'], $_POST['tanggal'], $_POST['kategori_id'], $_POST['jumlah'], $_POST['keterangan'])) {
        die("Data tidak lengkap.");
    }

    $id = (int)$_POST['id'];
    $uid = (int)$_SESSION['user_id'];
    $tanggal = $_POST['tanggal'];
    $kategori_id = (int)$_POST['kategori_id'];
    $jumlah = (float)$_POST['jumlah'];
    $keterangan = trim($_POST['keterangan']);

    // Ambil jenis berdasarkan kategori yang dipilih
    $check_cat = $conn->prepare("SELECT jenis FROM kategori WHERE id = ?");
    $check_cat->bind_param("i", $kategori_id);
    $check_cat->execute();
    $result_cat = $check_cat->get_result();

    if ($result_cat->num_rows === 1) {
        $jenis = $result_cat->fetch_assoc()['jenis'];

        if (!empty($tanggal) && $jumlah > 0) {
            // Perbaikan bind_param: 
            // "ssisdii" 
            // s = tanggal (string)
            // s = jenis (string)
            // i = kategori_id (integer)
            // d = jumlah (double/decimal)
            // s = keterangan (string)
            // i = id transaksi (integer)
            // i = user_id (integer)
            $stmt = $conn->prepare("UPDATE transaksi SET tanggal = ?, jenis = ?, kategori_id = ?, jumlah = ?, keterangan = ? WHERE id = ? AND user_id = ?");
            $stmt->bind_param("ssisdii", $tanggal, $jenis, $kategori_id, $jumlah, $keterangan, $id, $uid);
            
            if ($stmt->execute()) {
                // Log aktivitas
                $log_msg = "Mengupdate transaksi ID: $id";
                $conn->query("INSERT INTO log_aktivitas (user_id, aktivitas) VALUES ($uid, '$log_msg')");
                
                header("Location: dashboard_user.php?status=success_update");
                exit;
            } else {
                echo "Gagal mengupdate: " . $stmt->error;
            }
        } else {
            echo "Data tidak valid.";
        }
    } else {
        echo "Kategori tidak ditemukan.";
    }
} else {
    header("Location: dashboard_user.php");
    exit;
}
?>