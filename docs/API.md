# Python AI API

Default base URL: `http://127.0.0.1:8000`

## Health check

`GET /health`

Example response:

```json
{"status":"ok","service":"PhishShield AI","models_loaded":true}
```

## Analyse email

`POST /analyze/email`

```json
{
  "sender": "security@example.com",
  "subject": "Urgent account verification",
  "body": "Click here and verify your password immediately."
}
```

## Analyse URL

`POST /analyze/url`

```json
{"url":"http://secure-account-verification.example/login"}
```

## Analysis response

```json
{
  "risk_score": 84.2,
  "classification": "High Risk",
  "model_confidence": 88.4,
  "suspicious_elements": ["Suspicious phrase: urgent"],
  "explanation": "Plain-language reason for the result",
  "recommendations": ["Verify the sender independently"],
  "engine": "Python ML model name"
}
```

The API accepts JSON only. Email bodies are limited to 20,000 characters and URLs to 2,048 characters.
