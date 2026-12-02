<?php

$environmentKeys = [
    'HERFLOW_AI_BRIDGE_SECRET',
    'HERFLOW_AI_URL',
    'HERFLOW_MAIN_ORIGIN'
];
$previousEnvironment = [];
foreach ($environmentKeys as $key) {
    $previousEnvironment[$key] = [
        'process' => getenv($key),
        'env_exists' => array_key_exists($key, $_ENV),
        'env_value' => $_ENV[$key] ?? null,
        'server_exists' => array_key_exists($key, $_SERVER),
        'server_value' => $_SERVER[$key] ?? null
    ];
    putenv($key);
    unset($_ENV[$key], $_SERVER[$key]);
}

$testRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'herflow-env-test-' . bin2hex(random_bytes(8));
$testAppDirectory = $testRoot . DIRECTORY_SEPARATOR . 'app';
$environmentFile = $testRoot . DIRECTORY_SEPARATOR . '.herflow-main.env';
$functionsCopy = $testAppDirectory . DIRECTORY_SEPARATOR . 'functions.php';
$failure = null;
$createdTestRoot = false;
$createdAppDirectory = false;

try {
    if (!mkdir($testRoot)) {
        throw new RuntimeException('Could not create isolated environment test directories.');
    }
    $createdTestRoot = true;
    if (!mkdir($testAppDirectory)) {
        throw new RuntimeException('Could not create isolated environment test directories.');
    }
    $createdAppDirectory = true;

    $fileSecret = bin2hex(random_bytes(32));
    $overrideUrl = 'http://127.0.0.1:5001';
    $environmentContents = implode("\n", [
        'HERFLOW_AI_BRIDGE_SECRET=' . $fileSecret,
        'HERFLOW_AI_URL=http://127.0.0.1:5000',
        'HERFLOW_MAIN_ORIGIN=http://localhost:8000',
        ''
    ]);

    if (file_put_contents($environmentFile, $environmentContents, LOCK_EX) === false
        || !copy(__DIR__ . '/../functions.php', $functionsCopy)) {
        throw new RuntimeException('Could not prepare isolated environment test files.');
    }

    putenv('HERFLOW_AI_URL=' . $overrideUrl);
    require $functionsCopy;

    if (getenv('HERFLOW_AI_BRIDGE_SECRET') !== $fileSecret
        || getenv('HERFLOW_AI_URL') !== $overrideUrl
        || getenv('HERFLOW_MAIN_ORIGIN') !== 'http://localhost:8000'
        || ($_ENV['HERFLOW_AI_BRIDGE_SECRET'] ?? null) !== $fileSecret
        || ($_SERVER['HERFLOW_MAIN_ORIGIN'] ?? null) !== 'http://localhost:8000') {
        throw new RuntimeException('Isolated environment loading or precedence check failed.');
    }

    $token = createHerflowAiToken();
    if (!is_string($token) || substr_count($token, '.') !== 1) {
        throw new RuntimeException('Token creation failed with the isolated test secret.');
    }

    $allowedUrls = [
        'https://ai.example',
        'https://ai.example:5443',
        'http://localhost:5000',
        'http://127.0.0.1:5000',
        'http://[::1]:5000'
    ];
    foreach ($allowedUrls as $url) {
        if (!herflowAiUrlIsAllowed($url)) {
            throw new RuntimeException('A supported AI URL was rejected.');
        }
    }

    $rejectedUrls = [
        'http://ai.example',
        'http://localhost.attacker.example',
        'http://127.0.0.2:5000',
        'http://user:pass@localhost:5000',
        'https://ai.example/path',
        'file:///tmp/herflow'
    ];
    foreach ($rejectedUrls as $url) {
        if (herflowAiUrlIsAllowed($url)) {
            throw new RuntimeException('An unsupported AI URL was accepted.');
        }
    }

    $healthCacheKey = 'herflow_ai_health_cache';
    $previousHealthCacheExists = array_key_exists($healthCacheKey, $_SESSION);
    $previousHealthCache = $_SESSION[$healthCacheKey] ?? null;
    try {
        $_SESSION[$healthCacheKey] = [
            'url' => 'https://127.0.0.1:1',
            'checked_at' => time(),
            'available' => true
        ];
        if (!herflowAiIsAvailable('https://127.0.0.1:1')) {
            throw new RuntimeException('A fresh AI health result was not reused.');
        }
    } finally {
        if ($previousHealthCacheExists) {
            $_SESSION[$healthCacheKey] = $previousHealthCache;
        } else {
            unset($_SESSION[$healthCacheKey]);
        }
    }
} catch (Throwable $exception) {
    $failure = $exception->getMessage();
} finally {
    if (is_file($environmentFile)) {
        unlink($environmentFile);
    }
    if (is_file($functionsCopy)) {
        unlink($functionsCopy);
    }
    if ($createdAppDirectory && is_dir($testAppDirectory)) {
        rmdir($testAppDirectory);
    }
    if ($createdTestRoot && is_dir($testRoot)) {
        rmdir($testRoot);
    }

    foreach ($previousEnvironment as $key => $previous) {
        if ($previous['process'] === false) {
            putenv($key);
        } else {
            putenv($key . '=' . $previous['process']);
        }

        if ($previous['env_exists']) {
            $_ENV[$key] = $previous['env_value'];
        } else {
            unset($_ENV[$key]);
        }

        if ($previous['server_exists']) {
            $_SERVER[$key] = $previous['server_value'];
        } else {
            unset($_SERVER[$key]);
        }
    }
}

if ($failure !== null) {
    fwrite(STDERR, $failure . PHP_EOL);
    exit(1);
}

echo 'PHP isolated environment, AI URL policy, and health-cache tests passed.' . PHP_EOL;
