# Database Schema

```mermaid
erDiagram
    USERS ||--o{ ANALYSES : creates
    USERS ||--o{ TRAINING_ATTEMPTS : completes
    USERS ||--o{ USER_PROGRESS : owns
    USERS ||--o{ ACTIVITY_LOGS : generates
    TRAINING_MODULES ||--o{ QUIZ_QUESTIONS : contains
    TRAINING_MODULES ||--o{ TRAINING_ATTEMPTS : receives
    TRAINING_MODULES ||--o{ USER_PROGRESS : tracks

    USERS {
        int id PK
        string name
        string email UK
        string password
        enum role
        enum status
    }
    ANALYSES {
        bigint id PK
        int user_id FK
        enum analysis_type
        string input_preview
        string input_hash
        decimal risk_score
        string classification
        json suspicious_elements
        text explanation
        json recommendations
    }
    TRAINING_MODULES {
        int id PK
        string title
        string slug UK
        text content
        enum difficulty
        int estimated_minutes
    }
    QUIZ_QUESTIONS {
        int id PK
        int module_id FK
        text question
        string option_a
        string option_b
        string option_c
        string option_d
        enum correct_option
    }
    TRAINING_ATTEMPTS {
        bigint id PK
        int user_id FK
        int module_id FK
        int score
        int total_questions
        decimal percentage
    }
    USER_PROGRESS {
        bigint id PK
        int user_id FK
        int module_id FK
        decimal best_score
        int attempts
        boolean completed
    }
```
