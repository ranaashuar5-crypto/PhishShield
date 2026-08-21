@echo off
cd /d "%~dp0ai_service"
if not exist venv\Scripts\python.exe (
  python -m venv venv
  call venv\Scripts\activate
  python -m pip install --upgrade pip
  pip install -r requirements.txt
) else (
  call venv\Scripts\activate
)
python train_models.py
python app.py
pause
