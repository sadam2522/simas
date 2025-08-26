<?php
session_start();
require_once '../config/db.php';

// Redirect jika bukan admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Ambil data perangkat daerah
$query = "SELECT * FROM perangkat_daerah ORDER BY nama";
$result = $conn->query($query);

// Tambah perangkat daerah
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_perangkat'])) {
    $nama = trim($_POST['nama']);
    $deskripsi = trim($_POST['deskripsi']);
    
    if (empty($nama)) {
        $error = "Nama perangkat daerah harus diisi!";
    } else {
        $stmt = $conn->prepare("INSERT INTO perangkat_daerah (nama, deskripsi) VALUES (?, ?)");
        $stmt->bind_param("ss", $nama, $deskripsi);
        
        if ($stmt->execute()) {
            $success = "Perangkat daerah berhasil ditambahkan!";
            header("Location: perangkat_daerah.php?success=" . urlencode($success));
            exit();
        } else {
            $error = "Terjadi kesalahan: " . $stmt->error;
        }
        
        $stmt->close();
    }
}

// Edit perangkat daerah
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_perangkat'])) {
    $id = intval($_POST['id']);
    $nama = trim($_POST['nama']);
    $deskripsi = trim($_POST['deskripsi']);
    
    if (empty($nama)) {
        $error = "Nama perangkat daerah harus diisi!";
    } else {
        $stmt = $conn->prepare("UPDATE perangkat_daerah SET nama = ?, deskripsi = ? WHERE id = ?");
        $stmt->bind_param("ssi", $nama, $deskripsi, $id);
        
        if ($stmt->execute()) {
            $success = "Perangkat daerah berhasil diupdate!";
            header("Location: perangkat_daerah.php?success=" . urlencode($success));
            exit();
        } else {
            $error = "Terjadi kesalahan: " . $stmt->error;
        }
        
        $stmt->close();
    }
}

// Hapus perangkat daerah
if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);
    
    // Cek apakah perangkat daerah digunakan di laporan
    $check_stmt = $conn->prepare("SELECT COUNT(*) as jumlah FROM laporan_perangkat WHERE perangkat_daerah_id = ?");
    $check_stmt->bind_param("i", $id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    $check_data = $check_result->fetch_assoc();
    $check_stmt->close();
    
    if ($check_data['jumlah'] > 0) {
        $error = "Tidak dapat menghapus! Perangkat daerah ini sudah digunakan dalam " . $check_data['jumlah'] . " laporan.";
    } else {
        // Cek apakah perangkat daerah digunakan di users
        $check_user_stmt = $conn->prepare("SELECT COUNT(*) as jumlah FROM users WHERE perangkat_daerah_id = ?");
        $check_user_stmt->bind_param("i", $id);
        $check_user_stmt->execute();
        $check_user_result = $check_user_stmt->get_result();
        $check_user_data = $check_user_result->fetch_assoc();
        $check_user_stmt->close();
        
        if ($check_user_data['jumlah'] > 0) {
            $error = "Tidak dapat menghapus! Perangkat daerah ini sudah digunakan oleh " . $check_user_data['jumlah'] . " user.";
        } else {
            $stmt = $conn->prepare("DELETE FROM perangkat_daerah WHERE id = ?");
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                $success = "Perangkat daerah berhasil dihapus!";
                header("Location: perangkat_daerah.php?success=" . urlencode($success));
                exit();
            } else {
                $error = "Gagal menghapus perangkat daerah: " . $stmt->error;
            }
            
            $stmt->close();
        }
    }
}

