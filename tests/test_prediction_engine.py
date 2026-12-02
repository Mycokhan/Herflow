import unittest

from prediction_engine import estimate_cycle


class PredictionEngineTests(unittest.TestCase):
    def test_limited_history_keeps_cycle_day_but_withholds_predictions_and_aggregates(self):
        result = estimate_cycle(
            {
                "today": "2026-12-02",
                "periods": [
                    {"start_date": "2026-10-18", "end_date": "2026-10-22"},
                    {"start_date": "2026-11-15", "end_date": "2026-11-19"},
                ],
            }
        )
        self.assertFalse(result["data_sufficient"])
        self.assertEqual(result["cycle_day"], 18)
        self.assertEqual(result["cycle_lengths"], [28])
        self.assertIsNone(result["average_cycle_length"])
        self.assertIsNone(result["median_cycle_length"])
        self.assertIsNone(result["next_period_start"])
        self.assertIsNone(result["next_period_end"])
        self.assertIsNone(result["ovulation_date"])
        self.assertIsNone(result["fertile_window_start"])
        self.assertIsNone(result["fertile_window_end"])

    def test_uses_recent_median_and_returns_fertility_estimate_only_with_enough_data(self):
        result = estimate_cycle(
            {
                "today": "2026-04-15",
                "periods": [
                    {"start_date": "2026-01-01", "end_date": "2026-01-05"},
                    {"start_date": "2026-01-29", "end_date": "2026-02-02"},
                    {"start_date": "2026-02-26", "end_date": "2026-03-02"},
                    {"start_date": "2026-03-26", "end_date": "2026-03-30"},
                ],
            }
        )
        self.assertEqual(result["median_cycle_length"], 28)
        self.assertEqual(
            result["cycle_length_start_dates"],
            ["2026-01-01", "2026-01-29", "2026-02-26"],
        )
        self.assertEqual(result["next_period_start"], "2026-04-23")
        self.assertEqual(result["next_period_end"], "2026-04-27")
        self.assertEqual(result["ovulation_date"], "2026-04-09")
        self.assertEqual(result["fertile_window_start"], "2026-04-04")
        self.assertEqual(result["fertile_window_end"], "2026-04-10")

    def test_graph_uses_actual_intervals_and_labels_for_supplied_dates(self):
        result = estimate_cycle(
            {
                "today": "2026-12-02",
                "periods": [
                    {"start_date": "2026-06-28"},
                    {"start_date": "2026-07-28"},
                    {"start_date": "2026-08-23"},
                    {"start_date": "2026-09-20"},
                    {"start_date": "2026-10-18"},
                    {"start_date": "2026-11-15"},
                ],
            }
        )
        self.assertEqual(result["cycle_lengths"], [30, 26, 28, 28, 28])
        self.assertEqual(
            result["cycle_length_start_dates"],
            ["2026-06-28", "2026-07-28", "2026-08-23", "2026-09-20", "2026-10-18"],
        )
        self.assertEqual(result["median_cycle_length"], 28)
        self.assertEqual(result["average_cycle_length"], 28)
        self.assertEqual(result["cycle_variation_days"], 4)
        self.assertEqual(result["regularity"], "relatively_consistent")

    def test_withholds_fertility_dates_when_cycles_vary(self):
        result = estimate_cycle(
            {
                "today": "2026-05-01",
                "periods": [
                    {"start_date": "2026-01-01"},
                    {"start_date": "2026-01-29"},
                    {"start_date": "2026-02-26"},
                    {"start_date": "2026-04-05"},
                ],
            }
        )
        self.assertEqual(result["regularity"], "variable")
        self.assertIsNone(result["ovulation_date"])
        self.assertIn("fertility_estimates_withheld", result["warnings"])

    def test_rounds_half_day_median_up_to_match_php_engine(self):
        result = estimate_cycle(
            {
                "today": "2026-12-02",
                "periods": [
                    {"start_date": "2026-08-29"},
                    {"start_date": "2026-10-04"},
                    {"start_date": "2026-11-10"},
                ],
            }
        )
        self.assertEqual(result["median_cycle_length"], 36.5)
        self.assertEqual(result["next_period_start"], "2026-12-17")

    def test_rounds_half_day_period_duration_up_to_match_php_engine(self):
        result = estimate_cycle(
            {
                "today": "2026-12-02",
                "periods": [
                    {"start_date": "2026-09-03", "end_date": "2026-09-06"},
                    {"start_date": "2026-10-01", "end_date": "2026-10-05"},
                    {"start_date": "2026-10-29", "end_date": "2026-11-01"},
                    {"start_date": "2026-11-26", "end_date": "2026-11-30"},
                ],
            }
        )
        self.assertEqual(result["median_period_length"], 4.5)
        self.assertEqual(result["next_period_end"], "2026-12-28")

    def test_uses_same_recent_period_durations_as_php_engine(self):
        result = estimate_cycle(
            {
                "today": "2026-12-02",
                "periods": [
                    {"start_date": "2026-05-31", "end_date": "2026-06-03"},
                    {"start_date": "2026-06-28", "end_date": "2026-07-02"},
                    {"start_date": "2026-07-26", "end_date": "2026-07-29"},
                    {"start_date": "2026-08-23", "end_date": "2026-08-27"},
                    {"start_date": "2026-09-20", "end_date": "2026-09-23"},
                    {"start_date": "2026-10-18", "end_date": "2026-10-22"},
                    {"start_date": "2026-11-15", "end_date": "2026-11-18"},
                ],
            }
        )
        self.assertEqual(result["median_period_length"], 4.5)
        self.assertEqual(result["next_period_end"], "2026-12-17")

    def test_rejects_invalid_date_order_and_deduplicates_starts(self):
        with self.assertRaises(ValueError):
            estimate_cycle(
                {
                    "today": "2026-05-01",
                    "periods": [
                        {"start_date": "2026-04-10", "end_date": "2026-04-09"}
                    ],
                }
            )
        result = estimate_cycle(
            {
                "today": "2026-05-01",
                "periods": [
                    {"start_date": "2026-01-01", "end_date": "2026-01-05"},
                    {"start_date": "2026-01-01", "end_date": "2026-01-06"},
                    {"start_date": "2026-01-29"},
                    {"start_date": "2026-02-26"},
                ],
            }
        )
        self.assertIn("duplicate_start_dates", result["warnings"])
        self.assertIsNone(result["median_period_length"])


if __name__ == "__main__":
    unittest.main()
