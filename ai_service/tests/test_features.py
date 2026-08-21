from __future__ import annotations

import sys
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

from train_models import extract_url_features


class UrlFeatureTests(unittest.TestCase):
    def test_ip_host_is_detected(self) -> None:
        features = extract_url_features("http://192.168.1.4/login")
        self.assertEqual(features["has_ip"], 1.0)

    def test_https_is_detected(self) -> None:
        features = extract_url_features("https://example.com/account")
        self.assertEqual(features["has_https"], 1.0)

    def test_suspicious_terms_are_counted(self) -> None:
        features = extract_url_features("https://example.test/verify/account/login")
        self.assertGreaterEqual(features["suspicious_word_count"], 3.0)


if __name__ == "__main__":
    unittest.main()
