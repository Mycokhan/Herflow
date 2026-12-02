<?php

function herflowNormalizePeriods(array $periods): array
{
    $normalized = [];

    foreach ($periods as $period) {
        if (empty($period['start_date'])) {
            continue;
        }

        $normalized[] = [
            'start_date' => (string) $period['start_date'],
            'end_date' => !empty($period['end_date'])
                ? (string) $period['end_date']
                : null
        ];
    }

    return $normalized;
}

function herflowPhpCycleEstimate(array $periods, string $today): array
{
    $periods = herflowNormalizePeriods($periods);
    $todayDate = DateTimeImmutable::createFromFormat('!Y-m-d', $today);
    $starts = [];
    $durations = [];
    $warnings = [];
    $seenStartDates = [];
    $durationByStart = [];

    foreach ($periods as $period) {
        $start = DateTimeImmutable::createFromFormat('!Y-m-d', $period['start_date']);
        if (!$start || $start->format('Y-m-d') !== $period['start_date']) {
            continue;
        }
        if ($start > $todayDate) {
            $warnings[] = 'future_start_date';
            continue;
        }

        $startKey = $start->format('Y-m-d');
        if (isset($seenStartDates[$startKey])) {
            unset($durationByStart[$startKey]);
            $warnings[] = 'duplicate_start_dates';
            continue;
        }
        $seenStartDates[$startKey] = true;

        if ($period['end_date'] !== null) {
            $end = DateTimeImmutable::createFromFormat('!Y-m-d', $period['end_date']);
            if ($end && $end->format('Y-m-d') === $period['end_date'] && $end >= $start && $end <= $todayDate) {
                $durationByStart[$startKey] = (int) $start->diff($end)->days + 1;
            }
        }
        $starts[] = $start;
    }

    $durations = array_values($durationByStart);
    usort($starts, function (DateTimeImmutable $left, DateTimeImmutable $right): int {
        return $left <=> $right;
    });

    $uniqueStarts = [];
    foreach ($starts as $start) {
        if ($uniqueStarts && $start == $uniqueStarts[count($uniqueStarts) - 1]) {
            continue;
        }
        $uniqueStarts[] = $start;
    }

    $intervals = [];
    $intervalStartDates = [];
    for ($index = 1; $index < count($uniqueStarts); $index++) {
        $intervals[] = (int) $uniqueStarts[$index - 1]->diff($uniqueStarts[$index])->days;
        $intervalStartDates[] = $uniqueStarts[$index - 1]->format('Y-m-d');
    }
    $intervals = array_slice($intervals, -6);
    $intervalStartDates = array_slice($intervalStartDates, -6);
    $durations = array_slice($durations, -6);
    $variation = count($intervals) > 1 ? max($intervals) - min($intervals) : null;
    $dataSufficient = count($intervals) >= 2;

    $result = [
        'data_sufficient' => $dataSufficient,
        'cycle_day' => $uniqueStarts && $todayDate >= $uniqueStarts[count($uniqueStarts) - 1]
            ? (int) $uniqueStarts[count($uniqueStarts) - 1]->diff($todayDate)->days + 1
            : null,
        'cycle_lengths' => $intervals,
        'cycle_length_start_dates' => $intervalStartDates,
        'average_cycle_length' => $dataSufficient
            ? round(array_sum($intervals) / count($intervals), 1)
            : null,
        'median_cycle_length' => $dataSufficient ? herflowMedian($intervals) : null,
        'cycle_variation_days' => $variation,
        'average_period_length' => $durations ? round(array_sum($durations) / count($durations), 1) : null,
        'median_period_length' => herflowMedian($durations),
        'next_period_start' => null,
        'next_period_end' => null,
        'next_cycle_starts' => [],
        'ovulation_date' => null,
        'fertile_window_start' => null,
        'fertile_window_end' => null,
        'lower_fertility_windows' => [],
        'regularity' => 'insufficient_data',
        'warnings' => array_values(array_unique($warnings))
    ];

    if (!$result['data_sufficient']) {
        return $result;
    }

    $cycleLength = (int) round($result['median_cycle_length']);
    $lastStart = $uniqueStarts[count($uniqueStarts) - 1];
    $nextStart = $lastStart->modify('+' . $cycleLength . ' days');
    $result['next_period_start'] = $nextStart->format('Y-m-d');
    if ($nextStart < $todayDate) {
        $result['warnings'][] = 'predicted_period_date_passed';
    }

    if ($durations) {
        $periodLength = (int) round($result['median_period_length']);
        $result['next_period_end'] = $nextStart->modify('+' . max($periodLength - 1, 0) . ' days')->format('Y-m-d');
    }
    if ($nextStart >= $todayDate) {
        for ($index = 1; $index <= 3; $index++) {
            $result['next_cycle_starts'][] = $nextStart->modify('+' . ($cycleLength * $index) . ' days')->format('Y-m-d');
        }
    }

    $fertilityEligible = count($intervals) >= 3 && $variation !== null && $variation <= 7;
    $result['regularity'] = $variation === null || $variation <= 7 ? 'relatively_consistent' : 'variable';

    if ($fertilityEligible && $nextStart >= $todayDate) {
        $ovulation = $nextStart->modify('-14 days');
        $fertileStart = $ovulation->modify('-5 days');
        $fertileEnd = $ovulation->modify('+1 day');
        $result['ovulation_date'] = $ovulation->format('Y-m-d');
        $result['fertile_window_start'] = $fertileStart->format('Y-m-d');
        $result['fertile_window_end'] = $fertileEnd->format('Y-m-d');

        if ($lastStart < $fertileStart) {
            $result['lower_fertility_windows'][] = [
                'start' => $lastStart->format('Y-m-d'),
                'end' => $fertileStart->modify('-1 day')->format('Y-m-d')
            ];
        }
        if ($fertileEnd->modify('+1 day') < $nextStart) {
            $result['lower_fertility_windows'][] = [
                'start' => $fertileEnd->modify('+1 day')->format('Y-m-d'),
                'end' => $nextStart->modify('-1 day')->format('Y-m-d')
            ];
        }
    } elseif (count($intervals) >= 2) {
        $result['warnings'][] = 'fertility_estimates_withheld';
    }

    return $result;
}

