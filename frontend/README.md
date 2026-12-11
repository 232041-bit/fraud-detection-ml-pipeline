# Dashboard (Angular)

Angular 22 dashboard for the fraud-detection API, with three tabs: Predict, Drift monitor and Research results.

```powershell
npm ci
npx ng serve --proxy-config proxy.conf.json   # http://localhost:4200, /api -> http://127.0.0.1:5000
npm run build
```

`proxy.docker.json` is used inside Docker Compose, where the API is reachable as `http://backend:5000`.
