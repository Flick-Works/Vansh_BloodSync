<p align="center">
  <img src="assets/header-hero.svg" alt="BloodSync Hero Banner" width="100%" />
</p>

<p align="center">
  <img src="assets/ecg-divider.svg" alt="Heartbeat Lifeline" width="100%" />
</p>

<div align="center">

# 🩸 BloodSync
### *Intelligent Real-Time Blood Bank Operations & Emergency Dispatch Network*

> **"Every drop of blood is a whisper of life. BloodSync bridges the golden seconds between emergency and survival through real-time intelligence."**

<p align="center">
  <a href="#-key-features"><img src="https://img.shields.io/badge/Status-Production%20Ready-00EB96?style=for-the-badge&logo=shield&logoColor=white" alt="Status" /></a>
  <a href="https://www.php.net/"><img src="https://img.shields.io/badge/PHP-8.x%20%7C%207.4-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP Version" /></a>
  <a href="https://www.mysql.com/"><img src="https://img.shields.io/badge/MySQL-8.0%20%7C%205.7-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL" /></a>
  <a href="https://httpd.apache.org/"><img src="https://img.shields.io/badge/Server-Apache%20%2F%20XAMPP-D22128?style=for-the-badge&logo=apache&logoColor=white" alt="Apache" /></a>
  <a href="#-license"><img src="https://img.shields.io/badge/License-MIT%20(Vansh)-FF0055?style=for-the-badge&logo=open-source-initiative&logoColor=white" alt="License" /></a>
  <a href="#-author"><img src="https://img.shields.io/badge/Crafted%20by-Vansh-4361EE?style=for-the-badge&logo=github&logoColor=white" alt="Crafted by Vansh" /></a>
</p>

<p align="center">
  <a href="#-key-features">✨ Features</a> •
  <a href="#-system-architecture">🏛️ Architecture</a> •
  <a href="#-blood-compatibility-matrix">🧬 Compatibility</a> •
  <a href="#-portals--user-experience">👥 Portals</a> •
  <a href="#-installation--setup">⚡ Quickstart</a> •
  <a href="#-demo-credentials">🔑 Demo Logins</a> •
  <a href="#-security--reliability">🛡️ Security</a> •
  <a href="#-license">📄 License</a>
</p>

---

</div>

## 🌟 Overview

**BloodSync** is an enterprise-grade, full-stack Blood Bank Operations and Emergency Dispatch Ecosystem built to eradicate critical supply bottlenecks in healthcare. Designed with high-concurrency architecture, **BloodSync** connects **Donors**, **Hospitals**, and **Licensed Blood Centers** into a synchronized real-time web platform.

Featuring an **ABO/Rh intelligent cross-matching algorithm**, **Haversine GPS geospatial radius routing**, **two-stage donation certification**, **real-time audio alarms for emergency dispatches**, and **multi-channel notifications (SMTP TLS, Fast2SMS, Twilio & WhatsApp)**, BloodSync ensures that no critical call goes unanswered.

```
       +-------------------------------------------------------------+
       |                        BLOODSYNC HUB                        |
       |  "Connecting Donors, Hospitals, and Blood Banks in Seconds" |
       +-------------------------------------------------------------+
               ▲                              ▲              ▲
               │                              │              │
      ┌────────┴─────────┐          ┌─────────┴────────┐     │
      │  ❤️ DONOR PORTAL │          │ 🏥 HOSPITAL HUB  │     │
      │  • Pledges       │          │ • Bulk Orders    │     │
      │  • Certificates  │          │ • Emergency Flag │     │
      │  • Live Radar    │          │ • Handover Ack   │     │
      └──────────────────┘          └──────────────────┘     │
                                               ┌─────────────┴───────────┐
                                               │ 🩸 BLOOD BANK DISPATCH  │
                                               │ • Atomic Stock Control  │
                                               │ • Real-time Audio Siren │
                                               │ • Turn-by-Turn GPS Nav  │
                                               └─────────────────────────┘
```

---

## ⚡ Highlights at a Glance

