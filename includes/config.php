<?php
// ============================================
// KONFIGURASI DATABASE & APLIKASI
// ============================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_masjid');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'SIMJID');
define('APP_URL', 'http://localhost/SistemInformasiMasjid');
define('APP_PATH', __DIR__ . '/..');
define('UPLOAD_PATH', APP_PATH . '/assets/uploads/');
define('UPLOAD_URL', APP_URL . '/assets/uploads/');

// Output buffering — mencegah "headers already sent"
if (!ob_get_level()) {
    ob_start();
}

// ============================================
// KONEKSI DATABASE
// ============================================
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            if (ob_get_level()) ob_end_clean();
            die('<div style="font-family:sans-serif;padding:30px;background:#fee2e2;color:#991b1b;border-radius:8px;margin:20px;">
                <h3>&#9888; Gagal Koneksi Database</h3>
                <p>' . htmlspecialchars($e->getMessage()) . '</p>
                <p>Periksa konfigurasi di <code>includes/config.php</code></p>
            </div>');
        }
    }
    return $pdo;
}

// ============================================
// FUNGSI HELPER
// ============================================
function getSetting($key, $default = '') {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return $row ? $row['setting_value'] : $default;
    } catch (Exception $e) {
        return $default;
    }
}

function formatRupiah($amount) {
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

function formatTanggal($date, $format = 'd M Y') {
    if (empty($date) || $date === '0000-00-00') return '-';
    $ts = strtotime($date);
    if (!$ts) return '-';
    $months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $d = date('d', $ts);
    $m = (int)date('m', $ts);
    $y = date('Y', $ts);
    if ($format === 'd M Y') return "$d {$months[$m-1]} $y";
    return date($format, $ts);
}

function generateNomor($prefix, $table, $field = 'id') {
    $db = getDB();
    $year  = date('Y');
    $month = date('m');
    $stmt  = $db->query("SELECT COUNT(*) as total FROM `$table` WHERE YEAR(created_at) = $year AND MONTH(created_at) = $month");
    $row   = $stmt->fetch();
    $seq   = str_pad(($row['total'] ?? 0) + 1, 4, '0', STR_PAD_LEFT);
    return "$prefix/$month/$year/$seq";
}

function sanitize($input) {
    if ($input === null) return '';
    return htmlspecialchars(strip_tags(trim((string)$input)), ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    if (ob_get_level()) ob_end_clean();
    if (!headers_sent()) {
        header("Location: $url");
        exit;
    }
    // Fallback js redirect jika header sudah terkirim
    echo '<script>window.location.href=' . json_encode($url) . ';</script>';
    echo '<noscript><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url) . '"></noscript>';
    exit;
}

function isAjax() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

function jsonResponse($data, $code = 200) {
    if (ob_get_level()) ob_end_clean();
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
