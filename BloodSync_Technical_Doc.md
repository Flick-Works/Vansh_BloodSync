# BloodSync — Comprehensive Technical Documentation

## 1. Project Overview & System Architecture

**BloodSync** is an enterprise-grade, real-time Blood Bank Management and Emergency Blood Dispatch System designed to bridge the operational gap between public blood donors, recipient patients, medical hospital staff, and licensed blood bank facilities.

The platform provides dedicated, role-authenticated workspaces for donors, hospitals, and blood banks. Key capabilities include per-center multi-tenant inventory tracking, real-time emergency geolocation with Google Places autocomplete & interactive Google Maps pin placement, an algorithmic ABO/Rh medical compatibility matcher, a two-stage donation verification lifecycle with digital certificate generation, concurrency-safe atomic inventory deductions, and automated multi-channel emergency notifications via SMTP email, SMS, and WhatsApp.

### Tech Stack & System Specifications
- **Frontend:** Vanilla HTML5, CSS3 (Modular design system in `style.css`), Vanilla JavaScript (ES6 Fetch API, Geolocation API), jQuery 3.6 & Select2.
- **Backend:** PHP 7.4+ / 8.x (Procedural with MySQLi, prepared parameterized statements, and transaction row locking).
- **Database:** MySQL 5.7+ / MariaDB 10.4+ (`blood_bank` database with InnoDB engine and `utf8mb4` character set).
- **Runtime Environment:** Apache HTTP Server / XAMPP on Windows/Linux.
- **External Services & Protocols:**
  - Google Maps JavaScript API & Google Places Library (Autocomplete location search & interactive dispatch mapping).
  - Native Socket SMTP Client over TLS/SSL (Direct stream sockets with Gmail, Brevo, SendGrid, etc.).
  - Fast2SMS bulkV2 & Twilio REST API (Direct SMS dispatch).
  - WhatsApp Click-to-Chat Deep Links (`wa.me`).

### System Architecture & Data Flow

```text
                               +-------------------------------------------------------+
                               |                 Client Browser UI                     |
                               |    Donors (user.php)     |   Hospitals (hospital.php) |
                               |    Banks (bank.php)      |   Directory (centers.php)  |
                               +---------------------------+---------------------------+
                                                           |
                                               HTTPS / AJAX (Fetch API)
                                                           |
                                                           v
                               +-------------------------------------------------------+
                               |                Apache Web Server                      |
                               +-------------------------------------------------------+
                                                           |
                      +------------------------------------+------------------------------------+
                      |                                    |                                    |
                      v                                    v                                    v
       +------------------------------+     +------------------------------+     +------------------------------+
       |     Auth & Session Guard     |     |   Transactional Controllers  |     |      External Gateways       |
       |  - session_check.php         |     |  - donate.php                |     |  - Google Maps & Places API  |
       |  - auth.php (password_verify)|     |  - request.php               |     |  - Turn-by-Turn Directions   |
       |  - register_handler.php      |     |  - update_request_status.php |     |  - SMTP (Socket TLS/SSL)     |
       |  - logout.php                |     |  - update_donation_status.php|     |  - Fast2SMS / Twilio API     |
       +------------------------------+     |  - update_inventory.php      |     +------------------------------+
                      |                     +------------------------------+                    |
                      +------------------------------------+------------------------------------+
                                                           |
                                               MySQLi (Prepared Queries)
                                                           |
                                                           v
                               +-------------------------------------------------------+
                               |              MySQL Database (blood_bank)              |
                               |  - users                 - donations                  |
                               |  - inventory (per-center)- requests                   |
                               |  - notifications                                      |
                               +-------------------------------------------------------+
```

---

## 2. Database Schema & Data Dictionary

The application uses the `blood_bank` database consisting of 5 relational tables initialized through `schema.sql` or `init.php`.

