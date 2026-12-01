<?php
require_once __DIR__ . '/../validation.php';

function check($condition, $message)
{
    if (!$condition) {
        fwrite(STDERR, $message . PHP_EOL);
        exit(1);
    }
}

check(herflowValidIsoDate('2024-02-29'), 'Leap-day date should be accepted.');
check(!herflowValidIsoDate('2025-02-29'), 'Invalid leap day should be rejected.');
check(!herflowValidIsoDate('2026-02-31'), 'Overflow dates should be rejected.');
check(herflowValidatePeriodDates('2026-05-01', '2026-05-05', '2026-05-05') === null, 'Valid period range should pass.');
check(herflowValidatePeriodDates('2026-05-06', '', '2026-05-05') !== null, 'Future period start should fail.');
check(herflowValidatePeriodDates('2026-05-05', '2026-05-04', '2026-05-05') !== null, 'End before start should fail.');
check(herflowValidatePastDate('2026-05-06', '2026-05-05') !== null, 'Future symptom date should fail.');

echo "PHP date validation tests passed." . PHP_EOL;
