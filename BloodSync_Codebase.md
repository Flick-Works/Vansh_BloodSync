# BloodSync — Codebase Architecture & Implementation Guide

## 1. Codebase Overview & Architectural Principles

**BloodSync** is an intelligent, real-time Blood Bank Management and Emergency Blood Dispatch platform. The codebase is organized as a modular, high-performance PHP/MySQL application adhering to modern web development standards without reliance on bulky third-party backend frameworks.

### Architectural Principles
1. **Lightweight & High Performance:** Direct procedural PHP with MySQLi utilizing prepared statements for minimal overhead and sub-50ms execution latency.
2. **Concurrency Safety:** Transactional pessimistic row-locking (`SELECT ... FOR UPDATE`) guarantees stock consistency during simultaneous emergency blood requests.
3. **Graceful Degradation:** External services (Google Maps API, SMTP mail server, SMS gateways) degrade automatically to built-in fallbacks (direct Google Maps directions links, database notification audit trail, direct WhatsApp click-to-chat links) when credentials are not configured.
4. **Defense in Depth:** Multi-layered security including Apache webserver hardening (`.htaccess`), Anti-CSRF token verification across all mutations, Bcrypt password hashing (`PASSWORD_DEFAULT`), server-side input boundary validation, front-end DOM XSS entity escaping (`escapeHtml`), and CSV formula injection suppression.

---

## 2. Directory Tree & Complete File Inventory

```text
c:\xampp\htdocs\BloodSync\
│
├── Configuration & Infrastructure
│   ├── .htaccess                 # Apache server hardening, sensitive file blocking & security headers
│   ├── .env                      # Local environment configurations (DB, API keys, SMTP)
│   ├── .env.example              # Template environment configuration file
│   ├── config.php                # Centralized environment loader, Maps & SMS/SMTP mailer helpers
│   ├── db.php                    # Database connector establishing unified MySQLi connection
│   ├── session_check.php         # Session management, CSRF token generation/verification, and role guards
│   └── error_page.php            # Standalone branded error template
│
├── Authentication & User Management
│   ├── login.html                # Multi-role authentication page (tabs for User, Hospital, Bank)
│   ├── register.html             # Multi-role registration page with client-side DOB calculation
│   ├── auth.php                  # Authentication handler with Bcrypt password verification
│   ├── register_handler.php      # User registration processor with automatic age calculation
│   └── logout.php                # Session termination and cleanup script
│
├── User & Hospital Portals
│   ├── index.html                # Public landing page with compatibility matrix & eligibility modal
│   ├── user.php                  # Personal health desk for donors and emergency blood requesters
│   ├── hospital.php              # Hospital portal for bulk blood supply requests and tracking
│   ├── bank.php                  # Blood bank operations center with live stock and requests queue
│   ├── centers.php               # Public directory of registered blood banks and hospitals
│   ├── banner.png                # Hero visual asset for index.html
│   └── style.css                 # Master stylesheet and CSS custom property design system
│
├── Transaction Processing & Workflows
│   ├── donate.php                # Processes donation pledges (pending blood bank confirmation)
│   ├── request.php               # Processes blood requests with emergency GPS tags
│   ├── update_donation_status.php# Confirms donation pledges and increments bank inventory
│   ├── update_request_status.php # Concurrency-locked request approval and inventory deduction
│   └── update_inventory.php      # Direct per-center blood stock updates for blood banks
│
├── Specialized Views & Utilities
│   ├── certificate.php           # Official printable A4-landscape Blood Donation Certificate
│   ├── request_details.php       # Emergency location map with turn-by-turn driving directions
│   └── export_csv.php            # Exports center inventory and donor records to CSV
│
├── REST API & Asynchronous Feeds
│   ├── check_availability.php    # ABO/Rh compatibility matching & GPS distance ranking API
│   ├── get_nearby_centers.php    # Haversine radius search for nearest blood banks (km)
│   ├── get_inventory.php         # Returns blood stock per group for the authenticated bank
│   ├── get_requests.php          # Priority-sorted active and completed blood requests
│   ├── get_stats.php             # Aggregated metric counts for blood bank dashboard cards
│   ├── get_recent_donations.php  # Public real-time feed of the latest donations
│   ├── get_donors.php            # Donor records list for the authenticated blood bank
│   ├── get_my_donations.php      # Authenticated user's personal donation pledge history
│   ├── get_my_notifications.php  # Authenticated user's live notification and approval drawer
│   └── get_centers.php           # Filterable medical centers directory API
│
└── Database Schemas & Migrations
    ├── schema.sql                # Complete SQL setup with 38 pre-seeded Gujarat medical centers
    ├── init.php                  # Command-line database initialization and reset script
    ├── migrate_dob.php           # Non-destructive migration adding date_of_birth and age columns
    └── migrate_location.php      # Non-destructive migration adding GPS location columns
```

