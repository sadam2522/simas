<?php
session_start();
include '../config/db.php';

// Redirect jika bukan user
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Ambil ID laporan dari URL
if (!isset($_GET['id'])) {
    header("Location: laporan_saya.php");
    exit();
}

$laporan_id = $_GET['id'];

// Ambil data laporan (hanya milik user yang login)
$stmt = $conn->prepare("SELECT * FROM laporan WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $laporan_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: laporan_saya.php");
    exit();
}

$laporan = $result->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Laporan - Sistem Laporan Masyarakat</title>
   <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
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
        .laporan-img {
            max-width: 100%;
            height: auto;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .status-timeline {
            border-left: 3px solid #f36e2b;
            padding-left: 1.5rem;
            margin-left: 0.5rem;
        }
        .timeline-item {
            position: relative;
            margin-bottom: 1.5rem;
        }
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -1.65rem;
            top: 0.3rem;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background-color: #f36e2b;
        }
          .bg-custom {
        background-color: #171749 !important;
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
                    <h1 class="display-5 fw-bold">Detail Laporan</h1>
                    <p class="lead">Informasi lengkap laporan Anda</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="laporan_saya.php" class="btn btn-light me-2">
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
                            <a class="nav-link" href="buat_laporan.php">
                                <i class="fas fa-plus me-2"></i>Buat Laporan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="laporan_saya.php">
                                <i class="fas fa-list me-2"></i>Laporan Saya
                            </a>
                        </li>
                        
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9">
                <div class="card mb-4">
                    <div class="card-header bg-custom text-white d-flex justify-content-between align-items-center">
                        <h4 class="mb-0"><?php echo htmlspecialchars($laporan['judul']); ?></h4>
                        <?php 
                        $status_class = 'status-diterima';
                        switch($laporan['status']) {
                            case 'diproses': $status_class = 'status-diproses'; break;
                            case 'selesai': $status_class = 'status-selesai'; break;
                            case 'ditolak': $status_class = 'status-ditolak'; break;
                        }
                        ?>
                        <span class="status-badge <?php echo $status_class; ?>">
                            <?php echo ucfirst($laporan['status']); ?>
                        </span>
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
                                            <h6>Terakhir Diupdate</h6>
                                            <p class="text-muted"><?php echo date('d M Y H:i', strtotime($laporan['updated_at'])); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="card">
                                    <div class="card-header bg-info text-white">
                                        <h6 class="mb-0">Status Laporan</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="status-timeline">
                                            <div class="timeline-item">
                                                <h6 class="mb-1">Diterima</h6>
                                                <p class="text-muted small mb-0">Sistem menerima laporan Anda</p>
                                                <small class="text-muted"><?php echo date('d M Y H:i', strtotime($laporan['created_at'])); ?></small>
                                            </div>
                                            
                                            <?php if (($laporan['status'] == 'diproses' || $laporan['status'] == 'selesai') && !empty($laporan['diproses_pada'])): ?>
                                                <div class="timeline-item">
                                                    <h6 class="mb-1">Diproses</h6>
                                                    <p class="text-muted small mb-0">Laporan sedang ditangani</p>
                                                    <small class="text-muted"><?php echo date('d M Y H:i', strtotime($laporan['diproses_pada'])); ?></small>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <?php if ($laporan['status'] == 'selesai' && !empty($laporan['selesai_pada'])): ?>
                                                <div class="timeline-item">
                                                    <h6 class="mb-1">Selesai</h6>
                                                    <p class="text-muted small mb-0">Laporan telah selesai ditangani</p>
                                                    <small class="text-muted"><?php echo date('d M Y H:i', strtotime($laporan['selesai_pada'])); ?></small>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <?php if ($laporan['status'] == 'ditolak' && !empty($laporan['ditolak_pada'])): ?>
                                                <div class="timeline-item">
                                                    <h6 class="mb-1">Ditolak</h6>
                                                    <p class="text-muted small mb-0">Laporan tidak dapat diproses</p>
                                                    <small class="text-muted"><?php echo date('d M Y H:i', strtotime($laporan['ditolak_pada'])); ?></small>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Informasi Status -->
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="mb-0">Informasi Status</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($laporan['status'] == 'diterima'): ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>Laporan Anda telah diterima.</strong> Tim kami akan meninjau laporan Anda dan segera memprosesnya.
                            </div>
                        <?php elseif ($laporan['status'] == 'diproses'): ?>
                            <div class="alert alert-warning">
                                <i class="fas fa-cogs me-2"></i>
                                <strong>Laporan Anda sedang diproses.</strong> Tim terkait telah menangani laporan Anda. Mohon menunggu update selanjutnya.
                            </div>
                        <?php elseif ($laporan['status'] == 'selesai'): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i>
                                <strong>Laporan Anda telah selesai.</strong> Masalah yang Anda laporkan telah ditangani oleh tim terkait.
                            </div>
                        <?php elseif ($laporan['status'] == 'ditolak'): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-times-circle me-2"></i>
                                <strong>Laporan Anda ditolak.</strong> Laporan tidak memenuhi kriteria atau telah diselesaikan melalui channel lain.
                            </div>
                        <?php endif; ?>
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
</body>
</html>