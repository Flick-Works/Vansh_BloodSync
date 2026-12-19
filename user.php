<?php
require_once 'session_check.php';
requireLogin(['user']);
$user = getCurrentUser();
$csrfToken = generateCsrfToken();
require_once 'db.php';
require_once 'config.php';
$ageResult = $db->query("SELECT age FROM users WHERE id = " . (int)$user['id']);
if ($ageResult && ($ageRow = $ageResult->fetch_assoc())) {
    $user['age'] = $ageRow['age'];
}
$centers = [];
$cities = [];
$res = $db->query("SELECT id, name, city FROM users WHERE role = 'bank' ORDER BY city ASC, name ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $centers[] = $row;
        if (!in_array($row['city'], $cities)) {
            $cities[] = $row['city'];
        }
    }
}
sort($cities);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Portal — BloodSync</title>
    <link rel="stylesheet" href="style.css?v=20261101-ruby-glass-v2">
    <link rel="stylesheet" href="ruby-glass.css?v=15">
    <script src="mobile-nav.js?v=3"></script>
    <!-- jQuery and Select2 -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <!-- Leaflet OpenStreetMap (100% Free, Zero Watermark, No API Key Required) -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <style>
        /* Basic Select2 styling to match theme */
        .select2-container .select2-selection--single {
            height: 42px;
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 6px;
            font-family: inherit;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 40px;
        }
        .select2-search__field {
            border-radius: 4px !important;
            border: 1px solid var(--border) !important;
        }
        .user-dashboard {
            max-width: 1320px;
            padding-top: 40px;
            padding-bottom: 56px;
        }
        body:has(.user-dashboard) { background: var(--bg); }
        .user-dashboard .page-header {
            position: relative;
            margin-bottom: 28px;
            padding: 24px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            border: 1px solid var(--border);
            border-radius: 18px;
            background: linear-gradient(120deg, #fffefa 0%, #fbf5ef 58%, #f8ecee 100%);
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.06);
            overflow: hidden;
        }
        .user-dashboard .page-header::after {
            content: '♥';
            position: absolute;
            right: 28px;
            bottom: -30px;
            color: rgba(156, 52, 68, 0.08);
            font-size: 9rem;
            line-height: 1;
        }
        .user-dashboard .page-header h1,
        .user-dashboard .page-header p {
            position: relative;
            z-index: 1;
        }
        .user-dashboard .page-header h1 {
            margin-bottom: 8px;
            font-size: 2rem;
        }
        .user-dashboard .page-header p {
            margin: 0;
            font-size: 0.98rem;
        }
        .dashboard-eyebrow {
            display: block;
            margin-bottom: 8px;
            color: var(--primary);
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 0.12em;
        }
        .dashboard-status {
            position: relative;
            z-index: 1;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
            padding: 9px 13px;
            border: 1px solid var(--success-border);
            border-radius: 999px;
            background: var(--success-bg);
            color: var(--success);
            font-size: 0.78rem;
            font-weight: 700;
        }
        .dashboard-status span {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--success);
            box-shadow: 0 0 0 4px rgba(40, 115, 91, 0.12);
        }
        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }
        .dashboard-stat {
            display: flex;
            align-items: center;
            gap: 13px;
            min-width: 0;
            padding: 16px 18px;
            border: 1px solid var(--border);
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.78);
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.04);
        }
        .dashboard-stat-icon {
            display: grid;
            place-items: center;
            width: 40px;
            height: 40px;
            flex-shrink: 0;
            border-radius: 11px;
            background: var(--danger-bg);
            font-size: 1.05rem;
        }
        .dashboard-stat-icon.stat-icon-blue { background: var(--accent-light); }
        .dashboard-stat-icon.stat-icon-green { background: var(--success-bg); }
        .dashboard-stat span,
        .dashboard-stat strong { display: block; }
        .dashboard-stat span { margin-bottom: 3px; color: var(--text-muted); font-size: 0.74rem; }
        .dashboard-stat strong { color: var(--text); font-size: 0.96rem; }
        .user-dashboard .grid-2 { gap: 24px; }
        .user-dashboard .grid-2 > div {
            min-width: 0;
        }
        .user-dashboard .card {
            border-radius: 18px;
            box-shadow: 0 10px 24px rgba(15, 23, 42, 0.055);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .user-dashboard .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 18px 34px rgba(15, 23, 42, 0.1);
        }
        .user-dashboard .card-header {
            padding: 18px 22px;
            background: linear-gradient(120deg, #fffefa 0%, #fbf8f3 100%);
        }
        .user-dashboard .card-header h2 { font-size: 1rem; }
        .user-dashboard .grid-2 > div:first-child > .card:first-child {
            border-top: 3px solid var(--primary);
        }
        .user-dashboard .grid-2 > div:last-child > .card:first-child {
            border-top: 3px solid var(--accent);
        }
        .user-dashboard .grid-2 > div:first-child > .card:first-child .card-header {
            background: linear-gradient(120deg, #fffefa 0%, #faf0ef 100%);
        }
        .user-dashboard .grid-2 > div:last-child > .card:first-child .card-header {
            background: linear-gradient(120deg, #fffefa 0%, #f7f3eb 100%);
        }
        .user-dashboard .card-body {
            padding: 22px;
        }
        .user-dashboard .card-body .form-group:last-of-type {
            margin-bottom: 18px;
        }
        .user-dashboard .card-body .btn-primary,
        .user-dashboard .card-body .btn-outline {
            min-height: 44px;
            border-radius: 10px;
            font-weight: 700;
        }
        .user-dashboard .list-container > p {
            min-height: 74px;
            display: grid;
            place-items: center;
            margin: 0;
            padding: 18px 12px !important;
            border: 1px dashed #ded8ce;
            border-radius: 12px;
            background: #faf8f4;
            color: var(--text-muted) !important;
            font-size: 0.85rem;
        }
        .user-dashboard .list-container {
            padding-bottom: 0;
        }
        .user-dashboard #userMapContainer {
            border-radius: 12px !important;
            box-shadow: inset 0 0 0 1px rgba(15, 23, 42, 0.04);
        }
        .user-dashboard .form-label {
            color: var(--text-secondary);
            font-size: 0.72rem;
        }
        .user-dashboard .form-input,
        .user-dashboard .form-select,
        .user-dashboard .select2-container .select2-selection--single {
            min-height: 44px;
            border-radius: 10px;
            background: #fffefa;
        }
        .user-dashboard .form-input:focus,
        .user-dashboard .form-select:focus {
            background: #fff;
        }
        .logout-modal {
            position: fixed;
            inset: 0;
            z-index: 1100;
            display: none;
            place-items: center;
            padding: 20px;
            background: rgba(15, 23, 42, 0.48);
            backdrop-filter: blur(5px);
        }
        .logout-modal.is-open { display: grid; }
        .logout-dialog {
            width: min(100%, 390px);
            padding: 28px;
            border: 1px solid var(--border);
            border-radius: 18px;
            background: var(--surface);
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.2);
            text-align: center;
            animation: modalIn 0.18s ease-out;
        }
        .logout-icon {
            display: grid;
            place-items: center;
            width: 52px;
            height: 52px;
            margin: 0 auto 16px;
            border-radius: 15px;
            background: var(--primary-light);
            color: var(--primary);
            font-size: 1.35rem;
        }
        .logout-dialog h2 { margin-bottom: 8px; font-size: 1.2rem; }
        .logout-dialog p { margin-bottom: 22px; color: var(--text-secondary); font-size: 0.9rem; line-height: 1.5; }
        .logout-actions { display: flex; gap: 10px; }
        .logout-actions button { flex: 1; min-height: 42px; border-radius: 10px; font-weight: 700; cursor: pointer; }
        .logout-cancel { border: 1px solid var(--border); background: var(--surface); color: var(--text-secondary); }
        .logout-confirm { border: 0; background: var(--primary); color: white; box-shadow: 0 7px 16px rgba(220, 38, 38, 0.2); }
        @keyframes modalIn { from { opacity: 0; transform: translateY(8px) scale(0.98); } to { opacity: 1; transform: translateY(0) scale(1); } }
        .user-dashboard input[readonly] {
            color: var(--text-secondary);
            background: #f7f4ef;
            cursor: default;
        }
        @media (max-width: 768px) {
            .user-dashboard { padding-top: 24px; }
            .user-dashboard .page-header { padding: 20px; align-items: flex-start; flex-direction: column; }
            .user-dashboard .page-header h1 { font-size: 1.55rem; }
            .dashboard-stats { grid-template-columns: 1fr; }
        }
        .user-dashboard .page-header {
            border-color: rgba(255, 255, 255, 0.86);
            background: linear-gradient(120deg, rgba(255, 254, 250, 0.84), rgba(248, 239, 235, 0.72));
            box-shadow: 0 16px 38px rgba(48, 41, 34, 0.07), inset 0 1px 0 rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
        }
        .dashboard-stat,
        .user-dashboard .card {
            border-color: rgba(255, 255, 255, 0.88);
            background: rgba(255, 254, 250, 0.78);
            box-shadow: 0 12px 30px rgba(48, 41, 34, 0.06), inset 0 1px 0 rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }
        .user-dashboard .card-header {
            border-bottom-color: rgba(224, 216, 205, 0.72);
            background: linear-gradient(120deg, rgba(255, 254, 250, 0.88), rgba(247, 243, 235, 0.68));
        }
        .user-dashboard .card-body { background: rgba(255, 254, 250, 0.42); }
        .user-dashboard .form-input,
        .user-dashboard .form-select { border-color: #ded8ce; background: rgba(255, 254, 250, 0.84); }
        .user-dashboard .list-item {
            border-color: rgba(232, 225, 215, 0.9);
            background: rgba(250, 248, 243, 0.78);
        }
    </style>
</head>
<body>
    <nav class="navbar" aria-label="Main navigation">
        <a href="index.html" class="navbar-brand">
            <div class="logo">🩸</div>
            BloodSync
        </a>
        <button class="mobile-nav-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="mainNavActions">
            <span class="mobile-nav-toggle-icon" aria-hidden="true">☰</span>
        </button>
        <div class="navbar-actions" id="mainNavActions">
            <a href="centers.php" class="nav-btn nav-btn-highlight">📍 Find Centers</a>
            <span class="nav-btn" style="color: var(--text-muted); cursor: default;">👤 <?php echo htmlspecialchars($user['name']); ?></span>
            <a href="logout.php" id="logoutLink" class="nav-btn nav-btn-ghost" onclick="openLogoutModal(event);">Logout</a>
        </div>
    </nav>

    <div class="page-wrapper user-dashboard animate-in">
        <div class="page-header">
            <div>

                <span class="dashboard-eyebrow">PERSONAL HEALTH DESK</span>
                <h1>Good to see you, <?php echo htmlspecialchars($user['name']); ?></h1>
                <p>Donate blood, request support, and keep track of every step in one place.</p>
            </div>
            <div class="dashboard-status"><span></span> Account ready</div>
        </div>

        <div class="dashboard-stats" aria-label="Account overview">
            <div class="dashboard-stat">
                <div class="dashboard-stat-icon">🩸</div>
                <div><span>Donation profile</span><strong>Age <?php echo htmlspecialchars((string)($user['age'] ?? '—')); ?></strong></div>
            </div>
            <div class="dashboard-stat">
                <div class="dashboard-stat-icon stat-icon-blue">📍</div>
                <div><span>Connected centers</span><strong><?php echo count($centers); ?> available</strong></div>
            </div>
            <div class="dashboard-stat">
                <div class="dashboard-stat-icon stat-icon-green">🗺️</div>
                <div><span>Service cities</span><strong><?php echo count($cities); ?> locations</strong></div>
            </div>
        </div>

        <!-- LIVE APPROVAL & SMS NOTIFICATION BANNER -->
        <div id="liveApprovalBanner" style="display:none; margin-bottom: 24px;"></div>

        <div class="grid-2" style="align-items: start;">
            <!-- LEFT COLUMN -->
            <div style="display: flex; flex-direction: column; gap: 28px;">
                <!-- DONATE BLOOD -->
                <div class="card delay-1" style="height: fit-content;">
                <div class="card-header">
                    <h2><span class="card-header-icon">💉</span> Donate Blood</h2>
                </div>
                <div class="card-body" style="max-height: none; overflow: visible;">
                    <form method="POST" action="donate.php">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="redirect" value="user.php">
                        <div class="form-group">
                            <label class="form-label">Your Name</label>
                            <input type="text" name="name" class="form-input" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Age</label>
                            <input type="number" name="age" class="form-input" value="<?php echo htmlspecialchars((string)($user['age'] ?? '')); ?>" readonly aria-readonly="true">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Blood Type</label>
                            <select name="blood_type" class="form-select" required>
                                <option value="">Select Blood Type</option>
                                <option value="O+">O+</option><option value="A+">A+</option>
                                <option value="B+">B+</option><option value="AB+">AB+</option>
                                <option value="O-">O-</option><option value="A-">A-</option>
                                <option value="B-">B-</option><option value="AB-">AB-</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Units to Donate</label>
                            <input type="number" name="units" class="form-input" placeholder="Number of units" min="1" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Select Center</label>
                            <select name="center_id" class="form-select searchable-select" required>
                                <option value="">Choose a center...</option>
                                <?php foreach($centers as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name'] . ' (' . $c['city'] . ')'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Phone Number</label>
                            <input type="text" name="phone" class="form-input" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                        </div>
                        <div style="background: rgba(156, 52, 68, 0.05); border: 1px solid var(--border); border-radius: 10px; padding: 12px 14px; margin-bottom: 16px;">
                            <div style="font-weight: 700; font-size: 0.85rem; color: var(--primary); margin-bottom: 6px; display:flex; align-items:center; gap:6px;">
                                <span>🩺</span> Donor Health Eligibility Checklist
                            </div>
                            <div style="font-size: 0.78rem; color: var(--text-muted); line-height: 1.5; margin-bottom: 8px;">
                                • Body weight is 45 kg or above<br>
                                • No tattoo, piercing, or major surgery in past 6 months<br>
                                • No cold, cough, fever, or active medication today<br>
                                • At least 90 days gap since last blood donation
                            </div>
                            <label style="display:flex; align-items:center; gap:8px; font-size:0.82rem; font-weight:600; cursor:pointer;">
                                <input type="checkbox" name="medical_declaration" required style="accent-color: var(--primary); width:16px; height:16px;">
                                <span>I declare that I meet all medical eligibility criteria</span>
                            </label>
                        </div>
                        <button type="submit" class="btn btn-primary">✅ Submit Donation</button>
                    </form>
                </div>
            </div>

            <!-- MY DONATIONS -->
            <div class="card delay-3">
                <div class="card-header"><h2><span class="card-header-icon">💉</span> My Donations</h2></div>
                <div class="card-body"><div id="my-donations" class="list-container" aria-live="polite" aria-busy="true"><div class="content-state is-loading" role="status"><span class="content-state-icon"><span class="state-spinner"></span></span><strong>Loading your donations</strong></div></div></div>
            </div>

            <!-- MY REQUESTS -->
            <div class="card delay-4">
                <div class="card-header"><h2><span class="card-header-icon">📋</span> My Requests</h2></div>
                <div class="card-body request-list-body"><div id="my-requests" class="list-container" aria-live="polite" aria-busy="true"><div class="content-state is-loading" role="status"><span class="content-state-icon"><span class="state-spinner"></span></span><strong>Loading your requests</strong></div></div></div>
            </div>
            
        </div> <!-- End of Left Column -->

        <!-- RIGHT COLUMN -->
        <div style="display: flex; flex-direction: column; gap: 28px;">
            <!-- REQUEST BLOOD -->
            <div class="card delay-2">
                <div class="card-header">
                    <h2><span class="card-header-icon">📋</span> Request Blood</h2>
                </div>
                <div class="card-body" style="max-height: none; overflow: visible;">
                    <div id="availabilityForm">
                        <div class="form-group">
                            <label class="form-label">Your Name</label>
                            <input type="text" id="req_name" class="form-input" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Phone Number</label>
                            <input type="text" id="req_phone" class="form-input" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Select City</label>
                            <select id="req_city" class="form-select searchable-select" required>
                                <option value="">Choose a city...</option>
                                <?php foreach($cities as $city): ?>
                                    <option value="<?php echo htmlspecialchars($city); ?>"><?php echo htmlspecialchars($city); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Blood Type Needed</label>
                            <select id="req_blood" class="form-select" required>
                                <option value="">Select Blood Type</option>
                                <option value="O+">O+</option><option value="A+">A+</option>
                                <option value="B+">B+</option><option value="AB+">AB+</option>
                                <option value="O-">O-</option><option value="A-">A-</option>
                                <option value="B-">B-</option><option value="AB-">AB-</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Units Needed</label>
                            <input type="number" id="req_units" class="form-input" placeholder="Number of units" min="1" required>
                        </div>
                        <div class="form-group">
                            <label class="urgent-toggle">
                                <input type="checkbox" id="req_urgent" value="1">
                                <span>⚠ Emergency / Urgent Request</span>
                            </label>
                        </div>

                        <!-- REQUEST LOCATION (LEAFLET / OPENSTREETMAP) -->
                        <div class="form-group" style="margin-top:16px; border-top:1px solid var(--border); padding-top:16px;">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; flex-wrap:wrap; gap:8px;">
                                <label class="form-label" style="margin-bottom:0;">📍 Emergency Location</label>
                                <button type="button" class="btn btn-sm btn-outline" id="btnUserCurrentLoc" onclick="getUserCurrentLocation()" style="min-height:38px; padding:6px 14px; font-size:12px; display:inline-flex; align-items:center; gap:6px; font-weight:700;">
                                    🎯 Use My Current Location
                                </button>
                            </div>
                            <div style="margin-bottom:8px;">
                                <div class="search-field">
                                    <input type="text" id="user_loc_search" class="form-input" placeholder="Search area, hospital, or address in Gujarat...">
                                </div>
                            </div>
                            <div id="userMapContainer" style="width:100%; height:250px; border-radius:var(--radius); border:1px solid var(--border); overflow:hidden; position:relative; background:#f1f5f9;">
                                <div id="userMapLoader" style="display:flex; align-items:center; justify-content:center; height:100%; color:var(--text-muted); font-size:0.85rem; padding:12px; text-align:center;">
                                    Loading Live Map...
                                </div>
                            </div>
                            <div id="userLocNotice" style="display:none; font-size:11px; padding:8px 12px; border-radius:6px; margin-top:8px; line-height:1.4;"></div>
                            <div style="display:flex; gap:8px; margin-top:8px;">
                                <input type="text" id="req_loc_addr" class="form-input" placeholder="No location pinned yet. Click map or use button." style="font-size:12px; background:#f8fafc;" readonly>
                                <input type="hidden" id="req_lat" value="">
                                <input type="hidden" id="req_lng" value="">
                            </div>
                            <div style="font-size:11px; color:var(--text-muted); margin-top:4px;">
                                💡 Click anywhere on map, drag the red pin, or click <strong>Use My Current Location</strong> to detect nearby blood banks.
                            </div>

                            <!-- NEARBY BLOOD BANKS CONTAINER -->
                            <div id="nearbyBanksSection" style="display:none; margin-top:12px; padding:12px; background:#f8fafc; border:1px solid var(--border); border-radius:var(--radius);">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                                    <span style="font-size:12px; font-weight:700; color:#0f172a; display:inline-flex; align-items:center; gap:4px;">
                                        🏥 Nearby Available Blood Banks
                                    </span>
                                    <span id="nearbyCountBadge" class="badge" style="background:#e0f2fe; color:#0369a1; font-size:10px; font-weight:600;">0 Centers</span>
                                </div>
                                <div id="nearbyBanksList" style="max-height:180px; overflow-y:auto; display:flex; flex-direction:column; gap:6px; padding-right:2px;">
                                    <!-- Populated dynamically via JS -->
                                </div>
                            </div>
                        </div>

                        <button type="button" class="btn btn-outline" onclick="searchAvailability()">🔍 Search Availability</button>
                    </div>

                    <div id="centersResult" style="display:none; margin-top:20px; padding-top:20px; border-top:1px solid var(--border);">
                        <h3 style="font-size:0.9rem; margin-bottom:12px; color:var(--text-secondary); text-transform:uppercase;">Available Centers</h3>
                        <div class="form-group">
                            <select id="req_center" class="form-select" style="width:100%;"></select>
                        </div>
                        <button type="button" class="btn btn-primary" onclick="submitRequestForm()">📋 Submit Request</button>
                    </div>
                </div>
            </div>

        </div> <!-- End of Right Column -->
        </div> <!-- End of grid-2 -->

    </div>

    <div id="logoutModal" class="logout-modal" role="dialog" aria-modal="true" aria-labelledby="logoutTitle" onclick="closeLogoutModal(event)">
        <div class="logout-dialog" onclick="event.stopPropagation()">
            <div class="logout-icon">↪</div>
            <h2 id="logoutTitle">Leave BloodSync?</h2>
            <p>Your session will end and you will need to sign in again to access your dashboard.</p>
            <div class="logout-actions">
                <button type="button" class="logout-cancel" onclick="closeLogoutModal()">Stay signed in</button>
                <button type="button" class="logout-confirm" onclick="confirmLogout()">Log out</button>
            </div>
        </div>
    </div>

    <div id="actionConfirmModal" class="logout-modal" role="dialog" aria-modal="true" aria-labelledby="actionConfirmTitle" onclick="closeActionConfirm(event)">
        <div class="logout-dialog" onclick="event.stopPropagation()">
            <div class="logout-icon" id="actionConfirmIcon" style="background:rgba(22,163,74,0.12); color:#16a34a;">✓</div>
            <h2 id="actionConfirmTitle">Confirm Action</h2>
            <p id="actionConfirmMessage">Confirm that you have collected/received these blood units?</p>
            <div class="logout-actions">
                <button type="button" class="logout-cancel" onclick="closeActionConfirm()">Cancel</button>
                <button type="button" class="logout-confirm" id="actionConfirmBtn" style="background:#16a34a !important; box-shadow:0 6px 14px rgba(22,163,74,0.25) !important;" onclick="runConfirmedAction()">✓ Confirm</button>
            </div>
        </div>
    </div>

    <!-- Receiver SMS & Email Details Modal -->
    <div id="userNotifModal" class="modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.55); z-index:1001; align-items:center; justify-content:center;" onclick="if(event.target===this) closeUserNotifModal()">
        <div class="card animate-in" style="width: 540px; max-width: 92%; max-height: 85vh; display: flex; flex-direction: column; background: var(--bg); margin:auto; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2); overflow: hidden;">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; padding: 16px 24px; border-bottom:1px solid var(--border); flex-shrink: 0;">
                <h2 style="margin:0; font-size:1.15rem; color:#15803d; display:flex; align-items:center; gap:8px;">
                    <span>📱</span> Official Approval Notice (SMS & Email)
                </h2>
                <button type="button" onclick="closeUserNotifModal()" style="background:none; border:none; cursor:pointer; font-size:1.5rem; color:var(--text-muted);">&times;</button>
            </div>
            <div class="card-body" style="padding: 20px 24px; overflow-y: auto; max-height: calc(85vh - 120px);">
                <div id="userNotifModalBody">
                    <!-- Populated dynamically via JS -->
                </div>
                <div style="margin-top: 20px; display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn btn-outline" style="min-height: 44px; width:auto; padding:8px 22px;" onclick="closeUserNotifModal()">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // CSRF token for authenticated requests
        const CSRF_TOKEN = '<?php echo htmlspecialchars($csrfToken, ENT_QUOTES); ?>';

        // Utility: safely escape text before inserting into innerHTML
        function escapeHtml(str) {
            if (str === null || str === undefined) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        // In-UI Ruby Glass Alert Modal (Replaces native browser alert on all platforms)
        window.showRubyAlert = function(message, title, icon, onOk) {
            document.querySelectorAll('.app-alert').forEach(a => a.remove());

            const overlay = document.createElement('div');
            overlay.className = 'app-alert ruby-glass-alert is-open';
            overlay.setAttribute('role', 'alertdialog');
            overlay.setAttribute('aria-modal', 'true');
            const alertIcon = icon || '🩸';
            const alertTitle = title || 'BloodSync Notice';
            overlay.innerHTML = `
                <div class="app-alert-dialog" onclick="event.stopPropagation()">
                    <div class="app-alert-icon">${alertIcon}</div>
                    <h2>${escapeHtml(alertTitle)}</h2>
                    <p></p>
                    <div style="margin-top:16px;">
                        <button type="button" class="btn btn-primary app-alert-btn">Got it</button>
                    </div>
                </div>
            `;
            overlay.querySelector('p').textContent = String(message !== undefined && message !== null ? message : '');
            
            function dismiss() {
                overlay.remove();
                if (typeof onOk === 'function') onOk();
            }

            const btn = overlay.querySelector('.app-alert-btn');
            btn.onclick = dismiss;
            overlay.onclick = (e) => { if (e.target === overlay) dismiss(); };
            document.body.appendChild(overlay);
            btn.focus();
        };

        window.alert = function(message) {
            window.showRubyAlert(message);
        };

        window.confirm = function(message, onConfirm) {
            console.warn('Native confirm() intercepted to prevent Android system popup: ' + message);
            if (typeof onConfirm === 'function') {
                openActionConfirm(message, onConfirm);
            } else {
                openActionConfirm(message, null);
            }
            return false;
        };

        window.prompt = function(message) {
            console.warn('Native prompt() intercepted: ' + message);
            window.showRubyToast(message || 'Prompts are not supported.', 'warning');
            return null;
        };

        window.showRubyToast = function(message, type = 'info', duration = 3500) {
            if (!message) return;
            let container = document.getElementById('rubyToastContainer');
            if (!container) {
                container = document.createElement('div');
                container.id = 'rubyToastContainer';
                container.className = 'ruby-toast-container';
                document.body.appendChild(container);
            }
            const toast = document.createElement('div');
            toast.className = `ruby-toast ruby-toast-${type}`;
            toast.setAttribute('role', 'status');
            toast.setAttribute('aria-live', 'polite');
            const icons = { success: '✓', warning: '⚠️', error: '!', info: '🩸' };
            const icon = icons[type] || '🩸';
            toast.innerHTML = `<span class="ruby-toast-icon">${icon}</span><span class="ruby-toast-msg"></span>`;
            toast.querySelector('.ruby-toast-msg').textContent = String(message || '');
            toast.onclick = () => {
                toast.classList.add('is-leaving');
                setTimeout(() => toast.remove(), 220);
            };
            container.appendChild(toast);
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.classList.add('is-leaving');
                    setTimeout(() => toast.remove(), 220);
                }
            }, duration);
        };

        function openLogoutModal(event) {
            if (event) event.preventDefault();
            const m = document.getElementById('logoutModal');
            if (m) {
                m.classList.add('is-open');
                document.body.classList.add('has-ruby-modal-open');
                const cancelBtn = m.querySelector('.logout-cancel');
                if (cancelBtn) cancelBtn.focus({ preventScroll: true });
            }
        }

        function closeLogoutModal(event) {
            if (event && event.target !== event.currentTarget) return;
            const m = document.getElementById('logoutModal');
            if (m) m.classList.remove('is-open');
            if (!document.querySelector('.logout-modal.is-open, .app-alert.is-open')) {
                document.body.classList.remove('has-ruby-modal-open');
            }
        }

        function confirmLogout() {
            window.location.href = 'logout.php';
        }

        function openActionConfirm(message, action, options) {
            if (typeof window.openActionConfirm === 'function' && window.openActionConfirm !== openActionConfirm) {
                return window.openActionConfirm(message, action, options);
            }
            window.pendingAction = action;
            const msgEl = document.getElementById('actionConfirmMessage');
            if (msgEl) msgEl.textContent = message || '';
            const modal = document.getElementById('actionConfirmModal');
            if (modal) {
                modal.classList.add('is-open');
                document.body.classList.add('has-ruby-modal-open');
                const cancelBtn = modal.querySelector('.logout-cancel');
                if (cancelBtn) cancelBtn.focus();
            }
        }

        function closeActionConfirm(event) {
            if (typeof window.closeActionConfirm === 'function' && window.closeActionConfirm !== closeActionConfirm) {
                return window.closeActionConfirm(event);
            }
            if (event && event.target !== event.currentTarget) return;
            window.pendingAction = null;
            const modal = document.getElementById('actionConfirmModal');
            if (modal) modal.classList.remove('is-open');
            if (!document.querySelector('.logout-modal.is-open, .app-alert.is-open')) {
                document.body.classList.remove('has-ruby-modal-open');
            }
        }

        function runConfirmedAction() {
            if (typeof window.runConfirmedAction === 'function' && window.runConfirmedAction !== runConfirmedAction) {
                return window.runConfirmedAction();
            }
            const action = window.pendingAction;
            window.pendingAction = null;
            closeActionConfirm();
            if (typeof action === 'function') action();
        }

        // Dismiss banner permanently function
        window.dismissBanner = function(reqId) {
            localStorage.setItem('banner_dismissed_req_' + reqId, 'true');
            let banner = document.getElementById('liveApprovalBanner');
            if (banner) banner.style.display = 'none';
        };

        $(document).ready(function() {
            $('.searchable-select').select2({
                placeholder: "Choose an option...",
                width: '100%'
            });
        });

        function searchAvailability() {
            let city = document.getElementById('req_city').value;
            let blood = document.getElementById('req_blood').value;
            let units = document.getElementById('req_units').value;
            let lat = document.getElementById('req_lat').value;
            let lng = document.getElementById('req_lng').value;
            
            if(!blood || !units) {
                showRubyToast("Please select Blood Type Needed and Units Needed.", "warning");
                return;
            }
            if(!city && (!lat || !lng)) {
                showRubyToast("Please select a City or pin your emergency location on the map.", "warning");
                return;
            }
            
            let queryParams = `blood_type=${encodeURIComponent(blood)}&units=${units}`;
            if(city) queryParams += `&city=${encodeURIComponent(city)}`;
            if(lat && lng) queryParams += `&lat=${encodeURIComponent(lat)}&lng=${encodeURIComponent(lng)}`;
            
            fetch(`check_availability.php?${queryParams}`)
            .then(r => {
                if (!r.ok) throw new Error("Server responded with HTTP " + r.status);
                return r.json();
            })
            .then(data => {
                let centerSelect = $('#req_center');
                centerSelect.empty();
                
                if(!Array.isArray(data) || data.length === 0) {
                    let locDesc = city ? city : (lat ? "your pinned location" : "the selected area");
                    showRubyAlert("No centers near " + locDesc + " currently have " + units + " units of " + blood + " (or medically compatible groups).", "Blood Availability", "🩸");
                    document.getElementById('centersResult').style.display = 'none';
                    return;
                }
                
                centerSelect.append(new Option("Choose a center...", ""));
                data.forEach(c => {
                    let typeTag = c.is_exact_match ? `[Exact Match: ${c.available_blood_type}]` : `[Compatible: ${c.available_blood_type}]`;
                    let distText = (c.distance_km !== null && c.distance_km !== undefined) ? ` · 📍 ${c.distance_km} km (${c.city})` : ` · (${c.city})`;
                    let optText = `${c.name} — ${c.units} units (${typeTag})${distText}`;
                    let opt = new Option(optText, c.id);
                    $(opt).attr('data-blood', c.available_blood_type);
                    centerSelect.append(opt);
                });
                
                centerSelect.select2({width: '100%'});
                document.getElementById('centersResult').style.display = 'block';
                if (lat && lng) {
                    fetchNearbyBloodBanks(parseFloat(lat), parseFloat(lng));
                }
            })
            .catch(err => {
                console.error("Availability search error:", err);
                showRubyAlert("Could not check availability. Please check your network connection and try again.", "Connection Error", "⚠️");
            });
        }
        
        function submitRequestForm() {
            let centerId = document.getElementById('req_center').value;
            if(!centerId) { showRubyToast("Please choose a center from the available list.", "warning"); return; }
            
            let selectedOption = $('#req_center').find(':selected');
            let matchedBlood = selectedOption.attr('data-blood') || document.getElementById('req_blood').value;
            
            let form = document.createElement('form');
            form.method = 'POST';
            form.action = 'request.php';
            
            let fields = {
                'csrf_token': CSRF_TOKEN,
                'requester_type': 'user',
                'requester_name': document.getElementById('req_name').value,
                'phone': document.getElementById('req_phone').value,
                'center_id': centerId,
                'blood_type': matchedBlood,
                'units': document.getElementById('req_units').value,
            };
            
            let latVal = document.getElementById('req_lat').value;
            let lngVal = document.getElementById('req_lng').value;
            let addrVal = document.getElementById('req_loc_addr').value;
            if(latVal && lngVal) {
                fields['latitude'] = latVal;
                fields['longitude'] = lngVal;
                fields['location_address'] = addrVal;
            }
            
            for(let key in fields) {
                let input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = fields[key];
                form.appendChild(input);
            }
            
            if(document.getElementById('req_urgent').checked) {
                let input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'is_urgent';
                input.value = '1';
                form.appendChild(input);
            }
            
            document.body.appendChild(form);
            form.submit();
        }

        let hasNotifiedUser = false;

        function loadMyData() {
            fetch('get_my_donations.php').then(r => {
                if (!r.ok) throw new Error(`Donation refresh failed (${r.status})`);
                return r.json();
            }).then(data => {
                if (!Array.isArray(data)) throw new Error('Unexpected donation response');
                let html = '';
                data.forEach(d => {
                    let statusBadge = d.status === 'pending' ? '<span class="badge badge-pending">Pending Visit</span>' : '<span class="badge badge-success">Donated</span>';
                    let certBtn = d.status === 'completed' ? `<a href="certificate.php?id=${parseInt(d.id)}" target="_blank" class="btn btn-outline btn-sm" style="margin-left:8px; padding:4px 8px; font-size:12px; background:white; color:#1f2937; border-color:#d1d5db; text-decoration:none;">🎖️ Certificate</a>` : '';
                    html += `<div class="list-item"><div class="list-item-left"><div class="blood-badge blood-badge-default">${escapeHtml(d.blood_type)}</div><div class="list-item-info"><h4>${escapeHtml(d.blood_type)} at ${escapeHtml(d.center_name)}</h4><p class="timestamp">${escapeHtml(d.created_at)}</p></div></div><div class="list-item-right"><span class="units-pill">${escapeHtml(String(d.units))} units</span>${statusBadge}${certBtn}</div></div>`;
                });
                document.getElementById('my-donations').innerHTML = html || '<div class="content-state" role="status"><span class="content-state-icon">♡</span><strong>Your donation journey starts here</strong><p>When you make a pledge, it will appear here.</p></div>';
                document.getElementById('my-donations').setAttribute('aria-busy', 'false');
            }).catch(error => {
                console.error('Unable to load donations:', error);
                document.getElementById('my-donations').innerHTML = '<div class="content-state is-error" role="status"><span class="content-state-icon">!</span><strong>Donations are temporarily unavailable</strong><p>We will try again shortly.</p></div>';
                document.getElementById('my-donations').setAttribute('aria-busy', 'false');
            });

            fetch('get_requests.php?scope=mine').then(r => {
                if (!r.ok) throw new Error(`Request refresh failed (${r.status})`);
                return r.json();
            }).then(data => {
                if (!Array.isArray(data)) throw new Error('Unexpected request response');
                let html = '';
                let latestReq = data.length > 0 ? data[0] : null;

                // Show banner according to actual latest request status
                const banner = document.getElementById('liveApprovalBanner');
                if (latestReq && latestReq.status === 'pending') {
                    banner.innerHTML = `
                        <div style="background:#fffbeb; border:2px solid #fcd34d; border-radius:12px; padding:18px 22px; box-shadow:0 6px 12px -2px rgba(180, 83, 9, 0.08);">
                            <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:14px;">
                                <div>
                                    <div style="display:inline-flex; align-items:center; gap:6px; background:#fef3c7; color:#92400e; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:700; text-transform:uppercase; margin-bottom:6px;">
                                        <span>⏳</span> Awaiting Blood Bank Approval
                                    </div>
                                    <h3 style="margin:0 0 6px 0; color:#78350f; font-size:1.15rem;">
                                        Request #${parseInt(latestReq.id)} (${escapeHtml(String(latestReq.units))} Units of ${escapeHtml(latestReq.blood_type)}) is Pending Review
                                    </h3>
                                    <p style="margin:0 0 6px 0; font-size:13px; color:#451a03;">
                                        Destination Center: <strong>${escapeHtml(latestReq.center_name || 'Assigned Blood Bank')}</strong> (${escapeHtml(latestReq.center_city || '')})
                                    </p>
                                    <div style="font-size:12px; color:#92400e; line-height:1.4;">
                                        ℹ️ <strong>Approval Workflow:</strong> The blood bank operator must verify medical stock and manually click <strong>[Approve]</strong> in their dashboard before your request is approved and your official SMS/Email notification is dispatched.
                                    </div>
                                </div>
                                <div style="display:flex; flex-direction:column; gap:8px; align-self:center;">
                                    <span class="badge badge-pending" style="font-size:12px; padding:6px 14px; font-weight:700;">STATUS: PENDING</span>
                                    <a href="request_details.php?id=${parseInt(latestReq.id)}" target="_blank" class="btn btn-outline btn-sm" style="width:auto; padding:6px 14px; font-size:11px; background:white;">
                                        🗺️ View Location Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    `;
                    banner.style.display = 'block';
                } else if (latestReq && latestReq.status === 'completed') {
                    let dismissedKey = 'banner_dismissed_req_' + latestReq.id;
                    if (localStorage.getItem(dismissedKey)) {
                        banner.style.display = 'none';
                    } else {
                        banner.innerHTML = `
                            <div style="background:#f0fdf4; border:2px solid #86efac; border-radius:12px; padding:18px 22px; position:relative; box-shadow:0 6px 12px -2px rgba(22, 101, 52, 0.08);">
                                <button type="button" onclick="dismissBanner(${parseInt(latestReq.id)})" style="position:absolute; top:12px; right:16px; background:none; border:none; font-size:1.4rem; color:#166534; cursor:pointer;" title="Dismiss">&times;</button>
                                <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:14px; padding-right:24px;">
                                    <div>
                                        <div style="display:inline-flex; align-items:center; gap:6px; background:#dcfce7; color:#166534; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:700; text-transform:uppercase; margin-bottom:6px;">
                                            <span>✅</span> Request Approved & Allocated · Ready for Pickup
                                        </div>
                                        <h3 style="margin:0 0 6px 0; color:#14532d; font-size:1.15rem;">
                                            🎉 Blood Request #${parseInt(latestReq.id)} is APPROVED (${escapeHtml(String(latestReq.units))} Units of ${escapeHtml(latestReq.blood_type)})
                                        </h3>
                                        <p style="margin:0 0 6px 0; font-size:13px; color:#334155;">
                                            Approved Blood Bank: <strong>${escapeHtml(latestReq.center_name || 'Designated Regional Center')}</strong> (${escapeHtml(latestReq.center_city || '')})
                                        </p>
                                        <div style="font-size:12px; color:#475569; display:flex; flex-wrap:wrap; gap:12px;">
                                            <span>📍 <strong>Pickup Counter:</strong> ${escapeHtml(latestReq.center_address || latestReq.center_city || '')}</span>
                                            <span>📞 <strong>Center Phone:</strong> <a href="tel:${escapeHtml(latestReq.center_phone || '')}" style="color:#2563eb; font-weight:700;">${escapeHtml(latestReq.center_phone || '')}</a></span>
                                        </div>
                                    </div>
                                    <div style="display:flex; flex-direction:column; gap:8px; align-self:center;">
                                        <a href="request_details.php?id=${parseInt(latestReq.id)}" target="_blank" class="btn btn-success" style="width:auto; padding:8px 16px; text-decoration:none; font-size:12px; font-weight:700; display:inline-flex; align-items:center; gap:6px;">
                                            🗺️ View Pickup Map & Directions
                                        </a>
                                    </div>
                                </div>
                            </div>
                        `;
                        banner.style.display = 'block';
                    }

                    // Web browser notification
                    let notifKey = 'notified_req_' + latestReq.id;
                    if (!localStorage.getItem(notifKey) && "Notification" in window && Notification.permission === "granted") {
                        new Notification("BloodSync: Blood Request Approved! 🩸", {
                            body: `Your request #${latestReq.id} for ${latestReq.units} units was approved by ${latestReq.center_name}. Ready for collection!`,
                            icon: 'banner.png'
                        });
                        localStorage.setItem(notifKey, 'true');
                    }
                } else if (banner) {
                    banner.style.display = 'none';
                }

                data.forEach(req => {
                    let isComp = (req.status === 'completed');
                    let isPending = (req.status === 'pending');
                    let badgeClass = isPending ? 'badge-pending' : (isComp ? 'badge-completed' : 'badge-received');
                    let statusLabel = isPending ? 'PENDING APPROVAL' : (isComp ? 'APPROVED · READY' : req.status);

                    let locBadge = (req.latitude && req.longitude)
                        ? `<a href="request_details.php?id=${parseInt(req.id)}" target="_blank" rel="noopener" class="badge request-map-badge" title="${escapeHtml(req.location_address || 'View on Map')}">📍 View map</a>`
                        : '';
                    
                    let notifBtn = isComp ? `<button type="button" class="btn btn-outline btn-sm request-action-button" onclick="openUserNotifDetails(${parseInt(req.id)})">SMS Notice</button>` : '';
                    let markReceivedBtn = isComp ? `<button type="button" class="btn btn-success btn-sm request-action-button" onclick="confirmUserReceipt(${parseInt(req.id)})">✓ Received</button>` : '';

                    let centerInfo = '';
                    if (isComp && req.center_name) {
                        centerInfo = `<div class="request-center-info is-approved"><span class="request-center-label">Approved by</span><strong>${escapeHtml(req.center_name)}</strong><a class="request-center-phone" href="tel:${escapeHtml(req.center_phone || '')}">☎ ${escapeHtml(req.center_phone || '')}</a><time class="request-created-at">${escapeHtml(req.created_at)}</time></div>`;
                    } else if (isPending && req.center_name) {
                        centerInfo = `<div class="request-center-info is-pending"><span class="request-center-label">Awaiting approval from</span><strong>${escapeHtml(req.center_name)}</strong><span class="request-center-city">${escapeHtml(req.center_city || 'Regional')}</span><time class="request-created-at">${escapeHtml(req.created_at)}</time></div>`;
                    } else {
                        centerInfo = `<time class="request-created-at">${escapeHtml(req.created_at)}</time>`;
                    }

                    html += `
                        <div class="list-item ${req.is_urgent==1?'urgent-item':''}" style="${isComp?'border-left: 4px solid #22c55e;':''}">
                            <div class="list-item-left">
                                <div class="blood-badge blood-badge-default">${escapeHtml(req.blood_type)}</div>
                                <div class="list-item-info">
                                    <h4>${escapeHtml(req.blood_type)} ${req.is_urgent==1?'<span class="badge badge-urgent">URGENT</span>':''}</h4>
                                    ${centerInfo}
                                </div>
                            </div>
                            <div class="list-item-right">
                                <div class="request-card-meta">
                                    <span class="units-pill">${escapeHtml(String(req.units))} ${req.units == 1 ? 'unit' : 'units'}</span>
                                    <span class="badge ${badgeClass}">${escapeHtml(statusLabel)}</span>
                                    ${locBadge}
                                </div>
                                <div class="request-card-actions">
                                ${notifBtn}
                                ${markReceivedBtn}
                                </div>
                            </div>
                        </div>
                    `;
                });
                document.getElementById('my-requests').innerHTML = html || '<div class="content-state" role="status"><span class="content-state-icon">⌁</span><strong>No requests yet</strong><p>Your blood requests and their latest updates will appear here.</p></div>';
                document.getElementById('my-requests').setAttribute('aria-busy', 'false');
            }).catch(error => {
                console.error('Unable to load requests:', error);
                document.getElementById('my-requests').innerHTML = '<div class="content-state is-error" role="status"><span class="content-state-icon">!</span><strong>Requests are temporarily unavailable</strong><p>We will try again shortly.</p></div>';
                document.getElementById('my-requests').setAttribute('aria-busy', 'false');
            });
        }

        function confirmUserReceipt(id) {
            openActionConfirm("Confirm that you have collected/received these blood units from the designated blood bank?", function() {
                fetch('update_request_status.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `id=${id}&status=received&csrf_token=${encodeURIComponent(CSRF_TOKEN)}`
            })
            .then(r => r.json())
            .then(res => {
                if (res.status === 'success') {
                    showRubyToast('Receipt acknowledged successfully!', 'success');
                    loadMyData();
                } else {
                    showRubyAlert(res.message || 'Error acknowledging receipt.', 'Notice', '⚠️');
                }
            })
            .catch(err => {
                console.error("Receipt acknowledgment error:", err);
                showRubyAlert('Network error acknowledging receipt: ' + err, 'Connection Error', '⚠️');
                loadMyData();
            });
            });
        }

        function fetchMyRequests() {
            loadMyData();
        }
        loadMyData();
        // Pause polling when tab is hidden to save server and database load
        document.addEventListener('visibilitychange', function() {
            if (document.visibilityState === 'visible') loadMyData();
        });
        setInterval(function() {
            if (document.visibilityState === 'visible') loadMyData();
        }, 10000);


        function openUserNotifDetails(reqId) {
            fetch('get_my_notifications.php')
                .then(r => {
                    if (!r.ok) throw new Error("HTTP " + r.status);
                    return r.json();
                })
                .then(list => {
                    let items = Array.isArray(list) ? list.filter(n => parseInt(n.request_id) === parseInt(reqId)) : [];
                    let body = document.getElementById('userNotifModalBody');

                    if (!items || items.length === 0) {
                        body.innerHTML = `
                            <div style="padding:15px; text-align:center; color:#64748b;">
                                Notification record is being processed. Please check back in a moment.
                            </div>
                        `;
                    } else {
                        let html = `
                            <div style="margin-bottom:14px; font-size:13px; color:#334155; line-height:1.5;">
                                Below are the official automated emergency notices dispatched to your phone number and email upon blood bank approval:
                            </div>
                        `;

                        items.forEach(n => {
                            if (n.type === 'sms') {
                                html += `
                                    <div style="margin-bottom:12px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px;">
                                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                                            <span style="font-size:12px; font-weight:700; color:#0f172a; display:inline-flex; align-items:center; gap:4px;">
                                                📱 Mobile SMS Alert (Sent to: ${escapeHtml(n.recipient_phone)})
                                            </span>
                                            <span class="badge" style="background:#dcfce7; color:#166534; font-size:10px;">${escapeHtml(n.status ? n.status.toUpperCase() : '')}</span>
                                        </div>
                                        <div style="background:white; border:1px solid #cbd5e1; border-radius:6px; padding:10px; font-size:12px; color:#1e293b; font-family:monospace; line-height:1.4;">
                                            "${escapeHtml(n.message)}"
                                        </div>
                                        <div style="font-size:10px; color:#64748b; margin-top:4px;">${n.status === 'sent' ? 'Dispatched on ' + escapeHtml(n.formatted_date) : 'Notice generated & recorded on ' + escapeHtml(n.formatted_date)}</div>
                                    </div>
                                `;
                            } else if (n.type === 'email') {
                                let badgeColor = (n.status === 'sent') ? 'background:#dcfce7; color:#166534;' : 'background:#f1f5f9; color:#475569;';
                                let badgeText = (n.status === 'sent') ? 'DISPATCHED' : 'LOGGED';
                                html += `
                                    <div style="margin-bottom:12px; background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:12px;">
                                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                                            <span style="font-size:12px; font-weight:700; color:#166534; display:inline-flex; align-items:center; gap:4px;">
                                                📧 Email Notice (To: ${escapeHtml(n.recipient_email)})
                                            </span>
                                            <span class="badge" style="${badgeColor} font-size:10px;">${badgeText}</span>
                                        </div>
                                        <div style="font-size:12px; color:#14532d; line-height:1.4;">
                                            <strong>Subject:</strong> ${escapeHtml(n.subject)}<br>
                                            <span style="color:#334155; display:inline-block; margin-top:4px;">${escapeHtml(n.message)}</span>
                                        </div>
                                        <div style="font-size:10px; color:#16a34a; margin-top:4px;">${n.status === 'sent' ? 'Dispatched to inbox on ' + escapeHtml(n.formatted_date) : 'Notice generated & recorded on ' + escapeHtml(n.formatted_date)}</div>
                                    </div>
                                `;
                            }
                        });

                        html += `
                            <div style="background:#eff6ff; border-left:4px solid #3b82f6; padding:10px 14px; font-size:12px; color:#1e40af; border-radius:0 6px 6px 0;">
                                <strong>Collection Reminder:</strong> Please present valid hospital ID or patient blood requisition slip when visiting the blood bank collection counter.
                            </div>
                        `;

                        body.innerHTML = html;
                    }

                    document.getElementById('userNotifModal').style.display = 'flex';
                })
                .catch(err => {
                    console.error("Error loading notification details:", err);
                    showRubyAlert("Could not load notification details.", "Notice", "⚠️");
                });
        }

        function closeUserNotifModal() {
            document.getElementById('userNotifModal').style.display = 'none';
        }

        // Free Leaflet OpenStreetMap Integration for User Portal
        let userMap = null;
        let userMarker = null;
        let bankMarkers = [];
        const GUJARAT_CENTER = { lat: 22.8, lng: 71.8 };

        function showUserLocNotice(msg, bg, color) {
            const notice = document.getElementById('userLocNotice');
            if (notice) {
                notice.style.display = 'block';
                notice.style.background = bg;
                notice.style.color = color;
                notice.innerHTML = msg;
            }
        }

        function setLocationFields(lat, lng, address) {
            document.getElementById('req_lat').value = lat.toFixed(6);
            document.getElementById('req_lng').value = lng.toFixed(6);
            if (address) {
                document.getElementById('req_loc_addr').value = address;
            } else {
                document.getElementById('req_loc_addr').value = `${lat.toFixed(5)}, ${lng.toFixed(5)}`;
            }
        }

        function initUserMap() {
            if (userMap) return;
            const mapDiv = document.getElementById('userMapContainer');
            if (!mapDiv) return;
            if (typeof L === 'undefined') {
                setTimeout(initUserMap, 100);
                return;
            }
            try {
                const loader = document.getElementById('userMapLoader');
                if (loader) loader.style.display = 'none';

                userMap = L.map('userMapContainer', {
                    center: [GUJARAT_CENTER.lat, GUJARAT_CENTER.lng],
                    zoom: 7,
                    zoomControl: true
                });

                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '© OpenStreetMap contributors'
                }).addTo(userMap);

                setTimeout(() => { if (userMap) userMap.invalidateSize(); }, 300);
                window.addEventListener('resize', () => { if (userMap) userMap.invalidateSize(); });
                window.addEventListener('orientationchange', () => { setTimeout(() => { if (userMap) userMap.invalidateSize(); }, 200); });

                // Map Click Event: Pinpoint emergency spot
                userMap.on('click', function(e) {
                    applyRealLocation(e.latlng.lat, e.latlng.lng, "Map Pinned Spot");
                });

                // Address Search via OpenStreetMap Nominatim
                const searchInput = document.getElementById('user_loc_search');
                if (searchInput) {
                    let searchTimer = null;
                    const runSearch = function() {
                        const query = searchInput.value.trim();
                        if (!query) return;

                        showUserLocNotice("🔍 Searching location...", "#eff6ff", "#1d4ed8");
                        fetch(`https://nominatim.openstreetmap.org/search?format=json&countrycodes=in&q=${encodeURIComponent(query)}`)
                            .then(r => r.json())
                            .then(data => {
                                if (data && data.length > 0) {
                                    const best = data[0];
                                    const pLat = parseFloat(best.lat);
                                    const pLng = parseFloat(best.lon);
                                    applyRealLocation(pLat, pLng, best.display_name);
                                    showUserLocNotice(`📍 Selected: <strong>${escapeHtml(best.display_name.split(',')[0])}</strong>`, "#f0fdf4", "#15803d");
                                } else {
                                    showUserLocNotice("⚠️ Location not found. You can click directly on the map to place the pin.", "#fff7ed", "#c2410c");
                                }
                            })
                            .catch(err => {
                                console.warn("Search error:", err);
                                showUserLocNotice("⚠️ Search temporarily unavailable. Please click your spot on the map.", "#fff7ed", "#c2410c");
                            });
                    };

                    searchInput.addEventListener('keydown', function(e) {
                        if (e.key === 'Enter') {
                            e.preventDefault();
                            runSearch();
                        }
                    });

                    searchInput.addEventListener('input', function() {
                        clearTimeout(searchTimer);
                        if (searchInput.value.trim().length >= 3) {
                            searchTimer = setTimeout(runSearch, 900);
                        }
                    });
                }

            } catch (e) {
                console.error("initUserMap error:", e);
                const loader = document.getElementById('userMapLoader');
                if (loader) {
                    loader.style.display = 'block';
                    loader.innerHTML = '<div style="padding:15px; color:#64748b;">Map preview unavailable. Requests can still be submitted normally.</div>';
                }
            }
        }

        function applyRealLocation(lat, lng, sourceLabel) {
            setLocationFields(lat, lng, sourceLabel);

            if (userMap) {
                const emergencyIcon = L.divIcon({
                    className: 'leaflet-emergency-marker',
                    html: '<div style="background:#dc2626; color:white; border-radius:50%; width:34px; height:34px; display:grid; place-items:center; font-size:16px; box-shadow:0 0 16px rgba(220,38,38,0.7); border:2px solid white; cursor:pointer;">🩸</div>',
                    iconSize: [34, 34],
                    iconAnchor: [17, 17]
                });

                if (!userMarker) {
                    userMarker = L.marker([lat, lng], {
                        icon: emergencyIcon,
                        draggable: true,
                        title: "Your Emergency Location (Drag to adjust)"
                    }).addTo(userMap);

                    userMarker.on('dragend', function(e) {
                        const pos = e.target.getLatLng();
                        applyRealLocation(pos.lat, pos.lng, "Adjusted Spot");
                    });
                } else {
                    userMarker.setLatLng([lat, lng]);
                }

                userMap.setView([lat, lng], Math.max(userMap.getZoom(), 14));
            }

            // Reverse geocode to get actual street address and detect city
            reverseGeocode(lat, lng);

            // Fetch and display nearby blood banks around this exact location
            fetchNearbyBloodBanks(lat, lng);
        }

        function reverseGeocode(lat, lng) {
            fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lng)}`)
                .then(r => r.json())
                .then(data => {
                    if (data && data.display_name) {
                        setLocationFields(lat, lng, data.display_name);

                        // Match city in dropdown
                        const address = data.address || {};
                        const detectedCity = (address.city || address.town || address.county || address.state_district || '').toLowerCase();
                        
                        $('#req_city option').each(function() {
                            const optionVal = $(this).val().toLowerCase();
                            if (optionVal && detectedCity.includes(optionVal)) {
                                $('#req_city').val($(this).val()).trigger('change');
                            }
                        });
                    }
                })
                .catch(err => {
                    console.warn("Reverse geocode fallback to coordinates:", err);
                });
        }

        function getUserCurrentLocation() {
            const btn = document.getElementById('btnUserCurrentLoc');
            btn.innerHTML = "⌛ Detecting Live Location...";
            btn.disabled = true;

            if (!navigator.geolocation) {
                btn.innerHTML = "🎯 Use My Current Location";
                btn.disabled = false;
                showUserLocNotice("⚠️ Your browser does not support precise location. Please select a point on the map.", "#fff7ed", "#c2410c");
                showRubyToast("Geolocation not supported by browser. Please pin on map.", "warning");
                return;
            }

            navigator.geolocation.getCurrentPosition(
                function(position) {
                    btn.innerHTML = "🎯 Use My Current Location";
                    btn.disabled = false;

                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    const acc = Math.round(position.coords.accuracy || 0);

                    applyRealLocation(lat, lng, `Device Location (~${acc}m accuracy)`);
                    showUserLocNotice(`🎯 <strong>Actual device location detected!</strong> Accuracy: ~${acc}m. Showing nearby blood banks below.`, "#f0fdf4", "#15803d");
                    showRubyToast("Actual device location detected!", "success");
                },
                function(err) {
                    console.warn("Precise browser location was unavailable.", err);
                    let reason = "GPS permission denied or unavailable.";
                    if (err.code === 1) reason = "Location permission was denied.";
                    else if (err.code === 3) reason = "Location detection timed out.";
                    btn.innerHTML = "🎯 Use My Current Location";
                    btn.disabled = false;
                    showUserLocNotice(`⚠️ ${reason} Please select your location directly on the map.`, "#fff7ed", "#c2410c");
                    showRubyToast(reason + " Please tap map.", "warning");
                },
                { enableHighAccuracy: true, timeout: 9000, maximumAge: 0 }
            );
        }

        function fetchNearbyBloodBanks(lat, lng) {
            let blood = document.getElementById('req_blood').value || '';
            let units = document.getElementById('req_units').value || 0;

            let url = `get_nearby_centers.php?lat=${encodeURIComponent(lat)}&lng=${encodeURIComponent(lng)}`;
            if (blood) url += `&blood_type=${encodeURIComponent(blood)}`;
            if (units) url += `&units=${units}`;

            fetch(url)
                .then(r => r.json())
                .then(data => {
                    if (!data.centers || data.centers.length === 0) {
                        document.getElementById('nearbyBanksSection').style.display = 'none';
                        return;
                    }

                    // Clear old blood bank markers
                    if (userMap) {
                        bankMarkers.forEach(m => userMap.removeLayer(m));
                    }
                    bankMarkers = [];

                    let listHtml = '';
                    let count = data.centers.length;
                    document.getElementById('nearbyCountBadge').innerText = `${count} Centers Found`;

                    const bankIcon = L.divIcon({
                        className: 'leaflet-bank-marker',
                        html: '<div style="background:#2563eb; color:white; border-radius:50%; width:28px; height:28px; display:grid; place-items:center; font-size:13px; box-shadow:0 0 12px rgba(37,99,235,0.7); border:2px solid white; cursor:pointer;">🏥</div>',
                        iconSize: [28, 28],
                        iconAnchor: [14, 14]
                    });

                    data.centers.forEach(c => {
                        // Place marker on map
                        if (userMap && c.latitude && c.longitude) {
                            const bMarker = L.marker([c.latitude, c.longitude], {
                                icon: bankIcon,
                                title: `${c.name} (${c.distance_km} km away)`
                            }).addTo(userMap);

                            const infoContent = `
                                <div style="font-size:12px; line-height:1.4; color:#0f172a; max-width:240px; padding:4px;">
                                    <strong style="color:#b91c1c; font-size:13px;">${escapeHtml(c.name)}</strong><br>
                                    <span style="color:#0284c7; font-weight:700;">📍 ${escapeHtml(String(c.distance_km))} km away</span> (${escapeHtml(c.city)})<br>
                                    <span style="color:#64748b; font-size:11px;">${escapeHtml(c.address || '')}</span><br>
                                    📞 <a href="tel:${escapeHtml(c.phone || '')}" style="color:#2563eb; text-decoration:none; font-weight:600;">${escapeHtml(c.phone || '')}</a><br>
                                    <span style="font-size:11px; color:#16a34a; font-weight:600;">🩸 Total Stock: ${escapeHtml(String(c.total_units || 0))} units</span><br>
                                    <button type="button" onclick="selectNearbyCenter(${parseInt(c.id)}, '${encodeURIComponent(c.name)}', '${encodeURIComponent(c.city)}', '${encodeURIComponent(c.matched_blood_type || '')}')" style="margin-top:6px; background:#dc2626; color:white; border:none; border-radius:4px; padding:4px 10px; cursor:pointer; font-size:11px; font-weight:600;">Select this Center</button>
                                </div>
                            `;

                            bMarker.bindPopup(infoContent);
                            bankMarkers.push(bMarker);
                        }

                        // Build card in list
                        let stockBadge = c.has_stock 
                            ? `<span style="color:#16a34a; font-weight:600;">🩸 ${escapeHtml(String(c.total_units || 0))} units available</span>`
                            : `<span style="color:#dc2626; font-weight:600;">Low stock</span>`;

                        listHtml += `
                            <div class="nearby-bank-card">
                                <div class="nearby-bank-info">
                                    <div class="nearby-bank-name">${escapeHtml(c.name)}</div>
                                    <div class="nearby-bank-meta">
                                        📍 <strong style="color:#0284c7;">${escapeHtml(String(c.distance_km))} km away</strong> · ${escapeHtml(c.city)} · 📞 <a href="tel:${escapeHtml(c.phone || '')}">${escapeHtml(c.phone || '')}</a>
                                    </div>
                                    <div style="font-size:11px; margin-top:2px;">${stockBadge}</div>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline nearby-bank-select-btn" onclick="selectNearbyCenter(${parseInt(c.id)}, '${encodeURIComponent(c.name)}', '${encodeURIComponent(c.city)}', '${encodeURIComponent(c.matched_blood_type || '')}')">
                                    Select
                                </button>
                            </div>
                        `;
                    });

                    document.getElementById('nearbyBanksList').innerHTML = listHtml;
                    document.getElementById('nearbyBanksSection').style.display = 'block';
                })
                .catch(err => {
                    console.error("Error fetching nearby blood banks:", err);
                });
        }

        function selectNearbyCenter(centerId, centerName, city, matchedBlood) {
            let centerSelect = $('#req_center');
            let decodedName = decodeURIComponent(centerName);
            let decodedCity = decodeURIComponent(city);

            // If options exist, find or append
            if ($('#req_center option[value="' + centerId + '"]').length === 0) {
                let opt = new Option(`${decodedName} (${decodedCity})`, centerId, true, true);
                if (matchedBlood) $(opt).attr('data-blood', decodeURIComponent(matchedBlood));
                centerSelect.append(opt);
            } else {
                centerSelect.val(centerId);
            }

            centerSelect.select2({width: '100%'});
            document.getElementById('centersResult').style.display = 'block';

            // Auto-select city if dropdown was blank
            if (!$('#req_city').val() && decodedCity) {
                $('#req_city').val(decodedCity).trigger('change');
            }

            // Smooth scroll to centersResult
            document.getElementById('centersResult').scrollIntoView({ behavior: 'smooth' });
            showUserLocNotice(`✅ Selected: <strong>${escapeHtml(decodedName)}</strong>. Ready to submit blood request.`, "#f0fdf4", "#15803d");
        }

        fetchMyRequests();

        // Initialize free Leaflet OpenStreetMap immediately
        document.addEventListener('DOMContentLoaded', function() {
            initUserMap();
        });
        if (document.readyState === 'complete' || document.readyState === 'interactive') {
            initUserMap();
        }

    </script>
    <script src="mobile-nav.js?v=3" defer></script>
    <footer class="bloodsync-footer">
        <div class="bloodsync-footer-pill">
            <span>Made with &#10084;&#65039; by <strong>Vansh</strong></span>
            <span>&middot;</span>
            <a href="https://github.com/Flick-Works" target="_blank" rel="noopener noreferrer">GitHub @Flick-Works</a>
        </div>
    </footer>
</body>
</html>