| Feature | Description | Highlight |
|---|---|:---:|
| 🚨 **Emergency Priority Dispatch** | Visual flashing alerts + persistent audio siren for urgent hospital blood requests | **Zero Latency** |
| 📍 **GPS & Geolocation Routing** | One-tap HTML5 Geolocation with Google Places Autocomplete and direct Turn-by-Turn GPS navigation | **Spatial Haversine** |
| 🧬 **Intelligent ABO/Rh Engine** | Fallback matrix supporting universal donors (O-) and alternate compatible types during deficits | **Medically Verified** |
| 🔒 **Atomic Concurrency Protection** | Prevents race condition double-allocation using MySQL pessimistic row locking (`FOR UPDATE`) | **ACID Compliant** |
| 📜 **Official Digital Certificates** | Dynamically generated, printable A4-landscape verification certificates for registered donors | **Print Ready** |
| 📲 **Multi-Channel Alerts** | Native SMTP socket mailer with TLS 1.2/1.3, Fast2SMS API, Twilio SMS, and WhatsApp Click-to-Chat | **Omnichannel** |

---

## 🚀 Key Features

### 1. 👤 Role-Based Authentication & Portal Isolation
- **Role Isolation:** Strict separation of privileges between **Users (Donors/Recipients)**, **Hospitals**, and **Blood Banks**.
- **Cryptographic Security:** Passwords hashed with industry-standard **Bcrypt** (`PASSWORD_BCRYPT`).
- **Smart Age Validation:** Automatically calculates donor age from Date of Birth upon signup and prevents underage or ineligible donors from pledging.

### 2. 📦 Real-Time Per-Center Inventory Management
- **Multi-Tenant Tracking:** Every registered blood bank center manages its independent inventory matrix `(center_id, blood_type)`.
- **Low-Stock Early Warning:** Visual alert badges triggered automatically when any blood group drops below 5 units.
- **Race Condition Prevention:** Concurrency-safe atomic deductions utilizing MySQL transactions with pessimistic row locking (`SELECT ... FOR UPDATE`).

### 3. 📍 Geolocation & Turn-by-Turn Emergency Dispatch
- **GPS Coordinates Capture:** Donors and hospitals can transmit their exact GPS coordinates via HTML5 `navigator.geolocation` or select locations with Google Places Autocomplete.
- **Radial Distance Search:** Haversine trigonometric formula executed directly in MySQL to identify the nearest blood centers within any radius (km).
- **Navigation Handoff:** Instant pre-formatted Google Maps directions URLs for ambulance drivers and emergency runners (`request_details.php`).

### 4. 🧬 Medical ABO & Rh Compatibility Engine
- In critical shortages, BloodSync's compatibility matrix immediately surfaces alternate medically compatible blood groups (e.g. A- patient can accept O- or A- blood; AB+ patient can receive any type).

### 5. 💉 Two-Stage Donation Verification & Certification
- **Stage 1 (Pledge):** Donor registers pledge online with scheduled date, center selection, and contact details.
- **Stage 2 (Fulfillment):** Blood bank staff verifies donor in person, performs medical vitals check, marks donation `completed`, and atomically increments inventory.
- **Stage 3 (Honor Certificate):** Donor unlocks a personalized, official A4 Certificate of Appreciation (`certificate.php`) ready for printing or PDF export.

### 6. 🚨 Emergency Priority Queue & Audio Siren
- Hospital emergency orders are pinned to the top of the Blood Bank dashboard with high-contrast pulsing indicators.
- Web Audio API siren alerts blood bank technicians instantly when an incoming emergency order arrives.

### 7. 📲 Automated Multi-Channel Communication
- **Enterprise SMTP:** Built-in PHP socket mailer over TLS/SSL (supports Gmail, SendGrid, Brevo, Outlook, custom mail servers).
- **SMS Gateways:** Pluggable Fast2SMS API v3 and Twilio REST API integration.
- **WhatsApp Web:** Direct one-click Click-to-Chat protocol (`wa.me`) pre-populated with dispatch and approval confirmation details.
- **Audit Trails:** Every outbound message is logged in the `notifications` table.

### 8. 📊 Comprehensive Reporting & CSV Export
- Real-time KPI summaries (aggregate inventory, fulfilled requests, active donors).
- One-click CSV export (`export_csv.php`) sanitized against Formula Injection (CSV Injection) for Microsoft Excel and Google Sheets.

