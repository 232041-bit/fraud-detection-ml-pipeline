# End-to-End Multi-Technology DevOps & Reproducible Research Capstone

> Coursework: DevOps Lab (Fall 2026), BSSE Semester VII, Capstone Project (PHP + Angular, GitHub Actions, Docker, AWS, Ansible)

**Author:** Amna Arshad (232041) · **Project:** Bank Account Fraud Detection (Logistic Regression + Random Forest, with drift-aware and uncertainty-aware novelties)
**Repository:** https://github.com/232041-bit/fraud-detection-ml-pipeline · **Live app (AWS EC2):** http://16.176.149.145
**Manuscript:** [paper/Journal_Manuscript.pdf](../../paper/Journal_Manuscript.pdf)

## Links

| What | Link |
|---|---|
| GitHub repository (monorepo: PHP, Angular, ML service, dataset, Ansible, paper) | https://github.com/232041-bit/fraud-detection-ml-pipeline |
| Pipeline 1: Backend CI (PHP) | https://github.com/232041-bit/fraud-detection-ml-pipeline/actions/workflows/backend-ci.yml |
| Pipeline 2: Frontend CI (Angular) | https://github.com/232041-bit/fraud-detection-ml-pipeline/actions/workflows/frontend-ci.yml |
| Pipeline 3: Integration & E2E quality gate | https://github.com/232041-bit/fraud-detection-ml-pipeline/actions/workflows/integration-e2e.yml |
| Live web interface on EC2 | http://16.176.149.145 |
| Live PHP API on EC2 | http://16.176.149.145:8080/api/health |
| Journal manuscript (PDF + LaTeX source) | [paper/](../../paper/) |

## Requirements checklist

