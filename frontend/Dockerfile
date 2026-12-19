# Angular 22 dashboard: multi-stage build -> static files served by nginx
# Stage 1: production bundle
FROM node:24-alpine AS build
WORKDIR /app
COPY package*.json ./
RUN npm ci --no-audit --no-fund
COPY . .
RUN npx ng build --configuration production

# Stage 2: nginx serves the SPA and proxies /api/* to backend-php
FROM nginx:1.29-alpine

LABEL org.opencontainers.image.title="fraud-frontend" \
      org.opencontainers.image.source="https://github.com/232041-bit/fraud-detection-ml-pipeline" \
      org.opencontainers.image.version="1.0.0"

# BACKEND_URL is substituted into the nginx config at container start (envsubst templates)
ENV BACKEND_URL=http://backend-php:8080
COPY nginx/default.conf.template /etc/nginx/templates/default.conf.template
COPY --from=build /app/dist/frontend/browser /usr/share/nginx/html

EXPOSE 80
HEALTHCHECK --interval=10s --timeout=3s --retries=5 CMD wget -qO- http://127.0.0.1/healthz || exit 1
