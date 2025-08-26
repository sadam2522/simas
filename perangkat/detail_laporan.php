<?php
session_start();
require_once '../config/db.php';

// Redirect jika bukan perangkat daerah
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'perangkat_daerah') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Debug: Tampilkan informasi session
error_log("User ID: $user_id, Role: " . $_SESSION['role']);

// Cara SEDERHANA: Ambil perangkat daerah dari user langsung
$query_user = "SELECT u.*, pd.nama as perangkat_nama, pd.id as perangkat_id 
               FROM users u 
               LEFT JOIN perangkat_daerah pd ON u.perangkat_daerah_id = pd.id 
               WHERE u.id = ?";
$stmt = $conn->prepare($query_user);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result_user = $stmt->get_result();

if ($result_user->num_rows == 0) {
    error_log("User tidak ditemukan di database. Logout...");
    header("Location: ../logout.php");
    exit();
}

$user_data = $result_user->fetch_assoc();
$stmt->close();

// Cek jika user tidak memiliki perangkat daerah
if (empty($user_data['perangkat_daerah_id'])) {
    error_log("User tidak memiliki perangkat daerah yang ditugaskan");
    die("<div class='container mt-5'>
        <div class='alert alert-danger'>
            <h4>Akun Tidak Terkait dengan Perangkat Daerah</h4>
            <p>Akun Anda belum ditugaskan ke perangkat daerah tertentu.</p>
            <p>Silakan hubungi administrator untuk menugaskan akun Anda ke perangkat daerah.</p>
            <p>Email: " . htmlspecialchars($user_data['email']) . "</p>
            <a href='../logout.php' class='btn btn-warning'>Logout</a>
        </div>
    </div>");
}

$perangkat_id = $user_data['perangkat_daerah_id'];
$perangkat_nama = $user_data['perangkat_nama'];

error_log("Perangkat Daerah: ID=$perangkat_id, Nama=$perangkat_nama");

// Ambil ID laporan dari URL
if (!isset($_GET['id'])) {
    header("Location: laporan.php");
    exit();
}

$laporan_id = intval($_GET['id']);

// Ambil data laporan (hanya yang ditugaskan ke perangkat daerah ini)
$query = "SELECT l.*, lp.status as status_perangkat, lp.catatan, lp.created_at as ditugaskan_pada, lp.updated_at
          FROM laporan l
          JOIN laporan_perangkat lp ON l.id = lp.laporan_id
          WHERE l.id = ? AND lp.perangkat_daerah_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $laporan_id, $perangkat_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    error_log("Laporan tidak ditemukan atau tidak ditugaskan ke perangkat ini");
    header("Location: laporan.php");
    exit();
}

$laporan = $result->fetch_assoc();
$stmt->close();

// Ambil data pelapor
$stmt = $conn->prepare("SELECT nama, email FROM users WHERE id = ?");
$stmt->bind_param("i", $laporan['user_id']);
$stmt->execute();
$result_pelapor = $stmt->get_result();
$pelapor = $result_pelapor->fetch_assoc();
$stmt->close();