### 2.1 Table: `users`
**Purpose:** Central entity table storing registered accounts for Donors (`user`), Hospitals (`hospital`), and Blood Banks (`bank`).
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | INT | PRIMARY KEY, AUTO_INCREMENT | Unique identifier for the user / organization. |
| `name` | VARCHAR(100) | NOT NULL | Full name of donor, hospital, or blood bank facility. |
| `email` | VARCHAR(100) | UNIQUE, NOT NULL | Account login email address. |
| `password` | VARCHAR(255) | NOT NULL | Bcrypt password hash generated via `password_hash()`. |
| `phone` | VARCHAR(20) | NULL | Contact telephone or mobile number. |
| `date_of_birth`| DATE | NULL | Date of birth for donors (used for eligibility validation). |
| `age` | TINYINT UNSIGNED| NULL | Calculated age in years derived from date of birth. |
| `role` | ENUM | NOT NULL | Account role: `'user'`, `'hospital'`, or `'bank'`. |
| `city` | VARCHAR(100) | NULL | City of residence or hospital/bank location. |
| `address` | TEXT | NULL | Detailed street address / facility premises. |
| `latitude` | DECIMAL(10,8)| NULL | Geographic latitude coordinate for spatial proximity. |
| `longitude` | DECIMAL(11,8)| NULL | Geographic longitude coordinate for spatial proximity. |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Account creation timestamp. |

### 2.2 Table: `inventory`
**Purpose:** Multi-tenant stock records tracking available units per blood group for each individual blood bank facility.
| Column | Type | Constraints | Description |
|---|---|---|---|
| `center_id` | INT | PRIMARY KEY, FK -> `users(id)` | Foreign key linking stock to a specific blood bank. |
| `blood_type`| VARCHAR(10) | PRIMARY KEY | Blood group: `'O+'`, `'A+'`, `'B+'`, `'AB+'`, `'O-'`, `'A-'`, `'B-'`, `'AB-'`. |
| `units` | INT | DEFAULT 0 | Currently available units in storage. |

### 2.3 Table: `donations`
**Purpose:** Tracks donor pledge records and verified blood donation events.
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | INT | PRIMARY KEY, AUTO_INCREMENT | Unique donation transaction record ID. |
| `user_id` | INT | NOT NULL, FK -> `users(id)` | Donor user ID who pledged/made the donation. |
| `center_id` | INT | NOT NULL, FK -> `users(id)` | Blood bank facility receiving the donation. |
| `name` | VARCHAR(100) | NULL | Donor's display name at the time of pledge. |
| `phone` | VARCHAR(20) | NULL | Donor's contact phone number. |
| `age` | TINYINT UNSIGNED| NULL | Donor's age at the time of pledge. |
| `blood_type`| VARCHAR(10) | NULL | Blood group donated. |
| `units` | INT | DEFAULT 1 | Quantity of units pledged/donated. |
| `status` | ENUM | DEFAULT 'pending' | `'pending'` (pledged by donor) or `'completed'` (verified by bank). |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Timestamp when the pledge was logged. |

### 2.4 Table: `requests`
**Purpose:** Stores blood supply requests submitted by individual users or hospitals.
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | INT | PRIMARY KEY, AUTO_INCREMENT | Unique blood request identifier. |
| `user_id` | INT | NOT NULL, FK -> `users(id)` | Requester account ID. |
| `center_id` | INT | NOT NULL, FK -> `users(id)` | Target blood bank assigned to fulfill the request. |
| `requester_name`| VARCHAR(100)| NULL | Individual name or hospital department name. |
| `requester_type`| ENUM | DEFAULT 'user' | Source type: `'user'` (individual emergency) or `'hospital'`. |
| `phone` | VARCHAR(20) | NULL | Requester's contact phone number. |
| `blood_type`| VARCHAR(10) | NULL | Requested blood group. |
| `units` | INT | DEFAULT 1 | Number of units needed. |
| `status` | ENUM | DEFAULT 'pending' | Current status: `'pending'`, `'completed'` (approved), or `'received'`. |
| `is_urgent` | TINYINT(1) | DEFAULT 0 | Emergency flag: `1` for critical priority, `0` for routine. |
| `latitude` | DECIMAL(10,8)| NULL | Emergency GPS latitude for ambulance and pickup navigation. |
| `longitude`| DECIMAL(11,8)| NULL | Emergency GPS longitude for ambulance and pickup navigation. |
| `location_address`| VARCHAR(255)| NULL | Reverse-geocoded or user-supplied emergency street address. |
| `created_at`| TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Request submission timestamp. |

