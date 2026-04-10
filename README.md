<div align="center">

# ☕ BrewHaven Coffee

**A production-grade, full-stack coffee shop web application built entirely on AWS**

[![PHP](https://img.shields.io/badge/PHP-8.1-777BB4?style=flat-square&logo=php&logoColor=white)](https://php.net)
[![Python](https://img.shields.io/badge/Python-3.12-3776AB?style=flat-square&logo=python&logoColor=white)](https://python.org)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=flat-square&logo=mysql&logoColor=white)](https://mysql.com)
[![AWS](https://img.shields.io/badge/AWS-Cloud-FF9900?style=flat-square&logo=amazonaws&logoColor=white)](https://aws.amazon.com)
[![Lambda](https://img.shields.io/badge/Lambda-Serverless-FF9900?style=flat-square&logo=awslambda&logoColor=white)](https://aws.amazon.com/lambda)
[![License](https://img.shields.io/badge/License-MIT-green?style=flat-square)](LICENSE)

*Customers can browse the menu, place orders, book tables, and watch videos — all served from a secure, auto-scaling AWS infrastructure with a fully event-driven order notification pipeline.*

</div>

---

## 📋 Table of Contents

- [Overview](#-overview)
- [Architecture](#️-architecture)
- [AWS Services Used](#️-aws-services-used)
- [Key Features](#-key-features)
- [Project Structure](#-project-structure)
- [Order Pipeline Flow](#️-order-pipeline-flow)
- [Security Design](#-security-design)
- [Local Development](#-local-development-setup)
- [AWS Deployment](#️-aws-deployment-notes)
- [Pages](#-pages)
- [Tech Stack](#️-tech-stack)
- [Author](#-author)

---

## 🌟 Overview

BrewHaven Coffee is a portfolio project built to simulate a **real-world production deployment on AWS**. Every layer of the stack is intentionally designed:

- The **frontend** is served globally via CloudFront CDN with HTTPS enforced through ACM
- The **application layer** runs on EC2 instances inside an Auto Scaling Group, behind an ALB, in a **private subnet**
- The **database** (RDS MySQL) is isolated in the private subnet — never publicly exposed
- **Zero hardcoded credentials** — all DB secrets are fetched at runtime from AWS SSM Parameter Store
- Every order triggers a **fully decoupled event pipeline**: SQS → Lambda → SNS → customer email

---

## 🏗️ Architecture

```
                    ┌──────────────────────────────────────────────┐
                    │                  AWS Cloud                    │
                    │                                              │
  User ─► Route53 ─►│  CloudFront + ACM   ◄──────► S3 Bucket      │
                    │       │                    (assets/videos)   │
                    │  ┌────▼──────── Public Subnet ─────────┐    │
                    │  │  Internet Gateway ──► ALB            │    │
                    │  │                      NAT Gateway     │    │
                    │  └──────────────────────┬───────────────┘    │
                    │                         ▼                    │
                    │  ┌────────── Private Subnet ──────────────┐  │
                    │  │                                        │  │
                    │  │   ┌─ Auto Scaling Group ─┐            │  │
                    │  │   │  EC2  EC2  EC2        │            │  │
                    │  │   │  (PHP app)            │◄── EFS     │  │
                    │  │   └──────────┬────────────┘  PHP+HTML  │  │
                    │  │              │                          │  │
                    │  │        ┌─────┴──────┐                  │  │
                    │  │        │            │                   │  │
                    │  │     RDS MySQL     SSM Param Store       │  │
                    │  │     (orders)     (DB credentials)       │  │
                    │  │                                        │  │
                    │  │   Order Event Pipeline:                │  │
                    │  │   EC2 ──► SQS ──► Lambda ──► SNS      │  │
                    │  │                          └──► Customer │  │
                    │  │                               Email    │  │
                    │  └────────────────────────────────────────┘  │
                    │                                              │
                    │   IAM Roles — least privilege on all services │
                    └──────────────────────────────────────────────┘
```

---

## ☁️ AWS Services Used

| Layer | Service | Purpose |
|-------|---------|---------|
| DNS | **Route 53** | Domain routing to CloudFront |
| CDN | **CloudFront** | Global delivery, HTTPS termination |
| SSL | **ACM** | Free SSL/TLS certificate |
| Storage | **S3** | Static assets, menu images, videos |
| Networking | **Internet Gateway** | Public internet access |
| Networking | **NAT Gateway** | Outbound internet for private subnet |
| Load Balancing | **ALB** | Distributes traffic across EC2 ASG |
| Compute | **EC2 + ASG** | PHP app servers with auto-scaling |
| File System | **EFS** | Shared PHP + HTML code across EC2 instances |
| Database | **RDS MySQL** | Orders and reservations |
| Secrets | **SSM Parameter Store** | DB credentials — no hardcoded passwords |
| Messaging | **SQS** | Decoupled order event queue |
| Serverless | **Lambda (Python)** | Order processor triggered by SQS |
| Notifications | **SNS** | Email notifications to customers |
| Security | **IAM Roles** | Least privilege per service |

---

## ✨ Key Features

- 🛒 **Online ordering** — customers select items, size, milk preference and place orders
- 📧 **Instant email confirmation** — serverless pipeline sends formatted email on every order
- 📅 **Table reservations** — customers can book tables online
- 🎬 **Video gallery** — videos served via CloudFront + S3 (zero EC2 bandwidth)
- 📸 **Photo gallery** — café and product images
- 🔒 **Zero hardcoded credentials** — all DB secrets fetched from SSM at runtime
- 📈 **Auto scaling** — EC2 ASG scales in/out based on load automatically
- 🌍 **Global CDN** — CloudFront serves static assets from edge locations worldwide
- 🔁 **Resilient pipeline** — SQS ensures no orders are lost even under heavy load

---

## 📁 Project Structure

```
brewhaven-coffee/
│
├── index.html                  # Homepage — hero, about, highlights
├── menu.html                   # Full menu with pricing
├── order.html                  # Order form — items, size, milk, contact
├── gallery.html                # Photo gallery
├── videos.html                 # Videos — served via CloudFront + S3
├── reservation.html            # Table booking form
├── thankyou.html               # Order confirmation page
│
├── submit_order.php            # Order handler → validate → RDS insert
├── submit_reservation.php      # Reservation handler → RDS insert
├── config.php                  # AWS config + SSM credential fetch
├── api.php                     # REST API endpoints
│
├── lambda_function.py          # SQS-triggered Lambda → SNS email
│
├── composer.json               # PHP dependencies (AWS SDK)
├── .env.example                # Local dev env template
├── .gitignore                  # Excludes vendor/, .env, *.pem, keys
│
├── css/
│   └── style.css
├── js/
│   └── main.js
├── images/                     # Menu + gallery images
└── setup/
    └── schema.sql              # RDS MySQL schema (orders + reservations)
```

---

## ⚙️ Order Pipeline Flow

Every time a customer places an order, this pipeline fires automatically:

```
1.  Customer submits order form (order.html)
2.  submit_order.php sanitizes and validates all inputs
3.  PHP fetches DB credentials from SSM Parameter Store at runtime
4.  Order inserted into RDS MySQL with status = 'pending'
5.  Order payload pushed to SQS queue
6.  SQS triggers Lambda (lambda_function.py)
7.  Lambda formats a detailed order summary message
8.  Lambda publishes to SNS topic (brewhaven-orders-topic)
9.  SNS delivers email notification to the customer
```

> The SQS queue acts as a buffer — if Lambda is busy or fails, the message stays in the queue and retries automatically. **No orders are ever lost.**

---

## 🔐 Security Design

| What | How |
|------|-----|
| DB credentials | Fetched at runtime from **SSM Parameter Store (SecureString)** — never in code |
| IAM | Each service has its own **least-privilege IAM role** — no shared admin roles |
| Network | EC2 and RDS are in a **private subnet** — no public IPs |
| Traffic | All inbound traffic routed through **ALB** in public subnet only |
| HTTPS | **ACM certificate** on CloudFront — HTTP redirected to HTTPS automatically |
| Forms | **CSRF tokens** on all forms + full input sanitization |
| Access keys | **Zero** — EC2 uses instance profile, Lambda uses execution role |

### SSM Parameters Required (Production)

```
/brewhaven/db/host      → RDS endpoint
/brewhaven/db/username  → DB username
/brewhaven/db/password  → DB password  ← SecureString (encrypted)
/brewhaven/db/name      → Database name
```

### Lambda Environment Variable

```
SNS_TOPIC_ARN  → arn:aws:sns:ap-south-1:<account-id>:brewhaven-orders-topic
```

---

## 🚀 Local Development Setup

### Prerequisites

- PHP 8.1+
- MySQL 8.0+
- [Composer](https://getcomposer.org)
- AWS CLI *(optional — only needed for SSM testing locally)*

### Steps

```bash
# 1. Clone the repo
git clone https://github.com/surya-4220/brewhaven-coffee.git
cd brewhaven-coffee

# 2. Install PHP dependencies (AWS SDK)
composer install

# 3. Set up local environment
cp .env.example .env
# Edit .env — fill in your local DB host, user, password, name

# 4. Create the database and tables
mysql -u root -p < setup/schema.sql

# 5. Start local server
php -S localhost:8000

# 6. Open in browser
open http://localhost:8000
```

> **How credentials work:** In local dev, `config.php` reads from `.env`. In production on AWS, the `.env` file does not exist — `config.php` automatically calls SSM Parameter Store via the PHP AWS SDK using the EC2 instance IAM role.

---

## ☁️ AWS Deployment Notes

### EC2 + EFS
EC2 instances mount EFS at `/var/www/html`. Code is deployed **once to EFS** — all ASG instances share it automatically. No per-instance deployment needed.

```bash
# Mount EFS (add to /etc/fstab for persistence across reboots)
sudo mount -t efs <efs-id>:/ /var/www/html
```

### CloudFront Origins
Two origins configured on the same distribution:
- **ALB** → handles dynamic PHP requests (`/submit_order.php`, `/api.php`, etc.)
- **S3** → serves static assets, images, and videos

### RDS
Private subnet only. Security group allows MySQL port 3306 inbound from EC2 security group exclusively.

### Lambda Deployment
- Runtime: Python 3.12
- Trigger: SQS queue (`brewhaven-orders-queue`)
- Required IAM permissions: `sqs:ReceiveMessage`, `sqs:DeleteMessage`, `sns:Publish`

---

## 📸 Pages

| Page | Description |
|------|-------------|
| **Home** | Landing page — hero section, about, highlights |
| **Menu** | Full coffee and food menu with pricing |
| **Order** | Online order form — items, size, milk preference, contact |
| **Gallery** | Photo gallery of the café |
| **Videos** | Video content served via CloudFront + S3 |
| **Reservations** | Table booking form |
| **Thank You** | Order confirmation with order reference |

---

## 🛠️ Tech Stack

**Frontend**

![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=flat-square&logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=flat-square&logo=css3&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=flat-square&logo=javascript&logoColor=black)

**Backend**

![PHP](https://img.shields.io/badge/PHP_8.1-777BB4?style=flat-square&logo=php&logoColor=white)
![Python](https://img.shields.io/badge/Python_3.12-3776AB?style=flat-square&logo=python&logoColor=white)

**Database**

![MySQL](https://img.shields.io/badge/MySQL_8.0-4479A1?style=flat-square&logo=mysql&logoColor=white)

**AWS**

![EC2](https://img.shields.io/badge/EC2-FF9900?style=flat-square&logo=amazonaws&logoColor=white)
![ASG](https://img.shields.io/badge/ASG-FF9900?style=flat-square&logo=amazonaws&logoColor=white)
![ALB](https://img.shields.io/badge/ALB-FF9900?style=flat-square&logo=amazonaws&logoColor=white)
![Lambda](https://img.shields.io/badge/Lambda-FF9900?style=flat-square&logo=awslambda&logoColor=white)
![RDS](https://img.shields.io/badge/RDS-527FFF?style=flat-square&logo=amazonaws&logoColor=white)
![S3](https://img.shields.io/badge/S3-569A31?style=flat-square&logo=amazons3&logoColor=white)
![EFS](https://img.shields.io/badge/EFS-569A31?style=flat-square&logo=amazonaws&logoColor=white)
![CloudFront](https://img.shields.io/badge/CloudFront-FF9900?style=flat-square&logo=amazonaws&logoColor=white)
![SQS](https://img.shields.io/badge/SQS-FF4F8B?style=flat-square&logo=amazonaws&logoColor=white)
![SNS](https://img.shields.io/badge/SNS-FF4F8B?style=flat-square&logo=amazonaws&logoColor=white)
![SSM](https://img.shields.io/badge/SSM-FF9900?style=flat-square&logo=amazonaws&logoColor=white)
![IAM](https://img.shields.io/badge/IAM-DD344C?style=flat-square&logo=amazonaws&logoColor=white)
![Route53](https://img.shields.io/badge/Route_53-8C4FFF?style=flat-square&logo=amazonaws&logoColor=white)
![ACM](https://img.shields.io/badge/ACM-FF9900?style=flat-square&logo=amazonaws&logoColor=white)

---

## 👤 Author

<div align="center">

**Surya Teja Bonala**

DevOps Engineer · 9 Years IT Experience

[![LinkedIn](https://img.shields.io/badge/LinkedIn-Connect-0A66C2?style=for-the-badge&logo=linkedin&logoColor=white)](https://linkedin.com/in/suryateja-bonala-2a9097216)
[![GitHub](https://img.shields.io/badge/GitHub-Follow-181717?style=for-the-badge&logo=github&logoColor=white)](https://github.com/surya-4220)

</div>

---

<div align="center">
<sub>Built with ☕ and AWS · ap-south-1 (Mumbai)</sub>
</div>
