#!/usr/bin/env python
"""Conservative, date-only cycle estimates for the HERFLOW PHP application."""

import json
import statistics
import sys
from datetime import date, timedelta


MIN_CYCLE_INTERVALS = 2
RECENT_INTERVAL_LIMIT = 6
FERTILITY_INTERVALS_REQUIRED = 3
MAX_VARIATION_FOR_FERTILITY_ESTIMATES = 7


def parse_date(value, field_name):
    if not isinstance(value, str):
        raise ValueError(f"{field_name} must be an ISO date.")
    parsed = date.fromisoformat(value)
    if parsed.isoformat() != value:
        raise ValueError(f"{field_name} must be an ISO date.")
    return parsed


def estimate_cycle(payload):
    if not isinstance(payload, dict):
        raise ValueError("Input must be an object.")

    raw_periods = payload.get("periods")
    if not isinstance(raw_periods, list) or len(raw_periods) > 500:
        raise ValueError("periods must be a list of at most 500 records.")

    today = parse_date(payload.get("today"), "today")
    starts = []
    duration_by_start = {}
    seen_start_dates = set()
    warnings = []

    for record in raw_periods:
        if not isinstance(record, dict):
            raise ValueError("Each period must be an object.")

        start = parse_date(record.get("start_date"), "start_date")
        if start > today:
            raise ValueError("start_date cannot be in the future.")

        if start in seen_start_dates:
            duration_by_start.pop(start, None)
            warnings.append("duplicate_start_dates")
            continue
        seen_start_dates.add(start)

        end_value = record.get("end_date")
        if end_value not in (None, ""):
            end = parse_date(end_value, "end_date")
            if end < start:
                raise ValueError("end_date cannot be before start_date.")
            if end <= today:
                duration_by_start[start] = (end - start).days + 1
        starts.append(start)

    starts.sort()
    unique_starts = starts
    durations = list(duration_by_start.values())[-RECENT_INTERVAL_LIMIT:]

    intervals = [
        (unique_starts[index] - unique_starts[index - 1]).days
        for index in range(1, len(unique_starts))
    ]
    recent_intervals = intervals[-RECENT_INTERVAL_LIMIT:]
    interval_start_dates = [
        start.isoformat() for start in unique_starts[:-1]
    ][-RECENT_INTERVAL_LIMIT:]
    data_sufficient = len(recent_intervals) >= MIN_CYCLE_INTERVALS

    result = {
        "data_sufficient": data_sufficient,
        "cycle_day": (today - unique_starts[-1]).days + 1
        if unique_starts and today >= unique_starts[-1]
        else None,
        "cycle_lengths": recent_intervals,
        "cycle_length_start_dates": interval_start_dates,
        "average_cycle_length": round(statistics.mean(recent_intervals), 1)
        if data_sufficient
        else None,
        "median_cycle_length": round(statistics.median(recent_intervals), 1)
        if data_sufficient
        else None,
        "cycle_variation_days": max(recent_intervals) - min(recent_intervals)
        if len(recent_intervals) > 1
        else None,
        "average_period_length": round(statistics.mean(durations), 1)
        if durations
        else None,
        "median_period_length": round(statistics.median(durations), 1)
        if durations
        else None,
        "next_period_start": None,
        "next_period_end": None,
        "next_cycle_starts": [],
        "ovulation_date": None,
        "fertile_window_start": None,
        "fertile_window_end": None,
        "lower_fertility_windows": [],
        "regularity": "insufficient_data",
        "warnings": warnings,
    }

    if not result["data_sufficient"]:
        return result

    cycle_length = int(statistics.median(recent_intervals) + 0.5)
    next_start = unique_starts[-1] + timedelta(days=cycle_length)
    result["next_period_start"] = next_start.isoformat()
    if next_start < today:
        result["warnings"].append("predicted_period_date_passed")

    if durations:
        period_length = int(statistics.median(durations) + 0.5)
        result["next_period_end"] = (
            next_start + timedelta(days=max(period_length - 1, 0))
        ).isoformat()

    if next_start >= today:
        result["next_cycle_starts"] = [
            (next_start + timedelta(days=cycle_length * index)).isoformat()
            for index in range(1, 4)
        ]

    variation = result["cycle_variation_days"]
    if variation is None or variation <= MAX_VARIATION_FOR_FERTILITY_ESTIMATES:
        result["regularity"] = "relatively_consistent"
    else:
        result["regularity"] = "variable"

    if (
        len(recent_intervals) >= FERTILITY_INTERVALS_REQUIRED
        and variation is not None
        and variation <= MAX_VARIATION_FOR_FERTILITY_ESTIMATES
        and next_start >= today
    ):
        ovulation = next_start - timedelta(days=14)
        fertile_start = ovulation - timedelta(days=5)
        fertile_end = ovulation + timedelta(days=1)
        result["ovulation_date"] = ovulation.isoformat()
        result["fertile_window_start"] = fertile_start.isoformat()
        result["fertile_window_end"] = fertile_end.isoformat()

        if unique_starts[-1] < fertile_start:
            result["lower_fertility_windows"].append(
                {
                    "start": unique_starts[-1].isoformat(),
                    "end": (fertile_start - timedelta(days=1)).isoformat(),
                }
            )
        if fertile_end + timedelta(days=1) < next_start:
            result["lower_fertility_windows"].append(
                {
                    "start": (fertile_end + timedelta(days=1)).isoformat(),
                    "end": (next_start - timedelta(days=1)).isoformat(),
                }
            )
    elif len(recent_intervals) >= MIN_CYCLE_INTERVALS:
        result["warnings"].append("fertility_estimates_withheld")

    return result


def main():
    try:
        payload = json.load(sys.stdin)
        result = estimate_cycle(payload)
        json.dump(result, sys.stdout, separators=(",", ":"))
        sys.stdout.write("\n")
    except (ValueError, TypeError, json.JSONDecodeError) as error:
        json.dump({"error": str(error)}, sys.stdout)
        sys.stdout.write("\n")
        return 2
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
