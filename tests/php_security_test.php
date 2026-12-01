<?php
require_once __DIR__ . '/../functions.php';

$token = generateCSRFToken();
if (!verifyCSRFToken($token) || verifyCSRFToken('invalid-token') || verifyCSRFToken(['not', 'a', 'string'])) {
    fwrite(STDERR, "CSRF token verification failed." . PHP_EOL);
    exit(1);
}

$form = logoutForm('logout.php');
if (strpos($form, 'method="post"') === false || strpos($form, $token) === false) {
    fwrite(STDERR, "Logout form is missing a POST method or CSRF token." . PHP_EOL);
    exit(1);
}

$cookie = session_get_cookie_params();
if (!$cookie['httponly'] || strtolower((string) ($cookie['samesite'] ?? '')) !== 'lax') {
    fwrite(STDERR, "Session cookie flags are incomplete." . PHP_EOL);
    exit(1);
}

echo "PHP CSRF and session security tests passed." . PHP_EOL;