### 2.5 Table: `notifications`
**Purpose:** Audit log of all automated dispatches sent to users and hospitals upon request approval.
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | INT | PRIMARY KEY, AUTO_INCREMENT | Unique notification identifier. |
| `request_id` | INT | NOT NULL, KEY `idx_req` | Associated blood request ID. |
| `recipient_name`| VARCHAR(100)| NULL | Recipient person or institution. |
| `recipient_phone`| VARCHAR(20)| NULL | Recipient telephone number. |
| `recipient_email`| VARCHAR(100)| NULL | Recipient email address. |
| `type` | VARCHAR(30) | DEFAULT 'email' | Dispatch channel: `'email'`, `'sms'`, etc. |
| `subject` | VARCHAR(255) | NULL | Notification subject line. |
| `message` | TEXT | NULL | Plain text or HTML body of the message. |
| `status` | ENUM | DEFAULT 'sent' | Delivery status: `'sent'`, `'logged'`, or `'failed'`. |
| `created_at`| DATETIME | DEFAULT CURRENT_TIMESTAMP | Dispatch timestamp. |

---

## 3. Comprehensive File-by-File Technical Breakdown

### 3.1 Core Configuration & Infrastructure
- **`config.php`**: Central configuration loader. Parses `.env` key-value pairs without third-party dependencies. Configures Google Maps API helper (`getGoogleMapsApiKey()`, `renderGoogleMapsScript()`). Implements `sendSmsNotification()` using Fast2SMS API v3 or Twilio REST API. Implements `sendEmailNotification()` with a custom stream socket client executing direct SMTP handshakes (EHLO, STARTTLS, AUTH LOGIN, MAIL FROM, RCPT TO, DATA) with fallback to `mail()`.
- **`db.php`**: Database connector establishing a shared `mysqli` instance (`$db`) configured with `utf8mb4`. Detects AJAX / JSON headers vs standard HTTP to output structured JSON error payloads or styled error pages when MySQL is unavailable.
- **`session_check.php`**: Session authentication engine. Exposes `requireLogin(array $allowed_roles)` to enforce role-based access control and redirect unauthorized visitors to `login.html`. Provides `getCurrentUser()` to retrieve authenticated user attributes.
- **`error_page.php`**: Formatted error template rendering friendly error cards with return links for unexpected exceptions.
- **`.env` / `.env.example`**: Environment configuration files defining database connection variables (`DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`, `DB_PORT`), `GOOGLE_MAPS_API_KEY`, SMS credentials, and SMTP mailer parameters.

### 3.2 Authentication & User Onboarding
- **`index.html`**: Public landing page. Features hero banner, dynamic statistics, eligibility checker modal with ABO & Rh compatibility chart, and entry cards routing users to role-specific login flows.
- **`login.html`**: Unified authentication interface featuring interactive role selection tabs (`user`, `hospital`, `bank`), password visibility toggles, and form submission to `auth.php`.
- **`auth.php`**: Authentication processor. Receives `POST` email, password, and role. Queries `users` table via prepared statement, validates credentials with `password_verify()`, initializes `$_SESSION` parameters (`user_id`, `user_name`, `user_email`, `user_phone`, `user_age`, `role`), and routes to the appropriate dashboard.
- **`register.html`**: Comprehensive registration portal supporting user, hospital, and blood bank profiles. Incorporates client-side date-of-birth picker and dynamic field toggling based on role.
- **`register_handler.php`**: Registration handler. Validates password complexity, computes donor age from `date_of_birth`, hashes passwords via `password_hash(..., PASSWORD_DEFAULT)`, checks email uniqueness, inserts the new record into `users`, initializes the user session, and auto-logs in the user.
- **`logout.php`**: Session termination script that wipes all session variables, destroys the session, and redirects to `index.html`.

### 3.3 Dashboards & Portal Interfaces
- **`user.php`**: Donor & Recipient Workspace.
  - *Donation Pledge:* Select blood bank, blood group, and units to pledge a donation (`donate.php`).
  - *Smart Request:* Check real-time blood bank availability with compatibility matching (`check_availability.php`).
  - *Location Search & Geolocation:* HTML5 Geolocation API ("Use My Current Location") and Google Places Autocomplete to pinpoint coordinates.
  - *My Donations:* Polls `get_my_donations.php` to display pledges and generate official certificates (`certificate.php`).
  - *My Requests:* Polls `get_requests.php?scope=mine` to display active requests and map links (`request_details.php`).
  - *Live Alerts:* Polls `get_my_notifications.php` to display approval popups and pickup notices.
