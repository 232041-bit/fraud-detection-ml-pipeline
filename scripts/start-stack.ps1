# Build and start the whole platform with Docker Compose (Windows PowerShell).
# Usage (from the repository root, Docker Desktop running):  .\scripts\start-stack.ps1
$ErrorActionPreference = "Continue"
Set-Location (Split-Path $PSScriptRoot)

if (-not (Test-Path .env)) { Copy-Item .env.example .env }

Write-Host "`n=== Build all images and start ml-service, backend-php, frontend ===" -ForegroundColor Cyan
docker compose up -d --build --wait

docker compose ps
docker images "amna088/fraud-*"

Write-Host "`n=== PHP API check ===" -ForegroundColor Cyan
Invoke-RestMethod http://localhost:8080/api/health | Select-Object status, service, php_version
Invoke-RestMethod -Method Post -ContentType "application/json" `
  -InFile backend-php\tests\fixtures_payload.json "http://localhost/api/predict?model=random_forest" |
  Select-Object model, prediction, decision, fraud_probability, served_by

Start-Process "http://localhost"
Write-Host "`nDashboard: http://localhost      PHP API: http://localhost:8080/api/health"
Write-Host "Logs:  docker compose logs -f      Stop:  docker compose down"
