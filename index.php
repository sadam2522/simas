<?php
session_start();
include 'config/db.php';

// Jika user sudah login, redirect ke dashboard sesuai role
if (isset($_SESSION['user_id'])) {
    switch ($_SESSION['role']) {
        case 'admin':
            header("Location: admin/dashboard.php");
            exit();
        case 'perangkat_daerah':
            header("Location: perangkat/dashboard.php");
            exit();
        default:
            header("Location: user/dashboard.php");
            exit();
    }
}

// Ambil data laporan terbaru untuk ditampilkan
$query_laporan = "SELECT l.*, u.nama as user_nama FROM laporan l 
                 JOIN users u ON l.user_id = u.id 
                 ORDER BY l.created_at DESC LIMIT 3";
$result_laporan = $conn->query($query_laporan);

// Hitung statistik laporan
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

// Ambil data perangkat daerah
$query_perangkat = "SELECT * FROM perangkat_daerah LIMIT 4";
$result_perangkat = $conn->query($query_perangkat);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Laporan Masyarakat</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">

    <style>
.btn-outline-glow {
    border: 2px solid #f36e2b;
    color: #f36e2b;
    background-color: transparent;
    transition: all 0.3s ease;
}
.btn-outline-glow:hover {
    background-color: #f36e2b;
    color: #fff;
    box-shadow: 0 0 15px #f36e2b; /* efek nyala */
}

.btn-glow {
    background-color: #f36e2b;
    color: #fff;
    border: none;
    transition: all 0.3s ease;
}
.btn-glow:hover {
    box-shadow: 0 0 20px #171749; /* efek cahaya menyala */
    transform: scale(1.05);       /* sedikit membesar */
}

.step-number {
    background-color: #171749;
    color: #fff;
    border-radius: 50%;  /* bikin bulat */
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
}
</style>


</head>
<body>
    <!-- Navbar -->
   <nav class="navbar navbar-expand-lg navbar-dark fixed-top" style="background-color: #171749;">
 

        <div class="container">
           <a class="navbar-brand" href="index.php">
    <img src="assets/gambar/logo.png" alt="Logo SIMAS" width="50" height="50" class="me-2">
    SIMAS
