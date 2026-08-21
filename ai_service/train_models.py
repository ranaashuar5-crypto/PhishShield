from __future__ import annotations

import csv
import re
from pathlib import Path
from urllib.parse import urlparse

import joblib
import numpy as np
from sklearn.ensemble import RandomForestClassifier
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.linear_model import LogisticRegression
from sklearn.pipeline import Pipeline

BASE_DIR = Path(__file__).resolve().parent
DATA_DIR = BASE_DIR / "data"
MODEL_DIR = BASE_DIR / "models"

EMAIL_ROWS = [
    ("Your account is suspended. Verify your password immediately at the link below.", 1),
    ("Urgent: confirm your banking details today to avoid account closure.", 1),
    ("You won a gift card. Click here and enter your login to claim it.", 1),
    ("Unusual sign in detected. Send us your one time code to secure your account.", 1),
    ("Invoice attached. Enable macros to view the payment document.", 1),
    ("CEO request: buy gift cards now and reply with the codes. Keep this confidential.", 1),
    ("Your mailbox quota is full. Login through this link to keep your messages.", 1),
    ("Package delivery failed. Pay a small redelivery fee using the attached link.", 1),
    ("Tax refund available. Confirm identity and bank account details immediately.", 1),
    ("Security alert: your password expires today. Click here to update it.", 1),
    ("We detected fraud. Reply with your card number and PIN for verification.", 1),
    ("Final warning. Your university account will be deleted unless you sign in now.", 1),
    ("Congratulations winner. Complete the survey and provide card details for shipping.", 1),
    ("Supplier bank details changed. Transfer the payment to this new account today.", 1),
    ("Password reset request. Open the shortened link to keep your account active.", 1),
    ("Meeting moved to 2 PM. The updated agenda is in the shared team folder.", 0),
    ("Your monthly statement is available after signing in through the official app.", 0),
    ("Please review the attached draft policy before Friday's committee meeting.", 0),
    ("The library book you reserved is ready for collection at the front desk.", 0),
    ("Your order has shipped. Track it from your account on our official website.", 0),
    ("Thanks for attending today's workshop. Slides are available on the learning portal.", 0),
    ("A password change was completed. Contact support through the official site if this was not you.", 0),
    ("Reminder: submit the weekly report through the internal project system by 5 PM.", 0),
    ("Your appointment is confirmed for Tuesday at 10:30 AM.", 0),
    ("The help desk has closed ticket 1042. Reply only if the issue continues.", 0),
    ("Please verify the figures in the spreadsheet stored in the approved drive.", 0),
    ("Welcome to the course. Use your existing student portal bookmark to access materials.", 0),
    ("The finance team approved the invoice after the normal two-person review.", 0),
    ("System maintenance will occur Saturday. No password or action is required.", 0),
    ("Your training result has been recorded. View progress from the dashboard.", 0),
]

URL_ROWS = [
    ("http://192.168.4.20/bank/login", 1),
    ("http://secure-account-verification.example/login", 1),
    ("https://paypal.verify-user.example.net/signin", 1),
    ("http://bit.ly/update-wallet", 1),
    ("https://xn--paypa-4ve.example/confirm", 1),
    ("http://microsoft-login-security-check.example.org", 1),
    ("https://bank.example.com.attacker-site.test/login", 1),
    ("http://account-update-now.example.xyz/verify", 1),
    ("https://delivery-fee-confirm.example.top/payment", 1),
    ("http://user@trusted.example.com.attacker.test/", 1),
    ("https://wallet-verify-secure-account.example.click", 1),
    ("http://amazon-refund-check.example.work/login", 1),
    ("https://google-security-confirm.example.site/auth", 1),
    ("http://office365-password-expired.example.info", 1),
    ("https://login-confirm-banking.example.live/session", 1),
    ("https://www.example.com/", 0),
    ("https://www.wikipedia.org/wiki/Phishing", 0),
    ("https://portal.university.edu.au/login", 0),
    ("https://bank.example.com/security-centre", 0),
    ("https://support.microsoft.com/account", 0),
    ("https://docs.python.org/3/library/urllib.parse.html", 0),
    ("https://github.com/example/project", 0),
    ("https://www.gov.au/services", 0),
    ("https://mail.google.com/", 0),
    ("https://www.apple.com/au/support/", 0),
    ("https://learning.example.edu/course/week-4", 0),
    ("https://shop.example.com/orders/track", 0),
    ("https://intranet.example.org/policies", 0),
    ("https://status.example.net/maintenance", 0),
    ("https://calendar.example.com/events/123", 0),
]