---

## 🧬 Blood Compatibility Matrix

BloodSync enforces strict hematological safety rules for all automated availability lookups:

| Recipient Blood Group | Compatible Donor Blood Groups | Universal Status |
|:---:|:---|:---:|
| <span style="color:#E63946">**O-**</span> | **O-** | 🩸 **Universal Red Cell Donor** |
| <span style="color:#E63946">**O+**</span> | **O+**, **O-** | — |
| <span style="color:#E63946">**A-**</span> | **A-**, **O-** | — |
| <span style="color:#E63946">**A+**</span> | **A+**, **A-**, **O+**, **O-** | — |
| <span style="color:#E63946">**B-**</span> | **B-**, **O-** | — |
| <span style="color:#E63946">**B+**</span> | **B+**, **B-**, **O+**, **O-** | — |
| <span style="color:#E63946">**AB-**</span> | **AB-**, **A-**, **B-**, **O-** | — |
| <span style="color:#E63946">**AB+**</span> | **AB+**, **AB-**, **A+**, **A-**, **B+**, **B-**, **O+**, **O-** | 🌟 **Universal Red Cell Recipient** |

---

## 🏛 System Architecture

```mermaid
flowchart TD
    subgraph Client ["🖥️ Client Tier"]
        U["👤 Donor / Recipient"]
        H["🏥 Hospital Staff"]
        B["🩸 Blood Bank Admin"]
        P["🌐 Public Visitor"]
    end

    subgraph Security ["🛡️ Security & Routing Tier (.htaccess / Session)"]
        AUTH["🔑 auth.php / session_check.php"]
        CSRF["🔒 256-bit CSRF Token Validation"]
        SAN["🧼 XSS Sanitization & Route Guards"]
    end

    subgraph Core ["⚙️ Business Logic Tier"]
        AVAIL["🔍 check_availability.php (ABO Engine)"]
        REQ["📋 request.php / update_request_status.php"]
        DON["💉 donate.php / update_donation_status.php"]
        LOC["📍 get_nearby_centers.php (Haversine SQL)"]
        CERT["📜 certificate.php (A4 Print Engine)"]
    end

    subgraph External ["🌐 External Integrations"]
        GMAPS["🗺️ Google Maps & Places API"]
        MAIL["📧 Custom Socket SMTP (TLS 1.2/1.3)"]
        SMS["📱 Fast2SMS / Twilio REST API"]
        WA["💬 WhatsApp Direct API"]
    end

    subgraph DB ["🗄️ Persistence Tier (MySQL InnoDB)"]
        T1[("users")]
        T2[("inventory (FOR UPDATE)")]
        T3[("donations")]
        T4[("requests")]
        T5[("notifications")]
    end

    Client --> Security
    Security --> Core
    Core --> External
    Core --> DB
```

---

## 👥 Portals & User Experience

<p align="center">
  <img src="assets/portal-architecture.svg" alt="BloodSync Portals Ecosystem" width="100%" />
</p>

<details open>
<summary><b>🔍 1. Public Explorer & Center Directory (<code>index.html</code>, <code>centers.php</code>)</b></summary>
<br>

- Interactive blood compatibility checker modal allowing anyone to test donor-recipient matching.
- Searchable directory of **38+ registered hospitals and blood banks across Gujarat** (Ahmedabad, Surat, Vadodara, Rajkot, Gandhinagar, Bhavnagar, Jamnagar, Bhuj, etc.).
- Direct calling, address lookup, and real-time inventory inspection.
</details>

<details open>
<summary><b>👤 2. User & Donor Operations (<code>user.php</code>)</b></summary>
<br>

- **Donate Blood:** Submit donation pledges to any registered center with date and time preferences.
- **Request Blood:** Submit standard or emergency requests with automatic GPS coordinate tagging.
- **Live Inventory Radar:** Search real-time available units with ABO compatibility fallback.
- **Honors & Certificates:** Download or print personalized official Certificates of Appreciation once a pledge is verified.
- **Notifications Inbox:** Live notifications feed tracking request fulfillment and dispatch alerts.
</details>

