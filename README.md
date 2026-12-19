# Bank Account Fraud Detection: Multi-Technology DevOps & Reproducible Research Platform

[![Backend CI (PHP)](https://github.com/232041-bit/fraud-detection-ml-pipeline/actions/workflows/backend-ci.yml/badge.svg)](https://github.com/232041-bit/fraud-detection-ml-pipeline/actions/workflows/backend-ci.yml)
[![Frontend CI (Angular)](https://github.com/232041-bit/fraud-detection-ml-pipeline/actions/workflows/frontend-ci.yml/badge.svg)](https://github.com/232041-bit/fraud-detection-ml-pipeline/actions/workflows/frontend-ci.yml)
[![Integration & E2E](https://github.com/232041-bit/fraud-detection-ml-pipeline/actions/workflows/integration-e2e.yml/badge.svg)](https://github.com/232041-bit/fraud-detection-ml-pipeline/actions/workflows/integration-e2e.yml)

> DevOps Lab, BSSE Semester VII (Fall 2026): End-to-End Multi-Technology DevOps & Reproducible Research Capstone
> **Author:** Amna Arshad (232041), BS Software Engineering, Air University

An **Angular** dashboard talks to a **PHP 8.3 REST backend** (users and sessions, model catalog, prediction records, request orchestration). The PHP backend calls an internal **Python/Flask research inference microservice** that serves the semester research models over the Docker network. All three tiers run as separate containers with **Docker Compose**. They are tested by **three GitHub Actions pipelines**, deployed to **AWS EC2**, and configured with **Ansible**. The research is written up as an **IEEE LaTeX manuscript** in [`paper/`](paper/).

![Dashboard](docs/images/dashboard-predict.png)

---

## 1. Research contribution & dataset

| Item | Details |
|---|---|
| Title | *Drift-Aware and Uncertainty-Aware Fraud Detection for Bank Account Opening, Deployed as a Reproducible Multi-Service Platform* |
| Problem | Detect fraudulent bank-account applications under a 5 % false-positive-rate business constraint, when data drifts over time and some cases are too uncertain to automate |
| Baseline paper | Nasif, Jahin & Mridha, *Reinforcement-Guided Hyper-Heuristic Hyperparameter Optimization for Fair and Explainable Spiking Neural Network-Based Financial Fraud Detection*, Knowledge-Based Systems (2026) |
| Novelty 1 | **Drift-aware threshold adaptation**: PSI/KS monitoring of features and score, delayed-label feedback, quantile recalibration of the 5 %-FPR threshold, optional per-age-group (fair) thresholds |
| Novelty 2 | **Uncertainty-aware three-way decisions**: deep ensemble, MC dropout and tree disagreement give predictive entropy and mutual information. Each case gets **APPROVE / MANUAL_REVIEW / FLAG_FRAUD** |
| Dataset | Bank Account Fraud (BAF) base, NeurIPS 2022: 1,000,000 synthetic applications, 31 inputs, 8 months. See [`dataset/DATA_DICTIONARY.md`](dataset/DATA_DICTIONARY.md) |

**Results (unseen months 6–7)**

| Model | ROC-AUC | Recall at 5 % FPR | Predictive equality (age) |
|---|---|---|---|
| Random Forest | 0.870 | 0.468 | 0.378 |
| Logistic Regression | 0.865 | 0.462 | 0.397 |

| Contribution | Result |
|---|---|
| Drift-aware threshold | mean \|FPR − 5 %\| 2.41 % → 0.77 %; batches within ±1 pp 0 % → 80 %; predictive equality (age) 0.39 → 0.91 |
| Uncertainty-aware decisions | automated errors −41 % (Random Forest), −31 % (MC dropout), −20 % (deep ensemble) at a 4–7 % review rate |

Method, equations and full tables: [docs/novelties.md](docs/novelties.md).

## 2. Multi-technology architecture

```
                         ┌────────────────────── Docker bridge network "fraudnet" ──────────────────────┐
 Browser ──HTTP :80──▶   │  frontend (nginx 1.29)          backend-php (PHP 8.3 + Apache)     ml-service      │
                         │  Angular 22 SPA      ──/api/*──▶ :8080 REST API  ──HTTP JSON──▶  (Python 3.12   │
 curl/Postman ─:8080──▶  │  reverse proxy                   auth, sessions,  (cURL)          Flask 3.1,      │
                         │                                  catalog, records                 scikit-learn)   │
                         │                                  SQLite volume php-data            :5000 internal │
                         └─────────────────────────────────────────────────────────────────────────────────┘
 git push ─▶ GitHub ─▶ backend-ci.yml │ frontend-ci.yml │ integration-e2e.yml (Compose + E2E + Ansible) ─▶ deploy job ─▶ AWS EC2
```

| Tier | Folder | Responsibility |
|---|---|---|
| Frontend | [`frontend/`](frontend/) | Angular dashboard: Predict, My records, Model catalog, Drift monitor, Research results. nginx serves it and proxies `/api/*` to `backend-php` |
| PHP backend (mandatory) | [`backend-php/`](backend-php/) | Composer project. Registration/login with `password_hash` and bearer-token sessions, model catalog, input validation against the 31-feature schema, prediction records (list, detail, review status, delete), CORS, orchestration of the ML service |
| ML service | [`ml-service/`](ml-service/) | Flask inference service with the LR/RF pipelines and both novelties. Only reachable inside the Docker network (not published) |
| Dataset | [`dataset/`](dataset/) | BAF CSV (Git LFS), samples, data dictionary |
| Ansible | [`ansible/`](ansible/) | `inventory.ini` + `install_monitoring.yml` (community.docker connection) |
| Paper | [`paper/`](paper/) | IEEE LaTeX source + compiled `Journal_Manuscript.pdf` |

**Request flow for a prediction:** Angular `POST /api/predict?model=random_forest` → nginx → PHP `PredictionController` validates the 31 features (`FeatureValidator`). It calls `http://ml-service:5000/predict` with `CurlMlClient` and stores the result in `records` for the signed-in analyst. It then returns the model output plus `record_id`.

### PHP REST API

| Method | Endpoint | Auth | Description |
|---|---|---|---|
| GET | `/api/health` | – | PHP, database and ML-service status |
| POST | `/api/auth/register` | – | `{username, email, password}` → user + token (201) |
| POST | `/api/auth/login` | – | `{username, password}` → user + token |
| GET | `/api/auth/me` | Bearer | Current user |
| POST | `/api/auth/logout` | Bearer | Revoke the token |
| GET | `/api/models`, `/api/models/{id}` | – | Model catalog with metrics and thresholds |
| GET | `/api/schema` | – | Feature names, categories, ranges |
| POST | `/api/predict?model=&fair=` | optional | Validate → ML service → store record when signed in |
| GET | `/api/records?decision=&limit=&offset=` | Bearer | List of the analyst's records |
| GET | `/api/records/stats` | Bearer | Counts by decision |
| GET | `/api/records/{id}` | Bearer | Detail with submitted input and full model result |
| POST | `/api/records/{id}/status` | Bearer | `open / confirmed_fraud / confirmed_legit / closed` |
| DELETE | `/api/records/{id}` | Bearer | Delete a record |
| GET/POST | `/api/drift/status`, `/api/drift/batch`, `/api/drift/reset`, `/api/drift/demo-batch`, `/api/novelty/summary` | – | Research endpoints forwarded to the ML service |

CORS: allowed origins come from `CORS_ALLOWED_ORIGINS` in `.env`. Preflight `OPTIONS` returns 204 with `Access-Control-Allow-*` headers.

## 3. Local & Docker Compose guide

### Docker Compose (one command)

```powershell
git clone https://github.com/232041-bit/fraud-detection-ml-pipeline.git
cd fraud-detection-ml-pipeline
copy .env.example .env          # Linux/macOS: cp .env.example .env
docker compose up -d --build
docker compose ps
```

| Service | Container | URL |
|---|---|---|
| Angular UI + `/api` proxy | `fraud-frontend` | http://localhost |
| PHP API | `fraud-backend-php` | http://localhost:8080/api/health |
| ML service | `fraud-ml-service` | internal only: `http://ml-service:5000` |

Images are tagged with a semantic version from `.env` (`IMAGE_TAG=v1.0.0`) and with `latest`: `amna088/fraud-frontend`, `amna088/fraud-backend-php`, `amna088/fraud-ml-service`.

Environment variables (`.env.example`): `IMAGE_NAMESPACE`, `IMAGE_TAG`, `FRONTEND_PORT`, `BACKEND_PORT`, `APP_ENV`, `APP_VERSION`, `ML_SERVICE_URL`, `ML_TIMEOUT_SECONDS`, `DB_PATH`, `TOKEN_TTL_HOURS`, `CORS_ALLOWED_ORIGINS`, `MODEL_DIR`. No secrets are hard-coded and `.env` is git-ignored.

Stop with `docker compose down` (add `-v` to delete the SQLite volume).

### Without Docker (development)

```powershell
# 1) ML service
py -3.12 -m venv .venv ; .\.venv\Scripts\Activate.ps1
pip install -r ml-service\requirements.txt
python ml-service\app.py                                   # :5000

# 2) PHP backend (PHP 8.2+ with pdo_sqlite and curl)
cd backend-php ; composer install
$env:ML_SERVICE_URL="http://127.0.0.1:5000"; php -S 127.0.0.1:8080 -t public   # :8080

# 3) Angular
cd frontend ; npm ci ; npx ng serve --proxy-config proxy.conf.json             # :4200
```

### Tests

```powershell
cd backend-php ; composer lint ; vendor/bin/phpstan analyse ; vendor/bin/phpunit --testsuite unit,integration
cd frontend    ; npm run lint ; npm test -- --watch=false ; npx ng build
python -m pytest -q ml-service\tests
# against the running stack:
bash scripts/e2e-smoke.sh                                   # 28 curl assertions
cd backend-php ; $env:E2E_BASE_URL="http://localhost"; vendor/bin/phpunit --testsuite e2e
```

## 4. Decoupled & combined CI/CD

| # | Workflow | Trigger | Steps |
|---|---|---|---|
| 1 | [`backend-ci.yml`](.github/workflows/backend-ci.yml) | only `backend-php/**` changes | checkout → setup PHP 8.3 → `composer validate` → `composer install` → `php -l` → PHPStan level 6 → PHPUnit (unit + integration, JUnit) → package + **upload artifact** → Docker image build |
| 2 | [`frontend-ci.yml`](.github/workflows/frontend-ci.yml) | only `frontend/**` changes | checkout → Node 24 → `npm ci` → **ESLint** (angular-eslint) → `tsc --noEmit` → Vitest unit tests → production build → upload `angular-dist` → Docker image build |
| 3 | [`integration-e2e.yml`](.github/workflows/integration-e2e.yml) | every push/PR to `main`/`develop` | `.env` from template → `docker compose up -d --build --wait` → tag `v1.0.0` + `latest` → **curl E2E (28 assertions)** → **PHPUnit E2E** against the live stack → pytest inside `ml-service` → **Ansible playbook ×2 (idempotency check)** → logs artifact → **deploy job (needs e2e)** to EC2 |

**Failure isolation:** pipelines 1 and 2 use `paths:` filters and separate concurrency groups. A PHP failure is reported only in *Backend CI (PHP)* and never runs or marks the frontend pipeline. **Quality gate:** `deploy` has `needs: e2e`, so any failed E2E assertion blocks deployment.

Branching: `main` (release), `develop` (integration), `feature/*` (e.g. `feature/php-backend`).

Evidence (green runs, logs, screenshots): [`docs/evidence/`](docs/evidence/)

## 5. AWS EC2 & Ansible proof-of-work

Full step-by-step report: [`docs/reports/capstone-devops-report.md`](docs/reports/capstone-devops-report.md). Evidence: [`docs/evidence/`](docs/evidence/).

| Item | Value |
|---|---|
| Live app | **http://16.176.149.145** (PHP API: http://16.176.149.145:8080/api/health) |
| Instance | t3.small, Ubuntu 24.04 LTS, 20 GiB gp3, ap-southeast-2 (Sydney), key pair `fraud-ec2-key`. Details: [docs/evidence/aws-ec2.md](docs/evidence/aws-ec2.md) |
| Results | cold start 120 s · 28/28 E2E assertions on the public IP · Ansible run 1 `changed=1`, run 2 `changed=0` |
| Security Group inbound | 22/tcp (SSH), 80/tcp (HTTP), 443/tcp (HTTPS), 8080/tcp (PHP API) only |
| Deploy | `git clone` → `cp .env.example .env` → `docker compose up -d --build --wait` |

### Ansible

```bash
cd ansible
ansible-galaxy collection install community.docker
ansible-playbook -i inventory.ini install_monitoring.yml   # run 1: changed=1 on each container
ansible-playbook -i inventory.ini install_monitoring.yml   # run 2: changed=0 (idempotent)
```

The inventory targets the three running containers through the `community.docker.docker` connection plugin. The playbook detects `apt`/`apk`, installs **htop, curl, net-tools, procps** only when a binary is missing, and verifies each tool runs.

## 6. Research manuscript

- Compiled PDF: **[paper/Journal_Manuscript.pdf](paper/Journal_Manuscript.pdf)**
- LaTeX source (IEEEtran journal template, Overleaf-ready): [`paper/main.tex`](paper/main.tex), [`paper/references.bib`](paper/references.bib), [`paper/figures/`](paper/figures/)
- Target journal: *IEEE Access* (IEEEtran `journal` class), section "System Architecture, DevOps Pipeline & Reproducibility"

## Repository layout

```
├── backend-php/          PHP 8.3 API (Composer, PHPUnit, PHPStan, Dockerfile, .dockerignore)
├── ml-service/           Python/Flask ML inference microservice + research novelties + pytest
├── frontend/             Angular 22 UI (Dockerfile, nginx config, ESLint, Vitest specs)
├── dataset/              BAF dataset (Git LFS), samples, DATA_DICTIONARY.md
├── training/             baseline training / preprocessing scripts
├── ansible/              inventory.ini, install_monitoring.yml, ansible.cfg
├── paper/                IEEE LaTeX manuscript + Journal_Manuscript.pdf
├── scripts/              e2e-smoke.sh, start-stack.ps1
├── docs/                 method write-up, metrics, figures, reports, evidence
├── .github/workflows/    backend-ci.yml, frontend-ci.yml, integration-e2e.yml, pages.yml
├── compose.yaml
└── .env.example
```

## Disclaimer

Research prototype trained on synthetic data. Not intended for real financial decisions.
