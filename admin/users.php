<?php
session_start();
require_once '../config/db.php';

// Redirect jika bukan admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Ambil data user
$query = "SELECT u.*, pd.nama as perangkat_nama 
          FROM users u 
          LEFT JOIN perangkat_daerah pd ON u.perangkat_daerah_id = pd.id 
          ORDER BY u.created_at DESC";
$result = $conn->query($query);

// Tambah user baru
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_user'])) {
    $nama = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];
    $perangkat_daerah_id = isset($_POST['perangkat_daerah_id']) ? intval($_POST['perangkat_daerah_id']) : null;
    
    // Validasi
    if (empty($nama) || empty($email) || empty($password) || empty($confirm_password) || empty($role)) {
        $error = "Semua field wajib diisi!";
    } elseif ($password !== $confirm_password) {
        $error = "Konfirmasi password tidak sesuai!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid!";
    } else {
        // Cek apakah email sudah terdaftar
        $check_email = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check_email->bind_param("s", $email);
        $check_email->execute();
        $check_email->store_result();
        
        if ($check_email->num_rows > 0) {
            $error = "Email sudah terdaftar!";
        } else {
            // Jika role bukan perangkat_daerah, set perangkat_daerah_id menjadi null
            if ($role !== 'perangkat_daerah') {
                $perangkat_daerah_id = null;
            }
            
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user baru
            $stmt = $conn->prepare("INSERT INTO users (nama, email, password, role, perangkat_daerah_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssi", $nama, $email, $hashed_password, $role, $perangkat_daerah_id);
            
            if ($stmt->execute()) {
                $success = "User berhasil ditambahkan!";
                header("Location: users.php?success=" . urlencode($success));
                exit();
            } else {
                $error = "Gagal menambahkan user: " . $stmt->error;
            }
            
            $stmt->close();
        }
        $check_email->close();
    }
}

// Update user (termasuk penugasan perangkat daerah)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_user'])) {
    $user_id = intval($_POST['user_id']);
    $nama = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $perangkat_daerah_id = isset($_POST['perangkat_daerah_id']) ? intval($_POST['perangkat_daerah_id']) : null;
    
    // Validasi
    if (empty($nama) || empty($email) || empty($role)) {
        $error = "Semua field wajib diisi!";
    } else {
        // Jika role bukan perangkat_daerah, set perangkat_daerah_id menjadi null
        if ($role !== 'perangkat_daerah') {
            $perangkat_daerah_id = null;
        }
        
        $stmt = $conn->prepare("UPDATE users SET nama = ?, email = ?, role = ?, perangkat_daerah_id = ? WHERE id = ?");
        $stmt->bind_param("sssii", $nama, $email, $role, $perangkat_daerah_id, $user_id);
        
        if ($stmt->execute()) {
            $success = "User berhasil diupdate!";
            header("Location: users.php?success=" . urlencode($success));
            exit();
        } else {
            $error = "Gagal update user: " . $stmt->error;
        }
        
        $stmt->close();
    }
}

