<?php
require_once 'config/db.php';

// Redirect jika sudah login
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

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (!empty($email) && !empty($password)) {
        // Cari user berdasarkan email
        $stmt = $conn->prepare("SELECT id, nama, email, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            // Verifikasi password
            if (password_verify($password, $user['password'])) {
                // Set session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_nama'] = $user['nama'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                
                // Redirect berdasarkan role
                switch ($user['role']) {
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
            } else {
                $error = "Password salah!";
            }
        } else {
            $error = "Email tidak ditemukan!";
        }
        
        $stmt->close();
    } else {
        $error = "Email dan password harus diisi!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Laporan Masyarakat</title>
   <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 20px 0;
        }
        .login-card {
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: none;
            border-radius: 10px;
        }
        .login-header {
            background-color: #171749;
            color: white;
            border-radius: 10px 10px 0 0;
            padding: 20px;
            text-align: center;
        }
        .login-logo {
            font-size: 3rem;
            margin-bottom: 15px;
        }
        .login-options {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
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
    <div class="login-container">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6 col-lg-5">
                    <div class="card login-card">
                        <div class="login-header text-center">
    <div class="login-logo mb-3">
        <img src="assets/gambar/logo.png" 
             alt="Logo SIMAS" 
             style="max-width: 100px; height: auto;">
    </div>
                            <h4>Login ke SIMAS</h4>
                            <!-- <p class="mb-0">Masukkan email dan password Anda</p> -->
                        </div>
                        <div class="card-body p-4">
                            <?php if (!empty($error)): ?>
                                <div class="alert alert-danger"><?php echo $error; ?></div>
                            <?php endif; ?>
                            
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                        <input type="email" class="form-control" id="email" name="email" required placeholder="Masukkan email Anda">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="password" name="password" required placeholder="Masukkan password Anda">
                                    </div>
                                </div>
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-glow btn-lg">Login</button>
                                </div>
                            </form>
                            
                            <hr class="my-4">
                            
                            <!-- <div class="login-options">
                                <h6>Login Demo:</h6>
                                <div class="row">
                                    <div class="col-12 mb-2">
                                        <button class="btn btn-sm btn-outline-secondary w-100" onclick="fillDemo('admin@example.com', 'admin123')">
                                            <i class="fas fa-user-shield me-1"></i>Login sebagai Admin
                                        </button>
                                    </div>
                                    <div class="col-12 mb-2">
                                        <button class="btn btn-sm btn-outline-info w-100" onclick="fillDemo('pupr@example.com', 'pupr123')">
                                            <i class="fas fa-building me-1"></i>Login sebagai Perangkat Daerah
                                        </button>
                                    </div>
                                    <div class="col-12">
                                        <button class="btn btn-sm btn-outline-success w-100" onclick="fillDemo('user@example.com', 'user123')">
                                            <i class="fas fa-user me-1"></i>Login sebagai User
                                        </button>
                                    </div>
                                </div>
                            </div> -->
                            
                            <div class="text-center mt-3">
                                <p>Belum punya akun? <a href="register.php">Daftar di sini</a></p>
                                <!-- <p><a href="#">Lupa password?</a></p> -->
                                 <a href="index.php" class="btn btn-secondary mt-2">
        <i class="fas fa-home me-1"></i> Kembali ke Beranda
    </a>
                            </div>
                        </div>
                    </div>

                    
                    
                    <div class="text-center mt-4">
                         <p class="mb-0">&copy; 2025 SIMAS > Sistem Informasi Masyarakat </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function fillDemo(email, password) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = password;
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>