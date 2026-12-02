<?php
require_once __DIR__ . '/../cycle_engine.php';

$periods = [
    ['start_date' => '2026-01-01', 'end_date' => '2026-01-05'],
    ['start_date' => '2026-01-29', 'end_date' => '2026-02-02'],
    ['start_date' => '2026-02-26', 'end_date' => '2026-03-02']
];
$halfDayMedianPeriods = [
    ['start_date' => '2026-08-29'],
    ['start_date' => '2026-10-04'],
    ['start_date' => '2026-11-10']
];
$halfDayDurationPeriods = [
    ['start_date' => '2026-09-03', 'end_date' => '2026-09-06'],
    ['start_date' => '2026-10-01', 'end_date' => '2026-10-05'],
    ['start_date' => '2026-10-29', 'end_date' => '2026-11-01'],
    ['start_date' => '2026-11-26', 'end_date' => '2026-11-30']
];
$recentPeriodDurationPeriods = [
    ['start_date' => '2026-05-31', 'end_date' => '2026-06-03'],
    ['start_date' => '2026-06-28', 'end_date' => '2026-07-02'],
    ['start_date' => '2026-07-26', 'end_date' => '2026-07-29'],
    ['start_date' => '2026-08-23', 'end_date' => '2026-08-27'],
    ['start_date' => '2026-09-20', 'end_date' => '2026-09-23'],
    ['start_date' => '2026-10-18', 'end_date' => '2026-10-22'],
    ['start_date' => '2026-11-15', 'end_date' => '2026-11-18']
];
$reportedGraphPeriods = [
    ['start_date' => '2026-06-28'],
    ['start_date' => '2026-07-28'],
    ['start_date' => '2026-08-23'],
    ['start_date' => '2026-09-20'],
    ['start_date' => '2026-10-18'],
    ['start_date' => '2026-11-15']
];
$user8LimitedPeriods = [
    ['start_date' => '2026-10-18', 'end_date' => '2026-10-22'],
    ['start_date' => '2026-11-15', 'end_date' => '2026-11-19']
];

putenv('HERFLOW_PYTHON_COMMAND=python');
$pythonResult = herflowCycleEstimate($periods, '2026-03-10');
if ($pythonResult['engine'] !== 'python' || $pythonResult['next_period_start'] !== '2026-03-26') {
    fwrite(STDERR, "PHP could not use the Python prediction engine." . PHP_EOL);
    exit(1);
}
$pythonHalfDay = herflowCycleEstimate($halfDayMedianPeriods, '2026-12-02');
if ($pythonHalfDay['engine'] !== 'python' || $pythonHalfDay['next_period_start'] !== '2026-12-17') {
    fwrite(STDERR, "Python prediction does not match the PHP half-day median rule." . PHP_EOL);
    exit(1);
}
$pythonHalfDayDuration = herflowCycleEstimate($halfDayDurationPeriods, '2026-12-02');
if ($pythonHalfDayDuration['engine'] !== 'python' || $pythonHalfDayDuration['next_period_end'] !== '2026-12-28') {
    fwrite(STDERR, "Python prediction does not match the PHP half-day period-duration rule." . PHP_EOL);
    exit(1);
}
$pythonRecentDuration = herflowCycleEstimate($recentPeriodDurationPeriods, '2026-12-02');
if ($pythonRecentDuration['engine'] !== 'python' || $pythonRecentDuration['next_period_end'] !== '2026-12-17') {
    fwrite(STDERR, "Python prediction does not use PHP's recent-period duration window." . PHP_EOL);
    exit(1);
}
$pythonGraph = herflowCycleEstimate($reportedGraphPeriods, '2026-12-02');
if (
    $pythonGraph['engine'] !== 'python'
    || $pythonGraph['cycle_lengths'] !== [30, 26, 28, 28, 28]
    || $pythonGraph['cycle_length_start_dates'] !== [
        '2026-06-28', '2026-07-28', '2026-08-23', '2026-09-20', '2026-10-18'
    ]
) {
    fwrite(STDERR, "Python graph values or date labels are not aligned." . PHP_EOL);
    exit(1);
}
$pythonUser8 = herflowCycleEstimate($user8LimitedPeriods, '2026-12-02');
if (
    $pythonUser8['engine'] !== 'python'
    || $pythonUser8['data_sufficient']
    || $pythonUser8['cycle_day'] !== 18
    || $pythonUser8['cycle_lengths'] !== [28]
    || $pythonUser8['average_cycle_length'] !== null
    || $pythonUser8['median_cycle_length'] !== null
    || $pythonUser8['next_period_start'] !== null
    || $pythonUser8['ovulation_date'] !== null
    || $pythonUser8['fertile_window_start'] !== null
    || $pythonUser8['fertile_window_end'] !== null
) {
    fwrite(STDERR, "Python limited-history handling for user8 is incorrect." . PHP_EOL);
    exit(1);
}

