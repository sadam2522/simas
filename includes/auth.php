<?php
/**
 * Authentication functions untuk Sistem Laporan Masyarakat
 */

/**
 * Cek apakah user sudah login
 * @return bool True jika sudah login, false jika belum
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Cek role user
 * @param string $role Role yang dicek
 * @return bool True jika user memiliki role tersebut
 */
function has_role($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] == $role;
}

/**
 * Redirect user berdasarkan role
 */
function redirect_based_on_role() {
    if (!is_logged_in()) {
        return;
    }
    
    switch ($_SESSION['role']) {
        case 'admin':
            header("Location: ../admin/dashboard.php");
            exit();
        case 'perangkat_daerah':
            header("Location: ../perangkat/dashboard.php");
            exit();
        case 'user':
            header("Location: ../user/dashboard.php");
            exit();
    }
}

/**
 * Redirect ke login jika belum login
 */
function require_login() {
    if (!is_logged_in()) {
        header("Location: ../login.php");
        exit();
    }
}

/**
 * Redirect ke halaman tertentu jika sudah login
 */
function redirect_if_logged_in() {
    if (is_logged_in()) {
        redirect_based_on_role();
    }
}

/**
 * Cek akses berdasarkan role
 * @param array $allowed_roles Array of roles yang diizinkan
 */
function require_role($allowed_roles) {
    require_login();
    
    if (!in_array($_SESSION['role'], $allowed_roles)) {
        header("Location: ../unauthorized.php");
        exit();
    }
}

/**
 * Validasi kekuatan password
 * @param string $password Password yang divalidasi
 * @return array Array dengan status dan message
 */
function validate_password($password) {
    $errors = [];
    
    if (strlen($password) < 6) {
        $errors[] = "Password minimal 6 karakter";
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password harus mengandung minimal 1 huruf besar";
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Password harus mengandung minimal 1 huruf kecil";
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password harus mengandung minimal 1 angka";
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

/**
 * Generate random password
 * @param int $length Panjang password
 * @return string Random password
 */
function generate_random_password($length = 8) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()';
    $password = '';
    
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, strlen($chars) - 1)];
    }
    
    return $password;
}

/**
 * Hash password
 * @param string $password Password yang akan dihash
 * @return string Hashed password
 */
function hash_password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verify password
 * @param string $password Password plaintext
 * @param string $hash Hashed password
 * @return bool True jika password cocok
 */
function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Generate CSRF token
 * @return string CSRF token
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF token
 * @param string $token Token yang divalidasi
 * @return bool True jika token valid
 */
function validate_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sanitize input data
 * @param mixed $data Data yang akan disanitasi
 * @return mixed Sanitized data
 */
function sanitize_input($data) {
    if (is_array($data)) {
        return array_map('sanitize_input', $data);
    }
    
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Set flash message
 * @param string $type Tipe message (success, error, warning, info)
 * @param string $message Pesan yang akan ditampilkan
 */
function set_flash_message($type, $message) {
    $_SESSION['flash_messages'][] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Get flash messages
 * @return array Array of flash messages
 */
function get_flash_messages() {
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $messages;
}

/**
 * Display flash messages
 */
function display_flash_messages() {
    $messages = get_flash_messages();
    
    if (empty($messages)) {
        return;
    }
    
    foreach ($messages as $message) {
        $alert_class = '';
        switch ($message['type']) {
            case 'success':
                $alert_class = 'alert-success';
                $icon = 'check-circle';
                break;
            case 'error':
                $alert_class = 'alert-danger';
                $icon = 'exclamation-circle';
                break;
            case 'warning':
                $alert_class = 'alert-warning';
                $icon = 'exclamation-triangle';
                break;
            case 'info':
                $alert_class = 'alert-info';
                $icon = 'info-circle';
                break;
            default:
                $alert_class = 'alert-info';
                $icon = 'info-circle';
        }
        
        echo '<div class="alert ' . $alert_class . ' alert-dismissible fade show" role="alert">';
        echo '<i class="fas fa-' . $icon . ' me-2"></i>';
        echo htmlspecialchars($message['message']);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
        echo '</div>';
    }
}