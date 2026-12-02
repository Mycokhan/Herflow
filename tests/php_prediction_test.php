<?php
require_once __DIR__ . '/../cycle_engine.php';

function expectSame($expected, $actual, $message)
{
    if ($expected !== $actual) {
        fwrite(STDERR, $message . ': expected ' . var_export($expected, true) .
            ', received ' . var_export($actual, true) . PHP_EOL);
        exit(1);
    }
}

$periods = [
    ['start_date' => '2026-01-01', 'end_date' => '2026-01-05'],
    ['start_date' => '2026-01-29', 'end_date' => '2026-02-02'],
    ['start_date' => '2026-02-26', 'end_date' => '2026-03-02'],
    ['start_date' => '2026-03-26', 'end_date' => '2026-03-30']
];

$estimate = herflowPhpCycleEstimate($periods, '2026-04-15');
expectSame('2026-04-23', $estimate['next_period_start'], 'Predicted start');
expectSame('2026-04-27', $estimate['next_period_end'], 'Predicted end');
expectSame('2026-04-09', $estimate['ovulation_date'], 'Estimated ovulation');
expectSame(21, $estimate['cycle_day'], 'Current cycle day');
expectSame(
    ['2026-01-01', '2026-01-29', '2026-02-26'],
    $estimate['cycle_length_start_dates'],
    'Chart labels identify the start of each individual interval'
);

$insufficient = herflowPhpCycleEstimate(array_slice($periods, 0, 2), '2026-02-01');
expectSame(false, $insufficient['data_sufficient'], 'Insufficient history');
expectSame(null, $insufficient['next_period_start'], 'No prediction with one interval');
expectSame(4, $insufficient['cycle_day'], 'Current cycle day remains available with one interval');
expectSame([28], $insufficient['cycle_lengths'], 'One observed interval remains available for history');
expectSame(null, $insufficient['average_cycle_length'], 'Do not present a single interval as an average');
expectSame(null, $insufficient['median_cycle_length'], 'Do not present a single interval as a confirmed cycle length');
expectSame(null, $insufficient['ovulation_date'], 'No ovulation estimate with insufficient history');
expectSame(null, $insufficient['fertile_window_start'], 'No fertile estimate with insufficient history');
expectSame(null, $insufficient['fertile_window_end'], 'No fertile estimate with insufficient history');

$variable = [
    ['start_date' => '2026-01-01'],
    ['start_date' => '2026-01-29'],
    ['start_date' => '2026-02-26'],
    ['start_date' => '2026-04-05']
];
$irregular = herflowPhpCycleEstimate($variable, '2026-05-01');
expectSame(null, $irregular['ovulation_date'], 'Withhold fertility dates for variable cycles');
expectSame('variable', $irregular['regularity'], 'Flag variable cycle history');

$providedGraphDates = [
    ['start_date' => '2026-06-28'],
    ['start_date' => '2026-07-28'],
    ['start_date' => '2026-08-23'],
    ['start_date' => '2026-09-20'],
    ['start_date' => '2026-10-18'],
    ['start_date' => '2026-11-15']
];
$providedGraph = herflowPhpCycleEstimate($providedGraphDates, '2026-12-02');
expectSame([30, 26, 28, 28, 28], $providedGraph['cycle_lengths'], 'Historical graph values');
expectSame(
    ['2026-06-28', '2026-07-28', '2026-08-23', '2026-09-20', '2026-10-18'],
    $providedGraph['cycle_length_start_dates'],
    'Historical graph labels'
);
expectSame(28.0, $providedGraph['median_cycle_length'], 'Historical median remains separate');
expectSame(28.0, $providedGraph['average_cycle_length'], 'Historical average remains separate');
expectSame(4, $providedGraph['cycle_variation_days'], 'Historical variation range');
expectSame('relatively_consistent', $providedGraph['regularity'], 'Historical regularity classification');

