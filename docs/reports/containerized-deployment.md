# Containerized Deployment: Docker, Docker Compose and GitHub Actions CI

> Coursework: DevOps (Fall 2026), Lab 13

**Author:** Amna Arshad (232041) · **Project:** Bank Account Fraud Detection (Logistic Regression + Random Forest, with drift-aware and uncertainty-aware novelties)
**Repository:** https://github.com/232041-bit/fraud-detection-ml-pipeline · **CI:** https://github.com/232041-bit/fraud-detection-ml-pipeline/actions/workflows/docker-build.yml

## Exercise requirements checklist

| # | Requirement | What was done |
|---|---|---|
| 1 | Use the existing semester project | Same dataset (BAF), models (LR, RF) and novelties. No change to the research method. |
| 2 | Run it locally | Flask `python backend/app.py` + Angular `ng serve --proxy-config proxy.conf.json` (README "Run locally") |
| 3 | Integrate the parts | Angular `HttpClient` → `/api/*` → Flask JSON (`/health`, `/predict`, `/drift/*`, `/novelty/summary`). Flask-CORS allows `http://localhost:4200` |
| 4 | Containerize it | `backend/Dockerfile`, `frontend/Dockerfile`, `.dockerignore` files (dataset, venv, node_modules, .git, .env excluded) |
| 5 | Docker Compose | `compose.yaml`: `backend` (5000) + `frontend` (4200), healthcheck, `depends_on: service_healthy` |
| 6 | Git + GitHub | One root repository, committed and pushed |
| 7 | GitHub Actions CI | `.github/workflows/docker-build.yml`: builds both images, starts the stack, smoke-tests, runs 18 pytest tests inside the container, builds Lab 11 images. On `main` it also pushes images to GHCR |
| 0 | Angular + Flask starter (tutorial sections 1–9) | [`examples/angular-flask-starter/`](../../examples/angular-flask-starter): `ng new frontend`, Flask `app.py` + CORS, both Dockerfiles and `.dockerignore`, `compose.yaml` (`hello-backend`, `hello-frontend`), root `.gitignore`, CI job *Lab 13 hello full-stack*. Evidence: [hello_terminal_log.txt](containerized-deployment/laptop-run/starter-terminal-log.txt), [hello_01_angular_calls_flask.jpg](containerized-deployment/laptop-run/starter-angular-calls-flask.jpg) |
| 8 | Verify and report | This file, plus [containerized-deployment/terminal-log.txt](containerized-deployment/terminal-log.txt) and screenshots in [containerized-deployment/](containerized-deployment) |

## Architecture

```
                      ┌──────────────────────── Docker Compose network ─────────────────────────┐
 Browser ──:4200──▶   │  frontend (node:26-alpine)            backend (python:3.12-slim)        │
                      │  Angular 22 dev server  ──/api/*──▶   Flask 3.1 API :5000                │
                      │  proxy.docker.json → http://backend:5000   model_bundle.joblib (LR, RF)    │
 curl / Postman ─:5000▶│                                        novelty_bundle.joblib (DE, MC)    │
                      └──────────────────────────────────────────────────────────────────────────┘
 Developer ─ git push ─▶ GitHub ─▶ GitHub Actions: compose build → up --wait → smoke tests → pytest → (main) push to ghcr.io
```

The Angular dev server's proxy forwards `/api/*` **inside the Docker network** to the service name `backend`. So the browser only needs `localhost:4200`, and the same Angular code works locally (`proxy.conf.json` → `127.0.0.1:5000`) and in Docker (`proxy.docker.json` → `backend:5000`). Port 5000 is also published so the API can be called directly; CORS permits the `localhost:4200` origin for that.

## Files added or changed

| File | Purpose |
|---|---|
| `backend/Dockerfile` | `python:3.12-slim`, requirements layer first, copies the API, model bundles, demo data; healthcheck on `/health` |
| `frontend/Dockerfile` | `node:26-alpine`, `npm ci`, `npm start -- --host 0.0.0.0 --proxy-config proxy.docker.json` |
| `frontend/proxy.docker.json` | `/api` → `http://backend:5000` |
| `.dockerignore`, `backend/.dockerignore`, `frontend/.dockerignore` | keep dataset, venv, node_modules, `.git`, `.env` out of build contexts |
| `compose.yaml` | both services, ports 5000/4200, healthy-start ordering |
| `.github/workflows/docker-build.yml` | Docker CI (Section 9, extended with tests) |
| `backend/app.py` | `FLASK_HOST` env var (0.0.0.0 in the container), Flask-CORS for `localhost:4200` |
| `backend/requirements.txt` | + `Flask-Cors==6.0.5` |
| `scripts/start-stack.ps1` | one-command run on Windows |

## Run it

```powershell
docker compose up --build        # or: .\scripts\start-stack.ps1
docker compose ps
# open http://localhost:4200  (API: http://localhost:5000/health)
docker compose down
```

