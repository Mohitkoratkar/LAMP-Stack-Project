# Highly Available LAMP Stack POC on AWS (EC2 + RDS + CLB + Route 53 + ACM)

A proof-of-concept (POC) web application demonstrating a multi-tier, highly available PHP & MySQL deployment on AWS. The application accepts user details (`name`, `email_id`, `phone_no`) through a web form, inserts the records into an **Amazon RDS MySQL** database, and dynamically displays the latest entries for real-time verification.

## 🏗️ Architecture Overview

![Architecture Diagram](docs/architecture.png)

### Request Flow
1. **DNS Resolution:** User accesses the custom domain (`https://poc.example.com`), which **Amazon Route 53** resolves via an Alias `A` record to the Classic Load Balancer.
2. **TLS Termination & Load Balancing:** **Classic Load Balancer (CLB)** terminates HTTPS traffic on port `443` using a public SSL/TLS certificate provisioned via **AWS Certificate Manager (ACM)**, forwarding HTTP traffic on port `80` across healthy EC2 instances.
3. **Application Tier:** **Apache HTTP Server (`httpd`)** running on **Amazon Linux 2023** executes `index.php`.
4. **Database Tier:** PHP connects securely over port `3306` to **Amazon RDS MySQL** (`pocdb`), inserts the submitted form payload using prepared statements, and fetches the 10 most recent records.

---

## 🛠️ Tech Stack & AWS Services

| Component | Service / Technology | Details |
| :--- | :--- | :--- |
| **Compute** | Amazon EC2 (x2) | Amazon Linux 2023 AMI, Multi-AZ deployment |
| **Web Server & Runtime** | Apache (`httpd`) + PHP | `php-mysqli` extension, hosted at `/var/www/html/index.php` |
| **Database** | Amazon RDS for MySQL | Database: `pocdb`, Table: `users` |
| **Load Balancing** | Classic Load Balancer (CLB) | Internet-facing, HTTP:80 & HTTPS:443 listeners, health check on `/index.php` |
| **DNS & SSL/TLS** | Route 53 & ACM | Alias `A` record + DNS-validated public SSL certificate |

---

## 🔒 Security Group Architecture

Traffic between tiers is strictly isolated using Security Group chaining:

| Security Group | Inbound Rule | Source | Purpose |
| :--- | :--- | :--- | :--- |
| **CLB-SG** | `HTTP (80)`, `HTTPS (443)` | `0.0.0.0/0` | Allow public browser traffic to the Load Balancer |
| **EC2-SG** | `HTTP (80)` | `CLB-SG` | Allow traffic **only** from the Classic Load Balancer |
| **EC2-SG** | `SSH (22)` | `<Your-Public-IP>/32` | Restricted administrative SSH access |
| **RDS-SG** | `MySQL/Aurora (3306)` | `EC2-SG` | Allow database connections **only** from EC2 instances |

---

## 🚀 Deployment Guide

### Step 1: Initialize RDS MySQL Database
Connect to your RDS instance from an EC2 instance using the MariaDB/MySQL client:
```bash
mysql -h <YOUR_RDS_ENDPOINT> -u <YOUR_RDS_USERNAME> -p
```
Run the schema setup (also available in `schema.sql`):
```sql
CREATE DATABASE IF NOT EXISTS pocdb;
USE pocdb;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email_id VARCHAR(150) NOT NULL,
    phone_no VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### Step 2: Configure Amazon Linux 2023 EC2 Instances (Both Nodes)
SSH into both EC2 instances and install Apache, PHP, and the MySQL driver:
```bash
sudo dnf update -y
sudo dnf install -y httpd php php-mysqli mariadb105
sudo systemctl enable --now httpd
```

### Step 3: Deploy Application Code
1. Remove the default landing page and deploy `index.php`:
   ```bash
   cd /var/www/html
   sudo rm -f index.html
   sudo nano index.php
   ```
2. Update the database credentials at the top of `index.php` with your RDS endpoint, username, and password.
3. Restart Apache:
   ```bash
   sudo systemctl restart httpd
   ```

### Step 4: Configure Load Balancing, SSL & DNS
1. **ACM:** Request a public certificate for your subdomain (e.g., `poc.example.com`) in the **same AWS Region** as the CLB and complete DNS validation.
2. **Classic Load Balancer:**
   - Create an Internet-facing CLB across at least two public subnets.
   - Configure Listeners: `HTTP 80 -> HTTP 80` and `HTTPS 443 -> HTTP 80` (attach the ACM certificate).
   - Set Health Check Ping Path to `/index.php` (Port `80`).
   - Register both EC2 instances and verify their status becomes `InService`.
3. **Route 53:** Create an `A` record with **Alias** enabled pointing your domain to the CLB DNS name.

---

## ✅ End-to-End Verification

1. Navigate to `https://poc.example.com` in a browser and confirm a valid HTTPS padlock without certificate warnings.
2. Submit a test entry (`Name`, `Email ID`, `Phone Number`) and verify the `SUCCESS` banner and updated records table appear.
3. Confirm persistence directly in RDS:
   ```sql
   SELECT * FROM pocdb.users ORDER BY id DESC LIMIT 10;
   ```

---

## 🧹 Cleanup (Cost Management)
To avoid ongoing AWS charges after testing:
1. Delete the **Classic Load Balancer** and **Route 53** DNS record.
2. Terminate both **EC2 instances** and delete the **RDS MySQL** instance (uncheck final snapshot if not needed).
3. Delete the **ACM certificate** once detached from the load balancer.