<details open>
<summary><b>🏥 3. Hospital Care Hub (<code>hospital.php</code>)</b></summary>
<br>

- **Emergency Priority Requisitions:** Toggle emergency flag to trigger audio alerts and priority placement at the destination blood bank.
- **Bulk Patient Orders:** Request multiple blood units with patient reference details and ambulance destination coordinates.
- **Fulfillment Tracking:** Track live progress from `pending` → `completed` → `received`.
</details>

<details open>
<summary><b>🩸 4. Blood Bank Operations Command (<code>bank.php</code>)</b></summary>
<br>

- **Command Center:** Real-time KPI summary showing total units in stock, pending emergency orders, and verified donors.
- **Audio Siren Alert:** Automated sound alert for incoming urgent hospital requests.
- **Atomic Stock Deductions:** Verify and approve requests with instantaneous row-locked inventory deductions.
- **Inventory Matrix Manager:** Live editable grid to quickly update or adjust unit stocks per blood group.
- **Dispatch Navigator:** One-click turn-by-turn driving instructions to the requester's GPS location.
- **Export & Audit:** One-click CSV reporting formatted for Microsoft Excel.
</details>

---

## 🗄 Relational Database Schema

```mermaid
erDiagram
    users ||--o{ inventory : "operates / stocks"
    users ||--o{ donations : "pledges / accepts"
    users ||--o{ requests : "initiates / dispatches"
    requests ||--o{ notifications : "generates"

    users {
        int id PK
        string name "User / Center Name"
        string email UK "Unique Login Email"
        string password "Bcrypt Hashed"
        string phone "Contact Phone"
        date date_of_birth "DOB for Age Validation"
        tinyint age "Calculated Age"
        enum role "user, hospital, bank"
        string city "City / District"
        text address "Physical Address"
        decimal latitude "GPS Latitude"
        decimal longitude "GPS Longitude"
        timestamp created_at
    }

    inventory {
        int center_id PK, FK "References users.id"
        varchar blood_type PK "A+, A-, B+, B-, etc."
        int units "Available Unit Count"
    }

    donations {
        int id PK
        int user_id FK "Donor ID"
        int center_id FK "Receiving Center ID"
        string name "Donor Full Name"
        string phone "Donor Phone"
        tinyint age "Age at Donation"
        varchar blood_type "Donated Blood Group"
        int units "Donated Units"
        enum status "pending, completed"
        timestamp created_at
    }

    requests {
        int id PK
        int user_id FK "Requester ID"
        int center_id FK "Target Center ID"
        string requester_name "Patient / Hospital Name"
        enum requester_type "user, hospital"
        string phone "Emergency Contact"
        varchar blood_type "Required Blood Group"
        int units "Required Units"
        enum status "pending, completed, received"
        boolean is_urgent "Emergency Priority Flag"
        decimal latitude "Delivery GPS Lat"
        decimal longitude "Delivery GPS Lng"
        string location_address "Delivery Address"
        timestamp created_at
    }

    notifications {
        int id PK
        int request_id FK "References requests.id"
        string recipient_name "Recipient"
        string recipient_phone "Phone Number"
        string recipient_email "Email Address"
        string type "Email, SMS, WhatsApp"
        string subject "Notification Subject"
        text message "Full Message Body"
        enum status "sent, logged, failed"
        datetime created_at
    }
```

---

## 🛠 Tech Stack & Core Technologies

<div align="center">