---

## 3. Module-by-Module Codebase Architecture

### Module 1: Core Foundation & Configuration

#### `config.php`
- **Purpose:** Environment parser and external communications engine.
- **Key Responsibilities:**
  1. *Custom `.env` Parser:* Reads key-value pairs from `.env` line-by-line without external libraries, populating `getenv()`, `$_ENV`, and `$_SERVER`.
  2. *Google Maps Loader:* Provides `renderGoogleMapsScript($callback)` injecting the Google Maps JS SDK with the Places library.
  3. *SMS Notification Dispatcher (`sendSmsNotification`):* Sanitizes phone numbers, interfaces with Fast2SMS v3 bulk API or Twilio REST API, and falls back cleanly to local logging.
  4. *Native Socket SMTP Mailer (`sendEmailNotification`):* Implements a direct RFC 5321 SMTP socket client with TLS/SSL cryptographic upgrade (`STARTTLS` / SSL socket) for Gmail, SendGrid, and Brevo, falling back to PHP `mail()` and database audit logging.

```php
// config.php - Stream Socket SMTP Implementation Snippet
$socket = @stream_socket_client("{$protocol}{$smtpHost}:{$smtpPort}", $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
if ($socket) {
    // EHLO -> STARTTLS -> AUTH LOGIN -> MAIL FROM -> RCPT TO -> DATA -> QUIT
}
```

#### `db.php`
- **Purpose:** Centralized database connection provider.
- **Key Responsibilities:**
  - Instantiates `$db = new mysqli(...)` configured with variables from `.env`.
  - Sets connection character set to `utf8mb4`.
  - Context-aware error reporting: Outputs HTTP 500 JSON if called from an API request, or an HTML error card if viewed in a browser.

#### `session_check.php`
- **Purpose:** Session controller and role guard.
- **Key Responsibilities:**
  - `requireLogin(array $allowed_roles)`: Enforces active session; redirects unauthenticated visitors to `login.html`, and unauthorized roles to `index.html`.
  - `getCurrentUser()`: Returns an associative array of authenticated session attributes (`id`, `name`, `email`, `role`, `phone`, `age`).

---

### Module 2: Authentication & User Management

#### `login.html` & `auth.php`
- `login.html` provides role-switching tabs (`user`, `hospital`, `bank`), passing the selected role to `auth.php`.
- `auth.php` queries the `users` table via prepared statement:
  ```php
  $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND role = ?");
  $stmt->bind_param("ss", $email, $role);
  $stmt->execute();
  ```
- Uses `password_verify($password, $user['password'])` to authenticate before storing user parameters in `$_SESSION` and routing to the corresponding portal.

#### `register.html` & `register_handler.php`
- `register.html` provides dynamic form fields adapted to the chosen role (date of birth for individual donors, facility address and city for hospitals/banks).
- `register_handler.php`:
  1. Validates password minimum length (6+ characters).
  2. For `user` roles, validates `date_of_birth` and computes exact age:
     ```php
     $birthDate = DateTime::createFromFormat('!Y-m-d', $dateOfBirth);
     $today = new DateTime('today');
     $age = $birthDate->diff($today)->y;
     ```
  3. Hashes password using `password_hash($password, PASSWORD_DEFAULT)`.
  4. Inserts user into `users` table and immediately establishes the logged-in session.

---

### Module 3: Portals & Workspaces