// Update status laporan
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $status = $_POST['status'];
    $catatan = trim($_POST['catatan']);
    
    $stmt = $conn->prepare("UPDATE laporan_perangkat SET status = ?, catatan = ?, updated_at = NOW() WHERE laporan_id = ? AND perangkat_daerah_id = ?");
    $stmt->bind_param("ssii", $status, $catatan, $laporan_id, $perangkat_id);
    
    if ($stmt->execute()) {
        $success = "Status laporan berhasil diupdate!";
        // Refresh data
        header("Location: detail_laporan.php?id=" . $laporan_id . "&success=" . urlencode($success));
        exit();
    } else {
        $error = "Gagal update status: " . $stmt->error;
    }
    
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Laporan - Perangkat Daerah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .page-header {
            background: linear-gradient(135deg, #171749 0%, #0a58ca 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        .perangkat-nav {
            background-color: #e9ecef;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 2rem;
        }
        .laporan-img {
            max-width: 100%;
            height: auto;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            display: inline-block;
        }
        .status-diterima { background-color: #ffc107; color: #000; }
        .status-diproses { background-color: #17a2b8; color: #fff; }
        .status-selesai { background-color: #28a745; color: #fff; }
        .status-ditolak { background-color: #dc3545; color: #fff; }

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
.bg-custom {
        background-color: #171749 !important;
    }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="page-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="display-5 fw-bold">Kelola Laporan</h1>
                    <p class="lead"><?php echo htmlspecialchars($perangkat_nama); ?></p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="laporan.php" class="btn btn-light me-2">
                        <i class="fas fa-arrow-left me-1"></i>Kembali ke Daftar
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
                            <a class="nav-link active" href="laporan.php">
                                <i class="fas fa-plus me-2"></i>Daftar Laporan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="laporan.php">
                                <i class="fas fa-plus me-2"></i> Laporan
                            </a>
                        </li>
                        
                    </ul>
                </div>
            </div>

           

            <!-- Main Content -->
            <div class="col-md-9">
                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($_GET['success']); ?></div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <!-- Informasi Laporan -->
                <div class="card mb-4">
                    <div class="card-header bg-custom text-white">
                        <h4 class="mb-0"><?php echo htmlspecialchars($laporan['judul']); ?></h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-4">
                                    <h5>Deskripsi Laporan</h5>
                                    <p class="text-muted"><?php echo nl2br(htmlspecialchars($laporan['isi'])); ?></p>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <h6>Lokasi Kejadian</h6>
                                            <p class="text-muted"><?php echo htmlspecialchars($laporan['lokasi']); ?></p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <h6>Tanggal Kejadian</h6>
                                            <p class="text-muted"><?php echo date('d M Y', strtotime($laporan['tanggal_kejadian'])); ?></p>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <h6>Tanggal Dilaporkan</h6>
                                            <p class="text-muted"><?php echo date('d M Y H:i', strtotime($laporan['created_at'])); ?></p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <h6>Ditugaskan Pada</h6>
                                            <p class="text-muted"><?php echo date('d M Y H:i', strtotime($laporan['ditugaskan_pada'])); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <?php if (!empty($laporan['gambar'])): ?>
                                    <div class="mb-4">
                                        <h6>Gambar Lampiran</h6>
                                        <img src="../<?php echo $laporan['gambar']; ?>" alt="Gambar Laporan" class="laporan-img">
                                    </div>
                                <?php endif; ?>

                                <!-- Informasi Pelapor -->
                                <div class="card mb-3">
                                    <div class="card-header bg-success text-white">
                                        <h6 class="mb-0">Informasi Pelapor</h6>
                                    </div>
                                    <div class="card-body">
                                        <p class="mb-1"><strong>Nama:</strong> <?php echo htmlspecialchars($pelapor['nama']); ?></p>
                                        <p class="mb-0"><strong>Email:</strong> <?php echo htmlspecialchars($pelapor['email']); ?></p>
                                    </div>
                                </div>

                                <!-- Status Saat Ini -->
                                <div class="card">
                                    <div class="card-header bg-warning">
                                        <h6 class="mb-0">Status Saat Ini</h6>
                                    </div>
                                    <div class="card-body text-center">
                                        <?php 
                                        $status_class = 'status-diterima';
                                        switch($laporan['status_perangkat']) {
                                            case 'diproses': $status_class = 'status-diproses'; break;
                                            case 'selesai': $status_class = 'status-selesai'; break;
                                            case 'ditolak': $status_class = 'status-ditolak'; break;
                                        }
                                        ?>
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <?php echo ucfirst($laporan['status_perangkat']); ?>
                                        </span>
                                        <p class="small text-muted mt-2 mb-0">
                                            Terakhir update: <?php echo date('d M Y H:i', strtotime($laporan['updated_at'])); ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Update Status -->
                <div class="card">
                    <div class="card-header bg-custom text-white">
                        <h5 class="mb-0">Update Status Laporan</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Status</label>
                                        <select name="status" class="form-select" required>
                                            <option value="diterima" <?php echo $laporan['status_perangkat'] == 'diterima' ? 'selected' : ''; ?>>Diterima</option>
                                            <option value="diproses" <?php echo $laporan['status_perangkat'] == 'diproses' ? 'selected' : ''; ?>>Diproses</option>
                                            <option value="selesai" <?php echo $laporan['status_perangkat'] == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                                            <option value="ditolak" <?php echo $laporan['status_perangkat'] == 'ditolak' ? 'selected' : ''; ?>>Ditolak</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Tanggal Update</label>
                                        <input type="text" class="form-control" value="<?php echo date('d M Y H:i'); ?>" readonly>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Catatan / Tindakan</label>
                                <textarea name="catatan" class="form-control" rows="4" placeholder="Tambahkan catatan tentang tindakan yang telah dilakukan"><?php echo htmlspecialchars($laporan['catatan']); ?></textarea>
                                <div class="form-text">Catatan ini akan dilihat oleh admin.</div>
                            </div>

                            <div class="d-grid">
                                <button type="submit" name="update_status" class="btn btn-glow btn-lg">
                                    <i class="fas fa-save me-2"></i>Simpan Perubahan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Riwayat Status -->
                <div class="card mt-4">
                    <div class="card-header bg-custom text-white">
                        <h5 class="mb-0">Riwayat Status</h5>
                    </div>
                    <div class="card-body">
                        <div class="timeline">
                            <div class="timeline-item">
                                <div class="timeline-point"></div>
                                <div class="timeline-content">
                                    <h6 class="mb-1">Laporan Diterima</h6>
                                    <p class="text-muted small mb-0">Laporan masuk ke sistem</p>
                                    <small class="text-muted"><?php echo date('d M Y H:i', strtotime($laporan['created_at'])); ?></small>
                                </div>
                            </div>
                            
                            <div class="timeline-item">
                                <div class="timeline-point"></div>
                                <div class="timeline-content">
                                    <h6 class="mb-1">Ditugaskan ke <?php echo htmlspecialchars($perangkat_nama); ?></h6>
                                    <p class="text-muted small mb-0">Laporan dialihkan ke instansi terkait</p>
                                    <small class="text-muted"><?php echo date('d M Y H:i', strtotime($laporan['ditugaskan_pada'])); ?></small>
                                </div>
                            </div>
                            
                            <div class="timeline-item">
                                <div class="timeline-point"></div>
                                <div class="timeline-content">
                                    <h6 class="mb-1">Status: <?php echo ucfirst($laporan['status_perangkat']); ?></h6>
                                    <p class="text-muted small mb-0">Status terakhir diperbarui</p>
                                    <small class="text-muted"><?php echo date('d M Y H:i', strtotime($laporan['updated_at'])); ?></small>
                                </div>
                            </div>
                        </div>
                    </div>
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
    <style>
        .timeline {
            position: relative;
            padding-left: 2rem;
        }
        .timeline-item {
            position: relative;
            margin-bottom: 2rem;
        }
        .timeline-point {
            position: absolute;
            left: -2rem;
            top: 0.3rem;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background-color: #f36e2b;
        }
        .timeline-content {
            padding-left: 1rem;
            border-left: 2px solid #f36e2b;
        }
    </style>
</body>
</html>