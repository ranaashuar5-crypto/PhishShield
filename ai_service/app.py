from __future__ import annotations

import json
import math
import re
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from typing import Any
from urllib.parse import urlparse

import joblib
import numpy as np

try:
    from .train_models import FEATURE_NAMES, SHORTENERS, SUSPICIOUS_TLDS, SUSPICIOUS_WORDS, extract_url_features
except ImportError:
    from train_models import FEATURE_NAMES, SHORTENERS, SUSPICIOUS_TLDS, SUSPICIOUS_WORDS, extract_url_features

BASE_DIR = Path(__file__).resolve().parent
MODEL_DIR = BASE_DIR / "models"
HOST = "127.0.0.1"
PORT = 8000

EMAIL_MODEL = None
URL_BUNDLE = None

PHISHING_PHRASES = {
    "verify your account": 14,
    "confirm your identity": 13,
    "account suspended": 14,
    "password expires": 10,
    "click here": 8,
    "urgent": 7,
    "immediately": 7,
    "gift card": 15,
    "one time code": 16,
    "bank details": 14,
    "enable macros": 16,
    "keep this confidential": 10,
    "limited time": 7,
    "final warning": 10,
}


def load_models() -> None:
    global EMAIL_MODEL, URL_BUNDLE
    email_path = MODEL_DIR / "email_model.joblib"
    url_path = MODEL_DIR / "url_model.joblib"
    if not email_path.exists() or not url_path.exists():
        try:
            from .train_models import main as train_main
        except ImportError:
            from train_models import main as train_main

        train_main()
    EMAIL_MODEL = joblib.load(email_path)
    URL_BUNDLE = joblib.load(url_path)


def clamp(value: float, minimum: float = 0.0, maximum: float = 100.0) -> float:
    return max(minimum, min(maximum, value))


def classification(score: float) -> str:
    if score >= 70:
        return "High Risk"
    if score >= 35:
        return "Suspicious"
    return "Low Risk"


def extract_links(text: str) -> list[str]:
    return re.findall(r"https?://[^\s<>\"]+", text, flags=re.IGNORECASE)


def email_analysis(payload: dict[str, Any]) -> dict[str, Any]:
    sender = str(payload.get("sender", ""))[:190]
    subject = str(payload.get("subject", ""))[:300]
    body = str(payload.get("body", ""))[:20000]
    combined = f"{sender} {subject} {body}".strip()
    lower = combined.lower()

    if len(body.strip()) < 15:
        raise ValueError("Email body is too short for analysis")

    probability = float(EMAIL_MODEL.predict_proba([combined])[0][1])
    heuristic_points = 0.0
    elements: list[str] = []

    for phrase, weight in PHISHING_PHRASES.items():
        if phrase in lower:
            heuristic_points += weight
            elements.append(f'Suspicious phrase: "{phrase}"')

    links = extract_links(body)
    if links:
        heuristic_points += min(20, len(links) * 6)
        for link in links[:3]:
            elements.append(f"Embedded link: {link[:120]}")

    if sender and re.search(r"@(gmail|yahoo|outlook|hotmail)\.", sender, re.IGNORECASE):
        if any(word in lower for word in ["bank", "support", "security", "university", "payment"]):
            heuristic_points += 10
            elements.append("A free email provider appears to represent an organisation")

    if body.count("!") >= 3:
        heuristic_points += 7
        elements.append("Excessive urgency punctuation")
    if re.search(r"\b(password|pin|one[- ]time code|otp|card number)\b", lower):
        heuristic_points += 12
        elements.append("The message requests sensitive authentication or payment information")
    if re.search(r"\b(zip|exe|scr|js|docm|xlsm)\b", lower):
        heuristic_points += 9
        elements.append("The message references a potentially risky file type")

    if len(elements) >= 5:
        heuristic_points += 30

    heuristic_score = min(100.0, heuristic_points)
    score = clamp((probability * 100 * 0.72) + (heuristic_score * 0.28))
    if not elements:
        elements.append("No strong rule-based warning was found; the text model still assessed wording patterns")

    if score >= 70:
        explanation = "The email combines wording patterns and behavioural signals commonly associated with phishing. Do not use its links, attachments or contact details until the request is independently verified."
    elif score >= 35:
        explanation = "The email contains some suspicious wording or context. It may be legitimate, but the request should be verified using an official website, known phone number or separate message."
    else:
        explanation = "The model detected relatively few common phishing signals. This is not proof that the message is safe, especially when it requests money, credentials or urgent action."

    return {
        "risk_score": round(score, 1),
        "classification": classification(score),
        "model_confidence": round(max(probability, 1 - probability) * 100, 1),
        "suspicious_elements": elements[:10],
        "explanation": explanation,
        "recommendations": [
            "Do not open unexpected links or attachments.",
            "Verify the sender through an independently obtained contact method.",
            "Never share passwords, recovery codes or one-time authentication codes.",
            "Report suspicious messages through the organisation's approved process.",
        ],
        "engine": "Python ML: TF-IDF Logistic Regression + security rules",
    }