</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#cara-lapor">Cara Melapor</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#instansi">Instansi</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#tentang">Tentang</a>
                    </li>
                </ul>
                <div class="d-flex">
                    <a href="login.php" class="btn btn-light me-2">Login</a>
                    <a href="register.php" class="btn btn-outline-light">Register</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center min-vh-100">
                <div class="col-lg-6">
                    <h1 class="display-4 fw-bold mb-4">Sampaikan Laporan Anda untuk Kemajuan Bersama</h1>
                    <p class="lead mb-4">Platform pengaduan masyarakat yang membantu menyelesaikan permasalahan di lingkungan sekitar dengan cepat dan transparan.</p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="user/buat_laporan.php" class="btn btn-lg btn-glow">
                        
                            <i class="fas fa-plus me-2"></i>Buat Laporan
                        </a>
                        <a href="#laporan-terbaru" class="btn btn-lg btn-outline-glow">
                            <i class="fas fa-list me-2"></i>Lihat Laporan
                        </a>
                    </div>
                </div>
                <div class="col-lg-6 d-none d-lg-block">
                    <img src="assets/gambar/simas.png" alt="Ilustrasi Laporan Masyarakat" class="img-fluid rounded shadow">
                </div>
            </div>
        </div>
    </section>

    <!-- Statistik -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="text-center mb-5">Statistik Laporan</h2>
            <div class="row">
                <div class="col-md-3 col-6 mb-4">
                    <div class="card text-center shadow-sm border-0 h-100">
                        <div class="card-body">
                            <div class="stat-icon text-warning mb-3">
                                <i class="fas fa-inbox fa-3x"></i>
                            </div>
                            <h3 class="card-title"><?php echo $stats['diterima']; ?></h3>
                            <p class="card-text">Laporan Diterima</p>
                            <div class="status-badge status-diterima mx-auto">Diterima</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="card text-center shadow-sm border-0 h-100">
                        <div class="card-body">
                            <div class="stat-icon text-info mb-3">
                                <i class="fas fa-cogs fa-3x"></i>
                            </div>
                            <h3 class="card-title"><?php echo $stats['diproses']; ?></h3>
                            <p class="card-text">Laporan Diproses</p>
                            <div class="status-badge status-diproses mx-auto">Diproses</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="card text-center shadow-sm border-0 h-100">
                        <div class="card-body">
                            <div class="stat-icon text-success mb-3">
                                <i class="fas fa-check-circle fa-3x"></i>
                            </div>
                            <h3 class="card-title"><?php echo $stats['selesai']; ?></h3>
                            <p class="card-text">Laporan Selesai</p>
                            <div class="status-badge status-selesai mx-auto">Selesai</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="card text-center shadow-sm border-0 h-100">
                        <div class="card-body">
                            <div class="stat-icon text-danger mb-3">
                                <i class="fas fa-times-circle fa-3x"></i>
                            </div>
                            <h3 class="card-title"><?php echo $stats['ditolak']; ?></h3>
                            <p class="card-text">Laporan Ditolak</p>
                            <div class="status-badge status-ditolak mx-auto">Ditolak</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Laporan Terbaru -->
    <section id="laporan-terbaru" class="py-5">
        <div class="container">
            <h2 class="text-center mb-5">Laporan Terbaru</h2>
            <div class="row">
                <?php if ($result_laporan->num_rows > 0): ?>
                    <?php while ($laporan = $result_laporan->fetch_assoc()): ?>
                        <div class="col-md-4 mb-4">
                            <div class="card h-100 shadow-sm">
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
                                    <p class="card-text text-muted">
                                        <small>
                                            <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($laporan['user_nama']); ?> • 
                                            <i class="fas fa-calendar me-1"></i><?php echo date('d M Y', strtotime($laporan['created_at'])); ?>
                                        </small>
                                    </p>
                                    <p class="card-text"><?php echo substr(htmlspecialchars($laporan['isi']), 0, 100); ?>...</p>
                                    <p class="card-text">
                                        <i class="fas fa-map-marker-alt me-1 text-danger"></i>
                                        <small><?php echo htmlspecialchars($laporan['lokasi']); ?></small>
                                    </p>
                                </div>
                                <div class="card-footer bg-transparent">
                                    <a href="login.php" class="btn btn-sm btn-outline-glow w-100">Lihat Detail</a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-info text-center">
                            <i class="fas fa-info-circle me-2"></i>Belum ada laporan yang dibuat.
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <div class="text-center mt-4">
                <a href="login.php" class="btn btn-glow">Lihat Semua Laporan</a>
            </div>
        </div>
    </section>

    <!-- Cara Melapor -->
    <section id="cara-lapor" class="py-5 bg-light">
        <div class="container">
            <h2 class="text-center mb-5">Cara Melapor</h2>
            <div class="row">
                <div class="col-md-3 col-6 text-center mb-4">
                    <div class="step-number">1</div>
                    <div class="step-icon mb-3">
                        <i class="fas fa-user-plus fa-2x" style="color: #f36e2b;"></i>
                    </div>
                    <h5>Registrasi Akun</h5>
                    <p>Daftar akun terlebih dahulu untuk dapat membuat laporan</p>
                </div>
                <div class="col-md-3 col-6 text-center mb-4">
                    <div class="step-number">2</div>
                    <div class="step-icon mb-3">
                        <i class="fas fa-edit fa-2x"  style="color: #f36e2b;"></i>
                    </div>
                    <h5>Buat Laporan</h5>
                    <p>Isi formulir laporan dengan data yang jelas dan lengkap</p>
                </div>
                <div class="col-md-3 col-6 text-center mb-4">
                    <div class="step-number">3</div>
                    <div class="step-icon mb-3">
                        <i class="fas fa-cogs fa-2x"  style="color: #f36e2b;"></i>
                    </div>
                    <h5>Proses Verifikasi</h5>
                    <p>Laporan akan diverifikasi dan diteruskan ke instansi terkait</p>
                </div>
                <div class="col-md-3 col-6 text-center mb-4">
                    <div class="step-number">4</div>
                    <div class="step-icon mb-3">
                        <i class="fas fa-check-circle fa-2x"  style="color: #f36e2b;"></i>
                    </div>
                    <h5>Tindak Lanjut</h5>
                    <p>Instansi terkait akan menindaklanjuti laporan Anda</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Instansi Terkait --> 
    <section id="instansi" class="py-5">
    <div class="container">
        <h2 class="text-center mb-5">Instansi Terkait</h2>
        <div class="row justify-content-center">
            <?php if ($result_perangkat->num_rows > 0): ?>
                <?php while ($perangkat = $result_perangkat->fetch_assoc()): ?>
                    <div class="col-md-3 col-6 mb-4 d-flex justify-content-center">
                        <div class="card text-center h-100 shadow-sm border-0 d-flex flex-column justify-content-center">
                            <div class="card-body">
                                <div class="instansi-icon mb-3">
                                    <i class="fas fa-building fa-3x" style="color: #f36e2b;"></i>
                                </div>
                                <h5 class="card-title"><?php echo htmlspecialchars($perangkat['nama']); ?></h5>
                                <p class="card-text small"><?php echo htmlspecialchars($perangkat['deskripsi']); ?></p>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle me-2"></i>Data instansi belum tersedia.
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>


    <!-- Tentang -->
    <section id="tentang" class="py-5 bg-light">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h2 class="mb-4">Tentang SIMAS</h2>
                    <p class="lead">SIMAS adalah platform pengaduan masyarakat yang dirancang untuk memudahkan masyarakat dalam menyampaikan laporan, keluhan, atau aspirasi terkait permasalahan di lingkungan sekitar.</p>
                    <p>Dengan sistem yang transparan dan terintegrasi, setiap laporan akan ditindaklanjuti oleh instansi terkait secara efektif dan efisien.</p>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-check text-success me-2"></i>Proses pengaduan yang mudah dan cepat</li>
                        <li><i class="fas fa-check text-success me-2"></i>Transparansi status laporan</li>
                        <li><i class="fas fa-check text-success me-2"></i>Integrasi dengan instansi terkait</li>
                        <li><i class="fas fa-check text-success me-2"></i>Notifikasi perkembangan laporan</li>
                    </ul>
                </div>
                <div class="col-lg-6 d-none d-lg-block">
                    <img src="assets/gambar/logok.jpg" alt="Tentang LaporMasyarakat" class="img-fluid rounded shadow">
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="text-white py-4" style="background-color: #171749;">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4 mb-md-0">
                    <h5>SIMAS</h5>
                    <p>Platform pengaduan masyarakat untuk kemajuan bersama.</p>
                    <div class="social-links">
                        <a href="#" class="text-white me-2"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="text-white me-2"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-white me-2"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                <div class="col-md-2 mb-4 mb-md-0">
                    <h5>Menu</h5>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="text-white text-decoration-none">Beranda</a></li>
                        <li><a href="#cara-lapor" class="text-white text-decoration-none">Cara Melapor</a></li>
                        <li><a href="#instansi" class="text-white text-decoration-none">Instansi</a></li>
                        <li><a href="#tentang" class="text-white text-decoration-none">Tentang</a></li>
                    </ul>
                </div>
                <div class="col-md-3 mb-4 mb-md-0">
                    <h5>Link Terkait</h5>
                    <ul class="list-unstyled">
                        <li><a href="#" class="text-white text-decoration-none">Kebijakan Privasi</a></li>
                        <li><a href="#" class="text-white text-decoration-none">Syarat dan Ketentuan</a></li>
                        <li><a href="#" class="text-white text-decoration-none">FAQ</a></li>
                        <li><a href="#" class="text-white text-decoration-none">Bantuan</a></li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h5>Kontak</h5>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-map-marker-alt me-2"></i> Jl. El tari, No 1, Umanen, Kec.Atambua Barat, Kabupaten Belu, Nusa Tenggara Timur</li>
                        <li><i class="fas fa-phone me-2"></i> (083) 921-364</li>
                        <li><i class="fas fa-envelope me-2"></i> dinaskominfo@belukab.co.id</li>
                    </ul>
                </div>
            </div>
            <hr class="my-4">
            <div class="text-center">
                 <p class="mb-0">&copy; 2025 SIMAS > Sistem Informasi Masyarakat </p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>c