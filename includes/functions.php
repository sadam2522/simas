<?php
/**
 * Common functions untuk Sistem Laporan Masyarakat
 */

/**
 * Koneksi ke database
 * @return mysqli|null Object koneksi database atau null jika gagal
 */
function db_connect() {
    static $conn = null;
    
    if ($conn === null) {
        require_once '../config.php';
        
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($conn->connect_error) {
            error_log("Database connection failed: " . $conn->connect_error);
            return null;
        }
        
        $conn->set_charset("utf8mb4");
    }
    
    return $conn;
}

/**
 * Close database connection
 */
function db_close() {
    $conn = db_connect();
    if ($conn) {
        $conn->close();
    }
}

/**
 * Execute query dan return result
 * @param string $sql SQL query
 * @param array $params Parameters untuk prepared statement
 * @return mysqli_result|bool Result object atau false jika gagal
 */
function db_query($sql, $params = []) {
    $conn = db_connect();
    if (!$conn) {
        return false;
    }
    
    if (empty($params)) {
        return $conn->query($sql);
    }
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error);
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
        error_log("Execute failed: " . $stmt->error);
        $stmt->close();
        return false;
    }
    
    $result = $stmt->get_result();
    $stmt->close();
    
    return $result;
}

/**
 * Execute query dan return affected rows
 * @param string $sql SQL query
 * @param array $params Parameters untuk prepared statement
 * @return int|bool Number of affected rows atau false jika gagal
 */
function db_execute($sql, $params = []) {
    $conn = db_connect();
    if (!$conn) {
        return false;
    }
    
    if (empty($params)) {
        if ($conn->query($sql) === true) {
            return $conn->affected_rows;
        }
        error_log("Query failed: " . $conn->error);
        return false;
    }
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error);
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
        error_log("Execute failed: " . $stmt->error);
        $stmt->close();
        return false;
    }
    
    $affected_rows = $stmt->affected_rows;
    $stmt->close();
    
    return $affected_rows;
}

/**
 * Get single value dari query
 * @param string $sql SQL query
 * @param array $params Parameters untuk prepared statement
 * @return mixed|null Value atau null jika tidak ditemukan
 */
function db_get_single($sql, $params = []) {
    $result = db_query($sql, $params);
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_array();
        return $row[0];
    }
    
    return null;
}

/**
 * Get single row dari query
 * @param string $sql SQL query
 * @param array $params Parameters untuk prepared statement
 * @return array|null Associative array atau null jika tidak ditemukan
 */
function db_get_row($sql, $params = []) {
    $result = db_query($sql, $params);
    
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    
    return null;
}

/**
 * Get semua rows dari query
 * @param string $sql SQL query
 * @param array $params Parameters untuk prepared statement
 * @return array Array of associative arrays
 */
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

/**
 * Format tanggal Indonesia
 * @param string $date String tanggal
 * @param bool $include_time Include waktu atau tidak
 * @return string Formatted date
 */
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

/**
 * Format datetime relative (e.g., "2 jam yang lalu")
 * @param string $datetime String datetime
 * @return string Relative time string
 */
function relative_time($datetime) {
    $now = new DateTime();
    $then = new DateTime($datetime);
    $diff = $now->diff($then);
    
    if ($diff->y > 0) {
        return $diff->y . ' tahun yang lalu';
    } elseif ($diff->m > 0) {
        return $diff->m . ' bulan yang lalu';
    } elseif ($diff->d > 0) {
        return $diff->d . ' hari yang lalu';
    } elseif ($diff->h > 0) {
        return $diff->h . ' jam yang lalu';
    } elseif ($diff->i > 0) {
        return $diff->i . ' menit yang lalu';
    } else {
        return 'Baru saja';
    }
}

/**
 * Upload file dengan validasi
 * @param array $file File array dari $_FILES
 * @param string $target_dir Target directory
 * @param array $allowed_types Allowed file types
 * @param int $max_size Max file size in bytes
 * @return array Result array dengan status dan message
 */
