# Angular 22 dashboard (Lab 13) - runs the Angular dev server inside the container
FROM node:26-alpine

WORKDIR /app

# Install packages first (cached layer while only source files change)
COPY package*.json ./
RUN npm ci --no-audit --no-fund

COPY . .

EXPOSE 4200

# --host 0.0.0.0 makes the dev server reachable through the published port.
# proxy.docker.json forwards /api/* to the Flask container (service name "backend").
CMD ["npm", "start", "--", "--host", "0.0.0.0", "--proxy-config", "proxy.docker.json"]
