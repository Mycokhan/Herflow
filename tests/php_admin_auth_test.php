<?php
require_once __DIR__ . '/../functions.php';

if (($argv[1] ?? '') === 'denied') {
    $_SESSION['user_id'] = 7;
    $_SESSION['role'] = 'user';
    register_shutdown_function(function () {
        if (http_response_code() !== 302) {
            fwrite(STDERR, "A non-admin was not redirected." . PHP_EOL);
            exit(1);
        }
    });
    requireAdmin();
    fwrite(STDERR, "A non-admin passed the admin guard." . PHP_EOL);
    exit(1);
}

$_SESSION['user_id'] = 7;
$_SESSION['role'] = 'admin';
requireAdmin();

$pipes = [];
$process = proc_open(
    [PHP_BINARY, __FILE__, 'denied'],
    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
    $pipes
);
if (!is_resource($process)) {
    fwrite(STDERR, "Could not start denied-role test." . PHP_EOL);
    exit(1);
}
fclose($pipes[0]);
$output = stream_get_contents($pipes[1]);
fclose($pipes[1]);
$error = stream_get_contents($pipes[2]);
fclose($pipes[2]);
if (proc_close($process) !== 0) {
    fwrite(STDERR, $error ?: $output ?: "A non-admin passed the admin guard." . PHP_EOL);
    exit(1);
}

echo "Admin authorization tests passed." . PHP_EOL;
