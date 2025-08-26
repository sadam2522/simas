<?php
session_start();
include '../config/db.php';

// Redirect jika bukan user
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $judul = trim($_POST['judul']);
    $isi = trim($_POST['isi']);
    $lokasi = trim($_POST['lokasi']);
    $tanggal_kejadian = $_POST['tanggal_kejadian'];
    
    // Validasi
    if (empty($judul) || empty($isi) || empty($lokasi) || empty($tanggal_kejadian)) {
        $error = "Semua field wajib diisi!";
    } else {
        // Upload gambar jika ada
        $gambar = null;
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $file_type = $_FILES['gambar']['type'];
            
            if (in_array($file_type, $allowed_types)) {
                $target_dir = "../uploads/";
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }
                
                $file_extension = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
                $filename = 'laporan_' . time() . '_' . $user_id . '.' . $file_extension;
                $target_file = $target_dir . $filename;
                
                if (move_uploaded_file($_FILES['gambar']['tmp_name'], $target_file)) {
                    $gambar = 'uploads/' . $filename;
                } else {
                    $error = "Gagal mengupload gambar.";
                }
            } else {
                $error = "Hanya file JPEG, PNG, dan GIF yang diizinkan.";
            }
        }
        
        if (empty($error)) {
            // Simpan laporan ke database
            $stmt = $conn->prepare("INSERT INTO laporan (user_id, judul, isi, lokasi, tanggal_kejadian, gambar) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssss", $user_id, $judul, $isi, $lokasi, $tanggal_kejadian, $gambar);
            
            if ($stmt->execute()) {
                $success = "Laporan berhasil dikirim!";
                // Reset form
                $_POST = array();
            } else {
                $error = "Terjadi kesalahan: " . $stmt->error;
            }
            
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Laporan - Sistem Laporan Masyarakat</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .form-container {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .page-header {
            background: linear-gradient(135deg, #171749 0%, #0a58ca 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        .user-nav {
            background-color: #e9ecef;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 2rem;
        }
             .btn-glow {
    background-color: #171749;
    color: #fff;
    border: none;
    transition: all 0.3s ease;
}

.user-nav .nav-link {
    color: #171749;
    font-weight: 500;
    padding: 10px 15px;
    border-radius: 6px;
    transition: all 0.3s ease;
}

.user-nav .nav-link:hover {
    background-color: #171749;
    color: #fff;
    box-shadow: 0 0 12px #171749; /* efek nyala */
    transform: scale(1.02);       /* sedikit membesar */
}

.user-nav .nav-link.active {
    background-color: #171749;
    color: #fff !important;
    font-weight: 600;
    box-shadow: 0 0 12px #171749; /* active juga nyala */
}
    </style>
</head>
<body>
    <!-- Header -->
    <header class="page-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="display-5 fw-bold">Buat Laporan Baru</h1>
                    <p class="lead">Sampaikan keluhan atau masalah yang Anda temui</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="dashboard.php" class="btn btn-light me-2">
                        <i class="fas fa-arrow-left me-1"></i>Kembali
                    </a>
                    <a href="../logout.php" class="btn btn-outline-light">
                        <i class="fas fa-sign-out-alt me-1"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="row">
            <!-- Sidebar Navigation -->
            <div class="col-md-3 mb-4">
                <div class="user-nav">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="buat_laporan.php">
                                <i class="fas fa-plus me-2"></i>Buat Laporan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="laporan_saya.php">
                                <i class="fas fa-list me-2"></i>Laporan Saya
                            </a>
                        </li>
                        
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9">
                <div class="form-container">
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <?php if (!empty($success)): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="judul" class="form-label">Judul Laporan *</label>
                            <input type="text" class="form-control" id="judul" name="judul" 
                                   value="<?php echo isset($_POST['judul']) ? htmlspecialchars($_POST['judul']) : ''; ?>" 
                                   required placeholder="Contoh: Jalan Rusak di Jl. Merdeka">
                        </div>

                        <div class="mb-3">
                            <label for="isi" class="form-label">Isi Laporan *</label>
                            <textarea class="form-control" id="isi" name="isi" rows="6" 
                                      required placeholder="Jelaskan secara detail masalah yang Anda laporkan"><?php echo isset($_POST['isi']) ? htmlspecialchars($_POST['isi']) : ''; ?></textarea>
                            <div class="form-text">Jelaskan dengan jelas dan lengkap untuk memudahkan proses penanganan.</div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="lokasi" class="form-label">Lokasi Kejadian *</label>
                                    <input type="text" class="form-control" id="lokasi" name="lokasi" 
                                           value="<?php echo isset($_POST['lokasi']) ? htmlspecialchars($_POST['lokasi']) : ''; ?>" 
                                           required placeholder="Contoh: Jl. Merdeka No. 123">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="tanggal_kejadian" class="form-label">Tanggal Kejadian *</label>
                                    <input type="date" class="form-control" id="tanggal_kejadian" name="tanggal_kejadian" 
                                           value="<?php echo isset($_POST['tanggal_kejadian']) ? $_POST['tanggal_kejadian'] : ''; ?>" 
                                           required max="<?php echo date('Y-m-d'); ?>">
                                </div>
                            </div>
                        </div>

                        <!-- <div class="mb-3">
                            <label for="gambar" class="form-label">Upload Gambar (Opsional)</label>
                            <input type="file" class="form-control" id="gambar" name="gambar" accept="image/*">
                            <div class="form-text">Format yang didukung: JPG, PNG, GIF. Maksimal 2MB.</div>
                            <div id="imagePreview" class="mt-2"></div>
                        </div> -->

                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Tips:</strong> 
                            <ul class="mb-0 mt-2">
                                <li>Gunakan judul yang jelas dan deskriptif</li>
                                <li>Jelaskan lokasi dengan spesifik</li>
                                <!-- <li>Sertakan foto untuk bukti yang lebih kuat</li> -->
                                <li>Pastikan informasi yang diberikan akurat</li>
                            </ul>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-glow btn-lg">
                                <i class="fas fa-paper-plane me-2"></i>Kirim Laporan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

   <footer class="text-white py-4 mt-5" style="background-color: #171749;">
        <div class="container">
            <div class="text-center">
                 <p class="mb-0">&copy; 2025 SIMAS > Sistem Informasi Masyarakat </p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Preview image sebelum upload
        document.getElementById('gambar').addEventListener('change', function(e) {
            const preview = document.getElementById('imagePreview');
            preview.innerHTML = '';
            
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.style.maxWidth = '100%';
                    img.style.maxHeight = '200px';
                    img.style.borderRadius = '8px';
                    preview.appendChild(img);
                }
                
                reader.readAsDataURL(this.files[0]);
            }
        });
    </script>
</body>
</html>