FEATURE_NAMES = [
    "url_length",
    "dot_count",
    "hyphen_count",
    "digit_count",
    "special_count",
    "path_depth",
    "query_length",
    "has_ip",
    "has_at",
    "has_https",
    "has_punycode",
    "shortener",
    "suspicious_word_count",
    "suspicious_tld",
    "subdomain_estimate",
]

SUSPICIOUS_WORDS = {
    "login", "signin", "verify", "verification", "secure", "update", "account",
    "bank", "banking", "wallet", "confirm", "password", "refund", "payment",
    "security", "unlock", "suspended", "expired", "gift", "delivery",
}
SUSPICIOUS_TLDS = {"xyz", "top", "click", "work", "site", "live", "info", "zip", "mov", "tk"}
SHORTENERS = {"bit.ly", "tinyurl.com", "t.co", "goo.gl", "ow.ly", "is.gd", "buff.ly"}


def extract_url_features(url: str) -> dict[str, float]:
    raw = url.strip()
    parsed = urlparse(raw if "://" in raw else f"http://{raw}")
    host = (parsed.hostname or "").lower()
    path = parsed.path or ""
    query = parsed.query or ""
    tokens = re.split(r"[^a-z0-9]+", raw.lower())
    tld = host.rsplit(".", 1)[-1] if "." in host else ""
    ip_match = bool(re.fullmatch(r"(?:\d{1,3}\.){3}\d{1,3}", host))
    labels = [part for part in host.split(".") if part]
    return {
        "url_length": float(len(raw)),
        "dot_count": float(raw.count(".")),
        "hyphen_count": float(raw.count("-")),
        "digit_count": float(sum(ch.isdigit() for ch in raw)),
        "special_count": float(sum(ch in "@?=&_%" for ch in raw)),
        "path_depth": float(len([part for part in path.split("/") if part])),
        "query_length": float(len(query)),
        "has_ip": float(ip_match),
        "has_at": float("@" in raw),
        "has_https": float(parsed.scheme.lower() == "https"),
        "has_punycode": float("xn--" in host),
        "shortener": float(host in SHORTENERS),
        "suspicious_word_count": float(sum(token in SUSPICIOUS_WORDS for token in tokens)),
        "suspicious_tld": float(tld in SUSPICIOUS_TLDS),
        "subdomain_estimate": float(max(0, len(labels) - 2)),
    }


def write_csv(path: Path, rows: list[tuple[str, int]], first_column: str) -> None:
    with path.open("w", newline="", encoding="utf-8") as handle:
        writer = csv.writer(handle)
        writer.writerow([first_column, "label"])
        writer.writerows(rows)


def main() -> None:
    DATA_DIR.mkdir(parents=True, exist_ok=True)
    MODEL_DIR.mkdir(parents=True, exist_ok=True)

    write_csv(DATA_DIR / "email_training.csv", EMAIL_ROWS, "text")
    write_csv(DATA_DIR / "url_training.csv", URL_ROWS, "url")

    texts = [row[0] for row in EMAIL_ROWS]
    email_labels = [row[1] for row in EMAIL_ROWS]
    email_model = Pipeline(
        [
            ("tfidf", TfidfVectorizer(lowercase=True, ngram_range=(1, 2), min_df=1, sublinear_tf=True)),
            ("classifier", LogisticRegression(max_iter=1500, class_weight="balanced", random_state=42)),
        ]
    )
    email_model.fit(texts, email_labels)
    joblib.dump(email_model, MODEL_DIR / "email_model.joblib")

    url_matrix = np.array(
        [[extract_url_features(url)[name] for name in FEATURE_NAMES] for url, _ in URL_ROWS],
        dtype=float,
    )
    url_labels = np.array([label for _, label in URL_ROWS], dtype=int)
    url_model = RandomForestClassifier(
        n_estimators=250,
        max_depth=7,
        min_samples_leaf=1,
        class_weight="balanced",
        random_state=42,
    )
    url_model.fit(url_matrix, url_labels)
    joblib.dump({"model": url_model, "feature_names": FEATURE_NAMES}, MODEL_DIR / "url_model.joblib")

    print(f"Email model saved to {MODEL_DIR / 'email_model.joblib'}")
    print(f"URL model saved to {MODEL_DIR / 'url_model.joblib'}")


if __name__ == "__main__":
    main()
