# ☕ BrewHaven Coffee

A full-stack coffee shop web application built on AWS, demonstrating a production-grade three-tier architecture with a serverless order notification pipeline.

---

## 🏗️ AWS Architecture

```
User → Route 53 → CloudFront (CDN + ACM SSL)
                       ↓
              [Public Subnet]
         Internet Gateway → ALB → NAT Gateway
                       ↓
              [Private Subnet]
           EC2 Auto Scaling Group (PHP app)
              ↓              ↓          ↓
           RDS MySQL       EFS        SSM Parameter Store
         (orders DB)  (PHP+HTML)    (DB credentials)

Order Pipeline (event-driven):
  EC2 → SQS → Lambda → SNS → Customer email
```

### Services Used

| Layer | Service | Purpose |
|-------|---------|---------|
| DNS | Route 53 | Domain routing |
| CDN | CloudFront + ACM | HTTPS, SSL termination, static asset delivery |
| Storage | S3 | Videos, images, static assets |
| Networking | ALB | Load balancing across EC2 ASG |
| Compute | EC2 + ASG | PHP application servers (Auto Scaling) |
| File System | EFS | Shared PHP + HTML code across EC2 instances |
| Database | RDS MySQL | Orders and reservations |
| Secrets | SSM Parameter Store | DB credentials (no hardcoded passwords) |
| Messaging | SQS | Decoupled order queue |
| Serverless | Lambda (Python) | Order processor |
| Notifications | SNS | Email notifications to customers |
| Security | IAM Roles | Least privilege per service |

---

## 📁 Project Structure

```
brewhaven/
├── index.html              # Homepage
├── menu.html               # Menu page
├── order.html              # Order form
├── gallery.html            # Photo gallery
├── videos.html             # Videos page (served via CloudFront/S3)
├── reservation.html        # Table reservation form
├── thankyou.html           # Order confirmation page
├── submit_order.php        # Order handler → RDS insert
├── submit_reservation.php  # Reservation handler
├── config.php              # AWS config + SSM credential fetch
├── api.php                 # REST API endpoints
├── lambda_function.py      # SQS-triggered Lambda → SNS notification
├── composer.json           # PHP dependencies (AWS SDK)
├── css/
│   └── style.css           # Stylesheet
├── js/
│   └── main.js             # Frontend JS
├── images/                 # Menu + gallery images
└── setup/
    └── schema.sql          # RDS MySQL schema
```

---

## 🔐 Security Design

- **No hardcoded credentials** — all DB credentials fetched at runtime from AWS SSM Parameter Store via PHP AWS SDK
- **IAM roles** on EC2 and Lambda — no access keys stored anywhere
- **Private subnet** — EC2 and RDS are not publicly accessible
- **ALB** in public subnet handles all inbound HTTPS traffic
- **CSRF protection** on all forms
- **Input sanitization** on all user inputs

### SSM Parameters Required (Production)

```
/brewhaven/db/host      → RDS endpoint
/brewhaven/db/username  → DB username
/brewhaven/db/password  → DB password (SecureString)
/brewhaven/db/name      → Database name
```

---

## ⚙️ Order Pipeline Flow

```
1. Customer places order on order.html
2. submit_order.php validates + inserts into RDS MySQL
3. EC2 pushes order details to SQS queue
4. SQS triggers Lambda (lambda_function.py)
5. Lambda publishes formatted order to SNS topic
6. SNS sends email notification to customer
```

---

## 🚀 Local Development Setup

### Prerequisites
- PHP 8.1+
- MySQL 8.0+
- Composer
- AWS CLI (optional, for SSM testing)

### Steps

```bash
# 1. Clone the repo
git clone https://github.com/surya-4220/brewhaven-coffee.git
cd brewhaven-coffee

# 2. Install PHP dependencies
composer install

# 3. Set up local environment
cp .env.example .env
# Edit .env with your local DB credentials

# 4. Create the database
mysql -u root -p < setup/schema.sql

# 5. Serve locally
php -S localhost:8000
```

---

## ☁️ AWS Deployment Notes

- EC2 instances mount EFS at `/var/www/html` — code deploys once to EFS and all instances pick it up automatically
- Lambda environment variable `SNS_TOPIC_ARN` must be set to your SNS topic ARN
- CloudFront distribution points to both ALB (dynamic) and S3 (static assets/videos)
- RDS is in a private subnet — only accessible from EC2 security group

---

## 📸 Pages

| Page | Description |
|------|-------------|
| Home | Landing page with hero section |
| Menu | Coffee and food menu with pricing |
| Order | Online order form with item selection |
| Gallery | Photo gallery |
| Videos | Video content served via CloudFront + S3 |
| Reservations | Table booking form |

---

## 🛠️ Tech Stack

**Frontend:** HTML5, CSS3, JavaScript  
**Backend:** PHP 8.1  
**Database:** MySQL 8.0 (AWS RDS)  
**Cloud:** AWS (EC2, ASG, ALB, RDS, EFS, S3, CloudFront, Lambda, SQS, SNS, SSM, IAM, Route53, ACM)  
**Language (Lambda):** Python 3.12  

---

## 👤 Author

**Surya Teja Bonala**  
DevOps Engineer  
[LinkedIn](https://linkedin.com/in/suryateja-bonala-2a9097216) · [GitHub](https://github.com/surya-4220)
