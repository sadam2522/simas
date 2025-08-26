<?php
session_start();
include '../config/db.php';

// Redirect jika bukan admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Ambil data statistik
$query_stats = "SELECT status, COUNT(*) as jumlah FROM laporan GROUP BY status";
$result_stats = $conn->query($query_stats);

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

// Ambil data user
$query_users = "SELECT role, COUNT(*) as jumlah FROM users GROUP BY role";
$result_users = $conn->query($query_users);

$user_stats = [
    'admin' => 0,
    'user' => 0,
    'perangkat_daerah' => 0
];

if ($result_users->num_rows > 0) {
    while ($row = $result_users->fetch_assoc()) {
        $user_stats[$row['role']] = $row['jumlah'];
    }
}

// Ambil laporan terbaru
$query_laporan = "SELECT l.*, u.nama as user_nama 
                 FROM laporan l 
                 JOIN users u ON l.user_id = u.id 
                 ORDER BY l.created_at DESC LIMIT 5";
$result_laporan = $conn->query($query_laporan);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Sistem Laporan Masyarakat</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background-color: #f8f9fa;
            border-right: 1px solid #dee2e6;
        }
        .sidebar .nav-link {
            color: #333;
            padding: 0.8rem 1rem;
            border-radius: 0.25rem;
            margin: 0.2rem 0.5rem;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background-color: #171749;
            color: white;
        }
        .main-content {
            background-color: #f8f9fa;
            min-height: 100vh;
        }
        .stat-card {
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        #userStatsChart, #laporanStatsChart {
    max-height: 220px !important;
}
   .bg-custom {
        background-color: #171749 !important;
    }
      .btn-glow {
    background-color: #171749;
    color: #fff;
    border: none;
    transition: all 0.3s ease;
}

    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar p-0">
                <div class="d-flex justify-content-center align-items-center py-4">
                    <h4 style="color: #171749;">Admin Panel</h4>
                </div>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="laporan.php">
                            <i class="fas fa-list me-2"></i>Kelola Laporan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="users.php">
                            <i class="fas fa-users me-2"></i>Kelola User
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="perangkat_daerah.php">
                            <i class="fas fa-building me-2"></i>Perangkat Daerah
                        </a>
                    </li>
                    <li class="nav-item mt-3">
                        <a class="nav-link text-danger" href="../logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 main-content p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Dashboard Admin</h2>
                    <div class="d-flex align-items-center">
                        <span class="me-2">Hello, <?php echo $_SESSION['user_nama']; ?></span>
                        <div class="dropdown">
                            <button class="btn btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user-circle"></i>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="#"><i class="fas fa-user me-2"></i>Profile</a></li>
                                <li><a class="dropdown-item" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Statistik -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card text-center border-0 shadow-sm">
                            <div class="card-body">
                                <div class="text-primary mb-2">
                                    <i class="fas fa-file-alt fa-2x"></i>
                                </div>
                                <h3 class="card-title"><?php echo $total_laporan; ?></h3>
                                <p class="card-text">Total Laporan</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card text-center border-0 shadow-sm">
                            <div class="card-body">
                                <div class="text-warning mb-2">
                                    <i class="fas fa-inbox fa-2x"></i>
                                </div>
                                <h3 class="card-title"><?php echo $stats['diterima']; ?></h3>
                                <p class="card-text">Laporan Diterima</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card text-center border-0 shadow-sm">
                            <div class="card-body">
                                <div class="text-info mb-2">
                                    <i class="fas fa-cogs fa-2x"></i>
                                </div>
                                <h3 class="card-title"><?php echo $stats['diproses']; ?></h3>
                                <p class="card-text">Laporan Diproses</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card text-center border-0 shadow-sm">
                            <div class="card-body">
                                <div class="text-success mb-2">
                                    <i class="fas fa-check-circle fa-2x"></i>
                                </div>
                                <h3 class="card-title"><?php echo $stats['selesai']; ?></h3>
                                <p class="card-text">Laporan Selesai</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- User Statistics -->
                    <div class="col-md-6 mb-4">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-custom text-white">
                                <h5 class="mb-0">Statistik User</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="userStatsChart" height="200"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Laporan Status -->
                    <div class="col-md-6 mb-4">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-custom text-white">
                                <h5 class="mb-0">Status Laporan</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="laporanStatsChart" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Laporan Terbaru -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-custom text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Laporan Terbaru</h5>
                        <a href="laporan.php" class="btn btn-sm btn-light">Lihat Semua</a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Judul</th>
                                        <th>Pelapor</th>
                                        <th>Tanggal</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($result_laporan->num_rows > 0): ?>
                                        <?php $no = 1; ?>
                                        <?php while ($laporan = $result_laporan->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $no++; ?></td>
                                                <td><?php echo htmlspecialchars($laporan['judul']); ?></td>
                                                <td><?php echo htmlspecialchars($laporan['user_nama']); ?></td>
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
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center">Tidak ada laporan</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
       // Chart untuk statistik user
const userStatsChart = new Chart(document.getElementById('userStatsChart'), {
    type: 'doughnut',
    data: {
        labels: ['Admin', 'User', 'Perangkat Daerah'],
        datasets: [{
            data: [
                <?php echo $user_stats['admin']; ?>, 
                <?php echo $user_stats['user']; ?>, 
                <?php echo $user_stats['perangkat_daerah']; ?>
            ],
            backgroundColor: ['#171749', '#fbe43e', '#0de49b']
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

// Chart untuk statistik laporan
const laporanStatsChart = new Chart(document.getElementById('laporanStatsChart'), {
    type: 'pie',
    data: {
        labels: ['Diterima', 'Diproses', 'Selesai', 'Ditolak'],
        datasets: [{
            data: [
                <?php echo $stats['diterima']; ?>, 
                <?php echo $stats['diproses']; ?>, 
                <?php echo $stats['selesai']; ?>, 
                <?php echo $stats['ditolak']; ?>
            ],
            backgroundColor: ['#fbe43e', '#171749', '#0de49b', '#fb1b61']
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

    </script>
</body>
</html>