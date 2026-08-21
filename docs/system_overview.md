# System Overview

## Purpose

PhishShield combines phishing-risk analysis with short cybersecurity training. A user submits suspicious email text or a URL. The Python component extracts features, runs a trained model and returns a risk score, suspicious elements, an explanation and safe actions. PHP manages authentication, database records, training content, quizzes, progress and administration.

## Main workflow

```mermaid
flowchart LR
    U[User] --> F[Email or URL form]
    F --> P[PHP validation]
    P --> A[Python AI service]
    A --> M[Feature extraction and ML model]
    M --> R[Risk result and explanation]
    R --> D[(MySQL limited result record)]
    R --> T[Training recommendation]
    T --> Q[Quiz]
    Q --> G[(Progress record)]
```

## Components

- Browser interface: HTML, CSS, JavaScript and a responsive sidebar.
- PHP application: sessions, authentication, CSRF controls, database access, analysis history, quizzes and admin tools.
- Python service: email text classification, URL lexical classification, feature explanations and safe recommendations.
- MySQL database: users, analysis summaries, training modules, questions, attempts, progress and audit activity.

## Privacy approach

The submitted content is sent to the local Python service for analysis. PHP stores only a short preview, a SHA-256 content hash and the result. The full email body or URL is not stored by the application by default.

## User roles

- User: analyse email or URLs, view own history, complete training, review progress and update profile.
- Administrator: all user functions plus user status control, analysis oversight and training-content management.
