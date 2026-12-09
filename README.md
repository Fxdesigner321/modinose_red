# MODINOSE RED
## Setup (XAMPP)
1. Copy this folder to `C:\xampp\htdocs\modinose-red`. Start Apache + MySQL.
2. phpMyAdmin > Import > `database/schema.sql`, then Import > `database/upgrade.sql`.
3. Open http://localhost/modinose-red/register.php
## Modules
Dashboard, My Garage, Car Customizer (Konva layers), AI Car Scanner (needs `ai-service`),
Diagnostics (real ELM327 OBD2 via Web Serial / Web Bluetooth, plus labelled Demo mode),
Engine Tuning (simulator only), Community, My Profile, Settings.
## AI service (optional, for the Scanner)
cd ai-service; pip install -r requirements.txt; set ANTHROPIC_API_KEY=...; uvicorn main:app --port 8000
## Not built yet
Marketplace, cost estimator, maintenance tracker UI, AI assistant chat, build showcase, side-by-side comparison, suspension/ride-height preview.