## Laptop run and Docker Hub

Run again on the student laptop (Windows 11, Docker Desktop 4.102.0, WSL 2): [stack-terminal-log.txt](containerized-deployment/laptop-run/stack-terminal-log.txt), [dashboard screenshot](containerized-deployment/laptop-run/dashboard-prediction.jpg).

Images published to Docker Hub: https://hub.docker.com/r/amna088/fraud-detection-backend and https://hub.docker.com/r/amna088/fraud-detection-frontend (tags `v1`, `latest`).

One-page submission sheet with every link and the demo commands: [README.md](README.md).

## Verification results

```
docker compose ps
NAME             IMAGE                             STATUS                    PORTS
fraud-backend    fraud-detection-backend:latest    Up (healthy)              0.0.0.0:5000->5000/tcp
fraud-frontend   fraud-detection-frontend:latest   Up                        0.0.0.0:4200->4200/tcp

GET  :5000/health                          -> 200, default_model random_forest, 31 features
GET  :4200/api/health  (Angular proxy)     -> 200, same JSON (frontend → backend works)
POST :5000/predict?model=random_forest     -> Legitimate / APPROVE, p=0.018
POST :5000/predict?model=logistic_regression -> Legitimate / APPROVE
pytest inside backend container            -> 18 passed, 1 deselected (repo-layout test, run on checkout instead)
Dashboard "Fraud sample" (Random Forest)   -> FLAG_FRAUD, 87.05 %, entropy 0.556 bits
Drift monitor, month 7 batch               -> drift detected, threshold 33.91 % → 27.79 %, FPR 3.60 % → 5.03 %
```

| Screenshot | Shows |
|---|---|
| [dashboard-docker-4200.png](containerized-deployment/dashboard-docker-4200.png) | Angular served from the container |
| [predict-fraud-sample.png](containerized-deployment/predict-fraud-sample.png) | Browser → Angular → Flask container prediction (Novelty 2) |
| [predict-legitimate-sample.png](containerized-deployment/predict-legitimate-sample.png) | Legitimate sample approved |
| [drift-monitor.png](containerized-deployment/drift-monitor.png) | Novelty 1 drift recalibration served from the container |

## Issues met and how they were resolved

| Issue | Resolution |
|---|---|
| Flask listened on `127.0.0.1`, unreachable through the published port | `FLASK_HOST=0.0.0.0` set in the image, local default unchanged |
| API reads `data/stream_demo.csv` and `docs/novelty_summary.json` outside `backend/` | Backend build context is the repo root; root `.dockerignore` keeps it small (no 163 MB dataset, no frontend) |
| Manual uses `python:3.11-slim` | Project pins numpy 2.5 / pandas 3.1 / scikit-learn 1.9.1 (the version the models were saved with), which need Python ≥ 3.12, so `python:3.12-slim` is used |
| `.pkl` files in the repo root are Git LFS pointers | The API uses `backend/models/*.joblib` bundles, which are normal files, so the image needs no LFS |
| Service name `backend` is not resolvable from the browser | Browser calls `/api` on its own origin; the Angular dev server (inside Docker) proxies to `backend:5000` |
| Port 5000 already allocated | Lab 11 containers use 5000 too; remove them before `docker compose up` |
| Hello app: Angular 22 SSR returned 400 `Header "host" ... is not allowed` inside Docker | `allowedHosts` in `angular.json` + `NG_ALLOWED_HOSTS` in `examples/angular-flask-starter/compose.yaml` |
| Docker Desktop engine never started (beta Docker VMM) | Switched to the WSL 2 engine |
| Frontend started before Flask finished loading models | Backend `HEALTHCHECK` + `depends_on: condition: service_healthy` |

## Research-paper subsection (paste and adapt)

> **Reproducibility and deployment.** The system is split into an Angular 22 single-page dashboard and a Flask 3.1 REST API that serves the scikit-learn 1.9.1 Logistic Regression and Random Forest pipelines and the two novelty modules (drift-aware threshold adaptation and uncertainty-aware three-way decisions). Each tier is packaged as a Docker image (`python:3.12-slim` and `node:26-alpine`), and Docker Compose starts both on a shared network, with the backend health-checked before the frontend starts. The frontend reaches the API through a same-origin `/api` proxy. All code, trained model bundles, container definitions and the CI workflow are versioned in one public GitHub repository. A GitHub Actions workflow runs on every push and pull request: it builds both images on a clean hosted Ubuntu runner, starts the stack, sends a health check and a prediction request through both the API and the frontend proxy, and runs 18 unit and API tests inside the backend container. A green run shows that the images build and the API answers on a clean machine. It is not evidence of model accuracy, production readiness, or continuous deployment: the stack uses the Angular and Flask development servers and is not publicly hosted (only the static UI is on GitHub Pages).
