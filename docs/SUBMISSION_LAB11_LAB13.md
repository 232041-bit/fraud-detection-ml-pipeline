# Lab 11 + Lab 13 — Submission sheet (what to show)

**Student:** Amna Arshad (232041), BSSE Fall 2023, Semester VII · **Course:** DevOps (Fall 2026)

## Links

| What | Link |
|---|---|
| GitHub repository (one root repo: code, Dockerfiles, Compose, CI) | https://github.com/232041-bit/fraud-detection-ml-pipeline |
| GitHub Actions CI (Docker build workflow) | https://github.com/232041-bit/fraud-detection-ml-pipeline/actions/workflows/docker-build.yml |
| Docker Hub, Lab 11 bonus image (`flask-demo:v1`, `v2`) | https://hub.docker.com/r/amna088/flask-demo |
| Docker Hub, Lab 13 backend image | https://hub.docker.com/r/amna088/fraud-detection-backend |
| Docker Hub, Lab 13 frontend image | https://hub.docker.com/r/amna088/fraud-detection-frontend |
| Lab 11 report | [LAB11_REPORT.md](LAB11_REPORT.md) |
| Lab 13 report | [LAB13_REPORT.md](LAB13_REPORT.md) |

## Evidence from the laptop (Windows 11, Docker Desktop 4.102.0, WSL 2 engine, Docker 29.10.1)

| Deliverable | File |
|---|---|
| Lab 11: every command and its output (hello-world, nginx, lifecycle, v1/v2 build, `docker ps`, `docker images`, both endpoints, Docker Hub push) | [lab11/local/terminal_log_laptop.txt](lab11/local/terminal_log_laptop.txt) |
| Lab 11 deliverable 4: browser at `localhost:5001/info`, URL bar visible | [lab11/local/04_browser_localhost_5001_info.jpg](lab11/local/04_browser_localhost_5001_info.jpg) |
| Lab 13 Sections 1–9 (hello app): Compose up/ps, API, CORS, down | [lab13/local/hello_terminal_log.txt](lab13/local/hello_terminal_log.txt) |
| Lab 13 hello app: Angular button → Flask response | [lab13/local/hello_01_angular_calls_flask.jpg](lab13/local/hello_01_angular_calls_flask.jpg) |
| Lab 13 exercise (fraud project): Compose up (healthy), ps, images, API, proxy, 18 tests in container, Docker Hub push | [lab13/local/fraud_stack_terminal_log.txt](lab13/local/fraud_stack_terminal_log.txt) |
| Lab 13 exercise: dashboard prediction served from the containers | [lab13/local/fraud_01_dashboard_prediction_from_containers.jpg](lab13/local/fraud_01_dashboard_prediction_from_containers.jpg) |

## Screenshots

**Lab 11, deliverable 4: `http://localhost:5001/info` from container `flask-container-v2`**

![Lab 11 /info](lab11/local/04_browser_localhost_5001_info.jpg)

**Lab 13 Sections 1–9: Angular container calls the Flask container**

![Lab 13 hello](lab13/local/hello_01_angular_calls_flask.jpg)

**Lab 13 exercise: fraud dashboard prediction served from the Docker containers**

![Lab 13 fraud dashboard](lab13/local/fraud_01_dashboard_prediction_from_containers.jpg)

**Earlier screenshots (dashboard on port 4200 in Docker, nginx, v1)**

![Dashboard in Docker](lab13/01_dashboard_docker_4200.png)

![nginx 8080](lab11/nginx_8080.png)

![v1 localhost 5000](lab11/v1_localhost_5000.png)

## Live demo for the instructor

1. Open **Docker Desktop** and wait for **Engine running** (bottom-left).
2. Open **VS Code → File → Open Folder → `C:\Users\HP\Downloads\DevOps\fraud-detection-ml-pipeline`**, then **Terminal → New Terminal**.
3. The terminal prompt must end in `fraud-detection-ml-pipeline>`. If it doesn't, run:

```powershell
cd C:\Users\HP\Downloads\DevOps\fraud-detection-ml-pipeline
```

`docker compose` reads `compose.yaml` from the **current folder**. Running it anywhere else gives `no configuration file provided: not found`.

**Lab 11**
```powershell
docker --version
docker run hello-world
docker run -d -p 8080:80 --name my-nginx nginx        # open http://localhost:8080
docker rm -f my-nginx
docker build -t flask-demo:v1 .\lab11-docker-flask\v1
docker build -t flask-demo:v2 .\lab11-docker-flask    # pip layer shows CACHED
docker run -d -p 5000:5000 --name flask-container-v1 flask-demo:v1
docker run -d -p 5001:5000 --name flask-container-v2 flask-demo:v2
docker ps
docker images flask-demo
# open http://localhost:5000 and http://localhost:5001/info
docker rm -f flask-container-v1 flask-container-v2    # free port 5000 before Lab 13
```
Or run the whole lab with one script: `.\lab11-docker-flask\run_lab11.ps1`

**Pull the published image on any machine (proves the Docker Hub push)**
```powershell
docker pull amna088/flask-demo:v2
docker run -d -p 5001:5000 amna088/flask-demo:v2
```

**Lab 13 hello app (Sections 1–9)**
```powershell
cd lab13-hello-fullstack
docker compose up --build -d
docker compose ps          # hello-backend 5000, hello-frontend 4200 -> open http://localhost:4200, click the button
docker compose down
cd ..
```

**Lab 13 exercise: the fraud-detection project**
```powershell
docker compose up --build -d --wait
docker compose ps          # fraud-backend (healthy) 5000, fraud-frontend 4200 -> open http://localhost:4200
docker compose exec backend python -m pytest -q backend/tests
docker compose down
```

**Push an image to Docker Hub**
```powershell
docker login
docker tag flask-demo:v2 amna088/flask-demo:v2
docker push amna088/flask-demo:v2
```

## Issues met on the laptop and how they were fixed

| Issue | Fix |
|---|---|
| Docker Desktop stuck on "Starting the Docker Engine…" for 25+ min. The engine was set to the beta **Docker VMM**; its VM booted but `dockerd` never answered `_ping` | Switched Settings → General → *Choose Virtual Machine Manager* to **WSL 2** (Lab 11 §4). Engine came up in 48 s (kernel `6.6.87.2-microsoft-standard-WSL2`) |
| "Program 'docker.exe' failed to run: The paging file is too small" while capturing screenshots | Windows commit memory was full (many Chrome tabs plus memory still held from the failed VMM start). Close browser tabs or restart; Lab 11 §4 shows how to enlarge the paging file |
| Lab 13 hello frontend returned HTTP 400: `Header "host" with value "localhost:4200" is not allowed` | Angular 22 SSR checks the host header when the dev server binds `0.0.0.0`. Added `allowedHosts: ["localhost","127.0.0.1"]` to `angular.json` (serve + build `security`) and `NG_ALLOWED_HOSTS` in `compose.yaml` |
| Port 5000 used by both Lab 11 and Lab 13 | Remove the Lab 11 containers (or `docker compose down` the other stack) before starting the next one |
