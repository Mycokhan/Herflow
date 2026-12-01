<?php
require_once __DIR__ . '/../cycle_engine.php';

$periods = [
    ['start_date' => '2026-01-01', 'end_date' => '2026-01-05'],
    ['start_date' => '2026-01-29', 'end_date' => '2026-02-02'],
    ['start_date' => '2026-02-26', 'end_date' => '2026-03-02']
];

putenv('HERFLOW_PYTHON_COMMAND=python');
$pythonResult = herflowCycleEstimate($periods, '2026-03-10');
if ($pythonResult['engine'] !== 'python' || $pythonResult['next_period_start'] !== '2026-03-26') {
    fwrite(STDERR, "PHP could not use the Python prediction engine." . PHP_EOL);
    exit(1);
}

putenv('HERFLOW_PYTHON_COMMAND=herflow-python-command-not-installed');
$fallbackResult = herflowCycleEstimate($periods, '2026-03-10');
if ($fallbackResult['engine'] !== 'php' || $fallbackResult['next_period_start'] !== '2026-03-26') {
    fwrite(STDERR, "PHP fallback did not run when Python was unavailable." . PHP_EOL);
    exit(1);
}

echo "PHP/Python integration and PHP fallback tests passed." . PHP_EOL;
