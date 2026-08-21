#!/usr/bin/env sh
set -e
cd "$(dirname "$0")/ai_service"
if [ ! -d venv ]; then
  python3 -m venv venv
  . venv/bin/activate
  python -m pip install --upgrade pip
  pip install -r requirements.txt
else
  . venv/bin/activate
fi
python train_models.py
python app.py
