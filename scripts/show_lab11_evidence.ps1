# Prints the Lab 11 deliverable 2 + 3 evidence (run while both flask containers are up)
Set-Location (Split-Path $PSScriptRoot)
Write-Host "PS> docker --version" -ForegroundColor Yellow; docker --version
Write-Host "`nPS> docker ps" -ForegroundColor Yellow; docker ps --format "table {{.ID}}\t{{.Image}}\t{{.Status}}\t{{.Ports}}\t{{.Names}}"
Write-Host "`nPS> docker images flask-demo" -ForegroundColor Yellow; docker images flask-demo
Write-Host "`nPS> docker images amna088/flask-demo   (pushed to Docker Hub)" -ForegroundColor Yellow; docker images amna088/flask-demo