putenv('HERFLOW_PYTHON_COMMAND=herflow-python-command-not-installed');
$fallbackResult = herflowCycleEstimate($periods, '2026-03-10');
if ($fallbackResult['engine'] !== 'php' || $fallbackResult['next_period_start'] !== '2026-03-26') {
    fwrite(STDERR, "PHP fallback did not run when Python was unavailable." . PHP_EOL);
    exit(1);
}
$fallbackHalfDay = herflowCycleEstimate($halfDayMedianPeriods, '2026-12-02');
if ($fallbackHalfDay['engine'] !== 'php' || $fallbackHalfDay['next_period_start'] !== '2026-12-17') {
    fwrite(STDERR, "PHP fallback does not match the Python half-day median rule." . PHP_EOL);
    exit(1);
}
$fallbackHalfDayDuration = herflowCycleEstimate($halfDayDurationPeriods, '2026-12-02');
if ($fallbackHalfDayDuration['engine'] !== 'php' || $fallbackHalfDayDuration['next_period_end'] !== '2026-12-28') {
    fwrite(STDERR, "PHP fallback does not match the Python half-day period-duration rule." . PHP_EOL);
    exit(1);
}
$fallbackRecentDuration = herflowCycleEstimate($recentPeriodDurationPeriods, '2026-12-02');
if ($fallbackRecentDuration['engine'] !== 'php' || $fallbackRecentDuration['next_period_end'] !== '2026-12-17') {
    fwrite(STDERR, "PHP fallback disagrees on the recent-period duration window." . PHP_EOL);
    exit(1);
}
$fallbackGraph = herflowCycleEstimate($reportedGraphPeriods, '2026-12-02');
if (
    $fallbackGraph['engine'] !== 'php'
    || $fallbackGraph['cycle_lengths'] !== [30, 26, 28, 28, 28]
    || $fallbackGraph['cycle_length_start_dates'] !== [
        '2026-06-28', '2026-07-28', '2026-08-23', '2026-09-20', '2026-10-18'
    ]
) {
    fwrite(STDERR, "PHP fallback graph values or date labels are not aligned." . PHP_EOL);
    exit(1);
}
$fallbackUser8 = herflowCycleEstimate($user8LimitedPeriods, '2026-12-02');
if (
    $fallbackUser8['engine'] !== 'php'
    || $fallbackUser8['data_sufficient']
    || $fallbackUser8['cycle_day'] !== 18
    || $fallbackUser8['cycle_lengths'] !== [28]
    || $fallbackUser8['average_cycle_length'] !== null
    || $fallbackUser8['median_cycle_length'] !== null
    || $fallbackUser8['next_period_start'] !== null
    || $fallbackUser8['ovulation_date'] !== null
    || $fallbackUser8['fertile_window_start'] !== null
    || $fallbackUser8['fertile_window_end'] !== null
) {
    fwrite(STDERR, "PHP fallback limited-history handling for user8 is incorrect." . PHP_EOL);
    exit(1);
}

echo "PHP/Python integration and PHP fallback tests passed." . PHP_EOL;
