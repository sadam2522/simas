<?php
session_start();
require_once '../config/db.php';

// Redirect jika bukan perangkat daerah
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'perangkat_daerah') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Ambil data perangkat daerah dari user
$query_user = "SELECT u.*, pd.nama as perangkat_nama, pd.id as perangkat_id 
               FROM users u 
               LEFT JOIN perangkat_daerah pd ON u.perangkat_daerah_id = pd.id 
               WHERE u.id = ?";
$stmt = $conn->prepare($query_user);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result_user = $stmt->get_result();

if ($result_user->num_rows == 0) {
    header("Location: ../logout.php");
    exit();
}

$user_data = $result_user->fetch_assoc();
$stmt->close();

// Cek jika user tidak memiliki perangkat daerah
if (empty($user_data['perangkat_daerah_id'])) {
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

// ... (kode selanjutnya tetap sama) ...
// Filter status
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// Query laporan yang ditugaskan ke perangkat daerah ini
$query = "SELECT l.*, lp.status as status_perangkat, lp.catatan, lp.created_at as ditugaskan_pada
          FROM laporan l
          JOIN laporan_perangkat lp ON l.id = lp.laporan_id
          WHERE lp.perangkat_daerah_id = ?";

$params = [$perangkat_id];
$param_types = "i";

if (!empty($status_filter) && in_array($status_filter, ['diterima', 'diproses', 'selesai', 'ditolak'])) {
    $query .= " AND lp.status = ?";
    $params[] = $status_filter;
    $param_types .= "s";
}

$query .= " ORDER BY lp.created_at DESC";

$stmt = $conn->prepare($query);

// Binding parameter dinamis
if ($param_types == "i") {
    $stmt->bind_param("i", $perangkat_id);
} else {
    $stmt->bind_param("is", $perangkat_id, $status_filter);
}

$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - Perangkat Daerah</title>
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
        .laporan-card {
            transition: transform 0.3s;
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .laporan-card:hover {
            transform: translateY(-5px);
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
    </style>
</head>
<body>
    <!-- Header -->
    <header class="page-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="display-5 fw-bold">Laporan</h1>
                    <p class="lead">Kelola laporan yang ditugaskan kepada <?php echo $perangkat_nama; ?></p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="dashboard.php" class="btn btn-light me-2">
                        <i class="fas fa-tachometer-alt me-2"></i>Dashboard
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
                            <a class="nav-link " href="dashboard.php">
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
                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($_GET['success']); ?></div>
                <?php endif; ?>

                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($_GET['error']); ?></div>
                <?php endif; ?>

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
                                <a href="laporan.php" class="btn btn-secondary">Reset</a>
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
                                        switch($laporan['status_perangkat']) {
                                            case 'diproses': $status_class = 'status-diproses'; break;
                                            case 'selesai': $status_class = 'status-selesai'; break;
                                            case 'ditolak': $status_class = 'status-ditolak'; break;
                                        }
                                        ?>
                                        <span class="status-badge <?php echo $status_class; ?> mb-2">
                                            <?php echo ucfirst($laporan['status_perangkat']); ?>
                                        </span>
                                        
                                        <h5 class="card-title"><?php echo htmlspecialchars($laporan['judul']); ?></h5>
                                        
                                        <p class="card-text text-muted small">
                                            <i class="fas fa-calendar me-1"></i>
                                            Ditugaskan: <?php echo date('d M Y', strtotime($laporan['ditugaskan_pada'])); ?>
                                        </p>
                                        
                                        <p class="card-text">
                                            <?php 
                                            $isi = htmlspecialchars($laporan['isi']);
                                            echo strlen($isi) > 100 ? substr($isi, 0, 100) . '...' : $isi; 
                                            ?>
                                        </p>
                                        
                                        <p class="card-text">
                                            <i class="fas fa-map-marker-alt me-1 text-danger"></i>
                                            <small><?php echo htmlspecialchars($laporan['lokasi']); ?></small>
                                        </p>

                                        <?php if (!empty($laporan['catatan'])): ?>
                                            <div class="alert alert-info mt-3 p-2">
                                                <small><strong>Catatan:</strong> <?php echo htmlspecialchars($laporan['catatan']); ?></small>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-footer bg-transparent">
                                        <a href="detail_laporan.php?id=<?php echo $laporan['id']; ?>" class="btn btn-sm btn-glow w-100">
                                            Kelola Laporan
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
                                "Tidak ada laporan dengan status " . $status_filter : 
                                "Belum ada laporan yang ditugaskan kepada instansi Anda."; ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>