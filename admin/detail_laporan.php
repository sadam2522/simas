<?php
session_start();
require_once '../config/db.php';

// Redirect jika bukan admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Ambil ID laporan dari URL
if (!isset($_GET['id'])) {
    header("Location: laporan.php");
    exit();
}

$laporan_id = intval($_GET['id']);

// Ambil data laporan
$query = "SELECT l.*, u.nama as user_nama, u.email as user_email 
          FROM laporan l 
          JOIN users u ON l.user_id = u.id 
          WHERE l.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $laporan_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: laporan.php");
    exit();
}

$laporan = $result->fetch_assoc();
$stmt->close();

// Ambil data perangkat daerah untuk dropdown
$perangkat_daerah = $conn->query("SELECT * FROM perangkat_daerah ORDER BY nama");

// Cek apakah laporan sudah ditugaskan ke perangkat daerah
$query_tugasan = "SELECT lp.*, pd.nama as perangkat_nama 
                 FROM laporan_perangkat lp 
                 JOIN perangkat_daerah pd ON lp.perangkat_daerah_id = pd.id 
                 WHERE lp.laporan_id = ?";
$stmt_tugasan = $conn->prepare($query_tugasan);
$stmt_tugasan->bind_param("i", $laporan_id);
$stmt_tugasan->execute();
$result_tugasan = $stmt_tugasan->get_result();
$tugasan = $result_tugasan->fetch_assoc();
$stmt_tugasan->close();

// Update status laporan
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $status = $_POST['status'];
    
    $update_stmt = $conn->prepare("UPDATE laporan SET status = ?, updated_at = NOW() WHERE id = ?");
    $update_stmt->bind_param("si", $status, $laporan_id);
    
    if ($update_stmt->execute()) {
        $success = "Status laporan berhasil diupdate!";
        // Refresh data laporan
        $refresh_stmt = $conn->prepare($query);
        $refresh_stmt->bind_param("i", $laporan_id);
        $refresh_stmt->execute();
        $refresh_result = $refresh_stmt->get_result();
        $laporan = $refresh_result->fetch_assoc();
        $refresh_stmt->close();
    } else {
        $error = "Gagal update status: " . $update_stmt->error;
    }
    
    $update_stmt->close();
}

// Assign ke perangkat daerah
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_perangkat'])) {
    $perangkat_id = intval($_POST['perangkat_daerah_id']);
    $catatan = trim($_POST['catatan']);
    
    if ($perangkat_id > 0) {
        // Cek apakah sudah ada tugasan
        if ($tugasan) {
            // Update tugasan yang sudah ada
            $assign_stmt = $conn->prepare("UPDATE laporan_perangkat SET perangkat_daerah_id = ?, catatan = ?, updated_at = NOW() WHERE laporan_id = ?");
            $assign_stmt->bind_param("isi", $perangkat_id, $catatan, $laporan_id);
        } else {
            // Buat tugasan baru
            $assign_stmt = $conn->prepare("INSERT INTO laporan_perangkat (laporan_id, perangkat_daerah_id, catatan) VALUES (?, ?, ?)");
            $assign_stmt->bind_param("iis", $laporan_id, $perangkat_id, $catatan);
        }
        
        if ($assign_stmt->execute()) {
            $success = "Laporan berhasil ditugaskan ke perangkat daerah!";
            // Refresh data tugasan
            $refresh_tugasan_stmt = $conn->prepare($query_tugasan);
            $refresh_tugasan_stmt->bind_param("i", $laporan_id);
            $refresh_tugasan_stmt->execute();
            $refresh_tugasan_result = $refresh_tugasan_stmt->get_result();
            $tugasan = $refresh_tugasan_result->fetch_assoc();
            $refresh_tugasan_stmt->close();
        } else {
            $error = "Gagal menugaskan laporan: " . $assign_stmt->error;
        }
        
        $assign_stmt->close();
    } else {
        $error = "Pilih perangkat daerah yang valid!";
    }
}

// Hapus tugasan
if (isset($_GET['hapus_tugasan'])) {
    $delete_stmt = $conn->prepare("DELETE FROM laporan_perangkat WHERE laporan_id = ?");
    $delete_stmt->bind_param("i", $laporan_id);
    
    if ($delete_stmt->execute()) {
        $success = "Tugasan berhasil dihapus!";
        $tugasan = null;
    } else {
        $error = "Gagal menghapus tugasan: " . $delete_stmt->error;
    }
    
    $delete_stmt->close();
}

