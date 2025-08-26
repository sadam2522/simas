<?php
session_start();
require_once '../config.php';

// Redirect jika bukan admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_user'])) {
    $user_id = intval($_POST['user_id']);
    $nama = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $perangkat_daerah_id = isset($_POST['perangkat_daerah_id']) ? intval($_POST['perangkat_daerah_id']) : null;
    
    // Validasi
    if (empty($nama) || empty($email) || empty($role)) {
        header("Location: users.php?error=Semua field harus diisi");
        exit();
    }
    
    // Update user
    $query = "UPDATE users SET nama = ?, email = ?, role = ?, perangkat_daerah_id = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sssii", $nama, $email, $role, $perangkat_daerah_id, $user_id);
    
    if ($stmt->execute()) {
        header("Location: users.php?success=User berhasil diupdate");
    } else {
        header("Location: users.php?error=Gagal update user: " . $stmt->error);
    }
    
    $stmt->close();
} else {
    header("Location: users.php");
}
exit();
?>