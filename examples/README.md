# Examples

Standalone projects that show the Docker workflow used by the main application.

| Example | What it shows | Run |
|---|---|---|
| [flask-docker-demo](flask-docker-demo/) | A minimal Flask microservice built as two image versions (`v1`, `v2`) and run side by side on ports 5000 and 5001. Published as [`amna088/flask-demo`](https://hub.docker.com/r/amna088/flask-demo) | `.\examples\flask-docker-demo\run-demo.ps1` |
| [angular-flask-starter](angular-flask-starter/) | An Angular frontend calling a Flask API (`/api/hello`) over REST with CORS, run with Docker Compose | `cd examples/angular-flask-starter; docker compose up --build` |

Both examples use port 5000, as does the main stack. Stop one before starting another.