$demoGraphScenarios = [
    'short' => [
        ['start_date' => '2026-06-29'], ['start_date' => '2026-07-22'],
        ['start_date' => '2026-08-15'], ['start_date' => '2026-09-09'],
        ['start_date' => '2026-10-03'], ['start_date' => '2026-10-26'],
        ['start_date' => '2026-11-19']
    ],
    'long' => [
        ['start_date' => '2026-03-27'], ['start_date' => '2026-05-01'],
        ['start_date' => '2026-06-06'], ['start_date' => '2026-07-13'],
        ['start_date' => '2026-08-20'], ['start_date' => '2026-09-25'],
        ['start_date' => '2026-10-30']
    ],
    'irregular' => [
        ['start_date' => '2026-04-04'], ['start_date' => '2026-04-29'],
        ['start_date' => '2026-06-10'], ['start_date' => '2026-07-11'],
        ['start_date' => '2026-08-30'], ['start_date' => '2026-09-26'],
        ['start_date' => '2026-11-10']
    ]
];
$shortGraph = herflowPhpCycleEstimate($demoGraphScenarios['short'], '2026-12-02');
expectSame([23, 24, 25, 24, 23, 24], $shortGraph['cycle_lengths'], 'Short demo graph values');
$longGraph = herflowPhpCycleEstimate($demoGraphScenarios['long'], '2026-12-02');
expectSame([35, 36, 37, 38, 36, 35], $longGraph['cycle_lengths'], 'Long demo graph values');
$irregularGraph = herflowPhpCycleEstimate($demoGraphScenarios['irregular'], '2026-12-02');
expectSame([25, 42, 31, 50, 27, 45], $irregularGraph['cycle_lengths'], 'Irregular demo graph values');
expectSame('variable', $irregularGraph['regularity'], 'Irregular demo variation card');
expectSame(25, $irregularGraph['cycle_variation_days'], 'Irregular demo variation range');

$halfDayMedian = herflowPhpCycleEstimate([
    ['start_date' => '2026-08-29'],
    ['start_date' => '2026-10-04'],
    ['start_date' => '2026-11-10']
], '2026-12-02');
expectSame(36.5, $halfDayMedian['median_cycle_length'], 'Half-day median');
expectSame('2026-12-17', $halfDayMedian['next_period_start'], 'Half-day median prediction');

$halfDayDuration = herflowPhpCycleEstimate([
    ['start_date' => '2026-09-03', 'end_date' => '2026-09-06'],
    ['start_date' => '2026-10-01', 'end_date' => '2026-10-05'],
    ['start_date' => '2026-10-29', 'end_date' => '2026-11-01'],
    ['start_date' => '2026-11-26', 'end_date' => '2026-11-30']
], '2026-12-02');
expectSame(4.5, $halfDayDuration['median_period_length'], 'Half-day period median');
expectSame('2026-12-28', $halfDayDuration['next_period_end'], 'Half-day period prediction');

$recentPeriodDurations = herflowPhpCycleEstimate([
    ['start_date' => '2026-05-31', 'end_date' => '2026-06-03'],
    ['start_date' => '2026-06-28', 'end_date' => '2026-07-02'],
    ['start_date' => '2026-07-26', 'end_date' => '2026-07-29'],
    ['start_date' => '2026-08-23', 'end_date' => '2026-08-27'],
    ['start_date' => '2026-09-20', 'end_date' => '2026-09-23'],
    ['start_date' => '2026-10-18', 'end_date' => '2026-10-22'],
    ['start_date' => '2026-11-15', 'end_date' => '2026-11-18']
], '2026-12-02');
expectSame(4.5, $recentPeriodDurations['median_period_length'], 'Recent half-day period median');
expectSame('2026-12-17', $recentPeriodDurations['next_period_end'], 'Recent half-day period prediction');

echo "PHP prediction fallback tests passed." . PHP_EOL;