function herflowMedian(array $values): ?float
{
    if (!$values) {
        return null;
    }
    sort($values, SORT_NUMERIC);
    $middle = intdiv(count($values), 2);

    if (count($values) % 2 === 1) {
        return (float) $values[$middle];
    }

    return ($values[$middle - 1] + $values[$middle]) / 2;
}

function herflowCycleEstimate(array $periods, ?string $today = null): array
{
    $today = $today ?: date('Y-m-d');
    $normalized = herflowNormalizePeriods($periods);
    $pythonCommand = getenv('HERFLOW_PYTHON_COMMAND') ?: 'python';
    $scriptPath = __DIR__ . DIRECTORY_SEPARATOR . 'prediction_engine.py';

    if (function_exists('proc_open') && is_file($scriptPath)) {
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w']
        ];
        $pythonEnvironment = [];
        foreach (['PATH', 'SystemRoot', 'WINDIR', 'TEMP', 'TMP', 'HOME', 'USERPROFILE'] as $key) {
            $value = getenv($key);
            if ($value !== false) {
                $pythonEnvironment[$key] = $value;
            }
        }
        $pythonEnvironment['PYTHONUTF8'] = '1';

        $process = @proc_open(
            [$pythonCommand, $scriptPath],
            $descriptors,
            $pipes,
            __DIR__,
            $pythonEnvironment
        );

        if (is_resource($process)) {
            $input = json_encode(
                ['periods' => $normalized, 'today' => $today],
                JSON_THROW_ON_ERROR
            );
            fwrite($pipes[0], $input);
            fclose($pipes[0]);
            $output = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            $errorOutput = stream_get_contents($pipes[2]);
            fclose($pipes[2]);
            $exitCode = proc_close($process);

            if ($exitCode === 0) {
                try {
                    $decoded = json_decode($output, true, 512, JSON_THROW_ON_ERROR);
                    if (is_array($decoded) && !isset($decoded['error'])) {
                        $decoded['engine'] = 'python';
                        return $decoded;
                    }
                } catch (JsonException $exception) {
                    error_log('HERFLOW prediction engine returned invalid output.');
                }
            }

            error_log('HERFLOW Python prediction engine failed; using PHP fallback.');
            if ($errorOutput !== '') {
                error_log(substr($errorOutput, 0, 1000));
            }
        }
    }

    $result = herflowPhpCycleEstimate($normalized, $today);
    $result['engine'] = 'php';
    return $result;
}
