# Docker Fundamentals: Containerizing a Flask Microservice

> Coursework: DevOps (Fall 2026), Lab 11

**Author:** Amna Arshad (232041)
**Repository:** https://github.com/232041-bit/fraud-detection-ml-pipeline · **Folder:** [`examples/flask-docker-demo/`](../../examples/flask-docker-demo)

## Task status

| Task | Status | Evidence |
|---|---|---|
| 5.1 `docker --version`, `docker ps` | Done | [terminal-log.txt](docker-fundamentals/terminal-log.txt) |
| 6.1 `docker run hello-world` | Done | terminal_log.txt |
| 6.2 NGINX `-p 8080:80`, `docker ps`, `docker logs` | Done | [nginx-localhost-8080.png](docker-fundamentals/nginx-localhost-8080.png), terminal_log.txt |
| 6.3 stop / `ps -a` / rm / images | Done | terminal_log.txt |
| 7.1–7.3 `app.py`, `requirements.txt`, `Dockerfile`; build `flask-demo:v1`, run on 5000 | Done | [v1-localhost-5000.png](docker-fundamentals/v1-localhost-5000.png) |
| 8 Task A: `/info` endpoint (name, roll no., section, research title) | Done | [`examples/flask-docker-demo/app.py`](../../examples/flask-docker-demo/app.py) |
| 8 Task B: rebuild as `flask-demo:v2` (pip layer `CACHED`) | Done | terminal_log.txt (`#6 CACHED` on the `RUN pip install` step) |
| 8 Task C: v1 on 5000 and v2 on 5001 at the same time | Done | `docker ps` in terminal_log.txt |
| 8 Task D: verify `localhost:5000` and `localhost:5001/info` | Done | [v2-localhost-5001-info.png](docker-fundamentals/v2-localhost-5001-info.png) |
| CI: both images also built and tested on GitHub Actions | Done | job *Lab 11 flask-demo v1 and v2* in `.github/workflows/docker-build.yml` |
| Bonus: push to Docker Hub | Done: `amna088/flask-demo:v1`, `v2` | https://hub.docker.com/r/amna088/flask-demo |
| Re-run on own laptop (Docker Desktop 4.102.0, WSL 2) | Done | [docker-fundamentals/laptop-run/terminal-log.txt](docker-fundamentals/laptop-run/terminal-log.txt), [browser-localhost-5001-info.jpg](docker-fundamentals/laptop-run/browser-localhost-5001-info.jpg) |

## Files (Deliverable 1)

```
examples/flask-docker-demo/
├── app.py             # final v2 app with /info
├── requirements.txt   # flask==3.0.3
├── Dockerfile         # python:3.11-slim, WORKDIR, requirements first, EXPOSE 5000, CMD
├── .dockerignore
├── run-demo.ps1      # runs every lab command on Windows
└── v1/                # Section 7 app (no /info), built as flask-demo:v1
```

## Re-run on your laptop (for the screenshots)

```powershell
.\examples/flask-docker-demo\run-demo.ps1
```

Screenshots to take (Deliverables 2–4): the `docker --version` + `docker ps` output showing **flask-container-v1** and **flask-container-v2**; `docker images flask-demo` showing **v1** and **v2** with sizes; the browser at **http://localhost:5001/info** with the URL bar visible.

## Results

```
docker ps
IMAGE           PORTS                    NAMES
flask-demo:v2   0.0.0.0:5001->5000/tcp   flask-container-v2
flask-demo:v1   0.0.0.0:5000->5000/tcp   flask-container-v1

docker images flask-demo
flask-demo:v1   211MB (51.5MB content)
flask-demo:v2   211MB (51.5MB content)

GET http://localhost:5000      -> {"message":"Hello from inside a Docker Container!","status":"success"}
GET http://localhost:5001/info -> {"name":"Amna Arshad","roll_number":"232041","section":"BSSE Fall 2023 - Semester VII", ...}
```

**Layer caching (Task B):** when v2 was built after v1, `WORKDIR`, `COPY requirements.txt` and `RUN pip install` were all reported as `CACHED`, because `requirements.txt` did not change. Only the `COPY . .` layer (the new `app.py`) was rebuilt, so the rebuild took under a second.

## Issues met and fixes

| Issue | Fix |
|---|---|
| `Bind for 0.0.0.0:5000 failed: port is already allocated` | The Lab 13 backend also uses port 5000. Run `docker compose down` before Lab 11; the script does this for you. |
| `429 Too Many Requests` from Docker Hub on a shared network | Anonymous pull limit. `docker login` (free account) raises it, or wait and retry. |
| Docker Desktop stuck on *Starting the Docker Engine* (engine set to beta Docker VMM) | Switched the VM manager to **WSL 2**; engine started in under a minute |

## Bonus: Docker Hub (done)

```powershell
docker login
docker tag flask-demo:v2 amna088/flask-demo:v2
docker push amna088/flask-demo:v2
```

Published: https://hub.docker.com/r/amna088/flask-demo (tags `v1`, `v2`). Anyone can run it with `docker run -d -p 5001:5000 amna088/flask-demo:v2`.