def url_analysis(payload: dict[str, Any]) -> dict[str, Any]:
    url = str(payload.get("url", ""))[:2048].strip()
    parsed = urlparse(url)
    if parsed.scheme not in {"http", "https"} or not parsed.netloc:
        raise ValueError("A complete HTTP or HTTPS URL is required")

    features = extract_url_features(url)
    vector = np.array([[features[name] for name in URL_BUNDLE["feature_names"]]], dtype=float)
    probability = float(URL_BUNDLE["model"].predict_proba(vector)[0][1])

    host = (parsed.hostname or "").lower()
    raw_lower = url.lower()
    elements: list[str] = []
    heuristic = 0.0

    if features["has_ip"]:
        heuristic += 25
        elements.append("The host is an IP address rather than a normal domain")
    if features["has_at"]:
        heuristic += 22
        elements.append("The URL contains an @ symbol that can hide the real destination")
    if not features["has_https"]:
        heuristic += 10
        elements.append("The URL does not use HTTPS")
    if features["has_punycode"]:
        heuristic += 18
        elements.append("The domain uses punycode, which can be used for look-alike characters")
    if features["shortener"]:
        heuristic += 15
        elements.append("A shortened link hides the final destination")
    if features["suspicious_tld"]:
        heuristic += 10
        elements.append("The top-level domain is frequently seen in low-cost or disposable campaigns")
    if features["subdomain_estimate"] >= 3:
        heuristic += 12
        elements.append("The host contains many subdomain levels")
    if features["url_length"] > 100:
        heuristic += 10
        elements.append("The URL is unusually long")
    if features["hyphen_count"] >= 3:
        heuristic += 8
        elements.append("The URL contains many hyphens")

    suspicious_tokens = sorted({word for word in SUSPICIOUS_WORDS if word in re.split(r"[^a-z0-9]+", raw_lower)})
    for word in suspicious_tokens[:5]:
        elements.append(f'Suspicious URL term: "{word}"')
    heuristic += min(20, len(suspicious_tokens) * 4)

    score = clamp((probability * 100 * 0.75) + (min(100, heuristic) * 0.25))
    if not elements:
        elements.append("No strong structural warning was found; the model still evaluated the URL pattern")

    if score >= 70:
        explanation = "The URL has multiple structural characteristics associated with phishing or impersonation. Avoid visiting it and access the expected service through a trusted bookmark or manually typed address."
    elif score >= 35:
        explanation = "The address has some suspicious characteristics. Inspect the registered domain carefully and verify why the link was sent before visiting it."
    else:
        explanation = "The model found relatively few common phishing URL patterns. A low score does not confirm ownership, reputation or the safety of page content."

    return {
        "risk_score": round(score, 1),
        "classification": classification(score),
        "model_confidence": round(max(probability, 1 - probability) * 100, 1),
        "suspicious_elements": elements[:10],
        "explanation": explanation,
        "recommendations": [
            "Use a trusted bookmark or type the official website address manually.",
            "Check the registered domain rather than relying on brand words in the URL.",
            "Do not enter credentials after following an unexpected link.",
            "Report the URL if it impersonates an organisation or requests sensitive information.",
        ],
        "engine": "Python ML: Random Forest URL classifier + security rules",
    }


class RequestHandler(BaseHTTPRequestHandler):
    server_version = "PhishShieldAI/1.0"

    def _send_json(self, status: int, payload: dict[str, Any]) -> None:
        data = json.dumps(payload, ensure_ascii=False).encode("utf-8")
        self.send_response(status)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Content-Length", str(len(data)))
        self.send_header("Access-Control-Allow-Origin", "http://localhost")
        self.send_header("X-Content-Type-Options", "nosniff")
        self.end_headers()
        self.wfile.write(data)

    def do_GET(self) -> None:  # noqa: N802
        if self.path == "/health":
            self._send_json(200, {"status": "ok", "service": "PhishShield AI", "models_loaded": True})
        else:
            self._send_json(404, {"error": "Endpoint not found"})

    def do_POST(self) -> None:  # noqa: N802
        length = int(self.headers.get("Content-Length", "0") or 0)
        if length <= 0 or length > 25000:
            self._send_json(400, {"error": "Invalid request size"})
            return
        try:
            payload = json.loads(self.rfile.read(length).decode("utf-8"))
            if not isinstance(payload, dict):
                raise ValueError("JSON object required")
            if self.path == "/analyze/email":
                result = email_analysis(payload)
            elif self.path == "/analyze/url":
                result = url_analysis(payload)
            else:
                self._send_json(404, {"error": "Endpoint not found"})
                return
            self._send_json(200, result)
        except (ValueError, json.JSONDecodeError) as exc:
            self._send_json(400, {"error": str(exc)})
        except Exception:
            self._send_json(500, {"error": "Analysis failed"})

    def log_message(self, fmt: str, *args: Any) -> None:
        print(f"[AI API] {self.address_string()} - {fmt % args}")


def main() -> None:
    load_models()
    server = ThreadingHTTPServer((HOST, PORT), RequestHandler)
    print(f"PhishShield AI service running at http://{HOST}:{PORT}")
    print("Health check: http://127.0.0.1:8000/health")
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        print("\nStopping AI service...")
    finally:
        server.server_close()


if __name__ == "__main__":
    main()