| Domain | Technologies |
|---|---|
| **Core Backend** | ![PHP](https://img.shields.io/badge/PHP-777BB4?style=flat-square&logo=php&logoColor=white) ![Apache](https://img.shields.io/badge/Apache-D22128?style=flat-square&logo=apache&logoColor=white) |
| **Database** | ![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=flat-square&logo=mysql&logoColor=white) ![InnoDB](https://img.shields.io/badge/Engine-InnoDB-005C84?style=flat-square) |
| **Frontend & UI** | ![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=flat-square&logo=html5&logoColor=white) ![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=flat-square&logo=css3&logoColor=white) ![JavaScript](https://img.shields.io/badge/JavaScript-ES6+-F7DF1E?style=flat-square&logo=javascript&logoColor=black) ![jQuery](https://img.shields.io/badge/jQuery-0769AD?style=flat-square&logo=jquery&logoColor=white) |
| **Maps & Spatial** | ![Google Maps](https://img.shields.io/badge/Google%20Maps%20API-4285F4?style=flat-square&logo=googlemaps&logoColor=white) ![Haversine](https://img.shields.io/badge/Spatial-Haversine%20SQL-34A853?style=flat-square) |
| **Alerts & Gateways** | ![SMTP Socket](https://img.shields.io/badge/SMTP-TLS%20Socket-EA4335?style=flat-square) ![Fast2SMS](https://img.shields.io/badge/SMS-Fast2SMS-FF6B6B?style=flat-square) ![Twilio](https://img.shields.io/badge/Twilio-REST%20API-F22F46?style=flat-square&logo=twilio&logoColor=white) ![WhatsApp](https://img.shields.io/badge/WhatsApp-Click--to--Chat-25D366?style=flat-square&logo=whatsapp&logoColor=white) |
| **Security** | ![Bcrypt](https://img.shields.io/badge/Auth-Bcrypt-4B5563?style=flat-square) ![CSRF](https://img.shields.io/badge/CSRF-256--bit%20Tokens-10B981?style=flat-square) ![Pessimistic Locking](https://img.shields.io/badge/Concurrency-FOR%20UPDATE-6366F1?style=flat-square) |

</div>

---

## 📁 Directory Structure

```text
BloodSync/
├── assets/                       # Custom SVG vector graphics, diagrams & badges
│   ├── header-hero.svg           # High-DPI dark vector hero banner
│   ├── ecg-divider.svg           # Heartbeat pulse section divider
│   ├── portal-architecture.svg   # 3-tier user ecosystem infographic
│   └── footer-card.svg           # Project lead author card (Vansh)
├── .htaccess                     # Apache security hardening, sensitive file blocking & security headers
├── .env                          # Local environment variables (DB, API keys, SMTP credentials)
├── .env.example                  # Template configuration environment file
├── .gitignore                    # Git ignore specifications
├── banner.png                    # Repository hero banner artwork
├── style.css                     # Master custom design system & glassmorphism theme
├── README.md                     # Master documentation & visual guide
├── BloodSync_Technical_Doc.md    # Deep-dive architectural specification & API manual
├── BloodSync_Codebase.md         # Full annotated codebase walkthrough
│
├── config.php                    # Environment loader, Google Maps & SMS/SMTP mailer helpers
├── db.php                        # Centralized MySQLi connection handler
├── session_check.php             # Session validation, cookie flags & CSRF token generator
├── auth.php                      # Authentication processor & password verification
├── register_handler.php          # Multi-role registration & automated age calculator
├── logout.php                    # Secure session termination & cookie purge
├── error_page.php                # Unified error handling UI renderer
│
├── schema.sql                    # Database schema with 38 pre-seeded Gujarat centers
├── init.php                      # CLI database initialization and setup assistant
├── migrate_dob.php               # Database migration for DOB & age fields
├── migrate_location.php          # Database migration for latitude/longitude coordinate fields
│
├── index.html                    # Public landing page with compatibility calculator
├── login.html                    # Multi-role authentication interface
├── register.html                 # Multi-role registration interface
├── forgot_password.php           # Password recovery request handler
├── reset_password.php            # Secure token-based password reset interface
├── user.php                      # Donor & recipient dashboard
├── hospital.php                  # Hospital operations portal
├── bank.php                      # Blood bank central operations console
├── centers.php                   # Public interactive center locator directory
├── certificate.php               # Printable A4 blood donation certificate generator
├── verify.php                    # Public certificate authentication & QR resolver
├── request_details.php           # Request GPS location map (Leaflet / Google Maps)
├── export_csv.php                # CSV export engine with formula injection prevention
│
├── donate.php                    # Donation pledge handler
├── request.php                   # Blood requisition submission handler
├── check_availability.php        # ABO/Rh compatibility & proximity search API
├── update_request_status.php     # Request approval & atomic inventory deduction
├── update_donation_status.php    # In-person donation verification & stock intake
├── update_inventory.php          # Direct stock management API for blood banks
├── get_inventory.php             # Current center inventory stock API
├── get_requests.php              # Priority-sorted request queue API
├── get_stats.php                 # Aggregate metrics summary API
├── get_recent_donations.php      # Public recent donations feed API
├── get_donors.php                # Blood bank donor history records API
├── get_my_donations.php          # User personal donation pledges API
├── get_my_notifications.php      # User live notifications drawer API
├── get_centers.php               # Filterable center directory JSON API
└── get_nearby_centers.php        # Haversine radius search for nearest blood centers
```

---

## ⚡ Installation & Setup

### Prerequisites
- **Web Server:** [XAMPP](https://www.apachefriends.org/) (recommended), WampServer, or LAMP stack with Apache & MySQL.
- **PHP:** Version 7.4 or 8.x with `mysqli`, `curl`, and `openssl` enabled.
- **Database:** MySQL 5.7+ or MariaDB 10.4+.

### Step-by-Step Installation

```bash
# 1. Clone the repository into your XAMPP web directory
cd c:\xampp\htdocs
git clone https://github.com/Flick-Works/Vansh_BloodSync.git
cd BloodSync
```

```bash
# 2. Configure your environment
# Copy the sample file to .env and adjust your settings
copy .env.example .env
```

Edit your `.env` file with your configuration:
```ini
DB_HOST=localhost
DB_USER=root
DB_PASS=
DB_NAME=blood_bank
DB_PORT=3306

# Optional: Add your Google Maps & SMTP credentials
GOOGLE_MAPS_API_KEY=
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=your-email@gmail.com
SMTP_PASS=your-app-password
```

```bash
# 3. Initialize the database
# Run the automated database initializer via CLI:
php init.php

# OR import schema.sql directly into MySQL via phpMyAdmin
```

```bash
# 4. Launch in your browser
# Ensure Apache and MySQL are running in your XAMPP Control Panel, then visit:
http://localhost/BloodSync/index.html
```

---

## 🔑 Demo Credentials

All pre-seeded demo accounts share the default password: **`admin123`**

| Role | Portal / Center Name | Email Address | Password | Location |
|:---:|---|---|:---:|:---:|
| 🩸 **Blood Bank** | Ahmedabad Red Cross Blood Centre | `bank@bloodsync.com` | `admin123` | Ahmedabad |
| 🏥 **Hospital** | Civil Hospital Regional Blood Center | `hospital@bloodsync.com` | `admin123` | Ahmedabad |
| 👤 **User (Donor)** | Demo User | `user@bloodsync.com` | `admin123` | Gujarat |
| 🩸 **Blood Bank** | Prathama Blood Centre | `prathama@bloodsync.com` | `admin123` | Ahmedabad |
| 🏥 **Hospital** | Apollo Hospitals Blood Bank | `apollo.ahd@bloodsync.com` | `admin123` | Ahmedabad |
| 🏥 **Hospital** | Gandhinagar Civil Hospital | `gandhinagar@bloodsync.com` | `admin123` | Gandhinagar |
| 🩸 **Blood Bank** | Surat Rakt Daan Kendra | `surat@bloodsync.com` | `admin123` | Surat |

> [!TIP]
> Over 30 additional verified hospital and blood bank locations are pre-seeded across Vadodara, Rajkot, Bhavnagar, Jamnagar, and Bhuj in `schema.sql`.

---

## 🛡️ Security & Reliability Architecture

```
                               🔒 DEFENSE IN DEPTH
 ┌─────────────────────────────────────────────────────────────────────────────┐
 │  1. Apache Hardening   → .htaccess blocks .env, .sql, .git, and disables index│
 │  2. CSRF Mitigation    → 256-bit cryptographically secure token validation  │
 │  3. XSS Sanitization   → Client-side escapeHtml() + Server htmlspecialchars │
 │  4. Auth Protection    → Bcrypt hashing + session_regenerate_id() on login   │
 │  5. Concurrency Safe   → Pessimistic row locking (SELECT ... FOR UPDATE)     │
 │  6. SQL Injection Safe → Strict parameterized MySQLi prepared statements     │
 │  7. CSV Injection Safe → Sanitization of formula trigger symbols (=, +, -, @)│
 └─────────────────────────────────────────────────────────────────────────────┘
```

1. **Pessimistic Concurrency Locking (`FOR UPDATE`):**
   ```sql
   -- Atomic inventory lock during request approval
   START TRANSACTION;
   SELECT units FROM inventory WHERE center_id = ? AND blood_type = ? FOR UPDATE;
   UPDATE inventory SET units = units - ? WHERE center_id = ? AND blood_type = ?;
   COMMIT;
   ```
   *Guarantees zero double-allocation or race condition issues when two hospitals simultaneously order the last remaining blood units.*

2. **Cross-Site Request Forgery (CSRF) Guard:**
   - 256-bit entropy token generated via `random_bytes(32)`.
   - Verified via timing-attack safe `hash_equals()` across form POST, JSON payloads (`php://input`), and `X-CSRF-Token` headers.

3. **Formula Injection (CSV Injection) Prevention:**
   - Prepend characters like `=`, `+`, `-`, `@`, `|`, `\t`, `\r` with single quotation marks before CSV generation to protect spreadsheet software.

---

## 📡 API Endpoints Reference

| Endpoint | Method | Role | Description |
|---|:---:|:---:|---|
| `/auth.php` | `POST` | Public | Authenticates credentials and starts role-based session. |
| `/register_handler.php` | `POST` | Public | Registers users with automatic age validation. |
| `/check_availability.php` | `GET` | Session | Returns compatible blood units sorted by proximity and matching rules. |
| `/get_nearby_centers.php` | `GET` | Session | Spatial Haversine search within user-specified radius (km). |
| `/donate.php` | `POST` | User | Submits new blood donation pledge (pending verification). |
| `/update_donation_status.php`| `POST` | Bank | Verifies donation pledge in-person and increments center stock. |
| `/request.php` | `POST` | User/Hospital | Submits urgent or standard blood requisition with GPS coordinates. |
| `/update_request_status.php` | `POST` | Bank/Hospital | Approves request, locks inventory `FOR UPDATE`, triggers notifications. |
| `/update_inventory.php` | `POST` | Bank | Direct inventory stock management endpoint. |
| `/get_inventory.php` | `GET` | Bank | Returns live blood unit counts per group. |
| `/get_requests.php` | `GET` | Session | Returns active/historical request queue. |
| `/export_csv.php` | `GET` | Bank | Generates sanitized CSV report for inventory and donors. |
| `/certificate.php` | `GET` | User | Generates printable A4 official blood donation certificate. |
| `/verify.php` | `GET` | Public | Authenticates certificate authenticity via ID or QR code. |
| `/forgot_password.php` | `POST` | Public | Generates time-limited password recovery token. |
| `/reset_password.php` | `POST` | Public | Validates reset token and sets new Bcrypt hashed password. |
| `/request_details.php` | `GET` | Session | Interactive Map (Leaflet / Google Maps) & Turn-by-Turn GPS navigator. |

---

## 🤝 Contributing

Contributions make the open-source community an incredible space to learn, inspire, and create:

1. **Fork** the Project
2. Create your Feature Branch (`git checkout -b feature/AmazingFeature`)
3. Commit your Changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the Branch (`git push origin feature/AmazingFeature`)
5. Open a **Pull Request**

---

## 📄 License

Distributed under the **MIT License**.

```text
MIT License

Copyright (c) 2026 Vansh

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.
```

See [LICENSE](LICENSE) for the complete legal text.

---

<div id="-author" align="center">

<p align="center">
  <img src="assets/footer-card.svg" alt="Crafted with Passion by Vansh" width="100%" />
</p>

<p align="center">
  <a href="#-bloodsync">
    <img src="https://img.shields.io/badge/⬆-Back%20to%20Top-1A1A1A?style=flat-square" alt="Back to Top" />
  </a>
</p>

---

<sub>© 2026 BloodSync by Vansh. All rights reserved. Built for humanitarian impact and healthcare innovation.</sub>

</div>
