# PhishShield

PhishShield is an AI-based phishing detection and cybersecurity training platform built with HTML, CSS, JavaScript, PHP, MySQL and Python.

## Main features

- User registration, login and secure password hashing
- Email-content phishing analysis
- URL phishing analysis
- Machine-learning risk score and classification
- Highlighted suspicious elements and plain-language explanations
- Safe-action recommendations
- Analysis history without storing full sensitive messages
- Cybersecurity training modules and quizzes
- User progress tracking
- Admin dashboard for users, analyses, modules and quiz questions
- Responsive sidebar navigation with an image logo
- Times New Roman interface font

## Technology stack

- Front end: HTML, CSS and JavaScript
- Main back end: PHP 8+
- Database: MySQL 8+ or MariaDB
- AI/ML service: Python 3.10+, scikit-learn and joblib
- Local environment: XAMPP, WAMP, MAMP or a standard PHP/MySQL server

## Quick setup with XAMPP

1. Copy the `phishshield_complete` folder into `C:\xampp\htdocs\phishshield`.
2. Start Apache and MySQL from XAMPP.
3. Open `http://localhost/phishshield/setup.php`.
4. Enter the database credentials. XAMPP defaults are usually:
   - Host: `127.0.0.1`
   - Port: `3306`
   - Username: `root`
   - Password: blank
   - Database: `phishshield`
5. Create the first administrator through the setup page.
6. Start the Python AI service:

```bash
cd C:\xampp\htdocs\phishshield\ai_service
python -m venv venv
venv\Scripts\activate
pip install -r requirements.txt
python train_models.py
python app.py
```

7. Open `http://localhost/phishshield/` and sign in.

The PHP application expects the AI service at `http://127.0.0.1:8000`. Change `AI_API_URL` in `config/config.php` or set it as an environment variable if required.

## Included administrator tools

- Dashboard statistics
- User account activation/deactivation
- Analysis audit list
- Training-module creation and editing
- Quiz-question creation and editing

## Security design

- PDO prepared statements
- Password hashing with `password_hash()`
- CSRF protection on state-changing forms
- Role-based access control
- Session regeneration after login
- Input validation and output escaping
- Limited retention: only an input preview and SHA-256 hash are saved for analyses
- Full email or URL content is not stored by default
- Security headers and safe error handling

## AI model note

The included models use a small demonstration dataset so the project runs immediately. They are suitable for a capstone prototype, not production security decisions. Run `python train_models.py` after replacing the sample CSV files with larger validated datasets for stronger evaluation.

## Default behaviour if the AI service is offline

The PHP application uses a transparent rule-based fallback so the interface remains usable. Results produced this way are labelled `PHP fallback`. Start the Python service for the intended ML workflow.

## Project folders

- `admin/` – administrator pages
- `assets/` – CSS, JavaScript and logo image
- `config/` – application and database configuration
- `includes/` – authentication, layout, utility and API functions
- `database/` – SQL schema and seed data
- `ai_service/` – Python model training and prediction API
- `docs/` – architecture, API and test documentation
- `storage/` – installation lock and runtime files
