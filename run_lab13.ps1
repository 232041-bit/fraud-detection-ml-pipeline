# Lab 13 - build and run the full fraud-detection stack with Docker Compose (Windows PowerShell).
# Usage (from the repository root, Docker Desktop running):  .\run_lab13.ps1
$ErrorActionPreference = "Continue"
Set-Location $PSScriptRoot

# Lab 11 containers also use port 5000 - remove them first
docker rm -f flask-container-v1 flask-container-v2 2>$null

Write-Host "`n=== Build both images and start the stack ===" -ForegroundColor Cyan
docker compose up -d --build --wait

Write-Host "`n=== SCREENSHOT: docker compose ps ===" -ForegroundColor Yellow
docker compose ps
docker images "fraud-detection-*"

Write-Host "`n=== API check ===" -ForegroundColor Cyan
Invoke-RestMethod http://localhost:5000/health | Select-Object default_model, features
Invoke-RestMethod -Method Post -ContentType "application/json" `
  -InFile backend\test_payload.json "http://localhost:5000/predict?model=random_forest" |
  Select-Object model, prediction, decision, fraud_probability

Start-Process "http://localhost:4200"
Write-Host "`nDashboard: http://localhost:4200  (click 'Fraud sample' then 'Run local prediction')"
Write-Host "Logs:  docker compose logs -f      Stop:  docker compose down"
