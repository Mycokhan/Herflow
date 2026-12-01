<?php

/* =====================================
   HERFLOW SYSTEM FUNCTIONS
   Version: 0.1.0
===================================== */

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    $isHttps = !empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
    }

    session_start();
}

/* Escape HTML output */
function clean($value) {
    if (!is_scalar($value) && $value !== null) {
        $value = '';
    }

    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function requestString(array $source, $key, $default = '') {
    $value = $source[$key] ?? $default;
    return is_string($value) ? $value : $default;
}

/* Check if user is logged in */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/* Get current logged-in user */
function currentUser() {
    if (!isLoggedIn()) {
        return null;
    }

    return [
        'id'       => $_SESSION['user_id'],
        'fullname' => $_SESSION['fullname'] ?? '',
        'username' => $_SESSION['username'] ?? '',
        'email'    => $_SESSION['email'] ?? '',
        'role'     => $_SESSION['role'] ?? 'user'
    ];
}

/* Redirect user */
function redirect($location) {
    header("Location: $location");
    exit;
}

/* Protect pages that require login */
function requireLogin() {
    if (!isLoggedIn()) {
        redirect('login.php');
    }
}

/* Protect admin pages */
function requireAdmin() {
    if (!isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
        redirect('../login.php');
    }
}

/* Generate CSRF token */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/* Verify CSRF token */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) &&
           is_string($token) &&
           hash_equals($_SESSION['csrf_token'], $token);
}

function logoutForm($action, $label = 'Toka', $class = '') {
    $formClass = 'logout-form' . ($class !== '' ? ' ' . clean($class) : '');

    return '<form method="post" action="' . clean($action) . '" class="' . $formClass . '">' .
           '<input type="hidden" name="csrf_token" value="' . clean(generateCSRFToken()) . '">' .
           '<button type="submit" class="logout-button">' . clean($label) . '</button>' .
           '</form>';
}

function destroyCurrentSession()
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'] ?? 'Lax'
        ]);
    }

    session_destroy();
}

?>