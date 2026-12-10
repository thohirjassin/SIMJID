<?php
// auth.php hanya boleh di-require SATU KALI dan SEBELUM output HTML
require_once __DIR__ . '/config.php';

// Mulai session hanya jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    // Konfigurasi session yang aman
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_httponly', 1);
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        redirect(APP_URL . '/login.php');
    }
}

function hasRole($roles) {
    if (!isLoggedIn()) return false;
    if (is_string($roles)) $roles = [$roles];
    return in_array($_SESSION['user_role'] ?? '', $roles);
}

function requireRole($roles) {
    requireLogin();
    if (!hasRole($roles)) {
        setFlash('error', 'Anda tidak memiliki akses ke halaman ini.');
        redirect(APP_URL . '/index.php');
    }
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;

    // Jika data session tidak lengkap (mis. sesi lama), muat ulang dari database
    if (!isset($_SESSION['username'], $_SESSION['user_name'], $_SESSION['user_role'])) {
        try {
            $stmt = getDB()->prepare("SELECT id, username, full_name, role, avatar FROM users WHERE id = ? AND is_active = 1");
            $stmt->execute([$_SESSION['user_id']]);
            $row = $stmt->fetch();
        } catch (Exception $e) {
            $row = false;
        }
        if (!$row) {
            // User tidak valid lagi: hapus sesi dan paksa login ulang
            $_SESSION = [];
            return null;
        }
        $_SESSION['username']    = $row['username'];
        $_SESSION['user_name']   = $row['full_name'];
        $_SESSION['user_role']   = $row['role'];
        $_SESSION['user_avatar'] = $row['avatar'];
    }

    return [
        'id'       => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'name'     => $_SESSION['user_name'],
        'role'     => $_SESSION['user_role'],
        'avatar'   => $_SESSION['user_avatar'] ?? null,
    ];
}

function setFlash($type, $message) {
    $_SESSION["flash_$type"] = $message;
}

function getFlash($type) {
    $msg = $_SESSION["flash_$type"] ?? null;
    unset($_SESSION["flash_$type"]);
    return $msg;
}
