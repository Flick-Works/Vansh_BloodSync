# 🩸 BloodSync — Intelligent Real-Time Blood Bank & Emergency Network

[![PHP Version](https://img.shields.io/badge/PHP-7.4%20%7C%208.x-777bb4?logo=php&logoColor=white)](https://www.php.net/)
[![Database](https://img.shields.io/badge/MySQL-5.7%20%7C%208.x-4479a1?logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Web Server](https://img.shields.io/badge/Server-Apache%20%2F%20XAMPP-d22128?logo=apache&logoColor=white)](https://www.apachefriends.org/)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](#license)

**BloodSync** is a full-stack, enterprise-grade Blood Bank Management and Emergency Blood Dispatch System built with vanilla PHP, MySQL, JavaScript, and CSS. It seamlessly bridges individual blood donors, hospitals, and licensed blood banks with real-time per-center inventory tracking, emergency GPS geolocation, medical ABO/Rh compatibility algorithms, automated multi-channel notifications (Email/SMS/WhatsApp), and digital donation certification.

---

## 📌 Table of Contents
1. [Key Features](#-key-features)
2. [System Architecture](#-system-architecture)
3. [Portals & User Roles](#-portals--user-roles)
4. [Database Schema](#-database-schema)
5. [Tech Stack & External Integrations](#-tech-stack--external-integrations)
6. [Directory Structure](#-directory-structure)
7. [Installation & Setup](#-installation--setup)
8. [Demo Credentials](#-demo-credentials)
9. [API & Endpoint Overview](#-api--endpoint-overview)
10. [Configuration (.env)](#-configuration-env)

---

## 🚀 Key Features

- 👤 **Role-Based Authentication & Access Control:**
  - Dedicated portals and secure session protection for **Donors/Users**, **Hospitals**, and **Blood Banks**.
  - Password hashing with Bcrypt (`password_hash`, `password_verify`).
  - Automatic age calculation from user date of birth with donor eligibility validation.

- 📦 **Per-Center Real-Time Inventory Management:**
  - Multi-tenant inventory tracking isolated per blood bank center `(center_id, blood_type)`.
  - Instant stock updates, critical low-stock alerts (< 5 units threshold), and visual warning badges.
  - Concurrency-safe atomic deductions using MySQL transactions and pessimistic row locking (`FOR UPDATE`).

- 📍 **GPS Geolocation & Emergency Pinpointing:**
  - One-click HTML5 Geolocation ("Use My Current Location") and Google Places autocomplete search.
  - Interactive map visualization via Google Maps JavaScript API with direct turn-by-turn directions fallback.
  - Turn-by-turn emergency dispatch directions URL generator for ambulance drivers and recipients.
  - Spatial Haversine formula calculation in SQL for nearest center radius queries.

- 🧬 **Medical ABO & Rh Compatibility Engine:**
  - Intelligent cross-matching algorithm ensuring recipients can receive blood from compatible alternate types (e.g., O- universal donor, AB+ universal recipient) when exact types are unavailable.

- 💉 **Two-Stage Donation Lifecycle & Digital Certificate:**
  - **Pledge Stage:** User submits a donation pledge (logged as `pending`).
  - **Verification Stage:** Blood bank verifies and accepts the physical donation, updating status to `completed` and automatically incrementing the center's inventory.
  - **Certificate of Appreciation:** Verified donors receive an official, printable A4-landscape donation certificate (`certificate.php`) with verification credentials.

- 🚨 **Emergency Priority Dispatch & Audio Alerts:**
  - Urgent emergency requests are visually pinned and prioritized with blinking indicators.
  - Audio siren/tone alert in the Blood Bank operations dashboard to alert administrators immediately upon incoming critical requests.

- 📲 **Automated Multi-Channel Notifications:**
  - **Email:** Direct authenticated SMTP over TLS/SSL (supports Gmail, SendGrid, Brevo, Outlook) with stream socket implementation and standard PHP `mail()` fallback.
  - **SMS:** Native integration with Fast2SMS and Twilio REST APIs.
  - **WhatsApp:** Direct click-to-chat communication links prefilled with approval and pickup details.
  - Full audit logging in the `notifications` table.

- 📊 **Administrative Reporting & CSV Export:**
  - Real-time KPI cards for aggregate units, total requests, and total donations.
  - One-click CSV export (`export_csv.php`) formatted for Microsoft Excel with auto-sanitized phone and date columns.

---

## 🏛 System Architecture

```text
                                  +---------------------------------------+
                                  |     Clients (Browser / Mobile)        |
                                  |   Donors  |  Hospitals  |  Blood Banks|
                                  +-------------------+-------------------+
                                                      |
                                          HTTP / HTTPS (AJAX / Fetch)
                                                      |
                                                      v
                                  +---------------------------------------+
                                  |            Apache / Nginx             |
                                  +---------------------------------------+
                                                      |
                      +-------------------------------+-------------------------------+
                      |                               |                               |
                      v                               v                               v
         +--------------------------+    +--------------------------+    +--------------------------+
         |   Authentication Layer   |    |    Core Business Logic   |    |    External Services     |
         |  - login.html / auth.php |    |  - donate.php            |    |  - Google Maps JS / Places|
         |  - register_handler.php  |    |  - request.php           |    |  - Turn-by-Turn GPS links|
         |  - session_check.php     |    |  - check_availability.php|    |  - SMTP (TLS/SSL Socket) |
         |  - logout.php            |    |  - update_request_status |    |  - Fast2SMS / Twilio     |
         +--------------------------+    |  - update_donation_status|    +--------------------------+
                      |                  +--------------------------+                 |
                      |                               |                               |
                      +-------------------------------+-------------------------------+
                                                      |
                                          MySQLi Driver / Prepared
                                                      |
                                                      v
                                  +---------------------------------------+
                                  |       MySQL Database (blood_bank)     |
                                  |  - users         - donations          |
                                  |  - inventory     - requests           |
                                  |  - notifications                      |
                                  +---------------------------------------+
```

---

## 👥 Portals & User Roles

| Portal | File | Target Audience | Primary Capabilities |
|---|---|---|---|
| **Public Landing** | `index.html` | Public visitors | Introduction, blood compatibility matrix, eligibility checker modal, navigation to role login portals. |
| **Directory** | `centers.php` | Donors & Patients | Public searchable directory of 38+ registered blood banks and hospitals across Gujarat with stock status and contact details. |
| **User Portal** | `user.php` | Donors & Recipients | Submit donation pledges, check live blood availability with compatibility matching, GPS emergency location tagging, view donation history & print certificates, track requests & live approval notifications. |
| **Hospital Portal** | `hospital.php` | Medical Staff | Submit bulk patient supply requests to specific blood banks, toggle urgent emergency status, track active & past requests, acknowledge receipt ("Mark Received"). |
| **Blood Bank Portal** | `bank.php` | Blood Bank Staff | Centralized dashboard, live inventory control, audio alert for emergencies, confirm incoming donation pledges, approve requests with atomic inventory deduction, automated notifications dispatch, CSV reporting. |

---

## 🗄 Database Schema

The database `blood_bank` contains five interconnected relational tables:

```mermaid
erDiagram
    users ||--o{ inventory : "maintains"
    users ||--o{ donations : "donates / receives"
    users ||--o{ requests : "initiates / fulfills"
    requests ||--o{ notifications : "triggers"

    users {
        int id PK
        string name
        string email UK
        string password
        string phone
        date date_of_birth
        tinyint age
        enum role "user, hospital, bank"
        string city
        text address
        decimal latitude
        decimal longitude
        timestamp created_at
    }

    inventory {
        int center_id PK, FK
        varchar blood_type PK
        int units
    }

    donations {
        int id PK
        int user_id FK
        int center_id FK
        string name
        string phone
        tinyint age
        varchar blood_type
        int units
        enum status "pending, completed"
        timestamp created_at
    }

    requests {
        int id PK
        int user_id FK
        int center_id FK
        string requester_name
        enum requester_type "user, hospital"
        string phone
        varchar blood_type
        int units
        enum status "pending, completed, received"
        boolean is_urgent
        decimal latitude
        decimal longitude
        string location_address
        timestamp created_at
    }

    notifications {
        int id PK
        int request_id FK
        string recipient_name
        string recipient_phone
        string recipient_email
        string type
        string subject
        text message
        enum status "sent, logged, failed"
        datetime created_at
    }
```

---

## 🛠 Tech Stack & External Integrations

- **Backend:** PHP 7.4+ / 8.x (Procedural with MySQLi, prepared statements, and transaction locking).
- **Database:** MySQL 5.7+ / MariaDB 10.4+ (InnoDB engine, utf8mb4 collation).
- **Frontend:** Vanilla HTML5, CSS3 with custom design system (`style.css`), Vanilla JavaScript (ES6 Fetch API), jQuery + Select2.
- **Mapping & Geolocation:**
  - Google Maps JavaScript API & Google Places Library (Autocomplete & Directions).
  - Direct Turn-by-Turn GPS Directions URL generation with offline fallbacks.
  - HTML5 Geolocation API (`navigator.geolocation`).
- **Communication & Gateways:**
  - Custom PHP Stream Socket SMTP client with TLS 1.2/1.3 cryptographic handshake.
  - Fast2SMS API v3/bulkV2.
  - Twilio REST Messages API.
  - WhatsApp Click-to-Chat protocol (`wa.me`).

---

## 📁 Directory Structure

```text
BloodSync/
├── .htaccess                  # Apache security hardening, sensitive file blocking & security headers
├── .env                       # Local environment variables (DB, API keys, SMTP)
├── .env.example               # Template environment configuration
├── .gitignore                 # Git ignore rules
├── banner.png                 # Landing page visual asset
├── style.css                  # Master application stylesheet & design system
├── README.md                  # Project documentation & overview
├── BloodSync_Technical_Doc.md # Complete technical architecture & API reference
├── BloodSync_Codebase.md      # Comprehensive codebase walkthrough & source files
│
├── config.php                 # Environment loader, Google Maps & SMS/SMTP mailer helpers
├── db.php                     # Centralized MySQLi connection handler
├── session_check.php          # Session validation & role-based route guard
├── auth.php                   # Authentication processor (login verification)
├── register_handler.php       # Registration processor (user/hospital/bank onboarding)
├── logout.php                 # Session termination & redirect
├── error_page.php             # Unified error UI renderer
│
├── schema.sql                 # Master database schema with 38 demo Gujarat centers
├── init.php                   # CLI database initialization & seeder script
├── migrate_dob.php            # Non-destructive migration for DOB & age fields
├── migrate_location.php       # Non-destructive migration for GPS coordinate columns
│
├── index.html                 # Landing page & blood compatibility modal
├── login.html                 # Multi-role authentication page
├── register.html              # Multi-role registration form
├── user.php                   # Donor & recipient dashboard
├── hospital.php               # Hospital operations dashboard
├── bank.php                   # Blood bank operations dashboard
├── centers.php                # Public center locator directory
├── certificate.php            # Printable A4 blood donation certificate
├── request_details.php        # Request location map & turn-by-turn navigation
├── export_csv.php             # Inventory & donor report CSV export
│
├── donate.php                 # Handles donation pledge submissions
├── request.php                # Handles blood request submissions
├── check_availability.php     # ABO/Rh compatibility & proximity search API
├── update_request_status.php  # Handles request approval & atomic stock deduction
├── update_donation_status.php # Handles blood bank confirmation of donation pledges
├── update_inventory.php       # Direct stock management endpoint for blood banks
├── get_inventory.php          # Fetch per-center inventory stock JSON
├── get_requests.php           # Priority-sorted request queue API
├── get_stats.php              # Aggregated dashboard metrics API
├── get_recent_donations.php   # Recent public donations feed
├── get_donors.php             # Blood bank donor history records API
├── get_my_donations.php       # User personal donation pledges API
├── get_my_notifications.php   # User live notification drawer API
├── get_centers.php            # Filterable center directory JSON API
└── get_nearby_centers.php     # Haversine radius search for nearest centers
```

---

## ⚙️ Installation & Setup

### Prerequisites
- [XAMPP](https://www.apachefriends.org/) (recommended) with **Apache** and **MySQL** modules.
- PHP 7.4 or higher with `mysqli`, `curl`, and `openssl` extensions enabled.
- Web browser (Chrome, Firefox, Edge, Safari).

### Step-by-Step Guide

1. **Clone or Move Repository:**
   Place the project into your web server root directory:
   ```bash
   # For XAMPP on Windows
   c:\xampp\htdocs\BloodSync
   ```

2. **Configure Environment:**
   Copy `.env.example` to `.env` (or use the pre-configured `.env`):
   ```ini
   DB_HOST=localhost
   DB_USER=root
   DB_PASS=
   DB_NAME=blood_bank
   DB_PORT=3306
   
   # Optional: Add Google Maps API key & SMTP credentials
   GOOGLE_MAPS_API_KEY=
   SMTP_HOST=
   SMTP_PORT=587
   SMTP_USER=
   SMTP_PASS=
   ```

3. **Initialize Database:**
   You can initialize the database using either of two methods:
   - **Method A (phpMyAdmin - Recommended):**
     1. Open `http://localhost/phpmyadmin` in your browser.
     2. Create a new database named `blood_bank` (or let the script create it).
     3. Click the **Import** tab, choose `schema.sql` from the project directory, and click **Go**.
   - **Method B (Command Line):**
     Open PowerShell or Command Prompt in `c:\xampp\htdocs\BloodSync` and run:
     ```bash
     php init.php
     ```

4. **Run the Application:**
   Start Apache and MySQL in your XAMPP Control Panel, then navigate to:
   ```text
   http://localhost/BloodSync/index.html
   ```

---

## 🔑 Demo Credentials

All seeded demo accounts use the standard password: **`admin123`**

| Role | Portal / Center Name | Email | Password |
|---|---|---|---|
| **Blood Bank** | Ahmedabad Red Cross Blood Centre | `bank@bloodsync.com` | `admin123` |
| **Hospital** | Civil Hospital Regional Blood Center | `hospital@bloodsync.com` | `admin123` |
| **User (Donor)** | Demo User | `user@bloodsync.com` | `admin123` |
| **Blood Bank** | Prathama Blood Centre | `prathama@bloodsync.com` | `admin123` |
| **Hospital** | Apollo Hospitals Blood Bank | `apollo.ahd@bloodsync.com` | `admin123` |
| **Hospital** | Gandhinagar Civil Hospital | `gandhinagar@bloodsync.com` | `admin123` |
| **Blood Bank** | Surat Rakt Daan Kendra | `surat@bloodsync.com` | `admin123` |

*(30+ additional hospital and blood bank locations are pre-seeded in Vadodara, Rajkot, Bhavnagar, Jamnagar, Bhuj, and other districts).*

---

## 📡 API & Endpoint Overview

| Endpoint | Method | Auth Required | Parameters / Body | Description |
|---|---|---|---|---|
| `auth.php` | POST | Public | `email`, `password`, `role` | Verifies user credentials and starts session. |
| `register_handler.php` | POST | Public | `name`, `email`, `password`, `phone`, `date_of_birth`, `role`, `city`, `address` | Registers user with auto age calculation. |
| `check_availability.php` | GET | Session | `blood_type`, `units`, `city`, `lat`, `lng` | Returns compatible blood centers sorted by distance and exact match. |
| `get_nearby_centers.php` | GET | Session | `lat`, `lng`, `blood_type`, `units`, `radius` | Geospatial Haversine search within given radius (km). |
| `donate.php` | POST | User | `name`, `phone`, `blood_type`, `units`, `center_id` | Submits a blood donation pledge (pending verification). |
| `update_donation_status.php` | POST | Bank | `donation_id`, `action=confirm` | Confirms donation pledge and increments center inventory. |
| `request.php` | POST | User / Hospital | `requester_name`, `requester_type`, `phone`, `blood_type`, `units`, `center_id`, `is_urgent`, `latitude`, `longitude`, `location_address` | Submits emergency or standard blood request. |
| `update_request_status.php` | POST | Bank / Hospital | `id`, `status` ('completed' / 'received'), `deduct_blood`, `deduct_units` | Approves request, locks inventory `FOR UPDATE`, deducts stock, triggers notifications. |
| `update_inventory.php` | POST | Bank | JSON `{ "O+": 15, "A+": 10, ... }` | Direct inventory overwrite for blood bank center. |
| `get_inventory.php` | GET | Bank | None (reads session) | Returns units available per blood group for logged-in bank. |
| `get_requests.php` | GET | Session | `scope` ('mine' / 'hospital'), `type` | Fetches active and past requests queue. |
| `get_stats.php` | GET | Bank | None (reads session) | Returns aggregate stats (blood units, requests, donations). |
| `get_my_donations.php` | GET | User | None (reads session) | Returns donation history with certificate links. |
| `get_my_notifications.php` | GET | User | None (reads session) | Fetches user approval alerts and dispatch records. |
| `export_csv.php` | GET | Bank | None (reads session) | Generates and downloads inventory and donor CSV report. |
| `certificate.php` | GET | User | `id` (donation ID) | Renders printable A4 blood donation certificate. |
| `request_details.php` | GET | Session | `id` (request ID) | Renders interactive map and driving directions for request. |

---

## 🔒 Security & Concurrency Architecture

1. **Web Server Hardening (`.htaccess`):**
   - Blocks direct web access to sensitive environment files (`.env*`), Git metadata (`.git/`), SQL schemas (`*.sql`), markdown documentation (`*.md`), migration scripts (`migrate_*.php`), and CLI tools (`init.php`).
   - Disables automatic directory listing (`Options -Indexes`).
   - Enforces defense-in-depth headers: `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `X-XSS-Protection: 1; mode=block`, and `Referrer-Policy: strict-origin-when-cross-origin`.

2. **Cross-Site Request Forgery (CSRF) Protection:**
   - Cryptographically secure 256-bit token generated via `random_bytes(32)` in `session_check.php`.
   - Timing-safe verification using `hash_equals()` across all state-altering endpoints (`donate.php`, `request.php`, `update_request_status.php`, `update_inventory.php`, `update_donation_status.php`).
   - Supports form-encoded POST, raw JSON request payloads (`php://input`), and `X-CSRF-Token` headers.

3. **Cross-Site Scripting (XSS) Mitigation:**
   - Universal client-side `escapeHtml()` sanitizer applied across all dynamic DOM card and table insertions (`bank.php`, `hospital.php`, `user.php`, `centers.php`).
   - Map InfoWindow and marker strings escaped with `htmlspecialchars(..., ENT_QUOTES)` and `json_encode()` in `request_details.php`.

4. **Session & Cookie Hardening:**
   - Session cookies configured with `HttpOnly`, `SameSite=Lax`, and dynamic `Secure` flags.
   - `session_regenerate_id(true)` called upon authentication and registration to prevent session fixation.
   - Uniform authentication failure messages to prevent user enumeration.
   - Complete session invalidation and cookie clearing upon logout.

5. **Concurrency Safety & Pessimistic Row Locking (`FOR UPDATE`):**
   - Atomic MySQL transactions with `SELECT units FROM inventory ... FOR UPDATE` prevent race conditions and double-allocation when multiple requests occur concurrently.
   - Strict input boundary validation (`deduct_units > 0`) prevents negative deductions.

6. **Formula Injection (CSV Injection) Prevention:**
   - `export_csv.php` prepends formula trigger characters (`=`, `+`, `-`, `@`, `|`, `\t`, `\r`) with single quotes to neutralize spreadsheet formula execution vulnerabilities.

7. **Database Query Optimization & Composite Indexes:**
   - All database queries strictly use parameterized prepared statements (`$stmt->bind_param`).
   - Batch querying inventory in `get_nearby_centers.php` (`WHERE center_id IN (...)`) removes the N+1 query performance bottleneck.
   - Multi-column composite indexes on `requests` and `donations` for low-latency emergency filtering.

---

## 📄 License
This project is open-source and available under the [MIT License](LICENSE).
