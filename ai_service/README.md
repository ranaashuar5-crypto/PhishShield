# PhishShield AI Service

This folder contains the Python machine-learning component used by the PHP application.

## Run on Windows

```bat
cd ai_service
python -m venv venv
venv\Scripts\activate
pip install -r requirements.txt
python train_models.py
python app.py
```

The API listens on `http://127.0.0.1:8000`.

## Run tests

```bash
python -m unittest discover -s tests -v
```

## Models

- Email: TF-IDF text features with logistic regression.
- URL: lexical URL features with a random forest classifier.
- Both endpoints combine model probability with transparent security rules to produce understandable warning evidence.

The included CSV files are demonstration data. Replace them with validated, permissioned datasets and conduct proper train, validation and test evaluation before any production use.
