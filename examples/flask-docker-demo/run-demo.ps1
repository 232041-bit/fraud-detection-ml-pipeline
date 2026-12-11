# Walk through the Docker basics on Windows (PowerShell, Docker Desktop running):
# hello-world, nginx, container lifecycle, then build and run flask-demo v1 and v2 side by side.
# Usage (from the repository root):  .\examples\flask-docker-demo\run-demo.ps1
$ErrorActionPreference = "Continue"
Set-Location $PSScriptRoot

# The fraud-detection stack also uses port 5000 - stop it first if it is running
docker compose -f ..\..\compose.yaml down 2>$null
docker rm -f my-nginx flask-container-v1 flask-container-v2 2>$null

Write-Host "`n=== Check installation ===" -ForegroundColor Cyan
docker --version
docker ps

Write-Host "`n=== hello-world ===" -ForegroundColor Cyan
docker run hello-world

Write-Host "`n=== NGINX on http://localhost:8080 ===" -ForegroundColor Cyan
docker run -d -p 8080:80 --name my-nginx nginx
docker ps
Start-Process "http://localhost:8080"
Read-Host "Refresh the nginx page twice, then press Enter to see the logs"
docker logs my-nginx

Write-Host "`n=== Lifecycle and cleanup ===" -ForegroundColor Cyan
docker stop my-nginx
docker ps -a
docker rm my-nginx
docker images

Write-Host "`n=== Build and run flask-demo:v1 ===" -ForegroundColor Cyan
docker build -t flask-demo:v1 .\v1
docker images
docker run -d -p 5000:5000 --name flask-container-v1 flask-demo:v1

Write-Host "`n=== Rebuild with /info as flask-demo:v2 (pip layer is CACHED) ===" -ForegroundColor Cyan
docker build -t flask-demo:v2 .

Write-Host "`n=== Run v2 on port 5001 next to v1 ===" -ForegroundColor Cyan
docker run -d -p 5001:5000 --name flask-container-v2 flask-demo:v2
Start-Sleep -Seconds 3

Write-Host "`n=== Running containers ===" -ForegroundColor Yellow
docker --version
docker ps
Write-Host "`n=== Images ===" -ForegroundColor Yellow
docker images flask-demo

Write-Host "`n=== Verify both endpoints ===" -ForegroundColor Yellow
Invoke-RestMethod http://localhost:5000
Invoke-RestMethod http://localhost:5001/info
Start-Process "http://localhost:5000"
Start-Process "http://localhost:5001/info"

Write-Host "`nPublish: docker login; docker tag flask-demo:v2 amna088/flask-demo:v2; docker push amna088/flask-demo:v2"
Write-Host "Cleanup when done: docker rm -f flask-container-v1 flask-container-v2"
