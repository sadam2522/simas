<?php
// Konfigurasi database
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'laporan_masyarakat');

// Konfigurasi website
define('SITE_NAME', 'Sistem Laporan Masyarakat');
define('SITE_URL', 'http://localhost/laporan-masyarakat');

// Membuat koneksi database
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

// Set timezone
date_default_timezone_set('Asia/Jakarta');

// Fungsi helper sederhana
function sanitize_input($data) {
    if (is_array($data)) {
        return array_map('sanitize_input', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Start session jika belum dimulai
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Set CSRF token jika belum ada
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fungsi untuk generate CSRF token
function generate_csrf_token() {
    return $_SESSION['csrf_token'];
}

// Fungsi untuk validate CSRF token
function validate_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Flash messages system
if (!isset($_SESSION['flash_messages'])) {
    $_SESSION['flash_messages'] = [];
}

function set_flash_message($type, $message) {
    $_SESSION['flash_messages'][] = [
        'type' => $type,
        'message' => $message
    ];
}

function get_flash_messages() {
    $messages = $_SESSION['flash_messages'] ?? [];
    $_SESSION['flash_messages'] = [];
    return $messages;
}

function display_flash_messages() {
    $messages = get_flash_messages();
    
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

// Fungsi database helper
function db_query($sql, $params = []) {
    global $conn;
    
    if (empty($params)) {
        return $conn->query($sql);
    }
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return false;
    }
    
    $types = '';
    $bind_params = [];
    
    foreach ($params as $param) {
        if (is_int($param)) {
            $types .= 'i';
        } elseif (is_float($param)) {
            $types .= 'd';
        } else {
            $types .= 's';
        }
        $bind_params[] = $param;
    }
    
    array_unshift($bind_params, $types);
    $refs = [];
    
    foreach ($bind_params as $key => $value) {
        $refs[$key] = &$bind_params[$key];
    }
    
    call_user_func_array([$stmt, 'bind_param'], $refs);
    
    if (!$stmt->execute()) {
        $stmt->close();
        return false;
    }
    
    $result = $stmt->get_result();
    $stmt->close();
    
    return $result;
}

function db_get_single($sql, $params = []) {
    $result = db_query($sql, $params);
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_array();
        return $row[0];
    }
    
    return null;
}

function db_get_row($sql, $params = []) {
    $result = db_query($sql, $params);
    
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    
    return null;
}

function db_get_all($sql, $params = []) {
    $result = db_query($sql, $params);
    $rows = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    
    return $rows;
}

function db_execute($sql, $params = []) {
    global $conn;
    
    if (empty($params)) {
        return $conn->query($sql);
    }
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return false;
    }
    
    $types = '';
    $bind_params = [];
    
    foreach ($params as $param) {
        if (is_int($param)) {
            $types .= 'i';
        } elseif (is_float($param)) {
            $types .= 'd';
        } else {
            $types .= 's';
        }
        $bind_params[] = $param;
    }
    
    array_unshift($bind_params, $types);
    $refs = [];
    
    foreach ($bind_params as $key => $value) {
        $refs[$key] = &$bind_params[$key];
    }
    
    call_user_func_array([$stmt, 'bind_param'], $refs);
    
    $success = $stmt->execute();
    $affected_rows = $stmt->affected_rows;
    $stmt->close();
    
    return $success ? $affected_rows : false;
}

// Auth functions
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function has_role($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] == $role;
}

function redirect_based_on_role() {
    if (!is_logged_in()) {
        return;
    }
    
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

function require_login() {
    if (!is_logged_in()) {
        header("Location: login.php");
        exit();
    }
}

function redirect_if_logged_in() {
    if (is_logged_in()) {
        redirect_based_on_role();
    }
}

function require_role($allowed_roles) {
    require_login();
    
    if (!in_array($_SESSION['role'], (array)$allowed_roles)) {
        header("Location: ../unauthorized.php");
        exit();
    }
}

// Password functions
function hash_password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

function validate_password($password) {
    $errors = [];
    
    if (strlen($password) < 6) {
        $errors[] = "Password minimal 6 karakter";
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

// Utility functions
function format_date_id($date, $include_time = false) {
    if (empty($date) || $date == '0000-00-00') {
        return '-';
    }
    
    $months = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    
    $timestamp = strtotime($date);
    $day = date('d', $timestamp);
    $month = $months[date('n', $timestamp) - 1];
    $year = date('Y', $timestamp);
    
    $formatted = $day . ' ' . $month . ' ' . $year;
    
    if ($include_time) {
        $time = date('H:i', $timestamp);
        $formatted .= ' ' . $time;
    }
    
    return $formatted;
}

function is_valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Setup upload directory
if (!is_dir('uploads')) {
    mkdir('uploads', 0755, true);
    file_put_contents('uploads/.htaccess', 'Order deny,allow\nDeny from all');
    file_put_contents('uploads/index.html', '<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><h1>Directory access is forbidden</h1></body></html>');
}

// Setup logs directory
if (!is_dir('logs')) {
    mkdir('logs', 0755, true);
    file_put_contents('logs/index.html', '<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><h1>Directory access is forbidden</h1></body></html>');
}
?>