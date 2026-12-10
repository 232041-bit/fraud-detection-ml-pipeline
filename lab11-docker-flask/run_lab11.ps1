# Lab 11 - run every command of the lab on Windows (PowerShell, Docker Desktop running).
# Usage (from the repository root):  .\lab11-docker-flask\run_lab11.ps1
# Take the screenshots listed in docs/LAB11_REPORT.md while it pauses.
$ErrorActionPreference = "Continue"
Set-Location $PSScriptRoot

# Lab 13 also uses port 5000 - stop it first if it is running
docker compose -f ..\compose.yaml down 2>$null
docker rm -f my-nginx flask-container-v1 flask-container-v2 2>$null

Write-Host "`n=== 5.1 Check installation ===" -ForegroundColor Cyan
docker --version
docker ps

Write-Host "`n=== 6.1 hello-world ===" -ForegroundColor Cyan
docker run hello-world

Write-Host "`n=== 6.2 NGINX on http://localhost:8080 ===" -ForegroundColor Cyan
docker run -d -p 8080:80 --name my-nginx nginx
docker ps
Start-Process "http://localhost:8080"
Read-Host "Refresh the nginx page twice, then press Enter to see the logs"
docker logs my-nginx

Write-Host "`n=== 6.3 Lifecycle and cleanup ===" -ForegroundColor Cyan
docker stop my-nginx
docker ps -a
docker rm my-nginx
docker images

Write-Host "`n=== 7.3 Build and run flask-demo:v1 ===" -ForegroundColor Cyan
docker build -t flask-demo:v1 .\v1
docker images
docker run -d -p 5000:5000 --name flask-container-v1 flask-demo:v1

Write-Host "`n=== 8 Task B: rebuild with /info as flask-demo:v2 (pip layer is CACHED) ===" -ForegroundColor Cyan
docker build -t flask-demo:v2 .

Write-Host "`n=== 8 Task C: run v2 on port 5001 next to v1 ===" -ForegroundColor Cyan
docker run -d -p 5001:5000 --name flask-container-v2 flask-demo:v2
Start-Sleep -Seconds 3

Write-Host "`n=== Deliverable 2: SCREENSHOT this ===" -ForegroundColor Yellow
docker --version
docker ps
Write-Host "`n=== Deliverable 3: SCREENSHOT this ===" -ForegroundColor Yellow
docker images flask-demo

Write-Host "`n=== Task D: verify both endpoints (SCREENSHOT the /info tab with URL bar) ===" -ForegroundColor Yellow
Invoke-RestMethod http://localhost:5000
Invoke-RestMethod http://localhost:5001/info
Start-Process "http://localhost:5000"
Start-Process "http://localhost:5001/info"

Write-Host "`nBonus (optional): docker login; docker tag flask-demo:v2 <docker-id>/flask-demo:v2; docker push <docker-id>/flask-demo:v2"
Write-Host "Cleanup when done: docker rm -f flask-container-v1 flask-container-v2"
