# Bank Account Fraud Detection

[![CI](https://github.com/232041-bit/fraud-detection-ml-pipeline/actions/workflows/ci.yml/badge.svg)](https://github.com/232041-bit/fraud-detection-ml-pipeline/actions/workflows/ci.yml)
[![Docker Build](https://github.com/232041-bit/fraud-detection-ml-pipeline/actions/workflows/docker-build.yml/badge.svg)](https://github.com/232041-bit/fraud-detection-ml-pipeline/actions/workflows/docker-build.yml)
[![Docker Hub](https://img.shields.io/badge/Docker%20Hub-amna088-2496ED?logo=docker&logoColor=white)](https://hub.docker.com/u/amna088)

Fraud detection for bank account opening applications, trained on the **Bank Account Fraud (BAF) dataset** (NeurIPS 2022, 1,000,000 synthetic applications, 31 input features).
Two scikit-learn models, **Logistic Regression** and **Random Forest**, are served through a **Flask REST API** and used from an **Angular** dashboard. The project extends the baseline with two research contributions: **drift-aware threshold adaptation** and **uncertainty-aware three-way decisions**.

![Dashboard](docs/images/dashboard-predict.png)

## Features

- **Two baseline models**: Logistic Regression and Random Forest in fitted scikit-learn pipelines (imputation, scaling, one-hot encoding), each with its decision threshold set for a 5 % false-positive rate.
- **Drift-aware detection**: PSI and KS monitoring of the input features and the model score, delayed-label feedback, quantile recalibration of the threshold, and optional per-age-group (fair) thresholds.
- **Uncertainty-aware decisions**: deep ensemble, MC dropout and tree disagreement give predictive entropy and mutual information. Each case gets **APPROVE**, **MANUAL_REVIEW** or **FLAG_FRAUD**.
- **REST API** with prediction, drift-monitoring and experiment-summary endpoints.
- **Angular dashboard** with three tabs: Predict, Drift monitor and Research results.
- **Docker and Docker Compose** for one-command startup, and **GitHub Actions** for tests and image builds.

## Results

Evaluated on the unseen months 6–7 of BAF.

| Model | ROC-AUC | Recall at 5 % FPR | Predictive equality (age) |
|---|---|---|---|
| Random Forest | 0.870 | 0.468 | 0.378 |
| Logistic Regression | 0.865 | 0.462 | 0.397 |

| Contribution | Result |
|---|---|
| Drift-aware threshold | mean \|FPR − 5 %\| 2.41 % → 0.77 %; batches within ±1 pp 0 % → 80 %; predictive equality (age) 0.39 → 0.91 |
| Uncertainty-aware decisions | automated errors −41 % (Random Forest), −31 % (MC dropout), −20 % (deep ensemble) at a 4–7 % review rate |

Method, equations and full tables: **[docs/novelties.md](docs/novelties.md)**.

## Architecture

```
 Browser ──► Angular dashboard (:4200) ──/api/*──► Flask API (:5000) ──► model_bundle.joblib    (LR, RF)
                                                                    └─► novelty_bundle.joblib  (deep ensemble, MC dropout)
```

In development and in Docker, the Angular dev server proxies `/api/*` to Flask (`proxy.conf.json` locally, `proxy.docker.json` in Compose, where the target is the `backend` service).

## Tech stack

| Layer | Technology |
|---|---|
| Machine learning | Python 3.12, scikit-learn 1.9.1, pandas, NumPy |
| Backend | Flask 3.1, Flask-CORS |
| Frontend | Angular 22, TypeScript |
| Containers | Docker, Docker Compose |
| CI | GitHub Actions |

## Project structure

```
├── backend/                 Flask API, novelty modules, trained model bundles, tests
│   ├── app.py
│   ├── novelties/           drift.py, uncertainty.py
│   ├── models/              model_bundle.joblib, novelty_bundle.joblib, *.pkl
│   ├── experiments/         run_experiments.py (reproduces all tables and figures)
│   └── tests/
├── frontend/                Angular dashboard
├── training/                baseline training scripts (Logistic Regression, Random Forest)
├── data/                    BAF dataset (Git LFS) and small sample files
├── docs/                    method write-up, metrics, figures, screenshots, reports
├── examples/                standalone Docker examples (Flask demo, Angular + Flask starter)
├── scripts/                 helper scripts
├── compose.yaml
└── .github/workflows/       ci.yml, docker-build.yml, pages.yml
```

## Getting started

### Option 1: Docker (recommended)

```powershell
docker compose up --build -d
docker compose ps
```

| Service | URL |
|---|---|
| Dashboard | http://localhost:4200 |
| API | http://localhost:5000/health |

Stop and remove the containers with `docker compose down`, or add `--rmi all` to also remove the images.

Prebuilt images are on Docker Hub: [`amna088/fraud-detection-backend`](https://hub.docker.com/r/amna088/fraud-detection-backend) and [`amna088/fraud-detection-frontend`](https://hub.docker.com/r/amna088/fraud-detection-frontend).

### Option 2: Run locally

Requires Python 3.12 and Node.js 24.

```powershell
py -3.12 -m venv .venv
.\.venv\Scripts\Activate.ps1
python -m pip install -r backend\requirements.txt
python backend\app.py
```

In a second terminal:

```powershell
cd frontend
npm ci
npx ng serve --proxy-config proxy.conf.json
```

Then open http://localhost:4200.

## API

| Method | Endpoint | Description |
|---|---|---|
| GET | `/health` | Service status, loaded models and feature count |
| POST | `/predict?model=random_forest\|logistic_regression\|deep_ensemble\|mc_dropout&fair=0\|1` | Fraud probability, decision, uncertainty and the adaptive threshold used |
| POST | `/drift/batch?model=&fair=` | Body `{"records": [...], "labels": [...]}`. Returns a PSI/KS drift report and recalibrates the threshold when needed |
| GET | `/drift/status?model=` | Current threshold state and history |
| POST | `/drift/reset?model=` | Restore the calibrated threshold |
| GET | `/drift/demo-batch?month=0..7` | Labelled demo batch for the dashboard |
| GET | `/novelty/summary` | Compact experiment results |

Example:

```powershell
Invoke-RestMethod -Method Post -ContentType "application/json" -InFile backend\test_payload.json "http://localhost:5000/predict?model=random_forest"
```

## Tests

```powershell
python -m pytest -q backend\tests
cd frontend ; npm run build
```

## Retraining

The trained artifacts are committed. To reproduce them:

```powershell
git lfs pull                                          # downloads data/FraudDetection_Dataset.csv
python training\train_random_forest.py
python training\train_logistic_regression.py
python -m pip install -r backend\requirements-research.txt
python backend\train_novelties.py
python backend\experiments\run_experiments.py         # docs/novelty_results.json, docs/figures/
```

## CI/CD

| Workflow | What it does |
|---|---|
| [`ci.yml`](.github/workflows/ci.yml) | Backend tests (pytest) and the Angular production build |
| [`docker-build.yml`](.github/workflows/docker-build.yml) | Builds both images, starts the Compose stack, smoke-tests the API and the proxy, runs the tests inside the container, builds the examples, and publishes images to GHCR on `main` |
| [`pages.yml`](.github/workflows/pages.yml) | Deploys the static dashboard to GitHub Pages |

## Documentation

- [docs/novelties.md](docs/novelties.md): research contributions, method and results
- [docs/reports/](docs/reports/): containerization and deployment reports with verification evidence
- [examples/](examples/): standalone Docker examples

## Live demo

The static dashboard is on **[GitHub Pages](https://232041-bit.github.io/fraud-detection-ml-pipeline/)**. Only the Research results tab works there, because the prediction API is not publicly hosted.

## Disclaimer

Research prototype trained on synthetic data. Not intended for real financial decisions.

## Author

**Amna Arshad**, BS Software Engineering, Air University
