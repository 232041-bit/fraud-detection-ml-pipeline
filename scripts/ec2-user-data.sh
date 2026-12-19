#!/bin/bash
# EC2 user data (Ubuntu 24.04): installs Docker Engine + Compose plugin + Ansible,
# clones the repository and starts the full stack. Log: /var/log/fraud-bootstrap.log
set -euxo pipefail
exec > >(tee -a /var/log/fraud-bootstrap.log) 2>&1

REPO=https://github.com/232041-bit/fraud-detection-ml-pipeline.git
BRANCH=${BRANCH:-main}
APP_USER=ubuntu
APP_DIR=/home/$APP_USER/fraud-detection-ml-pipeline

# 2 GiB swap: the Angular production build and scikit-learn need headroom on small instances
if ! swapon --show | grep -q /swapfile; then
  fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
  echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

# Docker Engine + Compose plugin from Docker's official apt repository
apt-get update -y
apt-get install -y ca-certificates curl git jq gnupg
install -m 0755 -d /etc/apt/keyrings
curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
chmod a+r /etc/apt/keyrings/docker.asc
echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu $(. /etc/os-release && echo "$VERSION_CODENAME") stable" > /etc/apt/sources.list.d/docker.list
apt-get update -y
apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
usermod -aG docker $APP_USER
systemctl enable --now docker

# Ansible control node (community.docker ships with the Ubuntu ansible package)
apt-get install -y ansible

# Application
sudo -u $APP_USER git clone --branch "$BRANCH" "$REPO" "$APP_DIR"
cd "$APP_DIR"
TOKEN=$(curl -sX PUT http://169.254.169.254/latest/api/token -H 'X-aws-ec2-metadata-token-ttl-seconds: 300')
PUBLIC_IP=$(curl -s -H "X-aws-ec2-metadata-token: $TOKEN" http://169.254.169.254/latest/meta-data/public-ipv4)
sudo -u $APP_USER cp .env.example .env
sed -i "s#^CORS_ALLOWED_ORIGINS=.*#CORS_ALLOWED_ORIGINS=http://$PUBLIC_IP,http://localhost,http://localhost:4200#" .env
date +%s > /var/log/fraud-compose-start
docker compose up -d --build --wait --wait-timeout 900
date +%s > /var/log/fraud-compose-end
docker compose ps
echo "READY http://$PUBLIC_IP" >> /var/log/fraud-bootstrap.log