// Hapus user
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    
    // Tidak boleh menghapus diri sendiri
    if ($delete_id == $_SESSION['user_id']) {
        $error = "Tidak dapat menghapus akun sendiri!";
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $delete_id);
        
        if ($stmt->execute()) {
            $success = "User berhasil dihapus!";
        } else {
            $error = "Gagal menghapus user: " . $stmt->error;
        }
        
        $stmt->close();
    }
    
    header("Location: users.php?success=" . urlencode($success) . "&error=" . urlencode($error));
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User - Admin</title>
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
                        <a class="nav-link active" href="users.php">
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
                    <h2>Kelola User</h2>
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

                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($_GET['error']); ?></div>
                <?php endif; ?>

                <!-- Tombol Tambah User -->
                <div class="mb-3">
                    <button type="button" class="btn btn-glow" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        <i class="fas fa-plus me-1"></i> Tambah User
                    </button>
                </div>

                <!-- Tabel User -->
                <div class="card">
                    <div class="card-header bg-custom text-white">
                        <h5 class="mb-0">Daftar User</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Nama</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Perangkat Daerah</th>
                                        <th>Tanggal Daftar</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($result->num_rows > 0): ?>
                                        <?php $no = 1; ?>
                                        <?php while ($user = $result->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $no++; ?></td>
                                                <td><?php echo htmlspecialchars($user['nama']); ?></td>
                                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $user['role'] == 'admin' ? 'danger' : 
                                                             ($user['role'] == 'perangkat_daerah' ? 'info' : 'secondary');
                                                    ?>">
                                                        <?php echo ucfirst($user['role']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($user['role'] == 'perangkat_daerah'): ?>
                                                        <?php if (!empty($user['perangkat_nama'])): ?>
                                                            <span class="badge bg-success"><?php echo $user['perangkat_nama']; ?></span>
                                                        <?php else: ?>
                                                            <span class="badge bg-warning">Belum Ditugaskan</span>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo date('d M Y', strtotime($user['created_at'])); ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-warning" 
                                                            onclick="editUser(<?php echo $user['id']; ?>, '<?php echo addslashes($user['nama']); ?>', '<?php echo addslashes($user['email']); ?>', '<?php echo $user['role']; ?>', <?php echo $user['perangkat_daerah_id'] ?? 'null'; ?>)">
                                                        <i class="fas fa-edit"></i> 
                                                    </button>
                                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                        <a href="users.php?delete_id=<?php echo $user['id']; ?>" 
                                                           class="btn btn-sm btn-danger" 
                                                           onclick="return confirm('Yakin ingin menghapus user ini?')">
                                                            <i class='fas fa-trash'> </i>
                                                        </a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center">Tidak ada user</td>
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

    <!-- Modal Tambah User -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah User Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" action="users.php">
                        <div class="mb-3">
                            <label class="form-label">Nama *</label>
                            <input type="text" name="nama" class="form-control" required maxlength="100">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" class="form-control" required maxlength="100">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Password *</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Konfirmasi Password *</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Role *</label>
                            <select name="role" id="add_role" class="form-select" required onchange="togglePerangkatField('add')">
                                <option value="user">User</option>
                                <option value="admin">Admin</option>
                                <option value="perangkat_daerah">Perangkat Daerah</option>
                            </select>
                        </div>
                        
                        <div class="mb-3" id="addPerangkatField" style="display: none;">
                            <label class="form-label">Perangkat Daerah *</label>
                            <select name="perangkat_daerah_id" id="add_perangkat_id" class="form-select">
                                <option value="">-- Pilih Perangkat Daerah --</option>
                                <?php 
                                $perangkat_result = $conn->query("SELECT * FROM perangkat_daerah ORDER BY nama");
                                while ($perangkat = $perangkat_result->fetch_assoc()): ?>
                                    <option value="<?php echo $perangkat['id']; ?>"><?php echo htmlspecialchars($perangkat['nama']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" name="add_user" class="btn btn-glow">Tambah User</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Edit User -->
    <div class="modal fade" id="editUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" action="users.php">
                        <input type="hidden" name="user_id" id="edit_user_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Nama *</label>
                            <input type="text" name="nama" id="edit_nama" class="form-control" required maxlength="100">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" id="edit_email" class="form-control" required maxlength="100">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Role *</label>
                            <select name="role" id="edit_role" class="form-select" required onchange="togglePerangkatField('edit')">
                                <option value="user">User</option>
                                <option value="admin">Admin</option>
                                <option value="perangkat_daerah">Perangkat Daerah</option>
                            </select>
                        </div>
                        
                        <div class="mb-3" id="editPerangkatField" style="display: none;">
                            <label class="form-label">Perangkat Daerah *</label>
                            <select name="perangkat_daerah_id" id="edit_perangkat_id" class="form-select">
                                <option value="">-- Pilih Perangkat Daerah --</option>
                                <?php 
                                $perangkat_result = $conn->query("SELECT * FROM perangkat_daerah ORDER BY nama");
                                while ($perangkat = $perangkat_result->fetch_assoc()): ?>
                                    <option value="<?php echo $perangkat['id']; ?>"><?php echo htmlspecialchars($perangkat['nama']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" name="update_user" class="btn btn-glow">Update User</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Function untuk toggle perangkat field
        function togglePerangkatField(type) {
            const role = document.getElementById(type + '_role').value;
            const perangkatField = document.getElementById(type + 'PerangkatField');
            const perangkatSelect = document.getElementById(type + '_perangkat_id');
            
            if (role === 'perangkat_daerah') {
                perangkatField.style.display = 'block';
                perangkatSelect.setAttribute('required', 'required');
            } else {
                perangkatField.style.display = 'none';
                perangkatSelect.removeAttribute('required');
            }
        }

        // Function untuk edit user
        function editUser(id, nama, email, role, perangkatId) {
            document.getElementById('edit_user_id').value = id;
            document.getElementById('edit_nama').value = nama;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_role').value = role;
            
            // Toggle perangkat field
            togglePerangkatField('edit');
            
            // Set perangkat value jika ada
            if (perangkatId && perangkatId !== 'null') {
                document.getElementById('edit_perangkat_id').value = perangkatId;
            } else {
                document.getElementById('edit_perangkat_id').value = '';
            }
            
            // Show modal
            new bootstrap.Modal(document.getElementById('editUserModal')).show();
        }

        // Initialize when page loads
        document.addEventListener('DOMContentLoaded', function() {
            togglePerangkatField('add');
            togglePerangkatField('edit');
        });
    </script>
</body>
</html>