- **`hospital.php`**: Hospital Operations Portal.
  - *Bulk Requests:* Submit hospital supply requests specifying units, priority flag, and target blood bank.
  - *Request Tracking:* Polls `get_requests.php?scope=mine` to monitor pending vs approved requests.
  - *Receipt Acknowledgement:* Provides "Mark Received" action calling `update_request_status.php` to complete the transfer lifecycle.
- **`bank.php`**: Blood Bank Operations Center.
  - *KPI Cards:* Real-time counts of total stock units, total requests, and total donations (`get_stats.php`).
  - *Inventory Manager:* Per-center blood stock display with low-stock warnings (< 5 units) and modal editor (`update_inventory.php`).
  - *Donor Requests Queue:* Review incoming donation pledges with "Confirm Donation" action (`update_donation_status.php`) that increments inventory.
  - *Donor Records:* Filterable table of past donors with contact details and export links (`get_donors.php`).
  - *Active Blood Requests:* Real-time queue prioritizing emergency requests, audible alarm sound integration, and one-click approval with concurrency locking (`update_request_status.php`).
  - *Approval Modal:* Visual confirmation displaying dispatched SMS, Email, and direct WhatsApp contact link.
- **`centers.php`**: Public Center Directory.
  - Searchable, filterable list of all registered blood banks and hospitals across Gujarat with live stock status and contact details.
- **`style.css`**: Central design system implementing modern CSS custom properties, responsive grids, card containers, badge components, smooth transitions, and print media queries.

### 3.4 Transaction & Request Handlers
- **`donate.php`**: Handles donor pledge form submissions. Validates user age and required fields, inserts record into `donations` with `status = 'pending'`, and renders confirmation view.
- **`request.php`**: Handles blood request form submissions from users and hospitals. Validates target blood bank role, sanitizes latitude/longitude coordinates, records emergency flag, inserts record into `requests` with `status = 'pending'`, and renders confirmation view with map link.
- **`update_request_status.php`**: Processes request approvals by blood banks (`status = 'completed'`) and receipt acknowledgements by hospitals (`status = 'received'`).
  - *Concurrency Protection:* Opens database transaction and locks inventory with `SELECT units FROM inventory ... FOR UPDATE`.
  - *Stock Verification:* Validates available units >= requested units; rolls back transaction if stock is insufficient.
  - *Atomic Deduction:* Deducts units from `inventory` and updates `requests.status = 'completed'`.
  - *Notification Dispatch:* Dispatches automated Email and SMS via `config.php`, generates WhatsApp link, and logs audit record into `notifications` table. Returns JSON status.
- **`update_donation_status.php`**: Confirms pending donation pledges. Verifies blood bank ownership, opens transaction, updates `donations.status = 'completed'`, and atomically increments `inventory.units` for that center.
- **`update_inventory.php`**: Receives JSON payload of blood types and unit counts from blood bank administrators, executing `INSERT ... ON DUPLICATE KEY UPDATE` to update stock levels.

### 3.5 Specialized Views & Utilities
- **`certificate.php`**: Donor Certificate Generator. Validates authenticated user ownership of completed donation, generates an official A4-landscape Certificate of Appreciation complete with recipient name, blood bank name, verification credentials, and print-optimized styles.
- **`request_details.php`**: Dedicated Emergency Location Viewer. Renders interactive map via Google Maps JavaScript API centered on request coordinates with custom markers and InfoWindows, displaying emergency details, turn-by-turn navigation link, and status badge with graceful fallback when unauthenticated.
- **`export_csv.php`**: Administrative CSV report generator. Downloads a timestamped CSV containing the center's current inventory levels and complete donor history with Excel formula protection for phone numbers and dates.

### 3.6 REST API & Data Endpoints
- **`check_availability.php`**: Intelligent Blood Availability API.
  - Implements medical ABO/Rh compatibility matrix.
  - Calculates Haversine distance formula in SQL when coordinates are provided.
  - Filters by active blood banks with sufficient stock (`units >= requested_units`).
  - Orders results by exact match priority, distance, and stock quantity. Returns JSON.
