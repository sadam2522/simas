<?php
session_start();
require_once '../config/db.php';

// Redirect jika bukan perangkat daerah
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'perangkat_daerah') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Ambil data user
$user_query = $conn->prepare("SELECT nama, perangkat_daerah_id FROM users WHERE id = ?");
$user_query->bind_param("i", $user_id);
$user_query->execute();
$user_result = $user_query->get_result();
$user = $user_result->fetch_assoc();
$user_query->close();

// Ambil perangkat daerah berdasarkan id
$perangkat_query = $conn->prepare("SELECT id, nama FROM perangkat_daerah WHERE id = ?");
$perangkat_query->bind_param("i", $user['perangkat_daerah_id']);
$perangkat_query->execute();
$perangkat_result = $perangkat_query->get_result();
$perangkat_daerah = $perangkat_result->fetch_assoc();
$perangkat_query->close();

// Ambil statistik laporan untuk perangkat daerah ini - PERBAIKAN: Query statistik sebelumnya tidak ada
$stats_query = $conn->prepare("
    SELECT status, COUNT(*) as jumlah 
    FROM laporan_perangkat 
    WHERE perangkat_daerah_id = ? 
    GROUP BY status
");
$stats_query->bind_param("i", $user['perangkat_daerah_id']);
$stats_query->execute();
$stats_result = $stats_query->get_result();

$stats = ['diterima' => 0, 'diproses' => 0, 'selesai' => 0, 'ditolak' => 0];
while ($row = $stats_result->fetch_assoc()) {
    if (array_key_exists($row['status'], $stats)) {
        $stats[$row['status']] = $row['jumlah'];
    }
}
$stats_query->close();

// Ambil laporan terbaru - PERBAIKAN: Menghapus parameter yang tidak perlu dan menggunakan perangkat_daerah_id
$laporan_query = $conn->prepare("
    SELECT l.*, lp.status as status_perangkat 
    FROM laporan l 
    JOIN laporan_perangkat lp ON l.id = lp.laporan_id 
    WHERE lp.perangkat_daerah_id = ?
    ORDER BY lp.created_at DESC 
    LIMIT 5
");
$laporan_query->bind_param("i", $user['perangkat_daerah_id']);
$laporan_query->execute();
$laporan_result = $laporan_query->get_result();
$laporan_query->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Perangkat Daerah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .dashboard-header {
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
            box-shadow: 0 0 12px #171749;
            transform: scale(1.02);
        }
        .user-nav .nav-link.active {
            background-color: #171749;
            color: #fff !important;
            font-weight: 600;
            box-shadow: 0 0 12px #171749;
        }
        .card {
            transition: transform 0.2s;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="dashboard-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="display-5 fw-bold">Dashboard Perangkat Daerah</h1>
                    <p class="lead">Selamat datang, <?php echo htmlspecialchars($_SESSION['user_nama']); ?></p>
                    <?php if (isset($perangkat_daerah['nama'])): ?>
                    <p class="mb-0">Perangkat Daerah: <?php echo htmlspecialchars($perangkat_daerah['nama']); ?></p>
                    <?php endif; ?>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="laporan.php" class="btn btn-light me-2">
                        <i class="fas fa-list me-1"></i>Lihat Laporan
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
                            <a class="nav-link" href="laporan.php">
                                <i class="fas fa-plus me-2"></i> Laporan
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9">
                <h3>Statistik Laporan</h3>
                
                <!-- Tampilkan statistik dan laporan -->
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h3><?php echo array_sum($stats); ?></h3>
                                <p>Total Laporan</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h3><?php echo $stats['diterima']; ?></h3>
                                <p>Diterima</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h3><?php echo $stats['diproses']; ?></h3>
                                <p>Diproses</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h3><?php echo $stats['selesai']; ?></h3>
                                <p>Selesai</p>
                            </div>
                        </div>
                    </div>
                </div>

                <h4 class="mt-4">Laporan Terbaru</h4>
                <?php if ($laporan_result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Judul</th>
                                    <th>Status</th>
                                    <th>Tanggal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($laporan = $laporan_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($laporan['judul']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                switch($laporan['status_perangkat']) {
                                                    case 'diterima': echo 'warning'; break;
                                                    case 'diproses': echo 'info'; break;
                                                    case 'selesai': echo 'success'; break;
                                                    case 'ditolak': echo 'danger'; break;
                                                    default: echo 'secondary';
                                                }
                                            ?>">
                                                <?php echo ucfirst($laporan['status_perangkat']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('d M Y', strtotime($laporan['created_at'])); ?></td>
                                        <td>
                                            <a href="detail_laporan.php?id=<?php echo $laporan['id']; ?>" class="btn btn-sm btn-glow">Detail</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>Belum ada laporan yang ditugaskan.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>