# AWS EC2 deployment evidence

Deployed on 19 December 2026 by Amna Arshad (232041).

| Item | Value |
|---|---|
| Live web interface | http://16.176.149.145 |
| Live PHP API | http://16.176.149.145:8080/api/health |
| Instance | `i-078d2ebb822a2c0d1` (`fraud-platform-ec2`), **t3.small** (2 vCPU, 2 GiB RAM) |
| Region / AZ | ap-southeast-2 (Sydney) / ap-southeast-2b. The account's free plan only allows its home region, so Sydney was used |
| AMI | `ami-08db530dfbc390a60`, Canonical `ubuntu-noble-24.04-amd64-server-20261218` (Ubuntu 24.04.5 LTS) |
| Storage | 20 GiB gp3 root volume, plus a 2 GiB swap file |
| SSH key pair | `fraud-ec2-key` (ed25519). The public key was imported to EC2; the private key never left the laptop |
| Security Group | `fraud-platform-sg`: inbound **22, 80, 443, 8080** (TCP) only |
| Docker | Docker Engine 29.10.2, Docker Compose plugin v5.8.1 (official Docker apt repository) |
| Bootstrap | [scripts/ec2-user-data.sh](../../scripts/ec2-user-data.sh) passed as EC2 user data |

## How it was provisioned (AWS CloudShell, AWS CLI v2)

```bash
aws ec2 import-key-pair --key-name fraud-ec2-key --public-key-material fileb://k.pub
SG=$(aws ec2 create-security-group --group-name fraud-platform-sg \
      --description 'Fraud platform SSH HTTP HTTPS PHP-API' --vpc-id $VPC --query GroupId --output text)
for p in 22 80 443 8080; do
  aws ec2 authorize-security-group-ingress --group-id $SG --protocol tcp --port $p --cidr 0.0.0.0/0
done
AMI=$(aws ssm get-parameter --name /aws/service/canonical/ubuntu/server/24.04/stable/current/amd64/hvm/ebs-gp3/ami-id \
      --query Parameter.Value --output text)
aws ec2 run-instances --image-id $AMI --instance-type t3.small --key-name fraud-ec2-key \
  --security-group-ids $SG \
  --block-device-mappings 'DeviceName=/dev/sda1,Ebs={VolumeSize=20,VolumeType=gp3}' \
  --user-data file://scripts/ec2-user-data.sh \
  --tag-specifications 'ResourceType=instance,Tags=[{Key=Name,Value=fraud-platform-ec2}]'
```

The user data installs Docker Engine, the Compose plugin and Ansible, clones `main`, copies `.env.example` to `.env` (setting CORS to the public IP from IMDSv2), and runs `docker compose up -d --build --wait`.

![Security group rules and instance (CloudShell)](aws-cloudshell-sg-instance.jpg)

![EC2 console instance summary](aws-ec2-instance-summary.jpg)

## Measured results

| Check | Result |
|---|---|
| Cold start `docker compose up -d --build --wait` (builds all 3 images) | **120 s** |
| Containers | `fraud-ml-service`, `fraud-backend-php`, `fraud-frontend`: all `healthy` on bridge network `fraudnet` |
| Image sizes (ml / php / frontend) | 754 MB / 713 MB / 93.1 MB, tagged `v1.0.0` and `latest` |
| E2E smoke test against the public IP | **28/28 assertions passed** ([e2e-ec2-log.txt](e2e-ec2-log.txt)) |
| `GET /api/health` from Pakistan (laptop, 10 requests) | median 0.75 s (min 0.73 s, max 0.78 s); this is mostly the Pakistan–Sydney round trip |
| `http://16.176.149.145/` and `/api/models` through nginx | HTTP 200 |
| Port 5000 (ML service) from the internet | not reachable (no published port, not in the security group) |
| Ansible on EC2, run 1 / run 2 | `changed=1` on each container / `changed=0` on each container ([ansible-ec2-log.txt](ansible-ec2-log.txt)) |

Full terminal output: [ec2-terminal-log.txt](ec2-terminal-log.txt).

![Live dashboard on EC2](aws-live-dashboard.jpg)

![Live prediction on EC2 (PHP backend → ML service)](aws-live-prediction.jpg)

## Cost note

The instance runs on the account's free plan credits. Stop or terminate it after grading:

```bash
aws ec2 stop-instances --instance-ids i-078d2ebb822a2c0d1 --region ap-southeast-2
```