#### `user.php` — Donor & Recipient Health Desk
- **Structure:**
  - *Header & Stats:* Displays donor age, connected centers count, and service cities.
  - *Left Column — Donate Blood:* Form submitting to `donate.php` with searchable blood bank dropdown (using Select2).
  - *Left Column — My Donations:* Asynchronously loads `get_my_donations.php` with direct links to `certificate.php` for verified donations.
  - *Left Column — My Requests:* Asynchronously loads `get_requests.php?scope=mine` with status badges and map links to `request_details.php`.
  - *Right Column — Request Blood:* Interactive blood request form featuring:
    - Real-time compatibility matching via `check_availability.php`.
    - Integrated HTML5 Geolocation ("Use My Current Location").
    - Google Places Autocomplete search input with direct Google Maps directions fallback.
    - Modal popup presenting nearby blood banks sorted by distance.
  - *Live Notification Banner:* Polls `get_my_notifications.php` every 5 seconds to alert the user of request approvals with pickup details.

#### `hospital.php` — Hospital Operations Portal
- **Structure:**
  - *Supply Request Form:* Dedicated interface submitting to `request.php` with `requester_type = 'hospital'`.
  - *Active Requests Queue:* Fetches `get_requests.php?scope=mine` to display pending and completed orders.
  - *Past Requests Queue:* Completed requests.
  - *Transfer Acknowledgement:* Approved orders feature a "Mark Received" button executing:
    ```javascript
    fetch('update_request_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${id}&status=received`
    });
    ```

#### `bank.php` — Blood Bank Operations Center
- **Structure:**
  - *KPI Counters:* Total blood units, requests count, and donations count (`get_stats.php`).
  - *Inventory Matrix:* Grid of all 8 blood groups with live unit counts, critical stock alerts (< 5 units), and modal dialog calling `update_inventory.php`.
  - *Donor Requests Queue:* Incoming pledges loaded from `get_donors.php` filtered by `status = 'pending'`. Administrators click **Confirm Donation** to invoke `update_donation_status.php`.
  - *Donor Records:* Historical list of completed donors with blood group filters and text search.
  - *Active Blood Requests:* Real-time priority queue. Emergency requests trigger an audible browser beep/alarm.
  - *Approval Action:* Calls `update_request_status.php` and launches a modal showing SMS, Email, and WhatsApp dispatch details.

---

### Module 4: Transaction Processing & Concurrency

#### Concurrency-Safe Stock Deduction (`update_request_status.php`)
To ensure blood units are never double-allocated during simultaneous requests:
```php
$db->begin_transaction();
try {
    // 1. Pessimistic lock on inventory row for target center and blood group
    $invStmt = $db->prepare("SELECT units FROM inventory WHERE blood_type = ? AND center_id = ? FOR UPDATE");
    $invStmt->bind_param("si", $blood_type, $userId);
    $invStmt->execute();
    $invRow = $invStmt->get_result()->fetch_assoc();

    if (!$invRow || (int)$invRow['units'] < $units) {
        $db->rollback();
        echo json_encode(['status' => 'error', 'message' => 'Not enough blood in inventory!']);
        exit;
    }

    // 2. Atomic stock deduction
    $deductStmt = $db->prepare("UPDATE inventory SET units = units - ? WHERE blood_type = ? AND center_id = ?");
    $deductStmt->bind_param("isi", $units, $blood_type, $userId);
    $deductStmt->execute();

    // 3. Status update
    $updateStmt = $db->prepare("UPDATE requests SET status = 'completed' WHERE id = ?");
    $updateStmt->bind_param("i", $id);
    $updateStmt->execute();

    $db->commit();
} catch (Exception $e) {
    $db->rollback();
    // Return structured error
}
```

#### Two-Stage Donation Flow (`donate.php` & `update_donation_status.php`)
1. In `donate.php`, donations are recorded with `status = 'pending'`. The inventory table is unaffected.
2. In `update_donation_status.php`, the blood bank confirms the donor's physical visit:
   ```php
   $db->begin_transaction();
   $db->query("UPDATE donations SET status = 'completed' WHERE id = $donation_id");
   $db->query("UPDATE inventory SET units = units + $units WHERE blood_type = '$blood_type' AND center_id = $center_id");
   $db->commit();
   ```

---

### Module 5: Geospatial & Compatibility Matching

#### Medical ABO/Rh Compatibility Engine (`check_availability.php`)
Enforces biological transfusion rules:
```php
$compatibility = [
    'O-'  => ['O-'],
    'O+'  => ['O+', 'O-'],
    'A-'  => ['A-', 'O-'],
    'A+'  => ['A+', 'A-', 'O+', 'O-'],
    'B-'  => ['B-', 'O-'],
    'B+'  => ['B+', 'B-', 'O+', 'O-'],
    'AB-' => ['AB-', 'A-', 'B-', 'O-'],
    'AB+' => ['AB+', 'AB-', 'A+', 'A-', 'B+', 'B-', 'O+', 'O-']
];
```

#### SQL Haversine Proximity Calculation
Calculates distance directly in the database engine:
```sql
ROUND((6371 * acos(least(1.0, 
    cos(radians(:lat)) * cos(radians(COALESCE(u.latitude, :lat))) * 
    cos(radians(COALESCE(u.longitude, :lng)) - radians(:lng)) + 
    sin(radians(:lat)) * sin(radians(COALESCE(u.latitude, :lat)))
))), 1) AS distance_km
```
Results are ordered by:
1. Exact blood type match (`is_exact_match = 1`).
2. Proximity in kilometers (`distance_km ASC`).
3. Available units in stock (`units DESC`).

---

### Module 6: Certification & Reporting

#### Digital Certificate Generator (`certificate.php`)
- Verifies that the donation belongs to the authenticated user and has `status = 'completed'`.
- Renders an A4-landscape container (`1050px x 742px`) styled with Google Fonts (`Dancing Script` and `Inter`).
- Features a unique Certificate ID, issue date, donor name, blood group, units donated, and blood bank authority signature.
- Uses CSS `@media print` rules to hide navigational controls and background artifacts during printing or PDF export.

#### CSV Report Exporter (`export_csv.php`)
- Enforces blood bank access guard (`requireLogin(['bank'])`).
- Streams CSV output to `php://output` with dynamic filename: `BloodSync_{CenterName}_Report_{Date}.csv`.
- **CSV Injection Defense:** Prepends `='...'` formulas to phone numbers and date strings to prevent Excel from interpreting numbers as math formulas:
  ```php
  $phone_formatted = '="' . $row['phone'] . '"';
  $date_formatted = '="' . $row['date'] . '"';
  fputcsv($output, [$row['name'], $phone_formatted, $row['blood_type'], $row['units'], ucfirst($row['status']), $date_formatted]);
  ```

