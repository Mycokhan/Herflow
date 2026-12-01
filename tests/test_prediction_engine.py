import unittest

from prediction_engine import estimate_cycle


class PredictionEngineTests(unittest.TestCase):
    def test_requires_two_intervals_for_period_prediction(self):
        result = estimate_cycle(
            {
                "today": "2026-03-10",
                "periods": [{"start_date": "2026-01-01"}, {"start_date": "2026-01-29"}],
            }
        )
        self.assertFalse(result["data_sufficient"])
        self.assertIsNone(result["next_period_start"])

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
        self.assertEqual(result["next_period_start"], "2026-04-23")
        self.assertEqual(result["next_period_end"], "2026-04-27")
        self.assertEqual(result["ovulation_date"], "2026-04-09")
        self.assertEqual(result["fertile_window_start"], "2026-04-04")
        self.assertEqual(result["fertile_window_end"], "2026-04-10")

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
                    {"start_date": "2026-01-01"},
                    {"start_date": "2026-01-01"},
                    {"start_date": "2026-01-29"},
                    {"start_date": "2026-02-26"},
                ],
            }
        )
        self.assertIn("duplicate_start_dates", result["warnings"])


if __name__ == "__main__":
    unittest.main()
