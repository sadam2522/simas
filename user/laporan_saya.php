<?php
session_start();
include '../config/db.php';

// Redirect jika bukan user
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Filter status
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// Query dengan filter
$query = "SELECT * FROM laporan WHERE user_id = ?";

if (!empty($status_filter)) {
    $query .= " AND status = '$status_filter'";
}

$query .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Saya - Sistem Laporan Masyarakat</title>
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
        .laporan-card {
            transition: transform 0.3s;
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .laporan-card:hover {
            transform: translateY(-5px);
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
                    <h1 class="display-5 fw-bold">Laporan Saya</h1>
                    <p class="lead">Kelola dan pantau semua laporan yang telah Anda buat</p>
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
                <!-- Filter -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Filter Laporan</h5>
                        <form method="GET" class="row g-3">
                            <div class="col-md-6">
                                <select name="status" class="form-select">
                                    <option value="">Semua Status</option>
                                    <option value="diterima" <?php echo $status_filter == 'diterima' ? 'selected' : ''; ?>>Diterima</option>
                                    <option value="diproses" <?php echo $status_filter == 'diproses' ? 'selected' : ''; ?>>Diproses</option>
                                    <option value="selesai" <?php echo $status_filter == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                                    <option value="ditolak" <?php echo $status_filter == 'ditolak' ? 'selected' : ''; ?>>Ditolak</option>
                                </select>
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <button type="submit" class="btn btn-glow me-2">Filter</button>
                                <a href="laporan_saya.php" class="btn btn-secondary">Reset</a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Daftar Laporan -->
                <?php if ($result->num_rows > 0): ?>
                    <div class="row">
                        <?php while ($laporan = $result->fetch_assoc()): ?>
                            <div class="col-md-6 mb-4">
                                <div class="card laporan-card h-100">
                                    <div class="card-body">
                                        <?php 
                                        $status_class = 'status-diterima';
                                        switch($laporan['status']) {
                                            case 'diproses': $status_class = 'status-diproses'; break;
                                            case 'selesai': $status_class = 'status-selesai'; break;
                                            case 'ditolak': $status_class = 'status-ditolak'; break;
                                        }
                                        ?>
                                        <span class="status-badge <?php echo $status_class; ?> mb-2">
                                            <?php echo ucfirst($laporan['status']); ?>
                                        </span>
                                        
                                        <h5 class="card-title"><?php echo htmlspecialchars($laporan['judul']); ?></h5>
                                        
                                        <p class="card-text text-muted small">
                                            <i class="fas fa-calendar me-1"></i>
                                            <?php echo date('d M Y', strtotime($laporan['created_at'])); ?>
                                        </p>
                                        
                                        <p class="card-text">
                                            <?php echo strlen($laporan['isi']) > 100 ? substr(htmlspecialchars($laporan['isi']), 0, 100) . '...' : htmlspecialchars($laporan['isi']); ?>
                                        </p>
                                        
                                        <p class="card-text">
                                            <i class="fas fa-map-marker-alt me-1 text-danger"></i>
                                            <small><?php echo htmlspecialchars($laporan['lokasi']); ?></small>
                                        </p>
                                    </div>
                                    <div class="card-footer bg-transparent">
                                        <a href="detail_laporan.php?id=<?php echo $laporan['id']; ?>" class="btn btn-sm btn-glow w-100">
                                            Lihat Detail
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">Tidak ada laporan</h5>
                        <p class="text-muted">
                            <?php echo !empty($status_filter) ? 
                                "Anda belum memiliki laporan dengan status " . $status_filter : 
                                "Anda belum membuat laporan apapun."; ?>
                        </p>
                        <a href="buat_laporan.php" class="btn btn-primary">Buat Laporan Pertama</a>
                    </div>
                <?php endif; ?>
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