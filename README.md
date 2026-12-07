# Water Billing System (Render + Aiven Cloud MySQL Ready)

A PHP 8.2 + MySQLi web application for managing water utility clients, meter readings, bill calculations, and printable invoices — upgraded for **Docker on Render** and **Aiven Cloud MySQL (SSL enforced)**.

---

## Live Application & Endpoints

> **Note:** Update `<your-render-app>` below with your Render service URL once deployed.

- **Live App URL:** `https://<your-render-app>.onrender.com/`
- **Login Page:** `https://<your-render-app>.onrender.com/index.php`
- **1-Click Database Importer & Health UI:** `https://<your-render-app>.onrender.com/db_setup.php`
- **JSON Health Check Endpoint:** `https://<your-render-app>.onrender.com/health.php`

---

## Default Login Credentials (Admin & Users)

From `sourcecodester_wbsdb.sql` (`user` table):

| Role | Username | Password | Display Name |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin` | `admin` | Harry Den |
| Demo User | `demo` | `demo` | demo user |
| Staff | `markden` | `code0` | Mark Den |
| Staff | `christine` | `code0` | Christine Grey |

---

## Aiven Cloud MySQL Environment Variables (Render)

> **Important (Database Isolation):** Always use **Aiven for MySQL** (NOT PostgreSQL) and set `DB_NAME=water_billing_db` instead of `defaultdb`. Using a dedicated database name guarantees that tables from your other websites will never mix with this project.

Add these Environment Variables in **Render Dashboard → Your Service → Environment**:

| Variable | Example / Value | Notes |
| :--- | :--- | :--- |
| `PORT` | `10000` | Render default web port |
| `DB_SERVER` | `mysql-xxxx.aivencloud.com` | Aiven MySQL Service URI Host |
| `DB_PORT` | `26284` | Aiven 5-digit custom port |
| `DB_USERNAME` | `avnadmin` | Aiven MySQL username |
| `DB_PASSWORD` | `<your-aiven-password>` | Aiven MySQL password |
| `DB_NAME` | `water_billing_db` | Dedicated isolated database name (do not use `defaultdb`) |
| `DB_SSL` | `true` | Enforces `MYSQLI_CLIENT_SSL` for Aiven `require_secure_transport=ON` |
| `BASE_URL` | `https://<your-render-app>.onrender.com` | Public Render HTTPS URL |

---

## Setup & Deployment Guide

### Option A: 1-Click Web Importer (`db_setup.php`) — Easiest
1. Push this repository to GitHub (`https://github.com/maheshchouhanmsk12-sketch/Water-Billing-System.git`).
2. Create a **New Web Service** on Render (or **Blueprint** using `render.yaml`), select Docker runtime, and add the Aiven MySQL environment variables above.
3. Once deployed, open `https://<your-render-app>.onrender.com/db_setup.php`.
4. Verify the SSL & MySQL connection status, keep `DB_NAME` as `water_billing_db`, and click **1-Click Create DB & Import SQL**.
5. After tables and the `admin` user are verified, click **Go to Login Page** and sign in with `admin` / `admin`.

### Option B: Create Isolated Database from Local Terminal (Node.js)
If you want to create `water_billing_db` and import the schema directly from your computer before deploying:

```powershell
npm install
$env:DB_SERVER="mysql-xxxx.aivencloud.com"
$env:DB_PORT="26284"
$env:DB_USERNAME="avnadmin"
$env:DB_PASSWORD="your-aiven-password"
$env:DB_NAME="water_billing_db"
$env:DB_SSL="true"
node create_aiven_db.js
```

---

## Key Upgrades Applied
- **PHP 8.2 Compatibility:** Constructor-based property initialization (`DBConnection`), `mysqli_report(MYSQLI_REPORT_OFF)`, `mysqli_result` / null-checks across all pages, replaced removed `mysql_*` calls, fixed case-sensitive `bill` table query (`billing.php`), fixed missing `$conn` (`deleteuser.php`, `Untitled-1.php`), and strict MySQL auto-increment inserts (`useradd.php`).
- **Aiven Cloud MySQL SSL:** `mysqli_init()` + `mysqli_ssl_set()` + `MYSQLI_CLIENT_SSL` with 5-digit custom port support and Aiven `sql_require_primary_key=ON` / `InnoDB` schema normalization in `db_setup.php` & `create_aiven_db.js`.
- **Render Reverse Proxy & Port 10000 Fix:** `Dockerfile` (`php:8.2-apache`), `start.sh` (`UseCanonicalName Off`, `UseCanonicalPhysicalPort Off`, `ServerName localhost`, `AllowOverride All`, dynamic `$PORT`), `.htaccess` port-stripping & file protection, and `render.yaml` blueprint.
- **Safe Backups:** Original modified files are preserved alongside each file with a `.original` extension.
