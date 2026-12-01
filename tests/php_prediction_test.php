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

$insufficient = herflowPhpCycleEstimate(array_slice($periods, 0, 2), '2026-02-01');
expectSame(false, $insufficient['data_sufficient'], 'Insufficient history');
expectSame(null, $insufficient['next_period_start'], 'No prediction with one interval');

$variable = [
    ['start_date' => '2026-01-01'],
    ['start_date' => '2026-01-29'],
    ['start_date' => '2026-02-26'],
    ['start_date' => '2026-04-05']
];
$irregular = herflowPhpCycleEstimate($variable, '2026-05-01');
expectSame(null, $irregular['ovulation_date'], 'Withhold fertility dates for variable cycles');
expectSame('variable', $irregular['regularity'], 'Flag variable cycle history');

echo "PHP prediction fallback tests passed." . PHP_EOL;
