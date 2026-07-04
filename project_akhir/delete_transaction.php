<?php
include 'auth.php';
include 'koneksi.php';

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $uid = (int)$_SESSION['user_id'];
    
    // Menghapus data dari kalkulasi aktif tanpa merusak struktur log/histori tabel lama
    $stmt = $conn->prepare("UPDATE transaksi SET is_deleted = 1 WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $id, $uid);
    $stmt->execute();
}
header("Location: dashboard_user.php?status=success_delete");
exit;
?>