- **`get_nearby_centers.php`**: Geospatial radius search API returning all blood banks within a configurable kilometer radius (default 150km) with full inventory breakdowns and distance metrics.
- **`get_inventory.php`**: Returns JSON object of blood units available per group for the logged-in blood bank center (`WHERE center_id = $userId`).
- **`get_requests.php`**: Fetches requests matching scope (`hospital`, `mine`, or center queue) sorted by urgency (`is_urgent DESC`) and status.
- **`get_stats.php`**: Returns JSON object with aggregate metrics (`total_blood`, `total_requests`, `total_donations`) for the authenticated blood bank.
- **`get_recent_donations.php`**: Returns the 5 most recent donations across the platform.
- **`get_donors.php`**: Returns complete list of donors who contributed to the authenticated blood bank.
- **`get_my_donations.php`**: Returns donation pledge history and verification statuses for the logged-in user.
- **`get_my_notifications.php`**: Returns the 20 most recent approval alerts and pickup notifications for the logged-in user.
- **`get_centers.php`**: Returns JSON array of registered blood banks and hospitals filterable by city and search query.

### 3.7 Database Scripts & Migrations
- **`schema.sql`**: Full MySQL database dump for phpMyAdmin. Creates all 5 tables with foreign keys and seeds 38 verified medical centers across Gujarat with pre-populated inventories and demo logins.
- **`init.php`**: Command-line database setup script (`php init.php`) for automated deployment, resetting and reseeding tables.
- **`migrate_dob.php`**: Non-destructive SQL migration adding `date_of_birth` and `age` columns to existing `users` and `donations` tables.
- **`migrate_location.php`**: Non-destructive SQL migration adding `latitude`, `longitude`, and `location_address` columns to existing `users` and `requests` tables.

---

## 4. Core Features & Business Logic Workflows

### 4.1 Medical ABO & Rh Compatibility Engine
BloodSync enforces strict medical transfusion rules when querying blood availability (`check_availability.php` and `get_nearby_centers.php`):

```text
Recipient Blood Group  -->  Compatible Donor Blood Groups
-----------------------------------------------------------
O-                     -->  O- (Universal Red Cell Donor)
O+                     -->  O+, O-
A-                     -->  A-, O-
A+                     -->  A+, A-, O+, O-
B-                     -->  B-, O-
B+                     -->  B+, B-, O+, O-
AB-                    -->  AB-, A-, B-, O-
AB+                    -->  AB+, AB-, A+, A-, B+, B-, O+, O- (Universal Recipient)
```
The algorithm first searches for exact matches; if stock is constrained, compatible alternate groups are offered with clear compatibility tags.

### 4.2 Concurrency-Safe Request Approval & Inventory Deduction
When a blood bank administrator approves an incoming request in `update_request_status.php`:
1. **Transaction Begin:** `$db->begin_transaction()`.
2. **Pessimistic Row Lock:** `SELECT units FROM inventory WHERE blood_type = ? AND center_id = ? FOR UPDATE`.
3. **Availability Verification:** If `units < requested_units`, `$db->rollback()` is called and an error JSON response is returned.
4. **Atomic Deduction:** `UPDATE inventory SET units = units - ? WHERE blood_type = ? AND center_id = ?`.
5. **Status Update:** `UPDATE requests SET status = 'completed' WHERE id = ?`.
6. **Transaction Commit:** `$db->commit()`.
7. **Notification Trigger:** Automated email, SMS, and WhatsApp messages are generated and logged in `notifications`.

### 4.3 Two-Stage Donation Verification Lifecycle
To prevent fraudulent stock inflation, donations follow a strict two-stage cycle:
1. **Pledge:** Donor submits pledge in `user.php` (`donate.php`). Record created with `status = 'pending'`. **No inventory is added at this stage.**
2. **Physical Donation & Confirmation:** Donor visits the center. Blood bank administrator inspects incoming pledges in `bank.php` and clicks **Confirm Donation** (`update_donation_status.php`).
3. **Inventory Increment:** The backend atomically marks `donations.status = 'completed'` and adds pledged units to the center's `inventory`.
4. **Certificate Issuance:** The donor dashboard unlocks the verified donation certificate link (`certificate.php?id=...`).

### 4.4 Spatial Proximity & Haversine Distance Search
When latitude and longitude coordinates are captured, the system computes the exact geographical distance in kilometers between the emergency location and all blood banks using the spherical Haversine formula directly in MySQL:

