<?php

function loadHerflowEnvironment($path) {
    if (!is_file($path)) {
        return;
    }

    $contents = file_get_contents($path);
    if (!is_string($contents)) {
        throw new RuntimeException('HERFLOW environment file could not be read.');
    }

    $allowedKeys = [
        'HERFLOW_AI_BRIDGE_SECRET',
        'HERFLOW_AI_URL',
        'HERFLOW_MAIN_ORIGIN'
    ];

    foreach (preg_split('/\r\n|\r|\n/', $contents) as $index => $line) {
        $line = $index === 0 ? preg_replace('/^\xEF\xBB\xBF/', '', $line) : $line;
        $trimmedLine = trim($line);
        if ($trimmedLine === '' || strpos($trimmedLine, '#') === 0) {
            continue;
        }

        if (!preg_match('/^\s*([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*?)\s*$/', $line, $matches)) {
            throw new RuntimeException('HERFLOW environment file contains invalid syntax.');
        }

        $key = $matches[1];
        if (!in_array($key, $allowedKeys, true) || getenv($key) !== false) {
            continue;
        }

        $value = trim($matches[2]);
        if (strlen($value) >= 2
            && (($value[0] === '"' && substr($value, -1) === '"')
                || ($value[0] === "'" && substr($value, -1) === "'"))) {
            $value = substr($value, 1, -1);
        } elseif ($value !== ''
            && ($value[0] === '"' || $value[0] === "'"
                || substr($value, -1) === '"' || substr($value, -1) === "'")) {
            throw new RuntimeException('HERFLOW environment file contains invalid quoting.');
        }

        putenv($key . '=' . $value);
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}

loadHerflowEnvironment(dirname(__DIR__) . '/.herflow-main.env');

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

function createHerflowAiToken($lifetimeSeconds = 120) {
    $secret = getenv('HERFLOW_AI_BRIDGE_SECRET');

    if (!is_string($secret) || strlen($secret) < 32) {
        return null;
    }

    try {
        $nonce = bin2hex(random_bytes(16));
    } catch (Exception $exception) {
        error_log('HERFLOW AI token nonce could not be generated.');
        return null;
    }

    $payload = json_encode([
        'aud' => 'herflow-ai',
        'exp' => time() + max(30, min(300, (int) $lifetimeSeconds)),
        'nonce' => $nonce,
        'scope' => 'embedded-chat'
    ], JSON_UNESCAPED_SLASHES);

    if (!is_string($payload)) {
        error_log('HERFLOW AI token payload could not be encoded.');
        return null;
    }

    $encodedPayload = rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
    $signature = hash_hmac('sha256', $encodedPayload, $secret);

    return $encodedPayload . '.' . $signature;
}

function herflowAiUrlIsAllowed($baseUrl) {
    if (!is_string($baseUrl)) {
        return false;
    }

    $parts = parse_url(rtrim($baseUrl, '/'));
    if (!is_array($parts)
        || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
        || empty($parts['host'])
        || isset($parts['user'])
        || isset($parts['pass'])
        || isset($parts['query'])
        || isset($parts['fragment'])
        || !in_array($parts['path'] ?? '', ['', '/'], true)) {
        return false;
    }

    if (strtolower($parts['scheme']) === 'https') {
        return true;
    }

    $host = strtolower(trim($parts['host'], '[]'));
    return in_array($host, ['localhost', '127.0.0.1', '::1'], true);
}

function herflowAiIsAvailable($baseUrl) {
    if (!herflowAiUrlIsAllowed($baseUrl)) {
        return false;
    }

    $normalizedUrl = rtrim($baseUrl, '/');
    $now = time();
    $cache = $_SESSION['herflow_ai_health_cache'] ?? null;
    if (is_array($cache)
        && ($cache['url'] ?? null) === $normalizedUrl
        && is_int($cache['checked_at'] ?? null)
        && is_bool($cache['available'] ?? null)
        && $now >= $cache['checked_at']
        && $now - $cache['checked_at'] < 15) {
        return $cache['available'];
    }

    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 1.5,
            'ignore_errors' => true,
            'follow_location' => 0,
            'max_redirects' => 0,
            'header' => "Accept: application/json\r\n"
        ]
    ]);

    $healthWarning = false;
    set_error_handler(function () use (&$healthWarning) {
        $healthWarning = true;
        return true;
    }, E_WARNING);

    try {
        $response = file_get_contents($normalizedUrl . '/health', false, $context);
        $headers = $http_response_header ?? [];
    } finally {
        restore_error_handler();
    }

    $statusLine = $headers[0] ?? '';
    $status = preg_match('/\s(\d{3})\s/', $statusLine, $statusMatch)
        ? (int) $statusMatch[1]
        : 0;
    $healthData = is_string($response) ? json_decode($response, true) : null;

    $available = !$healthWarning
        && $status === 200
        && is_array($healthData)
        && ($healthData['status'] ?? '') === 'ok';

    $_SESSION['herflow_ai_health_cache'] = [
        'url' => $normalizedUrl,
        'checked_at' => $now,
        'available' => $available
    ];

    return $available;
}

function herflowAiSuggestedQuestions() {
    return [
        'Mzunguko wangu ukoje?',
        'Kwa nini hedhi inachelewa?',
        'Maumivu ya hedhi husababishwa na nini?',
        'Ninawezaje kufuatilia mzunguko wangu?'
    ];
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