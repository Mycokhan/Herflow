<?php

function runLogoutCase($case)
{
    $script = __FILE__;
    $command = [PHP_BINARY, $script, $case];
    $pipes = [];
    $process = proc_open(
        $command,
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Could not start logout test process.');
    }
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    $status = proc_close($process);
    if ($status !== 0) {
        throw new RuntimeException($stderr ?: $stdout ?: 'Logout case failed.');
    }
}

if (isset($argv[1])) {
    require_once __DIR__ . '/../functions.php';
    $case = $argv[1];
    $_SERVER['REQUEST_METHOD'] = $case === 'get' ? 'GET' : 'POST';

    if ($case === 'valid') {
        $_SESSION['user_id'] = 21;
        $_POST['csrf_token'] = generateCSRFToken();
        register_shutdown_function(function () {
            if (http_response_code() !== 302 || isset($_SESSION['user_id'])) {
                fwrite(STDERR, "Valid logout did not clear the session and redirect." . PHP_EOL);
                exit(1);
            }
        });
    } else {
        register_shutdown_function(function () use ($case) {
            $expected = $case === 'get' ? 405 : 403;
            if (http_response_code() !== $expected) {
                fwrite(STDERR, "Logout returned an unexpected status." . PHP_EOL);
                exit(1);
            }
        });
    }

    require __DIR__ . '/../logout.php';
    exit(1);
}

foreach (['get', 'invalid', 'valid'] as $case) {
    runLogoutCase($case);
}

echo "Logout method, CSRF, session-clear, and redirect tests passed." . PHP_EOL;