$$\text{Distance} = 6371 \times \arccos\left(\min\left(1.0, \cos(\text{rad}(\text{lat}_1)) \cos(\text{rad}(\text{lat}_2)) \cos(\text{rad}(\text{lng}_2) - \text{rad}(\text{lng}_1)) + \sin(\text{rad}(\text{lat}_1)) \sin(\text{rad}(\text{lat}_2))\right)\right)$$

This allows real-time sorting by closest distance, ensuring emergency dispatches minimize transport transit time.

---

## 5. API & Endpoint Reference Table

| Endpoint | HTTP | Auth Guard | Request Parameters / Payload | Response Type | Description & Logic |
|---|---|---|---|---|---|
| `auth.php` | POST | None | `email`, `password`, `role` | Redirect / HTML | Verifies password hash and creates session. |
| `register_handler.php` | POST | None | `name`, `email`, `password`, `phone`, `date_of_birth`, `role`, `city`, `address` | Redirect / HTML | Computes age, hashes password, registers account. |
| `check_availability.php`| GET | Session | `blood_type`, `units`, `city`, `lat`, `lng` | JSON Array | ABO compatibility & Haversine proximity matcher. |
| `get_nearby_centers.php`| GET | Session | `lat`, `lng`, `blood_type`, `units`, `radius` | JSON Object | Geospatial radius search of blood banks. |
| `donate.php` | POST | `user` | `name`, `phone`, `blood_type`, `units`, `center_id` | HTML View | Logs pending donation pledge. |
| `update_donation_status.php`| POST | `bank` | `donation_id`, `action='confirm'` | JSON Object | Confirms donation and increments stock. |
| `request.php` | POST | `user`/`hospital` | `requester_name`, `requester_type`, `phone`, `blood_type`, `units`, `center_id`, `is_urgent`, `latitude`, `longitude`, `location_address` | HTML View | Submits blood request with location tags. |
| `update_request_status.php`| POST | `bank`/`hospital` | `id`, `status` ('completed'/'received'), `deduct_blood`, `deduct_units` | JSON Object | Row-locked approval, stock deduction, alerts dispatch. |
| `update_inventory.php` | POST | `bank` | JSON: `{"O+": 10, "A+": 15, ...}` | JSON Object | Overwrites stock levels for blood bank center. |
| `get_inventory.php` | GET | `bank` | None (reads session) | JSON Object | Units available by blood group for logged-in bank. |
| `get_requests.php` | GET | Session | `scope` ('mine'/'hospital'), `type` | JSON Array | Filtered, priority-ordered request queue. |
| `get_stats.php` | GET | `bank` | None (reads session) | JSON Object | Summary KPI totals (blood, requests, donations). |
| `get_recent_donations.php`| GET | Public | None | JSON Array | 5 latest platform-wide donations feed. |
| `get_donors.php` | GET | `bank` | None (reads session) | JSON Array | History of donors who contributed to the center. |
| `get_my_donations.php` | GET | `user` | None (reads session) | JSON Array | Personal donation pledge history and certificate links. |
| `get_my_notifications.php`| GET | `user` | None (reads session) | JSON Array | Latest 20 approval notifications and pickup details. |
| `get_centers.php` | GET | Public | `city` (optional), `search` (optional) | JSON Array | Directory of medical centers with stock summary. |
| `export_csv.php` | GET | `bank` | None (reads session) | Text / CSV | Generates downloadable Excel-safe CSV report. |
| `certificate.php` | GET | `user` | `id` (donation ID) | HTML / Print | Renders printable A4 donation certificate. |
| `request_details.php` | GET | Session | `id` (request ID) | HTML View | Displays emergency map pin & driving directions link. |

---

## 6. Configuration & Environment Variables Reference

All runtime variables are declared in `.env` (loaded by `config.php`):

