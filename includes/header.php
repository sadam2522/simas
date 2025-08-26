<?php
// Start session jika belum dimulai
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Set default title jika tidak diset
if (!isset($page_title)) {
    $page_title = 'Sistem Laporan Masyarakat';
}

// Set default description jika tidak diset
if (!isset($page_description)) {
    $page_description = 'Platform pengaduan masyarakat untuk kemajuan bersama';
}

// Cek role user untuk navigasi yang sesuai
$is_logged_in = isset($_SESSION['user_id']);
$user_role = $is_logged_in ? $_SESSION['role'] : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - LaporMasyarakat</title>
    <meta name="description" content="<?php echo htmlspecialchars($page_description); ?>">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome@6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
    
    <!-- Additional CSS per page -->
    <?php if (isset($page_css)): ?>
        <style><?php echo $page_css; ?></style>
    <?php endif; ?>
    
    <!-- Additional CSS files per page -->
    <?php if (isset($css_files)): ?>
        <?php foreach ($css_files as $css_file): ?>
            <link rel="stylesheet" href="<?php echo $css_file; ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <i class="fas fa-exclamation-circle me-2"></i>LaporMasyarakat
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php">Beranda</a>
                    </li>
                    
                    <?php if ($is_logged_in): ?>
                        <?php if ($user_role == 'admin'): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="../admin/dashboard.php">Dashboard Admin</a>
                            </li>
                        <?php elseif ($user_role == 'perangkat_daerah'): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="../perangkat/dashboard.php">Dashboard Perangkat</a>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link" href="../user/dashboard.php">Dashboard</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="../user/buat_laporan.php">Buat Laporan</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="../user/laporan_saya.php">Laporan Saya</a>
                            </li>
                        <?php endif; ?>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="../index.php#cara-lapor">Cara Melapor</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../index.php#instansi">Instansi</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../index.php#tentang">Tentang</a>
                        </li>
                    <?php endif; ?>
                </ul>
                
                <div class="d-flex">
                    <?php if ($is_logged_in): ?>
                        <div class="dropdown">
                            <button class="btn btn-outline-light dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user-circle me-1"></i>
                                <?php echo htmlspecialchars($_SESSION['user_nama']); ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <span class="dropdown-item-text">
                                        <small><?php echo ucfirst($user_role); ?></small>
                                    </span>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <?php if ($user_role == 'user'): ?>
                                    <li><a class="dropdown-item" href="../user/dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
                                    <li><a class="dropdown-item" href="../user/buat_laporan.php"><i class="fas fa-plus me-2"></i>Buat Laporan</a></li>
                                    <li><a class="dropdown-item" href="../user/laporan_saya.php"><i class="fas fa-list me-2"></i>Laporan Saya</a></li>
                                <?php elseif ($user_role == 'admin'): ?>
                                    <li><a class="dropdown-item" href="../admin/dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard Admin</a></li>
                                <?php elseif ($user_role == 'perangkat_daerah'): ?>
                                    <li><a class="dropdown-item" href="../perangkat/dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard Perangkat</a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a href="../login.php" class="btn btn-light me-2">Login</a>
                        <a href="../register.php" class="btn btn-outline-light">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content Container -->
    <div class="container-fluid p-0">
        <!-- Page specific content akan dimasukkan di sini -->