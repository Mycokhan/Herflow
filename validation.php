<?php

function herflowValidIsoDate($value): bool
{
    if (!is_string($value)) {
        return false;
    }

    try {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    } catch (ValueError $exception) {
        return false;
    }
    $errors = DateTimeImmutable::getLastErrors();

    return $date !== false
        && $date->format('Y-m-d') === $value
        && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
}

function herflowValidatePeriodDates($startValue, $endValue, $today): ?string
{
    if (!herflowValidIsoDate($startValue)) {
        return 'Tarehe ya kuanza si sahihi.';
    }
    if ($endValue !== '' && !herflowValidIsoDate($endValue)) {
        return 'Tarehe ya kumaliza si sahihi.';
    }
    if ($startValue > $today) {
        return 'Tarehe ya kuanza haiwezi kuwa ya baadaye.';
    }
    if ($endValue !== '' && $endValue < $startValue) {
        return 'Tarehe ya kumaliza haiwezi kuwa kabla ya tarehe ya kuanza.';
    }
    if ($endValue !== '' && $endValue > $today) {
        return 'Tarehe ya kumaliza haiwezi kuwa ya baadaye.';
    }

    return null;
}

function herflowValidatePastDate($value, $today): ?string
{
    if (!herflowValidIsoDate($value)) {
        return 'Tarehe uliyoingiza si sahihi.';
    }
    if ($value > $today) {
        return 'Huwezi kurekodi taarifa za tarehe ya baadaye.';
    }

    return null;
}