// Ambil data untuk edit modal
$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $edit_stmt = $conn->prepare("SELECT * FROM perangkat_daerah WHERE id = ?");
    $edit_stmt->bind_param("i", $edit_id);
    $edit_stmt->execute();
    $edit_result = $edit_stmt->get_result();
    
    if ($edit_result->num_rows > 0) {
        $edit_data = $edit_result->fetch_assoc();
    }
    $edit_stmt->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Perangkat Daerah - Admin</title>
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
        .table-responsive {
            min-height: 400px;
        }
             .bg-custom {
        background-color: #171749 !important;
    }
      .btn-glow {
    background-color: #f36e2b;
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
                        <a class="nav-link" href="dashboard.php">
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
                        <a class="nav-link active" href="perangkat_daerah.php">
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
            <div class="col-md-9 col-lg-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Kelola Perangkat Daerah</h2>
                    <div>
                        <span class="me-2">Hello, <?php echo $_SESSION['user_nama']; ?></span>
                        <a href="../logout.php" class="btn btn-outline-danger btn-sm">
                            <i class="fas fa-sign-out-alt me-1"></i>Logout
                        </a>
                    </div>
                </div>

                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($_GET['success']); ?></div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <!-- Form Tambah Perangkat Daerah -->
                <div class="card mb-4">
                    <div class="card-header bg-custom text-white">
                        <h5 class="mb-0"><?php echo isset($edit_data) ? 'Edit' : 'Tambah'; ?> Perangkat Daerah</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <?php if (isset($edit_data)): ?>
                                <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
                            <?php endif; ?>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Nama Perangkat Daerah *</label>
                                        <input type="text" name="nama" class="form-control" 
                                               value="<?php echo isset($edit_data) ? htmlspecialchars($edit_data['nama']) : ''; ?>" 
                                               required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Deskripsi</label>
                                        <input type="text" name="deskripsi" class="form-control" 
                                               value="<?php echo isset($edit_data) ? htmlspecialchars($edit_data['deskripsi']) : ''; ?>" 
                                               placeholder="Deskripsi singkat">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="d-flex gap-2">
                                <button type="submit" name="<?php echo isset($edit_data) ? 'edit_perangkat' : 'tambah_perangkat'; ?>" 
                                        class="btn btn-glow">
                                    <i class="fas fa-save me-2"></i>
                                    <?php echo isset($edit_data) ? 'Update' : 'Simpan'; ?>
                                </button>
                                
                                <?php if (isset($edit_data)): ?>
                                    <a href="perangkat_daerah.php" class="btn btn-secondary">
                                        <i class="fas fa-times me-2"></i>Batal
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Tabel Perangkat Daerah -->
                <div class="card">
                    <div class="card-header bg-custom text-white">
                        <h5 class="mb-0">Daftar Perangkat Daerah</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($result->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Nama</th>
                                            <th>Deskripsi</th>
                                            <th>Tanggal Dibuat</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $no = 1; ?>
                                        <?php while ($perangkat = $result->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $no++; ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($perangkat['nama']); ?></strong>
                                                    <?php 
                                                    // Hitung jumlah laporan untuk perangkat ini
                                                    $count_stmt = $conn->prepare("SELECT COUNT(*) as jumlah FROM laporan_perangkat WHERE perangkat_daerah_id = ?");
                                                    $count_stmt->bind_param("i", $perangkat['id']);
                                                    $count_stmt->execute();
                                                    $count_result = $count_stmt->get_result();
                                                    $count_data = $count_result->fetch_assoc();
                                                    $count_stmt->close();
                                                    
                                                    if ($count_data['jumlah'] > 0): ?>
                                                        <br>
                                                        <small class="text-muted">
                                                            <?php echo $count_data['jumlah']; ?> laporan ditugaskan
                                                        </small>
                                                    <?php endif; ?>
                                                    
                                                    <?php 
                                                    // Hitung jumlah user untuk perangkat ini
                                                    $user_count_stmt = $conn->prepare("SELECT COUNT(*) as jumlah FROM users WHERE perangkat_daerah_id = ?");
                                                    $user_count_stmt->bind_param("i", $perangkat['id']);
                                                    $user_count_stmt->execute();
                                                    $user_count_result = $user_count_stmt->get_result();
                                                    $user_count_data = $user_count_result->fetch_assoc();
                                                    $user_count_stmt->close();
                                                    
                                                    if ($user_count_data['jumlah'] > 0): ?>
                                                        <br>
                                                        <small class="text-muted">
                                                            <?php echo $user_count_data['jumlah']; ?> user terkait
                                                        </small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($perangkat['deskripsi']); ?></td>
                                                <td><?php echo date('d M Y', strtotime($perangkat['created_at'])); ?></td>
                                                <td>
                                                    <div class="btn-group">
                                                        <a href="perangkat_daerah.php?edit=<?php echo $perangkat['id']; ?>" 
                                                           class="btn btn-sm btn-warning">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="perangkat_daerah.php?hapus=<?php echo $perangkat['id']; ?>" 
                                                           class="btn btn-sm btn-danger" 
                                                           onclick="return confirm('Yakin ingin menghapus perangkat daerah ini?')">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-building fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Belum ada perangkat daerah</h5>
                                <p class="text-muted">Tambahkan perangkat daerah menggunakan form di atas.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Statistik -->
                <div class="row mt-4">
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <h3><?php echo $result->num_rows; ?></h3>
                                <p>Total Perangkat Daerah</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <?php
                                $total_laporan = $conn->query("SELECT COUNT(*) as total FROM laporan_perangkat")->fetch_assoc()['total'];
                                ?>
                                <h3><?php echo $total_laporan; ?></h3>
                                <p>Total Laporan Ditugaskan</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <?php
                                $total_user = $conn->query("SELECT COUNT(*) as total FROM users WHERE perangkat_daerah_id IS NOT NULL")->fetch_assoc()['total'];
                                ?>
                                <h3><?php echo $total_user; ?></h3>
                                <p>User Terkait Perangkat</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Scroll ke form jika sedang edit
        <?php if (isset($edit_data)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                document.querySelector('.card').scrollIntoView({ behavior: 'smooth' });
            });
        <?php endif; ?>

        // Confirm sebelum hapus
        function confirmDelete(nama) {
            return confirm('Yakin ingin menghapus perangkat daerah "' + nama + '"?');
        }
    </script>
</body>
</html>