```ini
# Database Connection (MySQL / MariaDB via XAMPP)
DB_HOST=localhost
DB_USER=root
DB_PASS=
DB_NAME=blood_bank
DB_PORT=3306

# Google Maps Platform (Optional)
# Enables Places autocomplete and Google Maps satellite/road tile rendering
GOOGLE_MAPS_API_KEY=YOUR_API_KEY

# SMS Gateways (Optional)
FAST2SMS_API_KEY=YOUR_FAST2SMS_KEY
TWILIO_SID=YOUR_TWILIO_SID
TWILIO_TOKEN=YOUR_TWILIO_TOKEN
TWILIO_FROM=YOUR_TWILIO_PHONE_NUMBER

# Live SMTP Delivery (Optional)
# Authenticated direct SMTP dispatch over TLS/SSL stream socket
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=your-email@gmail.com
SMTP_PASS=your-16-character-app-password
SMTP_SECURE=tls
SMTP_FROM=no-reply@bloodsync.com
SMTP_FROM_NAME="BloodSync Emergency Network"
```
*Note: If external API keys (Google Maps, Fast2SMS, Twilio, SMTP) are omitted, BloodSync automatically switches to resilient offline fallbacks (direct Google Maps turn-by-turn direction links, local database notification audit logging, and direct WhatsApp links).*

---

## 7. Security Architecture & Hardening

BloodSync implements defense-in-depth security principles across all layers:

### 7.1 Web Server Hardening (`.htaccess`)
- **Sensitive File Protection:** Apache `.htaccess` denies direct browser access to `.env*`, `.git/`, `*.sql`, `*.md`, database migration scripts (`migrate_dob.php`, `migrate_location.php`), and CLI-only scripts (`init.php`).
- **Directory Traversal:** `Options -Indexes` disables Apache automatic directory indexing.
- **Security Headers:** Enforces `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `X-XSS-Protection: 1; mode=block`, and `Referrer-Policy: strict-origin-when-cross-origin`.

### 7.2 Anti-CSRF Token Architecture
- **Cryptographic Generation:** `session_check.php` generates cryptographically secure 256-bit random tokens via `random_bytes(32)`.
- **Timing-Safe Verification:** Validated via `hash_equals()` across all state-altering endpoints (`donate.php`, `request.php`, `update_request_status.php`, `update_inventory.php`, `update_donation_status.php`).
- **Hybrid Input Support:** Validates CSRF tokens from standard `$_POST`, JSON payload body (`php://input`), or `X-CSRF-Token` HTTP headers.

### 7.3 Cross-Site Scripting (XSS) Remediation
- **DOM XSS Sanitization:** Replaced all raw template string interpolations with a centralized `escapeHtml()` sanitizer across all interactive dashboards (`bank.php`, `hospital.php`, `user.php`, `centers.php`).
- **Map Marker Escaping:** Marker titles, hospital addresses, and InfoWindow DOM contents in `request_details.php` are escaped with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` and `json_encode()` to prevent script injection.

### 7.4 Session & Authentication Hardening
- **Cookie Security:** Enforces `HttpOnly`, `SameSite=Lax`, and dynamic `Secure` cookie flags on session cookies.
- **Session Regeneration:** Calls `session_regenerate_id(true)` immediately upon login (`auth.php`) and registration (`register_handler.php`) to defend against session fixation attacks.
- **Account Enumeration Defense:** Generic authentication failure messages prevent username/email harvesting.
- **Thorough Session Destruction:** `logout.php` flushes `$_SESSION = []`, explicitly expires the client session cookie, and invokes `session_destroy()`.

### 7.5 CSV Formula Injection Prevention
- In `export_csv.php`, any spreadsheet cell value beginning with dangerous formula execution triggers (`=`, `+`, `-`, `@`, `|`, `\t`, `\r`) is prepended with a single quote (`'`), neutralizing Remote Code Execution (RCE) in Excel/LibreOffice.

### 7.6 Input Boundary & Medical Whitelisting
- Blood unit deductions strictly require `deduct_units > 0` to prevent negative inventory increments.
- Blood type parameters are validated against the strict 8-group medical whitelist: `['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-']`.

### 7.7 High-Performance Querying & Composite Indexing
- **N+1 Bottleneck Removal:** `get_nearby_centers.php` fetches inventory levels for all matching centers in a single batch query (`WHERE center_id IN (...)`).
- **Composite Indexes:** Optimized querying with multi-column composite indexes:
  - `requests`: `KEY idx_center_urgent_status (center_id, is_urgent, status, created_at)`
  - `requests`: `KEY idx_user_status (user_id, status)`
  - `donations`: `KEY idx_center_created (center_id, created_at)`
  - `donations`: `KEY idx_user_status (user_id, status)`
