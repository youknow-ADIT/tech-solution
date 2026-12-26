<?php
/**
 * Auth Middleware, Session & CSRF Helpers
 */
if (session_status() === PHP_SESSION_NONE) {
    // Pada Vercel serverless functions, arahkan session storage ke folder /tmp yang writable
    if (!empty(getenv('VERCEL')) || !empty($_ENV['VERCEL'])) {
        @ini_set('session.save_path', '/tmp');
    }
    session_start();
}

/**
 * Cek apakah user sudah login session.
 * Jika belum, arahkan kembali ke halaman login.php
 */
function checkAuth() {
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
        header("Location: login.php?msg=harus_login");
        exit();
    }
}

/**
 * Cek status login (true/false) tanpa redirect
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Ambil atau buat CSRF token per session
 */
function getCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        try {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        } catch (Exception $e) {
            $_SESSION['csrf_token'] = hash('sha256', uniqid((string) mt_rand(), true));
        }
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render input hidden CSRF token untuk form HTML
 */
function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(getCsrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Validasi CSRF token pada request POST
 */
function verifyCsrfToken($redirectUrl = '') {
    $token = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if (empty($token) || empty($sessionToken) || !hash_equals($sessionToken, $token)) {
        if (!empty($redirectUrl)) {
            header("Location: " . $redirectUrl);
            exit();
        }
        http_response_code(403);
        die("Permintaan tidak valid (CSRF token tidak cocok). Silakan muat ulang halaman dan coba lagi.");
    }
}
?>