function upload_file($file, $target_dir, $allowed_types = [], $max_size = 2097152) {
    $result = [
        'success' => false,
        'message' => '',
        'file_path' => ''
    ];
    
    // Check error
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $result['message'] = 'Error uploading file. Code: ' . $file['error'];
        return $result;
    }
    
    // Check size
    if ($file['size'] > $max_size) {
        $result['message'] = 'File terlalu besar. Maksimal ' . format_bytes($max_size);
        return $result;
    }
    
    // Check type
    $file_type = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!empty($allowed_types) && !in_array($file_type, $allowed_types)) {
        $result['message'] = 'Tipe file tidak diizinkan. Gunakan: ' . implode(', ', $allowed_types);
        return $result;
    }
    
    // Create target directory jika belum ada
    if (!is_dir($target_dir)) {
        if (!mkdir($target_dir, 0755, true)) {
            $result['message'] = 'Gagal membuat direktori upload';
            return $result;
        }
    }
    
    // Generate unique filename
    $filename = uniqid() . '_' . time() . '.' . $file_type;
    $target_file = rtrim($target_dir, '/') . '/' . $filename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        $result['success'] = true;
        $result['file_path'] = $target_file;
        $result['message'] = 'File berhasil diupload';
    } else {
        $result['message'] = 'Gagal menyimpan file';
    }
    
    return $result;
}

/**
 * Format bytes to human readable format
 * @param int $bytes Bytes
 * @param int $precision Precision
 * @return string Formatted string
 */
function format_bytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    
    $bytes /= pow(1024, $pow);
    
    return round($bytes, $precision) . ' ' . $units[$pow];
}

/**
 * Generate pagination data
 * @param int $total_items Total items
 * @param int $current_page Current page
 * @param int $per_page Items per page
 * @return array Pagination data
 */
function generate_pagination($total_items, $current_page, $per_page = 10) {
    $total_pages = ceil($total_items / $per_page);
    $current_page = max(1, min($current_page, $total_pages));
    
    return [
        'total_items' => $total_items,
        'current_page' => $current_page,
        'per_page' => $per_page,
        'total_pages' => $total_pages,
        'offset' => ($current_page - 1) * $per_page,
        'has_prev' => $current_page > 1,
        'has_next' => $current_page < $total_pages,
        'prev_page' => max(1, $current_page - 1),
        'next_page' => min($total_pages, $current_page + 1)
    ];
}

/**
 * Sanitize output untuk mencegah XSS
 * @param mixed $data Data yang akan disanitasi
 * @return mixed Sanitized data
 */
function sanitize_output($data) {
    if (is_array($data)) {
        return array_map('sanitize_output', $data);
    }
    
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect dengan message
 * @param string $url Redirect URL
 * @param string $type Message type
 * @param string $message Message content
 */
function redirect_with_message($url, $type, $message) {
    set_flash_message($type, $message);
    header("Location: $url");
    exit();
}

/**
 * Validate email format
 * @param string $email Email address
 * @return bool True jika email valid
 */
function is_valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate URL format
 * @param string $url URL
 * @return bool True jika URL valid
 */
function is_valid_url($url) {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

/**
 * Get client IP address
 * @return string IP address
 */
function get_client_ip() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'];
    }
}

/**
 * Log activity
 * @param string $activity Activity description
 * @param int $user_id User ID (optional)
 */
function log_activity($activity, $user_id = null) {
    $conn = db_connect();
    if (!$conn) {
        return false;
    }
    
    if ($user_id === null && isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
    }
    
    $ip_address = get_client_ip();
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $sql = "INSERT INTO activity_logs (user_id, activity, ip_address, user_agent) VALUES (?, ?, ?, ?)";
    return db_execute($sql, [$user_id, $activity, $ip_address, $user_agent]);
}