<?php
session_start();
include '../config/db.php';

// Redirect jika bukan user
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Ambil statistik laporan user
$query_stats = "SELECT status, COUNT(*) as jumlah FROM laporan WHERE user_id = ? GROUP BY status";
$stmt = $conn->prepare($query_stats);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result_stats = $stmt->get_result();

$stats = [
    'diterima' => 0,
    'diproses' => 0,
    'selesai' => 0,
    'ditolak' => 0
];

if ($result_stats->num_rows > 0) {
    while ($row = $result_stats->fetch_assoc()) {
        $stats[$row['status']] = $row['jumlah'];
    }
}

// Hitung total laporan
$total_laporan = array_sum($stats);

// Ambil laporan terbaru user
$query_laporan = "SELECT * FROM laporan WHERE user_id = ? ORDER BY created_at DESC LIMIT 5";
$stmt = $conn->prepare($query_laporan);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result_laporan = $stmt->get_result();

$stmt->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard User - Sistem Laporan Masyarakat</title>
   <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .dashboard-header {
            background: linear-gradient(135deg, #171749 0%, #0a58ca 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        .stat-card {
            transition: transform 0.3s;
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .user-nav {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 1rem;
        }
        .user-nav .nav-link {
            color: #333;
            padding: 0.8rem 1rem;
            border-radius: 0.25rem;
        }
        .user-nav .nav-link:hover, .user-nav .nav-link.active {
            background-color: #171749;
            color: white;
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
    <header class="dashboard-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="display-5 fw-bold">Dashboard User</h1>
                    <p class="lead">Selamat datang, <?php echo $_SESSION['user_nama']; ?></p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="buat_laporan.php" class="btn btn-light me-2">
                        <i class="fas fa-plus me-1"></i>Buat Laporan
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
                            <a class="nav-link active" href="dashboard.php">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="buat_laporan.php">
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
                <!-- Statistik -->
                <h3 class="mb-4">Statistik Laporan Saya</h3>
                <div class="row mb-5">
                    <div class="col-md-3 col-6 mb-3">
                        <div class="card stat-card text-center">
                            <div class="card-body">
                                <div class="text-primary mb-2">
                                    <i class="fas fa-file-alt fa-2x"></i>
                                </div>
                                <h3 class="card-title"><?php echo $total_laporan; ?></h3>
                                <p class="card-text">Total Laporan</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="card stat-card text-center">
                            <div class="card-body">
                                <div class="text-warning mb-2">
                                    <i class="fas fa-inbox fa-2x"></i>
                                </div>
                                <h3 class="card-title"><?php echo $stats['diterima']; ?></h3>
                                <p class="card-text">Diterima</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="card stat-card text-center">
                            <div class="card-body">
                                <div class="text-info mb-2">
                                    <i class="fas fa-cogs fa-2x"></i>
                                </div>
                                <h3 class="card-title"><?php echo $stats['diproses']; ?></h3>
                                <p class="card-text">Diproses</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="card stat-card text-center">
                            <div class="card-body">
                                <div class="text-success mb-2">
                                    <i class="fas fa-check-circle fa-2x"></i>
                                </div>
                                <h3 class="card-title"><?php echo $stats['selesai']; ?></h3>
                                <p class="card-text">Selesai</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Laporan Terbaru -->
                <div class="card">
                    <div class="card-header text-white d-flex justify-content-between align-items-center" 
     style="background-color: #171749;">
                        <h4 class="mb-0">Laporan Terbaru</h4>
                        <a href="laporan_saya.php" class="btn btn-sm btn-light">Lihat Semua</a>
                    </div>
                    <div class="card-body">
                        <?php if ($result_laporan->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Judul</th>
                                            <th>Tanggal</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($laporan = $result_laporan->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($laporan['judul']); ?></td>
                                                <td><?php echo date('d M Y', strtotime($laporan['created_at'])); ?></td>
                                                <td>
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
                                                </td>
                                                <td>
                                                    <a href="detail_laporan.php?id=<?php echo $laporan['id']; ?>" class="btn btn-sm btn-glow">Detail</a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <p class="text-muted">Anda belum membuat laporan apapun.</p>
                                <a href="buat_laporan.php" class="btn btn-glow">Buat Laporan Pertama</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="row mt-4">
                    <div class="col-md-4 mb-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <i class="fas fa-plus-circle fa-2x text-primary mb-3"></i>
                                <h5>Buat Laporan Baru</h5>
                                <p>Sampaikan keluhan atau masalah yang Anda temui</p>
                                <a href="buat_laporan.php" class="btn btn-glow">Buat Laporan</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <i class="fas fa-list fa-2x text-info mb-3"></i>
                                <h5>Lihat Semua Laporan</h5>
                                <p>Kelola dan pantau semua laporan yang telah Anda buat</p>
                                <a href="laporan_saya.php" class="btn btn-info">Lihat Laporan</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <i class="fas fa-question-circle fa-2x text-warning mb-3"></i>
                                <h5>Panduan</h5>
                                <p>Pelajari cara membuat laporan yang efektif</p>
                                <a href="#" class="btn btn-warning">Baca Panduan</a>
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
</body>
</html>