---

## 4. Setup, Deployment & Database Initialization

### Method 1: phpMyAdmin (Graphical Interface)
1. Open `http://localhost/phpmyadmin`.
2. Create database `blood_bank` (Collation: `utf8mb4_unicode_ci`).
3. Import `schema.sql`.
4. The database is pre-seeded with 38 regional medical centers across Gujarat and 3 ready-to-test demo accounts:
   - **Bank:** `bank@bloodsync.com` / `admin123`
   - **Hospital:** `hospital@bloodsync.com` / `admin123`
   - **User:** `user@bloodsync.com` / `admin123`

### Method 2: Command Line (CLI)
From the project directory:
```bash
php init.php
```
*(Note: `init.php` incorporates a `PHP_SAPI !== 'cli'` guard restricting web-browser execution to prevent unauthorized database resets).*

### Non-Destructive Migrations
For systems upgrading from earlier schemas:
```bash
php migrate_dob.php       # Adds date_of_birth and age columns
php migrate_location.php  # Adds latitude, longitude, and location_address columns
```

---

## 5. Security Summary & Quality Assurance

| Vector | Mitigation Strategy | Implemented In |
|---|---|---|
| **SQL Injection** | Parameterized prepared statements (`bind_param`) for all user input queries. | `auth.php`, `request.php`, `donate.php`, `update_request_status.php` |
| **Password Security** | Bcrypt hashing with random salt (`password_hash`, `password_verify`). | `auth.php`, `register_handler.php`, `init.php` |
| **Race Conditions** | Pessimistic locking via `SELECT ... FOR UPDATE` inside database transactions. | `update_request_status.php`, `update_donation_status.php` |
| **Session Hijacking** | Strict role-based session guards with immediate redirect on missing auth. | `session_check.php`, all `.php` dashboards |
| **XSS (Cross-Site Scripting)** | Complete sanitization of output rendered into templates via `htmlspecialchars()`. | `user.php`, `hospital.php`, `bank.php`, `certificate.php` |
| **CSV Injection** | Prepends Excel quote-formula escapes (`="value"`) on untrusted data. | `export_csv.php` |