| Module | Requirement | What was done | Evidence |
|---|---|---|---|
| 1 | Repository governance, dataset hosting | One monorepo in the required layout: `backend-php/`, `ml-service/`, `frontend/`, `dataset/`, `ansible/`, `paper/`, `.github/workflows/`, `compose.yaml`, `.env.example`. The 163 MB BAF CSV is in Git LFS, with samples and a data dictionary | [dataset/DATA_DICTIONARY.md](../../dataset/DATA_DICTIONARY.md) |
| 1 | Branching (main, develop, feature/*) | `feature/php-backend` → `develop` → `main` | `git branch -a`, GitHub branches page |
| 1 | Independent PHP backend CI | `backend-ci.yml`, path filter `backend-php/**`: setup PHP 8.3, `composer validate`, `composer install`, `php -l`, PHPStan level 6, PHPUnit (17 tests, 64 assertions), artifact upload, image build | [ci-green-runs.png](../evidence/ci-green-runs.png) |
| 1 | Independent frontend CI | `frontend-ci.yml`, path filter `frontend/**`: Node 24, `npm ci`, angular-eslint, `tsc --noEmit`, Vitest (8 tests), production build, artifact upload, image build | [ci-green-runs.png](../evidence/ci-green-runs.png) |
| 1 | Strict failure isolation | First backend run failed (`composer validate --strict`) while the frontend run stayed green and separate. Fixed in the next commit | [ci-runs.txt](../evidence/ci-runs.txt) |
| 2 | Independent Dockerfiles + `.dockerignore` | `backend-php/Dockerfile` (Composer stage → `php:8.3-apache`), `frontend/Dockerfile` (Node build → `nginx:1.29-alpine`), `ml-service/Dockerfile` (`python:3.12-slim`); each with `.dockerignore` (vendor, node_modules, venv, caches, `.env`, raw CSV) | files in repo |
| 2 | Semantic tags, `.env` configuration | `amna088/fraud-{frontend,backend-php,ml-service}:v1.0.0` and `:latest`; all runtime settings from `.env` (`.env.example` documented) | `docker images` in [ec2-terminal-log.txt](../evidence/ec2-terminal-log.txt) |
| 2 | Single-command Compose, bridge network | `compose.yaml`: 3 services on bridge network `fraudnet`, healthchecks, `depends_on: service_healthy`, volume `php-data`. Started with `docker compose up -d --build` | `docker compose ps` in [ec2-terminal-log.txt](../evidence/ec2-terminal-log.txt) |
| 3 | REST API + CORS across containers | nginx proxies `/api/*` to `backend-php:8080`. PHP calls `ml-service:5000` with cURL. CORS for origins listed in `CORS_ALLOWED_ORIGINS`, preflight 204 | E2E log: "CORS preflight allows …" |
| 3 | E2E user & research flows | Register, login, catalog list/detail, prediction with 4 research models, record list/detail/status, auth checks, drift-aware threshold update, logout | [e2e-local-log.txt](../evidence/e2e-local-log.txt), [e2e-ec2-log.txt](../evidence/e2e-ec2-log.txt) |
| 3 | Combined E2E pipeline gates deploy | `integration-e2e.yml`: Compose up → 28 curl assertions → PHPUnit E2E → pytest in container → Ansible ×2 → `deploy` job with `needs: e2e` | [ci-green-runs.png](../evidence/ci-green-runs.png) |
| 4 | EC2 provisioning, SSH key pair, Docker | t3.small, Ubuntu 24.04 LTS, 20 GiB gp3, ap-southeast-2 (Sydney), `i-078d2ebb822a2c0d1`; ed25519 key pair `fraud-ec2-key`; Docker Engine + Compose plugin installed by [scripts/ec2-user-data.sh](../../scripts/ec2-user-data.sh) | [aws-ec2.md](../evidence/aws-ec2.md) |
| 4 | Least-privilege Security Group | `fraud-platform-sg`: inbound 22, 80, 443, 8080 only. ML service port 5000 not published | [aws-ec2.md](../evidence/aws-ec2.md) |
| 4 | Public internet verification | UI, PHP API and predictions reachable on the EC2 public IPv4 | [aws-live-dashboard.jpg](../evidence/aws-live-dashboard.jpg) |
| 5 | Ansible across all containers | `ansible/inventory.ini` (community.docker.docker connection), `ansible/install_monitoring.yml` (htop, curl, net-tools, procps), idempotent (run 2 `changed=0`) | [ansible-ec2-log.txt](../evidence/ansible-ec2-log.txt) |
| 5 | LaTeX journal manuscript | IEEEtran journal template (IEEE Access), with the section *System Architecture, DevOps Pipeline & Reproducibility*. Source and compiled PDF are in `paper/` | [paper/Journal_Manuscript.pdf](../../paper/Journal_Manuscript.pdf) |

## Architecture

```
                         ┌────────────────────── Docker bridge network "fraudnet" (AWS EC2 host) ──────────────────────┐
 Browser ──HTTP :80──▶   │  frontend (nginx:1.29-alpine)     backend-php (php:8.3-apache)        ml-service (python:3.12)   │
                         │  Angular 22 SPA      ──/api/*──▶  :8080 REST API      ──cURL JSON──▶   Flask 3.1 :5000           │
 curl/Postman ─:8080──▶  │  proxy → backend-php:8080         auth · sessions ·                    LR / RF / deep ensemble / │
                         │                                   catalog · records (SQLite)           MC dropout + novelties     │
                         └─────────────────────────────────────────────────────────────────────────────────────────────┘
 git push ─▶ GitHub ─▶ backend-ci.yml | frontend-ci.yml | integration-e2e.yml (Compose → E2E → Ansible) ─▶ deploy (needs e2e) ─▶ EC2
```

The browser only talks to nginx on port 80. nginx serves the Angular bundle and forwards `/api/*` to the PHP container by its service name. The PHP backend owns all business logic (users, sessions, records, validation) and calls the research model over the internal network. The ML container has no published port, so it is not reachable from the internet.

## Files added or changed

| File | Purpose |
|---|---|
| `backend-php/composer.json`, `composer.lock` | PHP 8.2+ project, PSR-4 autoload, dev tools PHPUnit 11 and PHPStan 2 |
| `backend-php/src/Application.php` | Router + controllers wiring, CORS, error handling |
| `backend-php/src/Controller/*` | Health, Auth (register/login/me/logout), Catalog, Prediction (orchestration), Record (list/detail/status/delete), MlProxy (drift endpoints) |
| `backend-php/src/Service/*` | `AuthService` (password_hash, SHA-256-hashed bearer tokens), `FeatureValidator` (31-feature schema), `CurlMlClient` |
| `backend-php/src/Repository/*`, `Database.php` | SQLite tables `users`, `sessions`, `records` |
| `backend-php/tests/{Unit,Integration,E2E}` | 17 unit/integration tests + live-stack E2E suite |
| `backend-php/Dockerfile`, `.dockerignore` | Two-stage image, Apache on 8080, `Authorization` header passed to PHP, healthcheck |
| `ml-service/` (was `backend/`) | Flask research service; `MODEL_DIR` from env; Dockerfile now `ml-service/Dockerfile` |
| `dataset/` (was `data/`) | BAF dataset (LFS) + `DATA_DICTIONARY.md` |
| `frontend/src/app/backend.service.ts` | PHP API client + bearer-token interceptor |
| `frontend/src/app/app.{ts,html}` | Login/register, My records, Model catalog tabs; static mode only on github.io |
| `frontend/Dockerfile`, `nginx/default.conf.template` | Production bundle served by nginx, `/api` reverse proxy |
| `frontend/eslint.config.js`, `*.spec.ts` | angular-eslint, Vitest unit tests |
| `compose.yaml`, `.env.example` | Three-service orchestration on `fraudnet` |
| `.github/workflows/backend-ci.yml`, `frontend-ci.yml`, `integration-e2e.yml`, `paper.yml` | Pipelines 1–3 and LaTeX build. The Lab 13 `ci.yml` and `docker-build.yml` were replaced |
| `scripts/e2e-smoke.sh` | 28 curl E2E assertions |
| `scripts/ec2-user-data.sh` | EC2 bootstrap: swap, Docker, Compose, Ansible, clone, `compose up` |
| `ansible/inventory.ini`, `install_monitoring.yml`, `ansible.cfg` | Container configuration management |
| `paper/main.tex`, `references.bib`, `figures/` | IEEE manuscript |

## Run it

```powershell
copy .env.example .env
docker compose up -d --build
docker compose ps
# UI: http://localhost     PHP API: http://localhost:8080/api/health
bash scripts/e2e-smoke.sh
cd ansible ; ansible-playbook -i inventory.ini install_monitoring.yml
docker compose down
```

## Verification results

### Local laptop (Windows 11, Docker Desktop 4.102.0, WSL 2)

```
docker compose ps
NAME                IMAGE                                SERVICE       STATUS                    PORTS
fraud-backend-php   amna088/fraud-backend-php:v1.0.0     backend-php   Up (healthy)              0.0.0.0:8080->8080/tcp
fraud-frontend      amna088/fraud-frontend:v1.0.0        frontend      Up (healthy)              0.0.0.0:80->80/tcp
fraud-ml-service    amna088/fraud-ml-service:v1.0.0      ml-service    Up (healthy)              5000/tcp

composer lint / phpstan analyse (level 6)    -> No syntax errors / [OK] No errors
phpunit --testsuite unit,integration         -> OK (17 tests, 64 assertions)
npm run lint / ng test / ng build            -> 0 errors / 8 passed / bundle 349 kB
scripts/e2e-smoke.sh                         -> 28 E2E assertions passed
```

### GitHub Actions

| Workflow | Branch / commit | Result | Duration |
|---|---|---|---|
| Backend CI (PHP) #1 | feature/php-backend `21a8cc9` | **failure** at *Validate composer.json*. Only this pipeline was marked failed (isolation) | 16 s |
| Frontend CI (Angular) #1 | feature/php-backend `21a8cc9` | success (lint, type check, 8 tests, build, image) | 1 min 59 s |
| Integration & E2E #1 | develop `21a8cc9` | success | 1 min 49 s |
| Backend CI (PHP) #2, #3 | feature/php-backend, develop `73b2e82` | success (php -l, PHPStan, 17 PHPUnit tests, artifact, image) | 55–60 s |
| Integration & E2E #2 | develop `73b2e82` | success | 2 min 05 s |
| Paper (LaTeX build) | feature/php-backend `29e7f72` | success, committed `Journal_Manuscript.pdf` | 1 min 57 s |
| Integration & E2E #4 | **main** `a749a4c` | success: E2E gate passed → deploy job ran | 2 min 04 s |

Full list with links: [ci-runs.txt](../evidence/ci-runs.txt).

![Backend CI](../evidence/ci-backend-green.jpg)

![Frontend CI](../evidence/ci-frontend-green.jpg)

![Integration gate: deploy needs e2e](../evidence/ci-integration-e2e-gate.jpg)

### AWS EC2

Instance `i-078d2ebb822a2c0d1`, t3.small, Ubuntu 24.04.5 LTS, region ap-southeast-2 (Sydney). The free-plan account only allows its home region, so Sydney was used instead of Mumbai. Full details: [aws-ec2.md](../evidence/aws-ec2.md).

| Check | Result |
|---|---|
| Cold start `docker compose up -d --build --wait` (builds all 3 images) | 120 s |
| `docker compose ps` | 3 containers `healthy` on bridge network `fraudnet` |
| Image sizes (ml / php / frontend) | 754 MB / 713 MB / 93.1 MB, tagged `v1.0.0` and `latest` |
| E2E smoke test against the public IP | 28/28 assertions passed ([e2e-ec2-log.txt](../evidence/e2e-ec2-log.txt)) |
| `GET /api/health` from the laptop in Pakistan | median 0.75 s over 10 requests (mostly network round trip to Sydney) |
| Port 5000 (ML service) from the internet | not reachable, as intended |
| Ansible on EC2 run 1 / run 2 | `changed=1` / `changed=0` on all 3 containers ([ansible-ec2-log.txt](../evidence/ansible-ec2-log.txt)) |

```
$ docker compose ps
NAME                IMAGE                              STATUS                   PORTS
fraud-backend-php   amna088/fraud-backend-php:v1.0.0   Up 3 minutes (healthy)   0.0.0.0:8080->8080/tcp
fraud-frontend      amna088/fraud-frontend:v1.0.0      Up 3 minutes (healthy)   0.0.0.0:80->80/tcp
fraud-ml-service    amna088/fraud-ml-service:v1.0.0    Up 3 minutes (healthy)   5000/tcp
```

### Ansible

Run on GitHub Actions against the three live containers ([ansible-ci-log.txt](../evidence/ansible-ci-log.txt)):

```
Run 1  PLAY RECAP
fraud-backend-php : ok=5 changed=1 unreachable=0 failed=0
fraud-frontend    : ok=5 changed=1 unreachable=0 failed=0
fraud-ml-service  : ok=5 changed=1 unreachable=0 failed=0
  fraud-frontend (apk):    htop 3.4.1, curl 8.17.0, netstat /bin/netstat
  fraud-backend-php (apt): htop 3.4.1, curl 8.14.1, netstat /usr/bin/netstat
  fraud-ml-service (apt):  htop 3.4.1, curl 8.14.1, netstat /usr/bin/netstat

Run 2  PLAY RECAP (idempotency)
fraud-backend-php : ok=5 changed=0 unreachable=0 failed=0
fraud-frontend    : ok=5 changed=0 unreachable=0 failed=0
fraud-ml-service  : ok=5 changed=0 unreachable=0 failed=0
```

![Ansible run 2 idempotent](../evidence/ci-ansible-idempotent-run2.jpg)

## Screenshots

![Security group rules and instance details (AWS CloudShell)](../evidence/aws-cloudshell-sg-instance.jpg)

![EC2 instance summary](../evidence/aws-ec2-instance-summary.jpg)

![Live dashboard on EC2](../evidence/aws-live-dashboard.jpg)

![Live prediction on EC2: PHP backend to ML service](../evidence/aws-live-prediction.jpg)

![Ansible run 1 on GitHub Actions](../evidence/ci-ansible-run1.jpg)

## Live demo for the instructor

1. Open the live URL **http://16.176.149.145** → **My records** → *Register* a user → **Predict** → *Fraud sample* → *Run local prediction*. The result shows "Saved as record #N by the PHP backend".
2. **My records** → open the record → change status to `confirmed_fraud`.
3. **Model catalog** lists the 4 models served by PHP. **Drift monitor** → *Send batch* recalibrates the threshold (Novelty 1).
4. API from any terminal:

```powershell
curl.exe http://16.176.149.145:8080/api/health
curl.exe http://16.176.149.145/api/models
```

5. SSH and Ansible on the instance:

```powershell
ssh -i $HOME\.ssh\fraud-ec2-key ubuntu@16.176.149.145
cd fraud-detection-ml-pipeline ; docker compose ps
cd ansible ; ansible-playbook -i inventory.ini install_monitoring.yml
```

## Issues met and how they were resolved

| Issue | Resolution |
|---|---|
| Records were not saved behind Apache: `record_id` was `null` although the token was sent | Apache does not pass the `Authorization` header to PHP by default. Added `CGIPassAuth On` and `SetEnvIf Authorization` to the vhost, plus a `getallheaders()` fallback in `Request::fromGlobals()` |
| Angular showed "Static GitHub Pages demo" on every non-localhost host, so it would have been disabled on the EC2 IP | `deployedStatic` is now true only for `*.github.io` |
| `composer validate --strict` failed in Backend CI because of the `version` field | `--no-check-version`. The frontend pipeline was unaffected (failure isolation) |
| angular-eslint reported 17 errors in older code (`any` in research JSON, empty RxJS error handlers) | `no-explicit-any` set to warning, arrow functions allowed for `no-empty-function`, one false-positive label rule suppressed with a reason |
| Docker Desktop failed to start: stale `docker-secrets-engine\engine.sock` | Renamed the stale folder and restarted Docker Desktop |
| Docker Desktop stopped repeatedly and git checkout failed: the laptop's C: drive was full (0 MB free) | Removed generated build output (`backend-php/vendor`). Used `GIT_LFS_SKIP_SMUDGE=1` to avoid a second 163 MB dataset copy. Clean-machine builds run on GitHub Actions and EC2 |
| `container name "/fraud-frontend" is already in use` | Old Lab 13 containers removed before `docker compose up` |
| Ansible on the Alpine nginx image: no Python for normal modules | `raw` module with explicit `changed_when` markers. This keeps the playbook idempotent on Debian and Alpine images |
| LaTeX not installed locally (and no disk space for TeX Live) | `paper.yml` compiles the IEEEtran source on GitHub Actions and commits `Journal_Manuscript.pdf`. The same source compiles on Overleaf |
| EC2 console showed "Region Asia Pacific (Mumbai) unavailable": the free-plan account is tied to its home region | Deployed in ap-southeast-2 (Sydney). The bootstrap script is region-independent, so nothing else changed |
| Chrome would not open the plain-HTTP IP address | Checked the live site with curl and the Claude desktop browser; screenshots taken there |