// Fungsi untuk memeriksa apakah file gambar ada
function cekGambar($path) {
    if (file_exists($path)) {
        return $path;
    } else {
        // Coba tanpa ../
        $alternate_path = str_replace('../', '', $path);
        if (file_exists($alternate_path)) {
            return $alternate_path;
        } else {
            return false;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Laporan - Admin</title>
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
        .laporan-img {
            max-width: 100%;
            max-height: 300px;
            height: auto;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            object-fit: contain;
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
        .status-badge {
            display: inline-block;
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            font-weight: 700;
            line-height: 1;
            color: #fff;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 0.25rem;
        }
        .status-diterima { background-color: #ffc107; }
        .status-diproses { background-color: #0dcaf0; }
        .status-selesai { background-color: #198754; }
        .status-ditolak { background-color: #dc3545; }
        .gallery-container {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 15px;
        }
        .gallery-item {
            flex: 1 1 200px;
            max-width: 300px;
        }
        .img-thumbnail {
            cursor: pointer;
            transition: transform 0.2s;
            height: 200px;
            object-fit: cover;
            width: 100%;
        }
        .img-thumbnail:hover {
            transform: scale(1.05);
        }
        .placeholder-img {
            background-color: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
            font-weight: bold;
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
            <div class="col-md-9 col-lg-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Detail Laporan</h2>
                    <div>
                        <a href="laporan.php" class="btn btn-secondary me-2">
                            <i class="fas fa-arrow-left me-1"></i>Kembali
                        </a>
                        <span class="me-2">Hello, <?php echo $_SESSION['user_nama']; ?></span>
                        <a href="../logout.php" class="btn btn-outline-danger btn-sm">
                            <i class="fas fa-sign-out-alt me-1"></i>Logout
                        </a>
                    </div>
                </div>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-md-8">
                        <!-- Informasi Laporan -->
                        <div class="card mb-4">
                            <div class="card-header bg-custom text-white">
                                <h5 class="mb-0">Informasi Laporan</h5>
                            </div>
                            <div class="card-body">
                                <h4><?php echo htmlspecialchars($laporan['judul']); ?></h4>
                                <p class="text-muted">Dilaporkan pada: <?php echo date('d M Y H:i', strtotime($laporan['created_at'])); ?></p>
                                
                                <div class="mb-3">
                                    <h6>Deskripsi Laporan:</h6>
                                    <p class="text-muted"><?php echo nl2br(htmlspecialchars($laporan['isi'])); ?></p>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <h6>Lokasi Kejadian:</h6>
                                            <p class="text-muted"><?php echo htmlspecialchars($laporan['lokasi']); ?></p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <h6>Tanggal Kejadian:</h6>
                                            <p class="text-muted"><?php echo date('d M Y', strtotime($laporan['tanggal_kejadian'])); ?></p>
                                        </div>
                                    </div>
                                </div>
                                
                                <?php if (!empty($laporan['uploads'])): ?>
                                    <div class="mb-3">
                                        <h6>Gambar:</h6>
                                        <div class="gallery-container">
                                            <?php 
                                            // Jika ada multiple gambar (dipisah dengan koma)
                                            $gambar_array = explode(',', $laporan['uploads']);
                                            foreach ($gambar_array as $gambar): 
                                                if (!empty(trim($gambar))):
                                                    $gambar_path = '../uploads/' . trim($gambar);
                                                    $gambar_ada = cekGambar($gambar_path);
                                            ?>
                                                <div class="gallery-item">
                                                    <?php if ($gambar_ada): ?>
                                                        <img src="../uploads/<?php echo $gambar_ada; ?>" 
                                                             alt="Gambar Laporan" 
                                                             class="laporan-img img-thumbnail"
                                                             data-bs-toggle="modal" 
                                                             data-bs-target="#gambarModal"
                                                             data-bs-src="<?php echo $gambar_ada; ?>">
                                                    <?php else: ?>
                                                        <div class="img-thumbnail placeholder-img">
                                                            <div class="text-center">
                                                                <i class="fas fa-image fa-3x mb-2"></i>
                                                                <p>Gambar tidak ditemukan</p>
                                                                <small><?php echo htmlspecialchars(trim($gambar)); ?></small>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div class="text-center mt-2">
                                                        <?php if ($gambar_ada): ?>
                                                            <a href="<?php echo $gambar_ada; ?>" 
                                                               download 
                                                               class="btn btn-sm btn-outline-primary">
                                                                <i class="fas fa-download me-1"></i>Download
                                                            </a>
                                                        <?php else: ?>
                                                            <button class="btn btn-sm btn-outline-secondary" disabled>
                                                                <i class="fas fa-download me-1"></i>Download
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            <?php 
                                                endif;
                                            endforeach; 
                                            ?>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <!-- <div class="alert alert-info">
                                        <i class="fas fa-info-circle me-2"></i>Tidak ada gambar yang dilampirkan pada laporan ini.
                                    </div> -->
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <!-- Informasi Pelapor -->
                        <div class="card mb-4">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0">Informasi Pelapor</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <h6>Nama:</h6>
                                    <p class="text-muted"><?php echo htmlspecialchars($laporan['user_nama']); ?></p>
                                </div>
                                <div class="mb-3">
                                    <h6>Email:</h6>
                                    <p class="text-muted"><?php echo htmlspecialchars($laporan['user_email']); ?></p>
                                </div>
                                <div class="mb-3">
                                    <h6>Tanggal Daftar:</h6>
                                    <p class="text-muted"><?php echo date('d M Y', strtotime($laporan['created_at'])); ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Update Status -->
                        <div class="card mb-4">
                            <div class="card-header bg-warning">
                                <h5 class="mb-0">Update Status Laporan</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="mb-3">
                                        <label class="form-label">Status Saat Ini:</label>
                                        <?php 
                                        $status_class = 'status-diterima';
                                        switch($laporan['status']) {
                                            case 'diproses': $status_class = 'status-diproses'; break;
                                            case 'selesai': $status_class = 'status-selesai'; break;
                                            case 'ditolak': $status_class = 'status-ditolak'; break;
                                        }
                                        ?>
                                        <div class="status-badge <?php echo $status_class; ?> mb-3">
                                            <?php echo ucfirst($laporan['status']); ?>
                                        </div>
                                        
                                        <label class="form-label">Ubah Status:</label>
                                        <select name="status" class="form-select" required>
                                            <option value="diterima" <?php echo $laporan['status'] == 'diterima' ? 'selected' : ''; ?>>Diterima</option>
                                            <option value="diproses" <?php echo $laporan['status'] == 'diproses' ? 'selected' : ''; ?>>Diproses</option>
                                            <option value="selesai" <?php echo $laporan['status'] == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                                            <option value="ditolak" <?php echo $laporan['status'] == 'ditolak' ? 'selected' : ''; ?>>Ditolak</option>
                                        </select>
                                    </div>
                                    <button type="submit" name="update_status" class="btn btn-glow w-100">
                                        <i class="fas fa-save me-2"></i>Update Status
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Tugaskan ke Perangkat Daerah -->
                        <div class="card">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0">Tugaskan ke Perangkat Daerah</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($tugasan): ?>
                                    <div class="alert alert-info mb-3">
                                        <h6>Sudah Ditugaskan ke:</h6>
                                        <p class="mb-1"><strong><?php echo htmlspecialchars($tugasan['perangkat_nama']); ?></strong></p>
                                        <p class="mb-1"><small>Ditugaskan pada: <?php echo date('d M Y H:i', strtotime($tugasan['created_at'])); ?></small></p>
                                        
                                        <?php if (!empty($tugasan['catatan'])): ?>
                                            <p class="mt-2 mb-0"><strong>Catatan:</strong><br>
                                                <?php echo nl2br(htmlspecialchars($tugasan['catatan'])); ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                    <a href="detail_laporan.php?id=<?php echo $laporan_id; ?>&hapus_tugasan=1" class="btn btn-danger w-100" onclick="return confirm('Yakin ingin menghapus tugasan ini?')">
                                        <i class="fas fa-times me-2"></i>Hapus Tugasan
                                    </a>
                                <?php else: ?>
                                    <form method="POST">
                                        <div class="mb-3">
                                            <label class="form-label">Pilih Perangkat Daerah:</label>
                                            <select name="perangkat_daerah_id" class="form-select" required>
                                                <option value="">-- Pilih Perangkat Daerah --</option>
                                                <?php 
                                                // Reset pointer and loop again
                                                $perangkat_daerah->data_seek(0);
                                                while ($pd = $perangkat_daerah->fetch_assoc()): ?>
                                                    <option value="<?php echo $pd['id']; ?>"><?php echo htmlspecialchars($pd['nama']); ?></option>
                                                <?php endwhile; ?>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Catatan (Opsional):</label>
                                            <textarea name="catatan" class="form-control" rows="2" placeholder="Tambahkan catatan untuk perangkat daerah"></textarea>
                                        </div>
                                        <button type="submit" name="assign_perangkat" class="btn btn-success w-100">
                                            <i class="fas fa-paper-plane me-2"></i>Tugaskan
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Timeline Status -->
                <div class="card mt-4">
                    <div class="card-header bg-light">
                        <h5 class="mb-0">Timeline Status</h5>
                    </div>
                    <div class="card-body">
                        <div class="status-timeline">
                            <div class="timeline-item">
                                <h6 class="mb-1">Laporan Dibuat</h6>
                                <p class="text-muted small mb-0">Laporan diterima oleh sistem</p>
                                <small class="text-muted"><?php echo date('d M Y H:i', strtotime($laporan['created_at'])); ?></small>
                            </div>
                            
                            <?php if ($laporan['status'] == 'diproses' || $laporan['status'] == 'selesai' || $laporan['status'] == 'ditolak'): ?>
                                <div class="timeline-item">
                                    <h6 class="mb-1">Status Diubah</h6>
                                    <p class="text-muted small mb-0">
                                        <?php 
                                        switch($laporan['status']) {
                                            case 'diproses': echo 'Laporan sedang dalam proses penanganan'; break;
                                            case 'selesai': echo 'Laporan telah selesai ditangani'; break;
                                            case 'ditolak': echo 'Laporan ditolak'; break;
                                            default: echo 'Status diubah';
                                        }
                                        ?>
                                    </p>
                                    <small class="text-muted"><?php echo date('d M Y H:i', strtotime($laporan['updated_at'])); ?></small>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($tugasan): ?>
                                <div class="timeline-item">
                                    <h6 class="mb-1">Ditugaskan ke Perangkat Daerah</h6>
                                    <p class="text-muted small mb-0">Laporan dialihkan ke <?php echo htmlspecialchars($tugasan['perangkat_nama']); ?></p>
                                    <small class="text-muted"><?php echo date('d M Y H:i', strtotime($tugasan['created_at'])); ?></small>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="card mt-4">
                    <div class="card-body">
                        <div class="d-flex gap-2">
                            <a href="laporan.php?delete_id=<?php echo $laporan_id; ?>" class="btn btn-danger" onclick="return confirm('Yakin ingin menghapus laporan ini?')">
                                <i class="fas fa-trash me-2"></i>Hapus Laporan
                            </a>
                            <a href="#" class="btn btn-secondary">
                                <i class="fas fa-download me-2"></i>Export PDF
                            </a>
                            <a href="#" class="btn btn-info">
                                <i class="fas fa-print me-2"></i>Print
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal untuk Gambar -->
    <div class="modal fade" id="gambarModal" tabindex="-1" aria-labelledby="gambarModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="gambarModalLabel">Gambar Laporan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    <img id="modalGambar" src="" alt="Gambar Laporan" class="img-fluid">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <a id="downloadGambar" href="#" download class="btn btn-primary">
                        <i class="fas fa-download me-1"></i>Download Gambar
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Script untuk menampilkan gambar di modal
        const gambarModal = document.getElementById('gambarModal');
        if (gambarModal) {
            gambarModal.addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget;
                const gambarSrc = button.getAttribute('data-bs-src');

                const modalImg = gambarModal.querySelector('#modalGambar');
                const downloadLink = gambarModal.querySelector('#downloadGambar');
                
                modalImg.src = gambarSrc;
                downloadLink.href = gambarSrc;
                
                // Tambahkan error handling untuk modal
                modalImg.onerror = function() {
                    this.src = 'https://via.placeholder.com/800x600?text=Gambar+Tidak+Dapat+Dimuat';
                    this.alt = 'Gambar tidak dapat dimuat';
                    downloadLink.style.display = 'none';
                };
            });
        }

        // Script untuk menangani error gambar
        document.addEventListener('DOMContentLoaded', function() {
            const images = document.querySelectorAll('img');
            images.forEach(img => {
                img.addEventListener('error', function() {
                    if (!this.closest('.modal')) {
                        this.src = 'https://via.placeholder.com/300x200?text=Gambar+Tidak+Ditemukan';
                        this.alt = 'Gambar tidak ditemukan';
                    }
                });
            });
        });
    </script>
</body>
</html>